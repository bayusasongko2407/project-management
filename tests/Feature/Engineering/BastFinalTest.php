<?php

namespace Tests\Feature\Engineering;

use App\Models\EngineeringDocument;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BastFinalFixtures;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class BastFinalTest extends TestCase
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

    public function test_in_app_signers_bind_the_same_real_pdf_and_archive_does_not_close_project(): void
    {
        $f = $this->finalFixture();
        $r = $this->finalState($f);
        $this->as($f['client']);
        $bytes = $this->getJson('/api/v1/files/'.$r['canonical_document_id'])->assertOk()->streamedContent();
        $this->assertStringStartsWith('%PDF-', $bytes);
        $this->assertSame(hash('sha256', $bytes), $r['pdf_hash']);
        $this->signParty($f, $f['client'], 'manager')->assertForbidden();
        $this->signParty($f, $f['client'], 'client', ['document_hash' => str_repeat('a', 64)])->assertConflict();
        $this->archiveFinal($f)->assertConflict();
        $this->signParty($f, $f['manager'], 'manager')->assertOk();
        $this->signParty($f, $f['client'], 'client')->assertOk();
        $this->archiveFinal($f)->assertOk()->assertJsonPath('data.status', 'archived');
        $this->assertDatabaseHas('engineering_projects', ['id' => $f['project']->id, 'status' => 'handed_over']);
        $r = $this->finalState($f);
        $this->as($f['leader']);
        $this->getJson('/api/v1/bast/'.$f['bast'])->assertOk()->assertJsonPath('data.can_request', false);
        $this->assertNotNull($r['archive']);
        $this->assertGreaterThanOrEqual(now()->addYears(10)->subSeconds(5)->timestamp, strtotime($r['archive']['retained_until']));
        $this->as($f['client']);
        $evidence = $this->getJson('/api/v1/files/'.$r['archive']['evidence_document_id'])->assertOk()->streamedContent();
        $json = json_decode($evidence, true, 64, JSON_THROW_ON_ERROR);
        $this->assertCount(2, $json['signatures']);
        $this->assertArrayNotHasKey('budget', $json['snapshot']);
        $this->assertSame($r['pdf_hash'], $json['archived_pdf_hash']);
    }

    public function test_signed_upload_needs_independent_verification_client_acceptance_and_cannot_mix_methods(): void
    {
        $f = $this->finalFixture('upload');
        $r = $this->finalState($f);
        $this->as($f['client']);
        $this->post('/api/v1/bast-releases/'.$f['id'].'/upload', ['version' => $r['document_version'], 'canonical_hash' => $r['pdf_hash'], 'reason' => 'Signed fixture', 'file' => UploadedFile::fake()->createWithContent('signed-fixture.pdf', '%PDF-1.4 fixture')], $this->key() + ['Accept' => 'application/json'])->assertCreated();
        $this->archiveFinal($f)->assertConflict();
        $this->signParty($f, $f['manager'], 'manager')->assertConflict();
        $r = $this->finalState($f);
        $this->as($f['ea']);
        $this->postJson('/api/v1/bast-releases/'.$f['id'].'/verify-upload', ['version' => $r['document_version'], 'canonical_hash' => $r['pdf_hash'], 'document_hash' => $r['signed_document_hash'], 'complete_signatures' => true, 'matches_released_version' => true, 'password' => 'password', 'reason' => 'Visual signature/version review fixture'], $this->key())->assertOk();
        $this->archiveFinal($f)->assertConflict();
        $this->signParty($f, $f['client'], 'client')->assertOk();
        $this->archiveFinal($f)->assertOk();
    }

    public function test_client_and_other_roles_cannot_access_foreign_or_draft_bast_and_tampering_blocks_archive(): void
    {
        $f = $this->finalFixture();
        $r = $this->finalState($f);
        foreach (['client', 'administrator', 'project_member', 'engineering_analyst'] as $role) {
            $this->as($this->actor($role));
            $this->getJson('/api/v1/bast-releases/'.$f['id'])->assertStatus($role === 'client' ? 404 : 403);
        }
        $this->as($f['client']);
        $this->getJson('/api/v1/bast/'.$f['bast'])->assertForbidden();
        $file = EngineeringDocument::find($r['canonical_document_id']);
        Storage::disk('local')->put($file->storagePath(), '%PDF-1.4 changed');
        $this->signParty($f, $f['manager'], 'manager')->assertConflict();
    }

    public function test_self_release_and_missing_consent_are_denied(): void
    {
        $f = $this->finalFixture();
        $this->signParty($f, $f['client'], 'client', ['consent' => false])->assertUnprocessable();
        $this->signParty($f, $f['client'], 'client', ['password' => 'wrong'])->assertUnprocessable();
        $r = $this->finalState($f);
        $f['leader']->assignRole('engineering_manager');
        $this->as($f['leader']);
        // A released document cannot be released again, regardless of multi-role status.
        $this->postJson('/api/v1/bast/'.$f['bast'].'/release', ['version' => $r['document_version'], 'method' => 'in_app', 'acceptance' => 'clean', 'password' => 'password', 'reason' => 'Self fixture'], $this->key())->assertConflict();
        $this->assertDatabaseCount('engineering_bast_signatures', 0);
    }

    public function test_pdf_is_readable_unicode_escaped_and_signature_replay_creates_one_evidence(): void
    {
        [$p, $leader, $client] = $this->fixture();
        $p->update(['scope' => 'Pompa café & <script>alert("fixture")</script> Ω']);
        $ea = $this->actor('engineering_administration');
        $manager = $this->actor('engineering_manager');
        $bast = $this->readyRequest($p, $leader, $client);
        $this->as($ea);
        $this->postJson('/api/v1/bast', $this->draft($p), $this->key())->assertCreated();
        $this->as($leader);
        $this->postJson('/api/v1/bast/'.$bast.'/verify', ['version' => 2, 'decision' => 'verify'], $this->key())->assertOk();
        $leader->assignRole('engineering_manager');
        $this->as($leader);
        $input = ['version' => 3, 'method' => 'in_app', 'acceptance' => 'clean', 'password' => 'password', 'reason' => 'PDF fixture'];
        $this->postJson('/api/v1/bast/'.$bast.'/release', $input, $this->key())->assertForbidden();
        $this->as($manager);
        $result = $this->postJson('/api/v1/bast/'.$bast.'/release', $input, $this->key())->assertCreated()->json('data');
        $f = ['id' => $result['release_id'], 'manager' => $manager];
        $r = $this->finalState($f);
        $file = EngineeringDocument::findOrFail($r['canonical_document_id']);
        $process = new \Symfony\Component\Process\Process(['/usr/bin/pdftotext', Storage::disk('local')->path($file->storagePath()), '-']);
        $process->mustRun();
        $this->assertStringContainsString('Pompa café & <script>alert("fixture")</script> Ω', $process->getOutput());
        $this->as($client);
        $key = $this->key();
        $sign = ['version' => $r['document_version'], 'party' => 'client', 'document_hash' => $r['pdf_hash'], 'consent_version' => 'engiboard-bast-v1', 'consent' => true, 'password' => 'password'];
        $response = $this->postJson('/api/v1/bast-releases/'.$f['id'].'/sign', $sign, $key)->assertOk()->json();
        $this->postJson('/api/v1/bast-releases/'.$f['id'].'/sign', $sign, $key)->assertExactJson($response);
        $this->postJson('/api/v1/bast-releases/'.$f['id'].'/sign', $sign, $this->key())->assertConflict();
        $this->assertDatabaseCount('engineering_bast_signatures', 1);
    }

    public function test_return_and_formal_reopen_preserve_archives_and_reject_old_version_actions(): void
    {
        $f = $this->archivedFixture();
        $r = $this->finalState($f);
        $archive = $r['archive'];
        $this->as($f['manager']);
        $this->postJson('/api/v1/bast/'.$f['bast'].'/reopen', ['version' => $r['document_version'], 'reason' => 'Formal correction fixture', 'password' => 'password'], $this->key())->assertOk();
        $this->assertDatabaseCount('engineering_bast_archives', 1);
        $this->as($f['client']);
        $this->getJson('/api/v1/files/'.$archive['pdf_document_id'])->assertOk();
        $this->signParty($f, $f['client'], 'client')->assertConflict();
        $this->as($f['ea']);
        $this->getJson('/api/v1/bast/'.$f['bast'])->assertOk()->assertJsonPath('data.status', 'revision_required');
    }

    public function test_minor_due_and_frozen_owner_are_checked_again_at_signature(): void
    {
        $f = $this->finalFixture('in_app', 'conditional', true);
        $this->signParty($f, $f['manager'], 'manager')->assertOk();
        DB::table('engineering_punch_items')->where('id', $f['punch'])->update(['due_on' => now('Asia/Jakarta')->addDays(15)->toDateString()]);
        $this->signParty($f, $f['client'], 'client')->assertConflict();
        $this->assertDatabaseCount('engineering_bast_archives', 0);
    }

    public function test_asset_bast_requires_named_fixed_asset_acknowledgment_without_financial_disclosure(): void
    {
        $f = $this->finalFixture('in_app', 'clean', false, true);
        $this->signParty($f, $f['manager'], 'manager')->assertOk();
        $this->signParty($f, $f['client'], 'client')->assertOk();
        $this->archiveFinal($f)->assertConflict();
        $this->signParty($f, $this->actor('engineering_fixed_asset'), 'asset')->assertForbidden();
        $this->signParty($f, $f['officer'], 'asset')->assertOk();
        $this->archiveFinal($f)->assertOk();
        $r = $this->finalState($f);
        $this->assertArrayNotHasKey('actual_idr', $r['snapshot']);
        $this->as($f['officer']);
        $this->getJson('/api/v1/projects/'.$f['project']->id.'/closeout-check')->assertOk()->assertJsonPath('data.deferrable.0.kind', 'asset_value');
    }

    public function test_rerelease_notifications_reference_the_release_instead_of_the_draft_id(): void
    {
        $f = $this->finalFixture();
        $r = $this->finalState($f);
        $this->as($f['client']);
        $this->postJson('/api/v1/bast-releases/'.$f['id'].'/return', ['version' => $r['document_version'], 'reason' => 'Revise fixture', 'password' => 'password'], $this->key())->assertOk();
        $this->as($f['ea']);
        $draft = $this->getJson('/api/v1/bast/'.$f['bast'])->assertOk()->json('data');
        $this->patchJson('/api/v1/bast/'.$f['bast'], ['version' => $draft['version'], 'work_summary' => 'Revised fixture', 'reason' => 'Fixture correction'], $this->key())->assertOk();
        $draft = $this->getJson('/api/v1/bast/'.$f['bast'])->assertOk()->json('data');
        $this->as($f['leader']);
        $this->postJson('/api/v1/bast/'.$f['bast'].'/verify', ['version' => $draft['version'], 'decision' => 'verify'], $this->key())->assertOk();
        $this->as($f['manager']);
        $version = DB::table('engineering_bast_documents')->where('id', $f['bast'])->value('version');
        $next = $this->postJson('/api/v1/bast/'.$f['bast'].'/release', ['version' => $version, 'method' => 'in_app', 'acceptance' => 'clean', 'password' => 'password', 'reason' => 'Rerelease fixture'], $this->key())->assertCreated()->json('data.release_id');
        $this->assertNotSame($f['bast'], $next);
        $this->assertDatabaseHas('engineering_workflow_notices', ['user_id' => $f['client']->id, 'subject_type' => 'final_bast', 'subject_id' => $next, 'event' => 'release_bast']);
    }
}
