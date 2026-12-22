<?php

namespace Tests\Feature\Engineering;

use App\Models\EngineeringProject;
use App\Models\EngineeringRequest;
use App\Models\User;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class ProjectTestingTest extends TestCase
{
    use EngineeringRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
        Storage::fake('local');
        Process::fake();
    }

    public function test_failed_uat_creates_punch_items_and_verified_repair_with_retest_allows_readiness(): void
    {
        [$project, $leader, $member, $client] = $this->fixture();
        $base = "/api/v1/projects/$project->id";
        $this->as($leader);
        $this->getJson($base.'/handover-readiness')->assertOk()->assertJsonPath('data.asset_status', 'unassessed')
            ->assertJsonPath('data.prerequisites_met', false);
        $this->postJson($base.'/asset-impact', [
            'version' => 0, 'status' => 'not_applicable', 'reason' => 'Pekerjaan konfigurasi perangkat lunak',
        ], $this->key())->assertOk();

        [$record, $proof] = $this->verifiedTest($project, $leader, $member);
        $path = '/api/v1/testing-records/'.$record;
        $this->as($client);
        $this->getJson($base.'/uat')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson($path)->assertForbidden();
        $this->getJson('/api/v1/files/'.$proof)->assertNotFound();

        $this->as($leader);
        $this->postJson($path.'/submit-uat', ['version' => 3, 'summary' => 'Pemeriksaan hasil konfigurasi'], $this->key())
            ->assertOk()->assertJsonPath('data.uat_status', 'submitted');
        [$second] = $this->verifiedTest($project, $leader, $member);
        $this->postJson("/api/v1/testing-records/$second/submit-uat", ['version' => 3, 'summary' => 'Uji simultan'], $this->key())->assertConflict();

        $this->as($client);
        $this->getJson($base.'/uat')->assertOk()->assertJsonPath('data.0.criteria', $project->acceptance_criteria)
            ->assertJsonPath('data.0.summary', 'Pemeriksaan hasil konfigurasi')->assertJsonMissingPath('data.0.result')
            ->assertJsonMissingPath('data.0.proof_id')->assertJsonMissingPath('data.0.recorded_by');
        $this->postJson($path.'/uat', ['version' => 4, 'decision' => 'fail', 'reason' => 'Kendala operasi'], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('findings');
        $decision = ['version' => 4, 'decision' => 'fail', 'reason' => 'Kendala operasi', 'findings' => [
            ['description' => 'Notifikasi kegagalan belum muncul', 'severity' => 'critical'],
        ]];
        $key = $this->key();
        $result = $this->postJson($path.'/uat', $decision, $key)->assertOk()->assertJsonPath('data.uat_status', 'failed')->json();
        $this->postJson($path.'/uat', $decision, $key)->assertOk()->assertExactJson($result);
        $this->assertDatabaseCount('engineering_punch_items', 1);
        $this->getJson('/api/v1/punch-lists')->assertForbidden();

        $this->as($leader);
        $this->postJson("/api/v1/testing-records/$second/submit-uat", ['version' => 3, 'summary' => 'Uji dibuat sebelum kegagalan'], $this->key())->assertConflict();
        [$retest] = $this->verifiedTest($project, $leader, $member);
        $this->postJson("/api/v1/testing-records/$retest/submit-uat", ['version' => 3, 'summary' => 'Temuan kritis belum selesai'], $this->key())->assertConflict();
        $punch = $this->getJson('/api/v1/punch-lists?project_id='.$project->id)->assertOk()->assertJsonPath('data.0.assignee_id', null)
            ->assertJsonPath('data.0.testing_record_id', $record)->json('data.0.id');
        $this->getJson($base.'/handover-readiness')->assertOk()->assertJsonPath('data.uat_status', 'failed')
            ->assertJsonPath('data.open_critical_items', 1)->assertJsonPath('data.prerequisites_met', false);
        $punchPath = '/api/v1/punch-lists/'.$punch;
        $this->patchJson($punchPath, ['version' => 1, 'assignee_id' => $this->actor('project_member')->id, 'due_on' => '2027-07-01'], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('assignee_id');
        $this->patchJson($punchPath, ['version' => 1, 'assignee_id' => $member->id, 'due_on' => '2027-07-01'], $this->key())->assertOk();

        $this->as($member);
        $file = $this->proof('punch_item', $punch, 2);
        $repair = ['version' => 3, 'document_id' => $file, 'note' => 'Konfigurasi notifikasi diperbaiki'];
        $this->postJson($punchPath.'/resolve', $repair, $this->key())->assertOk()->assertJsonPath('data.status', 'pending_review');
        $this->as($leader);
        $this->getJson('/api/v1/files/'.$file)->assertOk();
        $this->postJson($punchPath.'/verify', ['version' => 4, 'decision' => 'reject'], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->postJson($punchPath.'/verify', ['version' => 4, 'decision' => 'reject', 'reason' => 'Bukti belum memuat skenario gagal'], $this->key())
            ->assertOk()->assertJsonPath('data.status', 'open');

        $this->as($member);
        $this->postJson($punchPath.'/resolve', [...$repair, 'version' => 5], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('document_id');
        $freshProof = $this->proof('punch_item', $punch, 5);
        $this->postJson($punchPath.'/resolve', [...$repair, 'version' => 6, 'document_id' => $freshProof], $this->key())->assertOk();
        $this->as($leader);
        $this->postJson($punchPath.'/verify', ['version' => 7, 'decision' => 'verify'], $this->key())
            ->assertOk()->assertJsonPath('data.status', 'resolved');
        $this->getJson($punchPath.'/history')->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.status', 'verified')->assertJsonPath('data.1.status', 'rejected');
        $this->getJson($base.'/handover-readiness')->assertOk()->assertJsonPath('data.open_critical_items', 0)
            ->assertJsonPath('data.prerequisites_met', false);

        $this->postJson("/api/v1/testing-records/$retest/submit-uat", ['version' => 3, 'summary' => 'Uji ulang siap untuk Client'], $this->key())->assertOk();
        $this->as($client);
        $this->postJson("/api/v1/testing-records/$retest/uat", ['version' => 4, 'decision' => 'pass'], $this->key())->assertOk();
        $this->getJson($base.'/uat')->assertOk()->assertJsonPath('data.0.number', 2)->assertJsonPath('data.1.status', 'failed');
        $notice = $this->getJson('/api/v1/notifications/workflows')->assertOk()
            ->assertJsonPath('data.0.event', 'submit_project_uat')->json('data.0.id');
        $readKey = $this->key();
        $read = $this->postJson("/api/v1/notifications/workflows/$notice/read", [], $readKey)->assertOk()->json();
        $this->postJson("/api/v1/notifications/workflows/$notice/read", [], $readKey)->assertExactJson($read);
        $this->as($member);
        $this->getJson('/api/v1/notifications/workflows')->assertOk()->assertJsonFragment(['event' => 'verify_punch_repair']);
        $this->postJson("/api/v1/notifications/workflows/$notice/read", [], $this->key())->assertNotFound();

        $this->as($leader);
        $this->getJson($base.'/handover-readiness')->assertOk()->assertJsonPath('data.uat_status', 'passed')
            ->assertJsonPath('data.asset_status', 'not_applicable')->assertJsonPath('data.prerequisites_met', true);
        $this->assertDatabaseHas('engineering_projects', ['id' => $project->id, 'status' => 'planning']);

        $this->postJson('/api/v1/punch-lists', [
            'testing_record_id' => $second, 'severity' => 'critical', 'description' => 'Regresi produksi fixture',
            'assignee_id' => $member->id, 'due_on' => '2027-07-01',
        ], $this->key())->assertCreated();
        $this->getJson($base.'/handover-readiness')->assertOk()->assertJsonPath('data.open_critical_items', 1)
            ->assertJsonPath('data.prerequisites_met', false);
    }

    public function test_technical_tests_require_scope_and_independent_verification(): void
    {
        [$project, $leader, $member, $client] = $this->fixture();
        [$other, $otherLeader, $otherMember, $otherClient] = $this->fixture();
        $this->as($otherMember);
        $this->postJson('/api/v1/testing-records', $this->input($project), $this->key())->assertNotFound();
        $this->as($member);
        $this->getJson("/api/v1/projects/$project->id/handover-readiness")->assertForbidden();
        $project->update(['status' => 'survey']);
        $this->postJson('/api/v1/testing-records', $this->input($project), $this->key())->assertConflict();
        $project->update(['status' => 'planning']);

        $this->as($leader);
        $id = $this->postJson('/api/v1/testing-records', $this->input($project), $this->key())->assertCreated()->json('data.id');
        $path = "/api/v1/testing-records/$id";
        $proof = $this->proof('testing_record', $id, 1);
        $this->postJson($path.'/verify', ['version' => 2, 'decision' => 'verify', 'document_id' => $proof], $this->key())->assertForbidden();
        $this->postJson($path.'/submit-uat', ['version' => 2, 'summary' => 'Belum diperiksa'], $this->key())->assertConflict();
        $this->as($otherLeader);
        $this->getJson($path)->assertNotFound();
        $this->getJson('/api/v1/files/'.$proof)->assertNotFound();
        $this->as($otherClient);
        $this->getJson("/api/v1/projects/$project->id/uat")->assertNotFound();
        $this->assertDatabaseHas('engineering_testing_records', ['id' => $id, 'status' => 'recorded']);

        $this->as($member);
        $failed = $this->postJson('/api/v1/testing-records', [...$this->input($project), 'outcome' => 'failed'], $this->key())
            ->assertCreated()->json('data.id');
        $evidence = $this->proof('testing_record', $failed, 1);
        $this->as($leader);
        $this->postJson("/api/v1/testing-records/$failed/verify", ['version' => 1, 'decision' => 'verify', 'document_id' => $evidence], $this->key())
            ->assertConflict();
        $this->postJson("/api/v1/testing-records/$failed/verify", ['version' => 2, 'decision' => 'verify', 'document_id' => $proof], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('document_id');
        $this->postJson("/api/v1/testing-records/$failed/verify", ['version' => 2, 'decision' => 'verify', 'document_id' => $evidence], $this->key())->assertOk();
        $this->postJson("/api/v1/testing-records/$failed/submit-uat", ['version' => 3, 'summary' => 'Uji gagal'], $this->key())->assertConflict();

        $this->as($client);
        $this->getJson("/api/v1/projects/$project->id/handover-readiness")->assertForbidden();
        $this->as($otherLeader);
        $this->getJson("/api/v1/projects/$other->id/handover-readiness")->assertOk()->assertJsonPath('data.uat_status', null);
    }

    private function verifiedTest(EngineeringProject $project, User $leader, User $member): array
    {
        $this->as($member);
        $id = $this->postJson('/api/v1/testing-records', $this->input($project), $this->key())->assertCreated()->json('data.id');
        $proof = $this->proof('testing_record', $id, 1);
        $this->as($leader);
        $this->postJson("/api/v1/testing-records/$id/verify", [
            'version' => 2, 'decision' => 'verify', 'document_id' => $proof,
        ], $this->key())->assertOk()->assertJsonPath('data.status', 'verified');

        return [$id, $proof];
    }

    private function fixture(): array
    {
        $leader = $this->actor('project_leader');
        $member = $this->actor('project_member');
        $client = $this->actor('client');
        $date = now('Asia/Jakarta')->toDateString();
        $request = EngineeringRequest::create([
            'number' => (string) Str::uuid(), 'requester_id' => $client->id, 'department' => 'Engineering',
            'title' => 'Fixture penerimaan proyek', 'request_date' => $date, 'background' => 'Fixture',
            'current_condition' => 'Fixture', 'expected_condition' => 'Fixture', 'scope' => 'Fixture', 'location' => 'Plant',
            'priority' => 'normal', 'required_date' => $date, 'status' => 'approved',
        ]);
        $project = EngineeringProject::create([
            'code' => (string) Str::uuid(), 'request_id' => $request->id, 'client_id' => $client->id, 'leader_id' => $leader->id,
            'name' => 'Fixture penerimaan proyek', 'department' => 'Engineering', 'location' => 'Plant',
            'classification' => 'capex', 'target_date' => $date, 'status' => 'planning',
            'scope' => 'Lingkup uji fixture', 'acceptance_criteria' => 'Fungsi dan alarm harus berjalan',
        ]);
        DB::table('engineering_project_members')->insert(['project_id' => $project->id, 'user_id' => $member->id]);

        return [$project, $leader, $member, $client];
    }

    private function input(EngineeringProject $project): array
    {
        return ['project_id' => $project->id, 'title' => 'Uji fungsi fixture', 'tested_on' => now('Asia/Jakarta')->toDateString(),
            'result' => 'Log teknis internal fixture', 'outcome' => 'passed'];
    }

    private function proof(string $type, string $id, int $version): string
    {
        return $this->post('/api/v1/files', [
            'subject_type' => $type, 'subject_id' => $id, 'version' => $version,
            'file' => UploadedFile::fake()->createWithContent('uji-fixture.pdf', '%PDF-1.4 fixture'),
        ], $this->key() + ['Accept' => 'application/json'])->assertCreated()->json('data.id');
    }

    private function actor(string $role): User
    {
        return User::factory()->create(['active' => true])->assignRole($role);
    }

    private function as(User $user): void
    {
        Sanctum::actingAs($user, ['engineering:api']);
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }
}
