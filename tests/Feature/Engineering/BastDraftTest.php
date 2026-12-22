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

final class BastDraftTest extends TestCase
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

    public function test_leader_requests_only_after_uat_critical_findings_and_assets_are_ready(): void
    {
        [$project, $leader, $client] = $this->fixture();
        $this->as($leader);
        $path = "/api/v1/projects/$project->id/handover";
        $this->postJson($path, ['version' => 0], $this->key())->assertConflict();
        $record = $this->uat($project, $leader, $client, 1, 'failed');
        $this->postJson($path, ['version' => 0], $this->key())->assertConflict();
        $this->uat($project, $leader, $client, 2);
        $this->postJson($path, ['version' => 0], $this->key())->assertConflict();
        $this->notApplicable($project, $leader);
        $critical = DB::table('engineering_punch_items')->insertGetId([
            'project_id' => $project->id, 'testing_record_id' => $record, 'recorded_by' => $client->id,
            'severity' => 'critical', 'description' => 'Fixture temuan', 'status' => 'open', 'version' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->postJson($path, ['version' => 0], $this->key())->assertConflict();
        DB::table('engineering_punch_items')->where('id', $critical)->update(['status' => 'resolved']);

        $this->as($client);
        $this->postJson($path, ['version' => 0], $this->key())->assertForbidden();
        $this->as($this->actor('project_leader'));
        $this->postJson($path, ['version' => 0], $this->key())->assertNotFound();
        $this->as($leader);
        $key = $this->key();
        $created = $this->postJson($path, ['version' => 0], $key)->assertCreated()->assertJsonPath('data.status', 'requested')->json();
        $this->postJson($path, ['version' => 0], $key)->assertCreated()->assertExactJson($created);
        $this->postJson($path, ['version' => 0], $this->key())->assertConflict();
        $this->postJson($path, ['version' => 1, 'reason' => 'Pengulangan tanpa perubahan'], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->getJson('/api/v1/bast/'.$created['data']['id'])->assertOk()
            ->assertJsonPath('data.handover.basis.uat.number', 2)->assertJsonPath('data.handover.basis.asset_status', 'not_applicable')
            ->assertJsonPath('data.handover.basis.scope', $project->scope)->assertJsonMissingPath('data.handover.basis.budget');
        $this->assertDatabaseCount('engineering_bast_handovers', 1);
        $this->assertDatabaseHas('engineering_projects', ['id' => $project->id, 'status' => 'planning']);
    }

    public function test_draft_return_revision_and_attachments_keep_an_independent_history(): void
    {
        [$project, $leader, $client] = $this->fixture();
        $ea = $this->actor('engineering_administration');
        $manager = $this->actor('engineering_manager');
        $id = $this->readyRequest($project, $leader, $client);
        $path = '/api/v1/bast/'.$id;
        $input = $this->draft($project);
        $this->postJson('/api/v1/bast', $input, $this->key())->assertForbidden();

        $this->as($ea);
        $this->postJson('/api/v1/bast', [...$input, 'number' => null], $this->key())->assertUnprocessable();
        $this->postJson('/api/v1/bast', [...$input, 'document_on' => '2000-01-01'], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('document_on');
        $key = $this->key();
        $draft = $this->postJson('/api/v1/bast', $input, $key)->assertCreated()->assertJsonPath('data.version', 2)->json();
        $this->postJson('/api/v1/bast', $input, $key)->assertCreated()->assertExactJson($draft);
        $first = $this->getJson($path)->assertOk()->assertJsonPath('data.can_upload', true)->json('data.draft.id');
        $file = $this->upload($first, 2)->assertCreated()->assertJsonPath('data.version', 3)->json('data.id');
        $this->as($client);
        $this->getJson('/api/v1/bast')->assertForbidden();
        $this->getJson('/api/v1/files/'.$file)->assertNotFound();
        $this->as($this->actor('project_leader'));
        $this->getJson($path)->assertNotFound();
        $this->getJson('/api/v1/files/'.$file)->assertNotFound();
        $this->as($manager);
        $this->getJson($path)->assertOk()->assertJsonPath('data.can_review', false);
        $this->postJson($path.'/verify', ['version' => 3, 'decision' => 'verify'], $this->key())->assertForbidden();

        $this->as($leader);
        $this->postJson($path.'/verify', ['version' => 2, 'decision' => 'verify'], $this->key())->assertConflict();
        $this->postJson($path.'/verify', ['version' => 3, 'decision' => 'return'], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->postJson($path.'/verify', [
            'version' => 3, 'decision' => 'return', 'reason' => 'Lengkapi uraian pekerjaan',
        ], $this->key())->assertOk()->assertJsonPath('data.status', 'revision_required');

        $this->as($ea);
        $this->upload($first, 4)->assertConflict();
        $this->patchJson($path, [
            'version' => 4, 'number' => 'BAST 002', 'reason' => 'Ganti nomor',
        ], $this->key())->assertUnprocessable()->assertJsonValidationErrors('number');
        $this->patchJson($path, [
            'version' => 4, 'work_summary' => 'Uraian revisi', 'reason' => 'Lengkapi pekerjaan',
        ], $this->key())->assertOk()->assertJsonPath('data.version', 5);
        $second = $this->getJson($path)->assertOk()->assertJsonPath('data.draft.work_summary', 'Uraian revisi')
            ->assertJsonPath('data.draft.client_representative', $input['client_representative'])->json('data.draft.id');
        $this->getJson("/api/v1/files?subject_type=bast_version&subject_id=$second")->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson("/api/v1/files?subject_type=bast_version&subject_id=$first")->assertOk()->assertJsonPath('meta.total', 1);
        $this->as($leader);
        $this->getJson('/api/v1/files/'.$file)->assertOk();
        $this->postJson($path.'/verify', ['version' => 5, 'decision' => 'verify'], $this->key())
            ->assertOk()->assertJsonPath('data.status', 'leader_verified');
        $this->getJson($path.'/versions')->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.review.decision', 'verify')
            ->assertJsonPath('data.1.review.reason', 'Lengkapi uraian pekerjaan')
            ->assertJsonPath('data.1.work_summary', $input['work_summary']);
        $this->as($ea);
        $this->upload($second, 6)->assertConflict();
        $this->assertDatabaseCount('engineering_bast_versions', 2);
        $notice = $this->getJson('/api/v1/notifications/workflows')->assertOk()
            ->assertJsonFragment(['event' => 'verify_bast_draft'])->json('data.0.id');
        $this->as($manager);
        $this->getJson('/api/v1/notifications/workflows')->assertOk()->assertJsonFragment(['event' => 'bast_ready_for_release']);
        $this->postJson("/api/v1/notifications/workflows/$notice/read", [], $this->key())->assertNotFound();
        $this->as($leader);
        $this->getJson('/api/v1/notifications/workflows')->assertOk()->assertJsonFragment(['event' => 'prepare_bast_draft']);

        $this->assertDatabaseHas('engineering_projects', ['id' => $project->id, 'status' => 'planning']);
    }

    public function test_new_uat_requires_a_fresh_handover_and_old_versions_remain_readable(): void
    {
        [$project, $leader, $client] = $this->fixture();
        [$other, $otherLeader, $otherClient] = $this->fixture();
        $ea = $this->actor('engineering_administration');
        $id = $this->readyRequest($project, $leader, $client);
        $otherId = $this->readyRequest($other, $otherLeader, $otherClient);
        $path = '/api/v1/bast/'.$id;
        $this->as($ea);
        $this->postJson('/api/v1/bast', $this->draft($project), $this->key())->assertCreated();
        $this->postJson('/api/v1/bast', [...$this->draft($other), 'number' => 'bast   fixture 001'], $this->key())->assertConflict();
        $this->getJson('/api/v1/bast/'.$otherId)->assertOk()->assertJsonPath('data.status', 'requested');

        $this->uat($project, $leader, $client, 2);
        $this->as($leader);
        $this->postJson($path.'/verify', ['version' => 2, 'decision' => 'verify'], $this->key())->assertConflict();
        $this->getJson($path)->assertOk()->assertJsonPath('data.handover.basis.uat.number', 1)->assertJsonPath('data.draft.review', null);
        $request = "/api/v1/projects/$project->id/handover";
        $this->postJson($request, ['version' => 2], $this->key())->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->postJson($request, ['version' => 2, 'reason' => 'UAT baru'], $this->key())
            ->assertCreated()->assertJsonPath('data.id', $id)->assertJsonPath('data.version', 3);
        $this->getJson($path)->assertOk()->assertJsonPath('data.handover.basis.uat.number', 2)->assertJsonPath('data.draft', null);
        $this->getJson($path.'/handovers?per_page=1&page=2')->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.basis.uat.number', 1);
        $this->getJson($path.'/versions')->assertOk()->assertJsonPath('data.0.handover_number', 1);

        // The same account holds both roles only in this fixture to exercise maker-checker separation.
        $leader->assignRole('engineering_administration');
        $this->as($leader);
        $input = [...$this->draft($project), 'version' => 3];
        unset($input['number']);
        $this->postJson('/api/v1/bast', $input, $this->key())->assertCreated()->assertJsonPath('data.version', 4);
        $this->postJson($path.'/verify', ['version' => 4, 'decision' => 'verify'], $this->key())->assertForbidden();
        $this->assertDatabaseHas('engineering_audit', ['entity_id' => $project->id, 'action' => 'request_bast_handover']);
    }

    private function readyRequest(EngineeringProject $project, User $leader, User $client): string
    {
        $this->uat($project, $leader, $client, 1);
        $this->notApplicable($project, $leader);
        $this->as($leader);

        return $this->postJson("/api/v1/projects/$project->id/handover", ['version' => 0], $this->key())
            ->assertCreated()->json('data.id');
    }

    private function notApplicable(EngineeringProject $project, User $leader): void
    {
        $this->as($leader);
        $this->postJson("/api/v1/projects/$project->id/asset-impact", [
            'version' => 0, 'status' => 'not_applicable', 'reason' => 'Pekerjaan fixture tanpa perubahan aset',
        ], $this->key())->assertOk();
    }

    private function uat(EngineeringProject $project, User $leader, User $client, int $number, string $status = 'passed'): int
    {
        return DB::table('engineering_testing_records')->insertGetId([
            'project_id' => $project->id, 'recorded_by' => $leader->id, 'reviewed_by' => $leader->id,
            'title' => 'Prasyarat UAT fixture', 'tested_on' => now('Asia/Jakarta')->toDateString(),
            'criteria' => $project->acceptance_criteria, 'result' => 'Rincian internal fixture',
            'outcome' => 'passed', 'status' => 'verified', 'version' => 4,
            'uat_number' => $number, 'uat_status' => $status, 'uat_summary' => 'Ringkasan UAT fixture',
            'uat_client_id' => $client->id, 'uat_submitted_by' => $leader->id,
            'uat_submitted_at' => now(), 'uat_decided_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function draft(EngineeringProject $project): array
    {
        return [
            'project_id' => $project->id, 'version' => 1, 'number' => 'BAST FIXTURE 001',
            'document_on' => now('Asia/Jakarta')->toDateString(), 'work_summary' => 'Lingkup pekerjaan fixture',
            'engineering_representative' => 'Perwakilan teknik fixture', 'engineering_title' => 'Leader teknik',
            'client_representative' => 'Perwakilan pengguna fixture', 'client_title' => 'Pemilik proses',
        ];
    }

    private function fixture(): array
    {
        $leader = $this->actor('project_leader');
        $client = $this->actor('client');
        $date = now('Asia/Jakarta')->toDateString();
        $request = EngineeringRequest::create([
            'number' => (string) Str::uuid(), 'requester_id' => $client->id, 'department' => 'Engineering',
            'title' => 'Fixture serah terima', 'request_date' => $date, 'background' => 'Fixture',
            'current_condition' => 'Fixture', 'expected_condition' => 'Fixture', 'scope' => 'Fixture', 'location' => 'Plant',
            'priority' => 'normal', 'required_date' => $date, 'status' => 'approved',
        ]);
        $project = EngineeringProject::create([
            'code' => (string) Str::uuid(), 'request_id' => $request->id, 'client_id' => $client->id, 'leader_id' => $leader->id,
            'name' => 'Fixture proyek serah terima', 'department' => 'Engineering', 'location' => 'Plant',
            'classification' => 'capex', 'target_date' => $date, 'status' => 'planning',
            'scope' => 'Ruang lingkup terkonfirmasi fixture', 'acceptance_criteria' => 'Lulus uji fungsi fixture',
        ]);

        return [$project, $leader, $client];
    }

    private function upload(string $id, int $version)
    {
        return $this->post('/api/v1/files', [
            'subject_type' => 'bast_version', 'subject_id' => $id, 'version' => $version,
            'file' => UploadedFile::fake()->createWithContent('fixture-bast.pdf', '%PDF-1.4 fixture'),
        ], $this->key() + ['Accept' => 'application/json']);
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
