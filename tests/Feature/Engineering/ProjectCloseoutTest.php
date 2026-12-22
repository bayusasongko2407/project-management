<?php

namespace Tests\Feature\Engineering;

use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BastFinalFixtures;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class ProjectCloseoutTest extends TestCase
{
    use BastFinalFixtures,EngineeringRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
        Storage::fake('local');
        Process::fake();
    }

    public function test_closeout_requires_archive_manager_separation_and_retains_admin_followup_after_close(): void
    {
        $f = $this->archivedFixture();
        $this->as($f['leader']);
        $p = $f['project']->fresh();
        $proof = $this->post('/api/v1/projects/'.$p->id.'/closeout-proofs', ['project_version' => $p->version, 'file' => UploadedFile::fake()->createWithContent('closeout-fixture.pdf', '%PDF-1.4 fixture')], $this->key() + ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $check = $this->getJson('/api/v1/projects/'.$p->id.'/closeout-check?documents_complete=0')->assertOk()->assertJsonPath('data.blockers', [])->json('data');
        $input = ['project_version' => $check['project_version'], 'basis_hash' => $check['basis_hash'], 'documents_complete' => false, 'reason' => 'Close with documented exception fixture',
            'exceptions' => [['key' => 'documents', 'owner_id' => $f['ea']->id, 'due_on' => now('Asia/Jakarta')->addDays(20)->toDateString(), 'document_id' => $proof, 'reason' => 'Deferred supporting documents fixture']]];
        $submitted = $this->postJson('/api/v1/projects/'.$p->id.'/closeouts', $input, $this->key())->assertCreated()->json('data');
        $id = $submitted['id'];
        $f['leader']->assignRole('engineering_manager');
        $this->as($f['leader']);
        $this->postJson('/api/v1/closeouts/'.$id.'/decision', ['version' => 1, 'decision' => 'approve', 'reason' => 'Self fixture', 'password' => 'password'], $this->key())->assertForbidden();
        $this->as($f['manager']);
        $key = $this->key();
        $decision = ['version' => 1, 'decision' => 'approve', 'reason' => 'Approved exception fixture', 'password' => 'password'];
        $response = $this->postJson('/api/v1/closeouts/'.$id.'/decision', $decision, $key)->assertOk()->assertJsonPath('data.status', 'approved')->json();
        $this->postJson('/api/v1/closeouts/'.$id.'/decision', $decision, $key)->assertExactJson($response);
        $this->assertDatabaseHas('engineering_projects', ['id' => $p->id, 'status' => 'closed']);
        $ob = $this->getJson('/api/v1/closeouts/'.$id.'/obligations')->assertOk()->json('data.0');
        $this->as($f['ea']);
        $this->post('/api/v1/closeout-obligations/'.$ob['id'].'/followups', ['version' => 1, 'action' => 'submit_completion', 'note' => 'Supporting docs complete', 'file' => UploadedFile::fake()->createWithContent('completed-fixture.pdf', '%PDF-1.4 fixture')], $this->key() + ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.status', 'pending_review');
        $this->as($f['manager']);
        $this->post('/api/v1/closeout-obligations/'.$ob['id'].'/followups', ['version' => 2, 'action' => 'verify_completion', 'note' => 'Independent evidence check', 'file' => UploadedFile::fake()->createWithContent('review-fixture.pdf', '%PDF-1.4 fixture')], $this->key() + ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.status', 'fulfilled');
        $this->getJson('/api/v1/closeout-obligations/'.$ob['id'].'/followups')->assertOk()->assertJsonPath('meta.total', 2);
    }

    public function test_uncleared_findings_and_missing_exception_evidence_block_closeout(): void
    {
        $f = $this->archivedFixture();
        $this->as($f['leader']);
        $check = $this->getJson('/api/v1/projects/'.$f['project']->id.'/closeout-check?documents_complete=0')->assertOk()->json('data');
        $input = ['project_version' => $check['project_version'], 'basis_hash' => $check['basis_hash'], 'documents_complete' => false, 'reason' => 'Fixture', 'exceptions' => []];
        $this->postJson('/api/v1/projects/'.$f['project']->id.'/closeouts', $input, $this->key())->assertUnprocessable();
        DB::table('engineering_punch_items')->insert(['project_id' => $f['project']->id, 'testing_record_id' => DB::table('engineering_testing_records')->value('id'), 'recorded_by' => $f['leader']->id, 'severity' => 'critical', 'description' => 'Critical fixture', 'status' => 'open', 'version' => 1]);
        $this->getJson('/api/v1/projects/'.$f['project']->id.'/closeout-check')->assertOk()->assertJsonFragment(['critical_findings']);
        $this->postJson('/api/v1/projects/'.$f['project']->id.'/closeouts', $input, $this->key())->assertConflict();
    }

    public function test_conditional_minor_can_be_closed_and_repaired_only_under_approved_exception(): void
    {
        $f = $this->finalFixture('in_app', 'conditional', true);
        $this->signParty($f, $f['manager'], 'manager')->assertOk();
        $this->signParty($f, $f['client'], 'client')->assertOk();
        $this->archiveFinal($f)->assertOk();
        $this->as($f['leader']);
        $proof = $this->post('/api/v1/projects/'.$f['project']->id.'/closeout-proofs', ['project_version' => $f['project']->fresh()->version, 'file' => UploadedFile::fake()->createWithContent('minor-fixture.pdf', '%PDF-1.4 fixture')], $this->key() + ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $check = $this->getJson('/api/v1/projects/'.$f['project']->id.'/closeout-check')->assertOk()->assertJsonPath('data.blockers', [])->json('data');
        $input = ['project_version' => $check['project_version'], 'basis_hash' => $check['basis_hash'], 'documents_complete' => true, 'reason' => 'Conditional close fixture', 'exceptions' => [['key' => 'minor:'.$f['punch'], 'owner_id' => $f['member']->id, 'due_on' => now('Asia/Jakarta')->addDays(11)->toDateString(), 'document_id' => $proof, 'reason' => 'Minor exception fixture']]];
        $this->postJson('/api/v1/projects/'.$f['project']->id.'/closeouts', $input, $this->key())->assertUnprocessable();
        $input['exceptions'][0]['due_on'] = now('Asia/Jakarta')->addDays(10)->toDateString();
        $id = $this->postJson('/api/v1/projects/'.$f['project']->id.'/closeouts', $input, $this->key())->assertCreated()->json('data.id');
        $this->as($f['manager']);
        $this->postJson('/api/v1/closeouts/'.$id.'/decision', ['version' => 1, 'decision' => 'approve', 'reason' => 'Approve minor fixture', 'password' => 'password'], $this->key())->assertOk();
        $this->as($this->actor('project_member'));
        $this->getJson('/api/v1/projects/'.$f['project']->id.'/closeout-check')->assertNotFound();
        $this->as($f['member']);
        $this->getJson('/api/v1/punch-lists/'.$f['punch'])->assertOk()->assertJsonPath('data.can_resolve', true);
        $repairProof = $this->post('/api/v1/files', ['subject_type' => 'punch_item', 'subject_id' => $f['punch'], 'version' => 1, 'file' => UploadedFile::fake()->createWithContent('repair-fixture.pdf', '%PDF-1.4 fixture')], $this->key() + ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $version = DB::table('engineering_punch_items')->where('id', $f['punch'])->value('version');
        $this->postJson('/api/v1/punch-lists/'.$f['punch'].'/resolve', ['version' => $version, 'document_id' => $repairProof, 'note' => 'Repair fixture'], $this->key())->assertOk();
        $this->as($f['leader']);
        $this->postJson('/api/v1/punch-lists/'.$f['punch'].'/verify', ['version' => $version + 1, 'decision' => 'verify'], $this->key())->assertOk();
        $this->assertDatabaseHas('engineering_punch_items', ['id' => $f['punch'], 'status' => 'resolved']);
        $this->postJson('/api/v1/punch-lists', ['project_id' => $f['project']->id, 'testing_record_id' => DB::table('engineering_testing_records')->value('id'), 'severity' => 'minor', 'description' => 'New after close fixture', 'assignee_id' => $f['member']->id, 'due_on' => now('Asia/Jakarta')->addDays(1)->toDateString()], $this->key())->assertConflict();
    }
}
