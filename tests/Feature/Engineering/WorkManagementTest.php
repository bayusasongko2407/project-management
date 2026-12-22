<?php

namespace Tests\Feature\Engineering;

use App\Engineering\ManualProcurement;
use App\Models\User;
use Database\Seeders\EngineeringOrganizationSeeder;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Support\ProjectInitiativeFixtures;
use Tests\Support\WorkManagementDatabase;
use Tests\TestCase;

final class WorkManagementTest extends TestCase
{
    use ProjectInitiativeFixtures;
    use WorkManagementDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed([EngineeringRolesSeeder::class, EngineeringOrganizationSeeder::class]);
    }

    private function actor(string $role): User
    {
        $u = User::factory()->create(['active' => true, 'engineering_department_id' => DB::table('engineering_departments')->where('code', 'ENG')->value('id')]);
        $u->assignRole($role);

        return $u;
    }

    private function asUser(User $u): void
    {
        auth()->forgetGuards();
        Sanctum::actingAs($u, ['engineering:api']);
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }

    private function draft(): array
    {
        return ['title' => 'Permintaan fixture', 'background' => 'Kebutuhan', 'current_condition' => 'Kondisi', 'expected_condition' => 'Hasil', 'location' => 'Plant', 'priority' => 'normal', 'required_date' => '2027-03-01'];
    }

    private function numbering(): void
    {
        $this->asUser($this->actor('administrator'));
        foreach (['ope', 'project', 'ope_bast', 'project_bast'] as $kind) {
            $this->postJson('/api/v1/core/numbering', ['kind' => $kind, 'format' => strtoupper($kind).'/{year}/{sequence}', 'scope' => 'year', 'digits' => 4, 'start' => 1, 'effective_at' => '2026-01-01 00:00:00', 'reason' => 'Fixture format, not company policy'], $this->key())->assertCreated();
        }
        $this->postJson('/api/v1/core/numbering', ['kind' => 'budget', 'format' => '{category} {year}-{sequence}', 'scope' => 'category_plant_year', 'digits' => 4, 'start' => 1, 'effective_at' => '2026-01-01 00:00:00', 'reason' => 'Fixture Budget Code'], $this->key())->assertCreated();
    }

    public function test_department_functional_roles_access_work_without_membership(): void
    {
        Storage::fake('local');
        Process::fake();
        $this->numbering();
        $this->putJson('/api/v1/core/settings/attachment_policy', [
            'version' => 0, 'reason' => 'Fixture attachment policy',
            'value' => ['max_files' => 5, 'aggregate_mb' => 5, 'retention_days' => 365, 'types' => [['mime' => 'application/pdf', 'max_mb' => 1]]],
        ], $this->key())->assertOk();
        $client = $this->actor('client');
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $ea = $this->actor('engineering_administration');
        $analyst = $this->actor('engineering_analyst');
        $assetOfficer = $this->actor('engineering_fixed_asset');
        $this->asUser($client);
        $ope = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/core/ope/$ope/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("/api/v1/core/ope/$ope/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();
        $project = $this->postJson('/api/v1/core/project', [
            'name' => 'Functional role fixture', 'leader_id' => $leader->id, 'budget_year' => 2027,
            'area_department_id' => $leader->engineering_department_id, 'location' => 'Plant', 'classification' => 'capex', 'target_date' => '2027-03-01',
        ], $this->key())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/core/project/$project/actions/approve", ['version' => 1], $this->key())->assertOk();
        foreach ([$ea, $analyst] as $actor) {
            $this->asUser($actor);
            $this->getJson('/api/v1/core/project')->assertOk()->assertJsonPath('meta.total', 1);
            $this->getJson('/api/v1/core/ope')->assertOk()->assertJsonPath('meta.total', 1);
            $this->getJson("/api/v1/core/project/$project")->assertOk()->assertJsonPath('data.can_operate', true)->assertJsonCount(0, 'data.members');
            $this->getJson("/api/v1/core/ope/$ope")->assertOk()->assertJsonPath('data.can_operate', true)->assertJsonCount(0, 'data.members');
            $this->getJson("/api/v1/core/materials/$project?year=2027")->assertOk();
            $this->getJson("/api/v1/core/materials/$project/budgets")->assertOk();
            $this->getJson("/api/v1/core/procurement/$project")->assertOk();
            $version = DB::table('engineering_opes')->where('id', $ope)->value('version');
            $this->post("/api/v1/core/ope/$ope/files", [
                'purpose' => 'ope_bast', 'version' => $version, 'reason' => 'Functional OPE evidence',
                'file' => UploadedFile::fake()->createWithContent('bast.pdf', "%PDF-1.4\n%%EOF\n"),
            ], $this->key() + ['Accept' => 'application/json'])->assertCreated();
            $this->postJson("/api/v1/core/project/$project/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertForbidden();
        }
        $this->asUser($analyst->assignRole('project_leader')->assignRole('project_member'));
        $this->getJson("/api/v1/core/project/$project")->assertOk()->assertJsonPath('data.can_operate', true)->assertJsonPath('data.can_operate_team', false);
        $this->postJson("/api/v1/core/materials/$project/budgets", ['year' => 2027, 'category' => 'ME', 'amount' => '50', 'reason' => 'No team assignment'], $this->key())->assertForbidden();
        $this->postJson("/api/v1/core/procurement/$project/orders/999/receipts", [], $this->key())->assertForbidden();
        $this->asUser($assetOfficer);
        $this->getJson("/api/v1/core/project/$project")->assertOk()->assertJsonPath('data.can_operate', false);
        $this->asUser($leader);
        $this->postJson("/api/v1/projects/$project/asset-impact", ['version' => 0, 'status' => 'applicable'], $this->key())->assertOk();
        $this->asUser($assetOfficer);
        $this->getJson("/api/v1/core/project/$project")->assertOk()->assertJsonPath('data.can_operate', true);
        $asset = $this->postJson('/api/v1/assets', ['project_id' => $project, 'code' => 'D22-ASSET', 'name' => 'Asset fixture', 'category' => 'Equipment', 'department' => 'Engineering', 'location' => 'Plant'], $this->key())->assertCreated()->json('data.id');
        $this->getJson("/api/v1/assets/$asset")->assertOk()->assertJsonPath('data.name', 'Asset fixture');
        foreach (['project_leader', 'project_member'] as $role) {
            $this->asUser($this->actor($role));
            $this->getJson("/api/v1/core/project/$project")->assertOk()->assertJsonPath('data.can_operate', false);
            $this->getJson("/api/v1/core/ope/$ope")->assertOk()->assertJsonPath('data.can_operate', false);
            $this->getJson("/api/v1/core/ope/$ope/files")->assertOk()->assertJsonPath('data.0.can_download', false);
            $this->postJson("/api/v1/core/project/$project/actions/approve", ['version' => 2], $this->key())->assertNotFound();
        }
        $this->asUser($client);
        $this->getJson("/api/v1/core/project/$project")->assertForbidden();
        $this->asUser($this->actor('client'));
        $this->getJson("/api/v1/core/ope/$ope")->assertNotFound();
        $this->assertDatabaseCount('engineering_work_members', 0);
    }

    public function test_client_can_cancel_own_draft_but_not_another_clients_ope(): void
    {
        $client = $this->actor('client');
        $this->asUser($client);
        $id = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $this->asUser($this->actor('client'));
        $this->postJson("/api/v1/core/ope/$id/actions/cancel-own", ['version' => 1, 'reason' => 'Tidak diperlukan'], $this->key())->assertNotFound();
        $this->asUser($client);
        $this->postJson("/api/v1/core/ope/$id/actions/cancel-own", ['version' => 1, 'reason' => 'Tidak diperlukan'], $this->key())
            ->assertOk()->assertJsonPath('data.approval_status', 'cancelled');
        $this->getJson("/api/v1/core/ope/$id")->assertOk()
            ->assertJsonPath('data.history.0.event', 'cancel-own')->assertJsonPath('data.history.0.reason', 'Tidak diperlukan');
        $this->postJson("/api/v1/core/ope/$id/actions/submit", ['version' => 2], $this->key())->assertStatus(409);
    }

    public function test_ope_cancellation_requires_assigned_leader_request_and_manager_decision(): void
    {
        $this->numbering();
        $client = $this->actor('client');
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $this->asUser($client);
        $id = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/core/ope/$id/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->postJson("/api/v1/core/ope/$id/actions/cancel-own", ['version' => 2, 'reason' => 'Batal'], $this->key())->assertStatus(409);
        $this->asUser($manager);
        $this->postJson("/api/v1/core/ope/$id/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();
        $this->postJson("/api/v1/core/ope/$id/actions/work-status", ['version' => 3, 'work_status' => 'cancelled', 'reason' => 'Batal', 'impact_review' => 'Diperiksa'], $this->key())->assertStatus(409);
        $this->postJson("/api/v1/core/ope/$id/actions/approve-cancellation", ['version' => 3, 'reason' => 'Disetujui'], $this->key())->assertStatus(409);
        $this->asUser($leader);
        $this->postJson("/api/v1/core/ope/$id/actions/request-cancellation", ['version' => 3, 'reason' => 'Pekerjaan tidak dapat dipenuhi'], $this->key())->assertOk();
        $this->postJson("/api/v1/core/ope/$id/actions/request-cancellation", ['version' => 4, 'reason' => 'Ulang'], $this->key())->assertStatus(409);
        $this->asUser($client);
        $this->getJson("/api/v1/core/ope/$id")->assertOk()->assertJsonPath('data.cancellation_request', null)
            ->assertJsonMissing(['reason' => 'Pekerjaan tidak dapat dipenuhi']);
        $this->asUser($manager);
        $this->getJson("/api/v1/core/ope/$id")->assertOk()->assertJsonPath('data.cancellation_request.reason', 'Pekerjaan tidak dapat dipenuhi');
        $this->postJson("/api/v1/core/ope/$id/actions/approve-cancellation", ['version' => 4, 'reason' => 'Pembatalan disetujui'], $this->key())->assertOk();
        $this->asUser($client);
        $this->getJson("/api/v1/core/ope/$id")->assertOk()->assertJsonPath('data.work_status', 'cancelled')
            ->assertJsonPath('data.history.0.event', 'approve-cancellation')->assertJsonPath('data.history.0.reason', 'Pembatalan disetujui');
        $this->getJson('/api/v1/core/notices')->assertOk()->assertJsonFragment(['event' => 'approve-cancellation']);
    }

    public function test_ope_revision_requires_manager_then_client_and_applies_only_after_both(): void
    {
        $this->numbering();
        $client = $this->actor('client');
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $this->asUser($client);
        $id = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/core/ope/$id/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("/api/v1/core/ope/$id/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();
        $this->getJson('/api/v1/core/approvals')->assertOk()->assertJsonPath('meta.total', 0);
        $this->asUser($leader);
        $this->postJson("/api/v1/core/ope/$id/actions/set-target", ['version' => 3, 'target_date' => '2027-03-15', 'reason' => 'Rencana awal'], $this->key())->assertOk();
        $this->postJson("/api/v1/core/ope/$id/actions/revision-propose", ['version' => 4, 'target_date' => '2027-04-01', 'scope' => 'Lingkup baru', 'reason' => 'Perubahan kebutuhan'], $this->key())->assertOk();
        $this->asUser($client);
        $this->getJson("/api/v1/core/ope/$id")->assertOk()->assertJsonPath('data.target_date', '2027-03-15')->assertJsonPath('data.ope_revision', null);
        $this->getJson('/api/v1/core/approvals?section=waiting')->assertOk()->assertJsonPath('meta.total', 0);
        $this->postJson("/api/v1/core/ope/$id/actions/revision-client-approve", ['version' => 5, 'reason' => 'Setuju'], $this->key())->assertForbidden();
        $this->asUser($manager);
        $this->postJson("/api/v1/core/ope/$id/actions/revision-manager-approve", ['version' => 5, 'reason' => 'Disetujui Manager'], $this->key())->assertOk();
        $this->assertDatabaseHas('engineering_opes', ['id' => $id, 'target_date' => '2027-03-15', 'scope' => null]);
        $this->asUser($client);
        $this->getJson("/api/v1/core/ope/$id")->assertOk()->assertJsonPath('data.ope_revision.stage', 'client');
        $this->getJson('/api/v1/core/approvals')->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.type', 'ope_revision')->assertJsonPath('data.0.work_id', (int) $id);
        $this->asUser($this->actor('client'));
        $this->getJson('/api/v1/core/approvals')->assertOk()->assertJsonPath('meta.total', 0);
        $this->asUser($client);
        $this->postJson("/api/v1/core/ope/$id/actions/revision-client-approve", ['version' => 6, 'reason' => 'Disetujui Client'], $this->key())->assertOk();
        $this->assertDatabaseHas('engineering_opes', ['id' => $id, 'target_date' => '2027-04-01', 'scope' => 'Lingkup baru']);
        $this->getJson("/api/v1/core/ope/$id")->assertOk()->assertJsonPath('data.ope_revision', null)->assertJsonPath('data.history.0.event', 'revision-client-approve');
        $this->getJson('/api/v1/core/approvals')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_configured_ope_type_requires_matching_submission_category(): void
    {
        Storage::fake('local');
        Process::fake();
        $admin = $this->actor('administrator');
        $client = $this->actor('client');
        $this->asUser($admin);
        $this->putJson('/api/v1/core/settings/attachment_policy', ['version' => 0, 'reason' => 'Fixture', 'value' => ['max_files' => 5, 'aggregate_mb' => 5, 'retention_days' => 365, 'types' => [['mime' => 'application/pdf', 'max_mb' => 1]]]], $this->key())->assertOk();
        $this->putJson('/api/v1/core/settings/ope_types', ['version' => 0, 'reason' => 'Fixture', 'value' => [['key' => 'teknis', 'name' => 'Teknis', 'active' => true, 'required_categories' => ['Gambar teknis']]]], $this->key())->assertOk();
        $this->asUser($client);
        $this->putJson('/api/v1/core/settings/ope_types', ['version' => 1, 'reason' => 'Unauthorized', 'value' => []], $this->key())->assertForbidden();
        $id = $this->postJson('/api/v1/core/ope', $this->draft() + ['ope_type_key' => 'teknis'], $this->key())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/core/ope/$id/actions/submit", ['version' => 1], $this->key())->assertUnprocessable();
        $this->post("/api/v1/core/ope/$id/files", ['purpose' => 'submission', 'version' => 1, 'reason' => 'Gambar', 'ope_category' => 'Gambar teknis', 'file' => UploadedFile::fake()->createWithContent('drawing.pdf', "%PDF-1.4\n%%EOF\n")], $this->key() + ['Accept' => 'application/json'])->assertCreated();
        $this->postJson("/api/v1/core/ope/$id/actions/submit", ['version' => 2], $this->key())->assertOk()->assertJsonPath('data.approval_status', 'submitted');
        $this->assertDatabaseHas('engineering_opes', ['id' => $id, 'ope_type_name' => 'Teknis']);
        $this->getJson("/api/v1/core/ope/$id/files")->assertOk()->assertJsonPath('data.0.ope_category', 'Gambar teknis');
    }

    public function test_revision_self_approval_and_stale_decision_are_rejected_and_rejection_preserves_old_values(): void
    {
        $this->numbering();
        $client = $this->actor('client');
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $leader->assignRole('engineering_manager');
        $this->asUser($client);
        $id = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/core/ope/$id/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("/api/v1/core/ope/$id/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();
        $this->asUser($leader);
        $this->postJson("/api/v1/core/ope/$id/actions/revision-propose", ['version' => 3, 'title' => 'Usulan baru', 'reason' => 'Perubahan'], $this->key())->assertOk();
        $this->postJson("/api/v1/core/ope/$id/actions/revision-manager-approve", ['version' => 4, 'reason' => 'Sendiri'], $this->key())->assertForbidden();
        $this->asUser($manager);
        $this->postJson("/api/v1/core/ope/$id/actions/revision-manager-approve", ['version' => 3, 'reason' => 'Versi lama'], $this->key())->assertStatus(409);
        $this->postJson("/api/v1/core/ope/$id/actions/revision-reject", ['version' => 4, 'reason' => 'Tidak disetujui'], $this->key())->assertOk();
        $this->assertDatabaseHas('engineering_opes', ['id' => $id, 'title' => 'Permintaan fixture']);
        $this->asUser($client);
        $this->getJson("/api/v1/core/ope/$id")->assertOk()->assertJsonPath('data.history.0.reason', 'Tidak disetujui');
    }

    public function test_client_receives_only_published_progress_and_leader_can_record_carry_over(): void
    {
        $this->numbering();
        $client = $this->actor('client');
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $this->asUser($client);
        $id = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/core/ope/$id/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("/api/v1/core/ope/$id/actions/review", ['version' => 2, 'reason' => 'Rahasia internal'], $this->key())->assertOk();
        $this->postJson("/api/v1/core/ope/$id/actions/approve", ['version' => 3, 'leader_id' => $leader->id], $this->key())->assertOk();
        $this->asUser($leader);
        $this->postJson("/api/v1/core/ope/$id/actions/progress-update", ['version' => 4, 'reason' => 'Pemeriksaan lapangan selesai'], $this->key())->assertOk();
        $this->postJson("/api/v1/core/ope/$id/actions/carry-over", ['version' => 5, 'reason' => 'Evaluasi internal akhir tahun'], $this->key())->assertOk();
        $this->asUser($client);
        $this->getJson("/api/v1/core/ope/$id/client-progress")->assertOk()->assertJsonPath('data.update.reason', 'Pemeriksaan lapangan selesai')->assertJsonMissing(['reason' => 'Rahasia internal']);
        $this->getJson("/api/v1/core/ope/$id")->assertOk()->assertJsonPath('data.history.0.event', 'carry-over')->assertJsonPath('data.history.0.reason', null);
    }

    public function test_client_request_return_notifies_manager_without_changing_approval_status(): void
    {
        $client = $this->actor('client');
        $manager = $this->actor('engineering_manager');
        $this->asUser($client);
        $id = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/core/ope/$id/actions/submit", ['version' => 1], $this->key())->assertOk();
        $path = "/api/v1/core/ope/$id";
        $payload = ['version' => 2, 'reason' => 'Perlu memperbaiki kebutuhan'];
        $key = $this->key();
        $created = $this->postJson("$path/actions/request-return", $payload, $key)
            ->assertOk()->assertJsonPath('data.approval_status', 'submitted')->json();
        $this->postJson("$path/actions/request-return", $payload, $key)->assertExactJson($created);
        $this->postJson("$path/actions/request-return", ['version' => 3, 'reason' => 'Coba kirim ulang'], $this->key())->assertConflict();
        $this->getJson($path)->assertOk()->assertJsonPath('data.return_request.reason', $payload['reason']);
        $this->asUser($manager);
        $this->getJson('/api/v1/core/notices')->assertOk()->assertJsonFragment(['event' => 'request-return']);
        $this->getJson($path)->assertOk()->assertJsonPath('data.return_request.reason', $payload['reason']);
        $this->postJson("$path/actions/review", ['version' => 3, 'reason' => 'Catatan review internal'], $this->key())->assertOk();
        $this->getJson($path)->assertOk()->assertJsonPath('data.return_request.reason', $payload['reason']);
        $this->postJson("$path/actions/return", ['version' => 4, 'reason' => 'Silakan perbaiki kebutuhan'], $this->key())->assertOk();
        $this->asUser($client);
        $this->getJson($path)->assertOk()->assertJsonPath('data.return_request', null)->assertJsonPath('data.history.0.reason', 'Silakan perbaiki kebutuhan');
        $this->postJson("$path/actions/submit", ['version' => 5], $this->key())->assertOk()->assertJsonPath('data.approval_status', 'resubmitted');
        $this->postJson("$path/actions/request-return", ['version' => 6, 'reason' => 'Siklus berikutnya'], $this->key())->assertOk();
        $this->assertSame(2, DB::table('engineering_work_events')->where('kind', 'ope')->where('subject_id', $id)->where('event', 'request-return')->count());
    }

    public function test_manager_pic_can_manage_ope_but_needs_an_independent_manager_to_decide(): void
    {
        $this->numbering();
        $client = $this->actor('client');
        $pic = $this->actor('engineering_manager');
        $reviewer = $this->actor('engineering_manager');
        $this->asUser($client);
        $id = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $path = "/api/v1/core/ope/$id";
        $this->postJson("$path/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($pic);
        $number = $this->postJson("$path/actions/approve", ['version' => 2, 'leader_id' => $pic->id], $this->key())->assertOk()->json('data.number');
        $previousTarget = now('Asia/Jakarta')->subDay()->toDateString();
        $today = now('Asia/Jakarta')->toDateString();
        $this->postJson("$path/actions/revision-propose", ['version' => 3, 'target_date' => $previousTarget, 'reason' => 'Target pertama'], $this->key())->assertConflict();
        $this->postJson("$path/actions/set-target", ['version' => 3, 'target_date' => $previousTarget, 'reason' => 'Target awal'], $this->key())->assertOk();
        $this->getJson($path)->assertOk()->assertJsonPath('data.target_overdue', true);
        $this->getJson('/api/v1/core/ope')->assertOk()->assertJsonPath('data.0.target_overdue', true);
        $this->asUser($reviewer);
        $this->postJson("$path/actions/progress-update", ['version' => 4, 'reason' => 'Bukan PIC'], $this->key())->assertForbidden();
        $this->asUser($pic);
        $this->postJson("$path/actions/progress-update", ['version' => 4, 'reason' => 'Pembaruan untuk Client'], $this->key())->assertOk();
        $this->postJson("$path/actions/carry-over", ['version' => 5, 'reason' => 'Evaluasi PIC'], $this->key())->assertOk();
        $this->postJson("$path/actions/revision-propose", ['version' => 6, 'target_date' => $today, 'reason' => 'Target diperbarui'], $this->key())->assertOk();
        $this->postJson("$path/actions/revision-manager-approve", ['version' => 7, 'reason' => 'Keputusan sendiri'], $this->key())->assertForbidden();
        $this->asUser($reviewer);
        $this->postJson("$path/actions/revision-manager-approve", ['version' => 7, 'reason' => 'Disetujui Manager lain'], $this->key())->assertOk();
        $this->getJson($path)->assertOk()->assertJsonPath('data.target_date', $previousTarget)->assertJsonPath('data.target_overdue', true);
        $this->asUser($client);
        $this->getJson($path)->assertOk()->assertJsonMissingPath('data.target_overdue');
        $this->getJson('/api/v1/core/ope')->assertOk()->assertJsonMissingPath('data.0.target_overdue');
        $this->postJson("$path/actions/revision-client-approve", ['version' => 8, 'reason' => 'Disetujui Client'], $this->key())->assertOk();
        $this->asUser($pic);
        $this->getJson($path)->assertOk()->assertJsonPath('data.target_date', $today)->assertJsonPath('data.target_overdue', false);
        $this->postJson("$path/actions/request-cancellation", ['version' => 9, 'reason' => 'Pembatalan diajukan PIC'], $this->key())->assertOk();
        $this->postJson("$path/actions/approve-cancellation", ['version' => 10, 'reason' => 'Keputusan sendiri'], $this->key())->assertForbidden();
        $this->asUser($reviewer);
        $this->postJson("$path/actions/approve-cancellation", ['version' => 10, 'reason' => 'Diputuskan Manager lain'], $this->key())->assertOk();
        $this->asUser($client);
        $this->getJson($path)->assertOk()->assertJsonPath('data.work_status', 'cancelled')
            ->assertJsonPath('data.number', $number)->assertJsonPath('data.history.0.reason', 'Diputuskan Manager lain');
        $next = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/core/ope/$next/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($pic);
        $nextNumber = $this->postJson("/api/v1/core/ope/$next/actions/approve", ['version' => 2, 'leader_id' => $pic->id], $this->key())->assertOk()->json('data.number');
        $this->assertNotSame($number, $nextNumber);
    }

    public function test_reassignment_notifies_previous_leader_without_reopening_access(): void
    {
        $this->numbering();
        $client = $this->actor('client');
        $manager = $this->actor('engineering_manager');
        $previous = $this->actor('project_leader');
        $replacement = $this->actor('project_leader');
        $this->asUser($client);
        $id = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $path = "/api/v1/core/ope/$id";
        $this->postJson("$path/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $official = $this->postJson("$path/actions/approve", ['version' => 2, 'leader_id' => $previous->id], $this->key())->assertOk()->json('data.number');
        $this->postJson("$path/actions/assign", ['version' => 3, 'leader_id' => $replacement->id, 'reason' => 'Pergantian penugasan'], $this->key())
            ->assertOk()->assertJsonPath('data.number', $official);
        $this->asUser($previous);
        $this->getJson($path)->assertOk()->assertJsonPath('data.can_operate', false);
        $this->getJson("$path/files")->assertOk();
        $idNotice = $this->getJson('/api/v1/core/notices')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.event', 'assign')->assertJsonPath('data.0.can_open', true)->json('data.0.id');
        $this->postJson("/api/v1/core/notices/$idNotice/read", [], $this->key())->assertOk();
        $this->assertNotNull(DB::table('engineering_work_notices')->where('id', $idNotice)->value('read_at'));
        $this->asUser($replacement);
        $this->getJson($path)->assertOk()->assertJsonPath('data.number', $official);
        $this->getJson('/api/v1/core/notices')->assertOk()->assertJsonPath('data.0.event', 'assign')->assertJsonPath('data.0.can_open', true);
        $this->postJson("/api/v1/core/notices/$idNotice/read", [], $this->key())->assertNotFound();
        $this->asUser($client);
        $this->getJson('/api/v1/core/notices')->assertOk()->assertJsonPath('data.0.event', 'assign')->assertJsonPath('data.0.can_open', true);
    }

    public function test_ope_is_owned_independent_idempotent_and_requires_manager_and_leader(): void
    {
        $this->numbering();
        $this->postJson('/api/v1/core/numbering', ['kind' => 'ope_temporary', 'format' => 'DRAFT/{sequence}', 'scope' => 'global', 'digits' => 4, 'start' => 1, 'effective_at' => '2026-01-01 00:00:00', 'reason' => 'Fixture'], $this->key())->assertCreated();
        $this->postJson('/api/v1/core/numbering/preview', ['kind' => 'ope', 'context' => ['year' => '']], $this->key())->assertOk()
            ->assertJsonPath('data.scope', 'ope:'.now('Asia/Jakarta')->year);
        $this->assertDatabaseCount('engineering_number_issues', 0);
        $client = $this->actor('client');
        $other = $this->actor('client');
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $this->asUser($client);
        $key = $this->key();
        $created = $this->postJson('/api/v1/core/ope', $this->draft(), $key)->assertCreated()->json();
        $id = $created['data']['id'];
        $this->assertSame('DRAFT/0001', $created['data']['number']);
        $this->postJson('/api/v1/core/ope', $this->draft(), $key)->assertExactJson($created);
        $this->getJson('/api/v1/projects')->assertForbidden();
        $this->getJson('/api/v1/core/project')->assertForbidden();
        $this->postJson('/api/v1/client-requests', $this->draft(), $this->key())->assertStatus(410);
        $this->postJson("/api/v1/core/ope/$id/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($other);
        $this->getJson("/api/v1/core/ope/$id")->assertNotFound();
        $this->asUser($manager);
        $this->postJson("/api/v1/core/ope/$id/actions/approve", ['version' => 2], $this->key())->assertUnprocessable();
        $this->postJson("/api/v1/core/ope/$id/actions/return", ['version' => 2, 'reason' => 'Fixture revision'], $this->key())->assertOk();
        $this->asUser($client);
        $this->postJson("/api/v1/core/ope/$id/actions/submit", ['version' => 3], $this->key())->assertOk()
            ->assertJsonPath('data.approval_status', 'resubmitted')->assertJsonPath('data.number', 'DRAFT/0001');
        $this->asUser($manager);
        $this->postJson("/api/v1/core/ope/$id/actions/approve", ['version' => 4, 'leader_id' => $leader->id], $this->key())->assertOk()->assertJsonPath('data.approval_status', 'approved');
        $this->assertDatabaseCount('engineering_projects', 0);
        $this->assertDatabaseCount('engineering_number_issues', 2);
        $this->asUser($client);
        $this->getJson("/api/v1/core/ope/$id")->assertOk()->assertJsonPath('data.organization.plant_code', 'SJA-I')->assertJsonPath('data.temporary_number', 'DRAFT/0001');
    }

    public function test_client_history_hides_internal_review_notes_and_only_exposes_official_return_reason(): void
    {
        $client = $this->actor('client');
        $manager = $this->actor('engineering_manager');
        $this->asUser($client);
        $id = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/core/ope/$id/actions/submit", ['version' => 1], $this->key())->assertOk();

        $this->asUser($manager);
        $this->postJson("/api/v1/core/ope/$id/actions/review", ['version' => 2, 'reason' => 'Catatan pemeriksaan internal'], $this->key())->assertOk();

        $this->asUser($client);
        $duringReview = $this->getJson("/api/v1/core/ope/$id")->assertOk();
        $duringReview->assertJsonPath('data.decision_reason', null)
            ->assertJsonPath('data.history.0.event', 'review')
            ->assertJsonPath('data.history.0.reason', null);

        $this->asUser($manager);
        $this->postJson("/api/v1/core/ope/$id/actions/return", ['version' => 3, 'reason' => 'Mohon lengkapi data teknis'], $this->key())->assertOk();

        $this->asUser($client);
        $response = $this->getJson("/api/v1/core/ope/$id")->assertOk()
            ->assertJsonPath('data.history.0.approval_from', 'under_review')
            ->assertJsonPath('data.history.0.approval_to', 'revision_required')
            ->assertJsonMissingPath('data.history.0.snapshot');
        $history = $response->json('data.history');
        $this->assertSame('return', $history[0]['event']);
        $this->assertSame('Mohon lengkapi data teknis', $history[0]['reason']);
        $review = collect($history)->firstWhere('event', 'review');
        $this->assertNull($review['reason']);
        $this->assertNotContains('updated', array_column($history, 'event'));
    }

    public function test_return_and_reject_preserve_temporary_number_and_do_not_assign_a_leader(): void
    {
        $client = $this->actor('client');
        $leader = $this->actor('project_leader');
        $manager = $this->actor('engineering_manager');
        $this->asUser($this->actor('administrator'));
        foreach (['ope', 'project'] as $kind) {
            $this->postJson('/api/v1/core/numbering', [
                'kind' => $kind.'_temporary', 'format' => strtoupper($kind).'/DRAFT/{sequence}',
                'scope' => 'global', 'digits' => 3, 'start' => 1,
                'effective_at' => '2026-01-01 00:00:00', 'reason' => 'Fixture temporary numbering',
            ], $this->key())->assertCreated();
        }

        $projectDraft = [
            'name' => 'Independent Project fixture', 'budget_year' => 2027,
            'area_department_id' => $leader->engineering_department_id, 'location' => 'Plant',
            'classification' => 'capex', 'target_date' => '2027-03-01',
        ];
        foreach (['ope' => [$client, $this->draft()], 'project' => [$leader, $projectDraft]] as $kind => [$author, $draft]) {
            $this->asUser($author);
            $base = "/api/v1/core/$kind";
            if ($kind === 'project') {
                $record = $this->seedInitiatedProject($draft);
                $created = ['id' => $record->id, 'number' => $record->temporary_number];
            } else {
                $created = $this->postJson($base, $draft, $this->key())->assertCreated()->json('data');
            }
            $path = "$base/{$created['id']}";
            $temporary = strtoupper($kind).'/DRAFT/001';
            $this->assertSame($temporary, $created['number']);
            $this->postJson("$path/actions/submit", ['version' => 1], $this->key())->assertOk();

            $this->asUser($manager);
            $this->postJson("$path/actions/review", ['version' => 2], $this->key())
                ->assertOk()->assertJsonPath('data.approval_status', 'under_review');
            $this->postJson("$path/actions/approve", ['version' => 3, 'leader_id' => $client->id], $this->key())
                ->assertUnprocessable()->assertJsonValidationErrors('leader_id');
            $this->postJson("$path/actions/return", ['version' => 3], $this->key())->assertUnprocessable();
            $this->postJson("$path/actions/return", ['version' => 3, 'reason' => 'Perlu data teknis'], $this->key())
                ->assertOk()->assertJsonPath('data.approval_status', 'revision_required')->assertJsonPath('data.number', $temporary);

            $this->asUser($author);
            $this->getJson('/api/v1/core/approvals?section=returned')->assertOk()
                ->assertJsonPath('data.0.type', $kind)->assertJsonPath('data.0.reason', 'Perlu data teknis');
            $this->postJson("$path/actions/submit", ['version' => 4], $this->key())
                ->assertOk()->assertJsonPath('data.approval_status', $kind === 'ope' ? 'resubmitted' : 'submitted');

            $this->asUser($manager);
            $this->postJson("$path/actions/reject", ['version' => 5], $this->key())->assertUnprocessable();
            $this->postJson("$path/actions/reject", ['version' => 5, 'reason' => 'Kriteria tidak terpenuhi'], $this->key())
                ->assertOk()->assertJsonPath('data.approval_status', 'rejected')->assertJsonPath('data.number', $temporary);
            $this->getJson($path)->assertOk()->assertJsonPath('data.leader_id', null)
                ->assertJsonPath('data.work_status', 'planning')->assertJsonPath('data.history.0.reason', 'Kriteria tidak terpenuhi')
                ->assertJsonPath('data.history.2.reason', 'Perlu data teknis');
        }
        $this->assertDatabaseCount('engineering_opes', 1);
        $this->assertDatabaseCount('engineering_projects', 1);
    }

    public function test_single_manager_creates_assigns_and_approves_the_initial_project_draft(): void
    {
        $this->numbering();
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $other = $this->actor('project_leader');
        $admin = $this->actor('administrator');
        $base = '/api/v1/core/project';
        $draft = ['name' => 'Pump replacement', 'leader_id' => $leader->id];
        $details = ['budget_year' => 2027, 'area_department_id' => $leader->engineering_department_id,
            'location' => 'Plant', 'classification' => 'capex', 'target_date' => '2027-03-01'];

        $this->asUser($leader);
        $this->postJson($base, $draft, $this->key())->assertForbidden();
        $this->asUser($admin);
        $this->postJson($base, $draft, $this->key())->assertForbidden();
        $this->asUser($manager);
        $this->postJson("$base-initiatives", ['name' => 'Retired'], $this->key())->assertGone();
        $this->postJson($base, array_replace($draft, ['leader_id' => $manager->id]), $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('leader_id');

        $key = $this->key();
        $created = $this->postJson($base, $draft, $key)->assertCreated()->assertJsonPath('data.project_status', 'draft')->json('data');
        $this->postJson($base, $draft, $key)->assertCreated()->assertJsonPath('data', $created);
        $path = "$base/{$created['id']}";
        $this->getJson('/api/v1/core/budget/projects')->assertOk();
        $this->getJson($path)->assertOk()->assertJsonPath('data.organization', null)
            ->assertJsonPath('data.leader_id', $leader->id)->assertJsonPath('data.project_initiative', null);
        $this->postJson("$path/actions/approve", ['version' => 1], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('area_department_id');

        $this->postJson("$path/actions/postpone", ['version' => 1, 'reason' => 'Menunggu jadwal'], $this->key())
            ->assertOk()->assertJsonPath('data.project_status', 'postponed');
        $this->getJson("$base?project_status=postponed")->assertOk()->assertJsonPath('meta.total', 1);
        $this->asUser($other);
        $this->patchJson($path, $details + ['version' => 2], $this->key())->assertNotFound();
        $this->asUser($leader);
        $this->patchJson($path, $details + ['version' => 2], $this->key())->assertConflict();
        $this->asUser($manager);
        $this->postJson("$path/actions/resume", ['version' => 2, 'reason' => 'Jadwal tersedia'], $this->key())
            ->assertOk()->assertJsonPath('data.project_status', 'draft');

        $this->asUser($leader);
        $this->patchJson($path, ['version' => 3, 'location' => $details['location']], $this->key())->assertOk();
        $this->patchJson($path, $details + ['version' => 4], $this->key())->assertOk();
        $this->postJson("$path/actions/submit", ['version' => 5], $this->key())->assertOk()->assertJsonPath('data.project_status', 'draft');
        $this->getJson($path)->assertOk()->assertJsonPath('data.draft_ready', true);
        $this->assertDatabaseMissing('engineering_number_issues', ['kind' => 'project', 'subject_id' => $created['id']]);

        $this->asUser($manager);
        $this->getJson('/api/v1/core/approvals?section=mine')->assertOk()->assertJsonFragment(['work_kind' => 'project', 'work_id' => (int) $created['id']]);
        $approvalKey = $this->key();
        $approved = $this->postJson("$path/actions/approve", ['version' => 6], $approvalKey)->assertOk()
            ->assertJsonPath('data.active_revision', 1)->assertJsonPath('data.project_status', 'approved')->json('data');
        $this->postJson("$path/actions/approve", ['version' => 6], $approvalKey)->assertOk()->assertJsonPath('data', $approved);
        $this->postJson("$path/actions/approve", ['version' => 7], $this->key())->assertConflict();
        $this->assertSame($approved['number'], $this->getJson($path)->assertOk()->json('data.code'));
        $audit = DB::table('engineering_audit')->where(['entity' => 'project', 'action' => 'approve', 'entity_id' => $created['id']])->value('changes');
        $this->assertTrue(json_decode($audit, true)['initial_project_self_approval']);

        $this->postJson("$path/actions/postpone", ['version' => 7, 'reason' => 'Menunggu sumber daya'], $this->key())
            ->assertOk()->assertJsonPath('data.active_revision', 1)->assertJsonPath('data.project_status', 'postponed');
        $this->postJson("$path/actions/resume", ['version' => 8, 'reason' => 'Sumber daya tersedia'], $this->key())
            ->assertOk()->assertJsonPath('data.project_status', 'approved');
        $this->asUser($admin);
        $this->getJson($path)->assertOk()->assertJsonPath('data.can_edit_project', false);
        $this->patchJson($path, ['version' => 9, 'name' => 'Ubah'], $this->key())->assertForbidden();

        $this->asUser($manager);
        $otherDraft = $this->postJson($base, array_replace($draft, ['name' => 'Draft kedua']), $this->key())->assertCreated()->json('data.id');
        $this->postJson("$base/$otherDraft/actions/cancel-draft", ['version' => 1, 'reason' => 'Dibatalkan'], $this->key())
            ->assertOk()->assertJsonPath('data.project_status', 'cancelled');
        $this->getJson("$base?project_status=cancelled")->assertOk()->assertJsonPath('meta.total', 1);
        $this->assertDatabaseCount('engineering_project_initiatives', 0);
    }

    public function test_project_draft_is_independent_and_self_approval_is_denied(): void
    {
        $this->numbering();
        $manager = $this->actor('engineering_manager');
        $second = $this->actor('engineering_manager');
        $this->asUser($manager);
        $v = ['name' => 'Project fixture', 'budget_year' => 2027, 'area_department_id' => $manager->engineering_department_id, 'location' => 'Plant', 'classification' => 'capex', 'target_date' => '2027-03-01'];
        $id = $this->seedHistoricalProjectDraft($manager, $v);
        $this->postJson("/api/v1/core/project/$id/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->postJson("/api/v1/core/project/$id/actions/approve", ['version' => 2, 'leader_id' => $manager->id], $this->key())->assertForbidden();
        $this->asUser($second);
        $this->postJson("/api/v1/core/project/$id/actions/approve", ['version' => 2, 'leader_id' => $manager->id], $this->key())->assertOk();
        $this->postJson("/api/v1/projects/$id/wbs", [], $this->key())->assertStatus(410);
        $this->postJson('/api/v1/spp', ['project_id' => $id], $this->key())->assertStatus(410);
        $this->assertDatabaseHas('engineering_projects', ['id' => $id, 'request_id' => null, 'client_id' => null]);
        $this->assertDatabaseCount('engineering_opes', 0);
        $this->getJson('/api/v1/purchase-orders')->assertStatus(503);
        $this->postJson('/api/v1/material-receipts', [], $this->key())->assertStatus(503);
        $delegate = $this->actor('engineering_administration');
        $this->asUser($delegate);
        $this->postJson('/api/v1/core/project', $v, $this->key())->assertForbidden();
        $delegate->givePermissionTo(['projects.create_draft', 'projects.view']);
        $this->asUser($delegate->fresh());
        $this->postJson('/api/v1/core/project', $v, $this->key())
            ->assertForbidden();
    }

    public function test_project_area_uses_active_destination_and_keeps_historical_snapshot(): void
    {
        $leader = $this->actor('project_leader');
        $client = $this->actor('client');
        $proposer = $this->actor('engineering_manager');
        $reviewer = $this->actor('engineering_manager');
        $plant = DB::table('engineering_plants')->where('code', 'SJA-II')->value('id');
        $division = DB::table('engineering_divisions')->insertGetId([
            'plant_id' => $plant, 'code' => 'OPS', 'name' => 'Operational',
        ]);
        $destination = DB::table('engineering_departments')->insertGetId([
            'division_id' => $division, 'code' => 'PRD', 'name' => 'Produksi', 'name_key' => 'produksi',
        ]);
        $header = ['name' => 'Area fixture', 'budget_year' => 2027, 'area_department_id' => $destination, 'location' => 'Line 2', 'classification' => 'capex', 'target_date' => '2027-03-01'];

        $this->asUser($client);
        $this->getJson('/api/v1/core/options')->assertOk()->assertJsonPath('data.project_areas', []);
        $this->postJson('/api/v1/core/project', $header, $this->key())->assertForbidden();

        $this->asUser($leader);
        $this->getJson('/api/v1/core/options')->assertOk()->assertJsonFragment([
            'department_id' => $destination, 'plant_code' => 'SJA-II', 'division_code' => 'OPS',
        ]);
        $id = (string) $this->seedInitiatedProject($header)->id;
        $path = "/api/v1/core/project/$id";
        $this->getJson($path)->assertOk()->assertJsonPath('data.organization.department_id', $destination)
            ->assertJsonPath('data.organization.plant_code', 'SJA-II')->assertJsonPath('data.location', 'Line 2');

        DB::table('engineering_divisions')->where('id', $division)->update(['active' => false]);
        $this->getJson('/api/v1/core/options')->assertOk()->assertJsonMissing(['department_id' => $destination]);
        $this->asUser($proposer);
        $this->postJson('/api/v1/core/project', $header + ['leader_id' => $leader->id], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('area_department_id');
        $this->asUser($leader);
        $this->patchJson($path, array_replace($header, ['location' => 'Line 3', 'version' => 1, 'reason' => 'Koreksi lokasi']), $this->key())
            ->assertOk()->assertJsonPath('data.version', 2);
        $this->getJson($path)->assertOk()->assertJsonPath('data.organization.department_id', $destination)
            ->assertJsonPath('data.location', 'Line 3');

        $this->patchJson($path, array_replace($header, ['area_department_id' => $leader->engineering_department_id, 'version' => 2, 'reason' => 'Koreksi area draf']), $this->key())
            ->assertOk()->assertJsonPath('data.version', 3);
        $this->numbering();
        $this->asUser($leader);
        $this->postJson("$path/actions/submit", ['version' => 3], $this->key())->assertOk();
        $this->asUser($proposer);
        $this->postJson("$path/actions/approve", ['version' => 4, 'leader_id' => $leader->id], $this->key())->assertOk();

        DB::table('engineering_divisions')->where('id', $division)->update(['active' => true]);
        $this->asUser($leader);
        $this->patchJson($path, $header + ['version' => 5, 'reason' => 'Koreksi tujuan'], $this->key())
            ->assertOk()->assertJsonPath('data.version', 6);
        $before = $this->getJson($path)->assertOk()->assertJsonPath('data.organization.plant_code', 'SJA-I');
        $revision = $before->json('data.revisions.0.id');
        $this->asUser($reviewer);
        $decision = ['version' => 1, 'project_version' => 6, 'accept' => true, 'reason' => 'Tujuan sesuai'];
        DB::table('engineering_plants')->where('id', $plant)->update(['active' => false]);
        $this->postJson("$path/revisions/$revision/decision", $decision, $this->key())->assertConflict();
        DB::table('engineering_plants')->where('id', $plant)->update(['active' => true]);
        $this->postJson("$path/revisions/$revision/decision", $decision, $this->key())->assertOk();
        $this->getJson($path)->assertOk()->assertJsonPath('data.organization.department_id', $destination)
            ->assertJsonPath('data.organization.plant_code', 'SJA-II')->assertJsonPath('data.code', $before->json('data.code'));
    }

    public function test_administrator_can_record_disabled_integration_but_cannot_enable_it(): void
    {
        $url = '/api/v1/core/settings/po_integration_enabled';
        $settings = ['value' => false, 'version' => 0, 'reason' => 'Keep integration disabled'];
        $leader = $this->actor('project_leader');
        $leader->givePermissionTo('settings.manage');
        $this->asUser($leader);
        $this->putJson($url, $settings, $this->key())->assertForbidden();

        $this->asUser($this->actor('administrator'));
        $this->getJson('/api/v1/core/settings')->assertOk()->assertJsonPath('data.integration.enabled', false)->assertJsonPath('data.integration.version', 0);
        $this->putJson($url, array_replace($settings, ['value' => true]), $this->key())->assertConflict();
        $this->assertDatabaseMissing('engineering_settings', ['key' => 'po_integration_enabled']);
        $this->putJson($url, $settings, $this->key())->assertOk()->assertJsonPath('data.version', 1);
        $this->putJson($url, $settings, $this->key())->assertConflict();
        $this->getJson('/api/v1/core/settings')->assertOk()->assertJsonPath('data.integration.enabled', false)->assertJsonPath('data.integration.version', 1);
        $this->assertDatabaseHas('engineering_audit', ['action' => 'configure_po_integration_enabled']);
        $this->getJson('/api/v1/purchase-orders')->assertServiceUnavailable();
        $this->postJson('/api/v1/material-receipts', [], $this->key())->assertServiceUnavailable();
    }

    public function test_administrator_monitors_two_organizations_without_operational_access(): void
    {
        $this->numbering();
        $admin = $this->actor('administrator');
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $client = $this->actor('client');
        $plant = DB::table('engineering_plants')->where('code', 'SJA-II')->value('id');
        $division = DB::table('engineering_divisions')->insertGetId(['plant_id' => $plant, 'code' => 'QA', 'name' => 'QA']);
        $department = DB::table('engineering_departments')->insertGetId(['division_id' => $division, 'code' => 'QAB', 'name' => 'QA Branch', 'name_key' => 'qa branch']);
        $client->update(['engineering_department_id' => $department]);

        $this->asUser($client);
        $ope = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/core/ope/$ope/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($this->actor('client'));
        $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated();
        $this->getJson('/api/v1/core/ope')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson("/api/v1/core/ope/$ope")->assertNotFound();
        $this->getJson('/api/v1/core/approvals?section=monitor')->assertForbidden();

        $this->asUser($leader);
        $input = ['name' => 'North Project', 'budget_year' => 2027, 'area_department_id' => $leader->engineering_department_id, 'location' => 'Plant', 'classification' => 'capex', 'target_date' => '2027-03-01'];
        $first = (string) $this->seedInitiatedProject($input)->id;
        $this->postJson("/api/v1/core/project/$first/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $second = $this->seedHistoricalProjectDraft($manager, array_replace($input, ['name' => 'South Project', 'area_department_id' => $department]));
        $this->postJson("/api/v1/core/project/$first/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();
        $this->postJson("/api/v1/core/project/$second/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->postJson('/api/v1/annual-budgets', ['year' => 2027], $this->key())->assertCreated();

        $this->asUser($admin);
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.business_monitor', true)->assertJsonMissingExact(['projects.view']);
        $this->getJson('/api/v1/core/project')->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/core/project?q=South&approval_status=submitted')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $second);
        $this->getJson("/api/v1/core/project/$first")->assertOk()->assertJsonPath('data.can_operate', false);
        $this->getJson("/api/v1/core/project/$second")->assertOk()->assertJsonPath('data.organization.plant_id', $plant);
        $this->getJson('/api/v1/core/ope')->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson("/api/v1/core/ope/$ope")->assertOk()->assertJsonPath('data.can_operate', false);
        $this->getJson('/api/v1/core/dashboard')->assertOk()->assertJsonPath('data.project.total', 2)->assertJsonPath('data.ope.total', 2);
        $this->getJson("/api/v1/core/project/$first/plan")->assertOk();
        $this->getJson("/api/v1/core/project/$first/plan/history")->assertOk();
        $this->getJson("/api/v1/core/materials/$first?year=2027")->assertOk();
        $this->getJson("/api/v1/core/materials/$first/budgets")->assertOk();
        $this->getJson("/api/v1/core/budget/projects?plant_id=$plant")->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.projects.0.id', $second);
        $this->getJson('/api/v1/annual-budgets')->assertOk()->assertJsonPath('data.0.rollup_scope', 'all');
        $this->getJson("/api/v1/core/completion/$first")->assertOk();
        $this->getJson("/api/v1/projects/$first/asset-impact")->assertOk()->assertJsonPath('data.can_assess', false);
        $asset = DB::table('engineering_assets')->insertGetId([
            'project_id' => $first, 'recorded_by' => $leader->id, 'code' => 'D44-ASSET',
            'code_key' => hash('sha256', 'D44-ASSET'), 'name' => 'Monitored pump', 'category' => 'Pump',
            'location' => 'Fixture', 'department' => 'Engineering', 'status' => 'identified', 'version' => 1,
        ]);
        $this->getJson("/api/v1/assets?project_id=$first")->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson("/api/v1/assets/$asset")->assertOk()->assertJsonPath('data.name', 'Monitored pump')->assertJsonPath('data.can_verify', false);
        $this->getJson("/api/v1/assets/$asset/history")->assertOk();
        $this->getJson('/api/v1/core/approvals?section=monitor')->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/core/approvals?section=mine')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson("/api/v1/audit/business?subject_type=project&subject_id=$second")->assertOk()->assertJsonPath('meta.total', 2);
        $this->postJson("/api/v1/core/project/$second/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertForbidden();
        $this->postJson("/api/v1/core/ope/$ope/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertForbidden();
        $this->getJson("/api/v1/projects/$first/asset-cost-sources")->assertServiceUnavailable();
        $this->getJson('/api/v1/purchase-orders')->assertServiceUnavailable();

        $this->asUser($admin->assignRole('project_leader'));
        $this->getJson("/api/v1/core/project/$second")->assertOk()->assertJsonPath('data.can_operate', false);
        $this->patchJson("/api/v1/core/project/$second", $input + ['version' => 2, 'reason' => 'Unassigned'], $this->key())->assertNotFound();
        $this->asUser($admin->assignRole('engineering_manager'));
        $own = $this->seedHistoricalProjectDraft($admin, $input);
        $this->postJson("/api/v1/core/project/$own/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->postJson("/api/v1/core/project/$own/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertForbidden();
    }

    public function test_core_approval_inbox_and_audit_separate_roles_and_history(): void
    {
        $this->numbering();
        $admin = $this->actor('administrator');
        $manager = $this->actor('engineering_manager')->assignRole('project_leader');
        $reviewer = $this->actor('engineering_manager');
        $analyst = $this->actor('engineering_analyst');
        $client = $this->actor('client');
        $this->asUser($admin);
        $this->getJson('/api/v1/core/approvals')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/audit/system?subject_type=number_config')->assertOk()->assertJsonPath('meta.total', 5)
            ->assertJsonPath('data.0.subject_type', 'number_config')->assertJsonPath('data.0.account', null);
        $plant = $this->postJson('/api/v1/core/organizations/plants', ['code' => 'AUDIT', 'name' => 'Audit fixture', 'active' => true, 'budget_prefix' => 'A', 'reason' => 'New master'], $this->key())->assertOk()->json('data.id');
        $this->patchJson("/api/v1/core/organizations/plants/$plant", ['version' => 1, 'code' => 'AUDIT', 'name' => 'Audit renamed', 'active' => true, 'budget_prefix' => 'A', 'reason' => 'Master correction'], $this->key())->assertOk();
        $this->getJson('/api/v1/audit/system?subject_type=plants&per_page=1')->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.detail.before.name', 'Audit fixture')->assertJsonPath('data.0.detail.after.name', 'Audit renamed');
        $this->getJson('/api/v1/audit/business')->assertOk()->assertJsonPath('meta.total', 0);
        $this->asUser($manager);
        $project = $this->seedHistoricalProjectDraft($manager, ['name' => 'Audit fixture', 'budget_year' => 2027, 'area_department_id' => $manager->engineering_department_id, 'location' => 'Plant', 'classification' => 'capex', 'target_date' => '2027-03-01']);
        $path = "/api/v1/core/project/$project";
        $key = $this->key();
        $this->postJson("$path/actions/submit", ['version' => 1], $key)->assertOk();
        $this->postJson("$path/actions/submit", ['version' => 1], $key)->assertOk();
        $this->postJson("$path/actions/approve", ['version' => 2, 'leader_id' => $manager->id], $this->key())->assertForbidden();
        $this->assertSame(1, DB::table('engineering_work_events')->where('kind', 'project')->where('subject_id', $project)->where('event', 'submit')->count());
        $this->getJson('/api/v1/core/approvals')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/core/approvals?section=waiting')->assertOk()->assertJsonPath('data.0.work_id', (int) $project);
        $this->asUser($reviewer);
        $this->getJson('/api/v1/core/approvals')->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.type', 'project')->assertJsonPath('data.0.status', 'submitted');
        $this->getJson('/api/v1/core/approvals?section=invalid')->assertUnprocessable();
        $reviewer->roles->first()->revokePermissionTo('projects.approve');
        $reviewer->refresh();
        $this->asUser($reviewer);
        $this->getJson('/api/v1/core/approvals')->assertOk()->assertJsonPath('meta.total', 0);
        $reviewer->roles->first()->givePermissionTo('projects.approve');
        $this->asUser($reviewer->refresh());
        $notice = $this->getJson('/api/v1/core/notices?status=unread')->assertOk()->assertJsonPath('meta.unread_count', 1)->assertJsonPath('data.0.event', 'submit')->json('data.0.id');
        $this->postJson("/api/v1/core/notices/$notice/read", [], $this->key())->assertOk();
        $this->getJson('/api/v1/core/notices?status=unread')->assertOk()->assertJsonPath('meta.unread_count', 0)->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/core/notices?status=read')->assertOk()->assertJsonPath('data.0.id', $notice);
        $this->postJson("$path/actions/return", ['version' => 2], $this->key())->assertUnprocessable();
        $this->postJson("$path/actions/approve", ['version' => 2], $this->key())->assertUnprocessable();
        $this->postJson("$path/actions/approve", ['version' => 2, 'leader_id' => $manager->id, 'reason' => 'Internal approval rationale'], $this->key())->assertOk();
        $audit = "/api/v1/audit/business?subject_type=project&subject_id=$project";
        $this->getJson($audit.'&category=workflow')->assertOk()->assertJsonPath('meta.total', 3)->assertJsonPath('data.0.status_change', ['from' => 'submitted', 'to' => 'approved'])
            ->assertJsonPath('data.0.assignment.to', $manager->id)->assertJsonPath('data.0.assignment.to_name', $manager->name)->assertDontSee('Internal approval rationale');
        $this->getJson('/api/v1/audit/system?subject_type=all')->assertForbidden();
        $this->asUser($analyst);
        $this->getJson($audit)->assertOk()->assertJsonPath('meta.total', 3);
        $this->postJson("/api/v1/core/notices/$notice/read", [], $this->key())->assertNotFound();
        $this->asUser($manager);
        $this->postJson("$path/members", ['version' => 3, 'user_id' => $analyst->id, 'active' => true, 'reason' => 'Assigned'], $this->key())->assertOk();
        $this->asUser($analyst);
        $this->getJson($audit)->assertOk()->assertJsonPath('data.0.member_id', $analyst->id);
        $this->asUser($manager);
        $this->postJson("$path/members", ['version' => 4, 'user_id' => $analyst->id, 'active' => false, 'reason' => 'Revoked'], $this->key())->assertOk();
        $this->asUser($analyst);
        $this->getJson($audit)->assertOk()->assertJsonPath('meta.total', 5);
        $this->getJson($path)->assertOk()->assertJsonPath('data.can_operate', true);
        $this->asUser($client);
        $this->getJson('/api/v1/audit/business')->assertForbidden();
        $ope = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/core/ope/$ope/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($reviewer);
        $this->postJson("/api/v1/core/ope/$ope/actions/approve", ['version' => 2, 'leader_id' => $manager->id], $this->key())->assertOk();
        // Simulate notices written before the Client audience was restricted.
        $privateEvent = DB::table('engineering_work_events')->insertGetId(['kind' => 'ope', 'subject_id' => $ope, 'version' => 4, 'event' => 'plan_saved', 'actor_id' => $reviewer->id, 'reason' => 'Internal plan', 'snapshot' => '{}', 'created_at' => now()]);
        $privateNotice = DB::table('engineering_work_notices')->insertGetId(['recipient_id' => $client->id, 'event_id' => $privateEvent]);
        $this->asUser($client);
        $this->getJson('/api/v1/core/notices')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.event', 'approve');
        $this->postJson("/api/v1/core/notices/$privateNotice/read", [], $this->key())->assertNotFound();
        $this->getJson('/api/v1/core/notices?status=invalid')->assertUnprocessable();
        // Pagination counts only events visible to the current Client, including after migration from older notices.
        foreach (range(5, 30) as $version) {
            $eventId = DB::table('engineering_work_events')->insertGetId(['kind' => 'ope', 'subject_id' => $ope, 'version' => $version, 'event' => 'progress-update', 'actor_id' => $reviewer->id, 'snapshot' => '{}', 'created_at' => now()]);
            DB::table('engineering_work_notices')->insert(['recipient_id' => $client->id, 'event_id' => $eventId]);
        }
        $notices = $this->getJson('/api/v1/core/notices?status=unread&page=2')->assertOk()->assertJsonPath('meta.total', 27)
            ->assertJsonPath('meta.unread_count', 27)->assertJsonPath('meta.last_page', 2)->assertJsonCount(2, 'data');
        $this->assertStringEndsWith('Z', $notices->json('data.0.created_at'));

        $this->asUser($reviewer);
        $this->getJson("/api/v1/audit/business?subject_type=ope&subject_id=$ope")->assertOk()->assertJsonPath('meta.total', 3);
    }

    public function test_project_revision_review_exposes_changes_and_preserves_unrelated_edits(): void
    {
        $this->numbering();
        $leader = $this->actor('project_leader');
        $proposer = $this->actor('engineering_manager');
        $reviewer = $this->actor('engineering_manager');
        $header = ['name' => 'Project revisi', 'budget_year' => 2027, 'area_department_id' => $leader->engineering_department_id, 'location' => 'Lokasi awal', 'classification' => 'capex', 'target_date' => '2027-03-01', 'scope' => 'Scope awal'];
        $this->asUser($leader);
        $id = (string) $this->seedInitiatedProject($header)->id;
        $path = "/api/v1/core/project/$id";
        $this->postJson("$path/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($proposer);
        $this->postJson("$path/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();
        $official = $this->getJson($path)->assertOk()->assertJsonPath('data.active_revision', 1)->json('data.code');
        $leader->assignRole('engineering_manager'); // Dual-role proposers are still subject to D15.
        $this->asUser($leader);
        $changed = array_replace($header, ['target_date' => '2027-04-01', 'scope' => 'Scope baru']);
        $this->patchJson($path, $changed + ['version' => 3, 'reason' => 'Perubahan target dan scope'], $this->key())->assertOk()->assertJsonPath('data.version', 4);
        $response = $this->getJson($path)->assertOk()->assertJsonPath('data.target_date', '2027-03-01')->assertJsonPath('data.scope', 'Scope awal');
        $response->assertJsonPath('data.project_cancellation_review.pending_revision', true);
        $this->postJson("$path/actions/work-status", [
            'version' => 4, 'work_status' => 'cancelled', 'reason' => 'Fixture', 'impact_review' => 'Tinjauan fixture',
            'impact_hash' => $response->json('data.project_cancellation_review.review_hash'),
        ], $this->key())->assertConflict();
        $revision = $response->json('data.revisions.0');
        $revisionId = $revision['id'];
        $this->assertSame('pending', $revision['status']);
        $this->assertSame($leader->name, $revision['proposer_name']);
        $this->assertSame(2, $revision['proposed_revision']);
        $changes = array_column($revision['changes'], null, 'field');
        $this->assertCount(2, $changes);
        $this->assertSame('2027-03-01', $changes['target_date']['before']);
        $this->assertSame('2027-04-01', $changes['target_date']['after']);
        $this->assertFalse($changes['target_date']['conflict']);
        $this->assertSame('Scope baru', $changes['scope']['after']);
        $record = DB::table('engineering_project_revisions')->find($revisionId);
        $this->assertEquals(['target_date' => '2027-04-01', 'scope' => 'Scope baru'], json_decode($record->after, true));

        // Rows created before the delta change contain the complete submitted header.
        $before = json_decode($record->before, true);
        DB::table('engineering_project_revisions')->where('id', $revisionId)->update(['after' => json_encode($changed + ['department' => $before['department'], 'organization' => $before['organization']])]);
        $decision = ['version' => 1, 'project_version' => 4, 'accept' => true, 'reason' => 'Disetujui'];
        $this->postJson("$path/revisions/$revisionId/decision", $decision, $this->key())->assertForbidden();
        $leader->removeRole('engineering_manager');
        $this->asUser($leader);
        $this->getJson($path)->assertOk()->assertJsonCount(2, 'data.revisions.0.changes');
        $this->patchJson($path, array_replace($changed, ['scope' => 'Usulan bersamaan']) + ['version' => 4, 'reason' => 'Usulan bersamaan'], $this->key())->assertConflict();
        $this->postJson("$path/revisions/$revisionId/decision", $decision, $this->key())->assertForbidden();
        $this->asUser($this->actor('client'));
        $this->getJson($path)->assertForbidden();
        $this->asUser($this->actor('project_leader'));
        $this->getJson($path)->assertOk()->assertJsonPath('data.can_operate', false);

        $this->asUser($reviewer);
        $this->getJson('/api/v1/core/notices')->assertOk()->assertJsonFragment(['event' => 'revision_proposed']);
        $header['location'] = 'Lokasi terkoreksi';
        DB::table('engineering_projects')->where('id', $id)->update(['location' => $header['location'], 'version' => 5]);
        $this->postJson("$path/revisions/$revisionId/decision", $decision, $this->key())->assertStatus(409);
        $this->postJson("$path/revisions/$revisionId/decision", array_replace($decision, ['project_version' => 5]), $this->key())->assertOk()->assertJsonPath('data.version', 6);
        $this->getJson($path)->assertOk()->assertJsonPath('data.target_date', '2027-04-01')->assertJsonPath('data.scope', 'Scope baru')->assertJsonPath('data.location', 'Lokasi terkoreksi')->assertJsonPath('data.revisions.0.reviewer_name', $reviewer->name)->assertJsonPath('data.revisions.0.status', 'approved');
        $this->asUser($leader);
        $this->getJson('/api/v1/core/notices')->assertOk()->assertJsonFragment(['event' => 'revision_decided']);

        // A later correction to a field actually proposed invalidates acceptance,
        // while an independent Manager can still return the stale proposal.
        $header = array_replace($header, ['target_date' => '2027-04-01', 'scope' => 'Scope baru']);
        $this->patchJson($path, array_replace($header, ['target_date' => '2027-05-01', 'location' => 'Lokasi usulan']) + ['version' => 6, 'reason' => 'Revisi berikutnya'], $this->key())->assertOk()->assertJsonPath('data.version', 7);
        $second = $this->getJson($path)->assertOk()->json('data.revisions.0.id');
        $this->asUser($reviewer);
        $header['location'] = 'Lokasi aktual berbeda';
        DB::table('engineering_projects')->where('id', $id)->update(['location' => $header['location'], 'version' => 8]);
        $changes = array_column($this->getJson($path)->assertOk()->json('data.revisions.0.changes'), null, 'field');
        $this->assertTrue($changes['location']['conflict']);
        $this->assertSame('Lokasi aktual berbeda', $changes['location']['current']);
        $this->assertFalse($changes['target_date']['conflict']);
        $decision = ['version' => 1, 'project_version' => 8, 'accept' => true, 'reason' => 'Konflik dengan header aktif'];
        $this->postJson("$path/revisions/$second/decision", $decision, $this->key())->assertStatus(409);
        $this->postJson("$path/revisions/$second/decision", array_replace($decision, ['accept' => false]), $this->key())->assertOk()->assertJsonPath('data.version', 9);
        $this->getJson($path)->assertOk()->assertJsonPath('data.target_date', '2027-04-01')->assertJsonPath('data.location', 'Lokasi aktual berbeda')->assertJsonPath('data.revisions.0.status', 'returned')->assertJsonPath('data.revisions.0.decision_reason', 'Konflik dengan header aktif');

        $this->asUser($leader);
        $this->patchJson($path, array_replace($header, ['budget_year' => 2028]) + ['version' => 9, 'reason' => 'Ubah tahun budget'], $this->key())->assertOk()->assertJsonPath('data.version', 10);
        $pending = $this->getJson($path)->assertOk()->assertJsonPath('data.budget_year', 2027)->assertJsonPath('data.revisions.0.changes.0.field', 'budget_year')->json('data');
        $third = $pending['revisions'][0]['id'];
        $this->asUser($reviewer);
        $decision = ['version' => 1, 'project_version' => 10, 'accept' => true, 'reason' => 'Tahun budget disetujui'];
        $decisionKey = $this->key();
        $decisionResponse = $this->postJson("$path/revisions/$third/decision", $decision, $decisionKey)->assertOk()->assertJsonPath('data.version', 11)->json('data');
        $this->postJson("$path/revisions/$third/decision", $decision, $decisionKey)->assertOk()->assertJsonPath('data', $decisionResponse);
        $this->getJson($path)->assertOk()->assertJsonPath('data.budget_year', 2028)->assertJsonPath('data.code', $official)->assertJsonPath('data.active_revision', 3)->assertJsonPath('data.revisions.0.status', 'approved');
    }

    public function test_core_attachment_replay_preserves_original_version_after_later_uploads(): void
    {
        Storage::fake('local');
        Process::fake();
        config(['engineering.clamd_socket' => null]);
        $this->asUser($this->actor('administrator'));
        $this->putJson('/api/v1/core/settings/attachment_policy', ['version' => 0, 'reason' => 'Fixture',
            'value' => ['max_files' => 5, 'aggregate_mb' => 5, 'retention_days' => 30, 'types' => [['mime' => 'application/pdf', 'max_mb' => 1]]]], $this->key())->assertOk();
        $this->asUser($this->actor('client'));
        $id = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $path = "/api/v1/core/ope/$id/files";
        $upload = fn ($name, $version, $key) => $this->post($path, ['purpose' => 'submission', 'reason' => 'Fixture', 'version' => $version,
            'file' => UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n%%EOF\n")], $key + ['Accept' => 'application/json']);
        $firstKey = $this->key();
        $first = $upload('first.pdf', 1, $firstKey)->assertCreated()->assertJsonPath('data.version', 2)->json('data');
        $upload('second.pdf', 2, $this->key())->assertCreated()->assertJsonPath('data.version', 3);
        $upload('first.pdf', 1, $firstKey)->assertCreated()->assertJsonPath('data', $first);
        $upload('first.pdf', 3, $firstKey)->assertConflict();
        $third = $this->key();
        $upload('third.pdf', 2, $third)->assertConflict()->assertJsonPath('message', 'Versi data berubah. Muat ulang sebelum menyimpan.');
        $upload('third.pdf', 3, $third)->assertCreated()->assertJsonPath('data.version', 4);
        $this->getJson($path)->assertOk()->assertJsonCount(3, 'data');
        $this->assertDatabaseHas('engineering_opes', ['id' => $id, 'version' => 4]);
        $this->assertCount(3, Storage::disk('local')->allFiles());
    }

    public function test_core_attachment_rejects_disallowed_file_types_and_respects_document_count(): void
    {
        Storage::fake('local');
        Process::fake();
        config(['engineering.clamd_socket' => null]);
        $this->asUser($this->actor('administrator'));
        $this->putJson('/api/v1/core/settings/attachment_policy', ['version' => 0, 'reason' => 'Fixture',
            'value' => ['max_files' => 1, 'aggregate_mb' => 5, 'retention_days' => 30, 'types' => [['mime' => 'application/pdf', 'max_mb' => 1]]]], $this->key())->assertOk();
        $this->asUser($this->actor('client'));
        $id = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $path = "/api/v1/core/ope/$id/files";
        $upload = fn ($name, $version, $key) => $this->post($path, ['purpose' => 'submission', 'reason' => 'Fixture', 'version' => $version,
            'file' => UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n%%EOF\n")], $key + ['Accept' => 'application/json']);
        $upload('fixture.docm', 1, $this->key())->assertUnprocessable();
        $upload('fixture.exe', 1, $this->key())->assertUnprocessable();
        $archive = UploadedFile::fake()->createWithContent('archive.zip', hex2bin('504b0506000000000000000000000000000000000000'));
        $this->post($path, ['purpose' => 'submission', 'reason' => 'Fixture', 'version' => 1,
            'file' => new UploadedFile($archive->getPathname(), 'archive.pdf', test: true),
        ], $this->key() + ['Accept' => 'application/json'])->assertUnprocessable();
        $this->assertCount(0, Storage::disk('local')->allFiles());

        $upload('allowed.pdf', 1, $this->key())->assertCreated()->assertJsonPath('data.version', 2);
        $upload('over-limit.pdf', 2, $this->key())->assertUnprocessable()
            ->assertJsonPath('message', 'Jumlah/agregat lampiran melampaui konfigurasi.');
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_ope_bast_is_visible_only_to_scoped_engineering(): void
    {
        Storage::fake('local');
        Process::fake();
        $this->numbering();
        $this->putJson('/api/v1/core/settings/attachment_policy', [
            'version' => 0, 'reason' => 'Duplicate MIME must be rejected',
            'value' => ['max_files' => 5, 'aggregate_mb' => 5, 'retention_days' => 365, 'types' => [
                ['mime' => 'application/pdf', 'max_mb' => 1],
                ['mime' => 'application/pdf', 'max_mb' => 2],
            ]],
        ], $this->key())->assertUnprocessable();
        $this->putJson('/api/v1/core/settings/attachment_policy', [
            'version' => 0, 'reason' => 'Fixture attachment policy',
            'value' => ['max_files' => 5, 'aggregate_mb' => 5, 'retention_days' => 365, 'types' => [['mime' => 'application/pdf', 'max_mb' => 1]]],
        ], $this->key())->assertOk();
        $client = $this->actor('client');
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $this->asUser($client);
        $id = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/core/ope/$id/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("/api/v1/core/ope/$id/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();
        $this->asUser($leader);
        $upload = $this->post("/api/v1/core/ope/$id/files", [
            'purpose' => 'ope_bast', 'version' => 3, 'reason' => 'Fixture BAST',
            'file' => UploadedFile::fake()->createWithContent('bast.pdf', "%PDF-1.4\n%%EOF\n"),
        ], $this->key() + ['Accept' => 'application/json'])->assertCreated()->json('data');
        $retention = now('Asia/Jakarta')->addDays(365)->toDateString();
        $this->getJson("/api/v1/core/ope/$id/files")->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attachment_policy_version', 1)->assertJsonPath('data.0.retain_until', $retention);
        $this->asUser($this->actor('administrator'));
        $this->putJson('/api/v1/core/settings/attachment_policy', [
            'version' => 1, 'reason' => 'Fixture changed policy',
            'value' => ['max_files' => 5, 'aggregate_mb' => 5, 'retention_days' => 30, 'types' => [['mime' => 'application/pdf', 'max_mb' => 1]]],
        ], $this->key())->assertOk();
        $this->asUser($leader);
        $this->getJson("/api/v1/core/ope/$id/files")->assertOk()->assertJsonPath('data.0.retain_until', $retention);
        $this->get("/api/v1/core/ope/$id/files/{$upload['id']}")->assertDownload('bast.pdf');
        $this->asUser($manager);
        $this->getJson("/api/v1/audit/business?subject_type=ope&subject_id=$id&category=bast")->assertOk()
            ->assertJsonPath('meta.total', 2)->assertJsonPath('data.0.category', 'bast')->assertJsonPath('data.0.action', 'work_file_downloaded');
        $this->getJson("/api/v1/audit/business?subject_type=ope&subject_id=$id&category=workflow")->assertOk()->assertJsonPath('meta.total', 3);

        $this->asUser($this->actor('administrator'));
        $this->getJson("/api/v1/core/ope/$id/files")->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.purpose', 'ope_bast')->assertJsonPath('data.0.can_download', false)
            ->assertJsonPath('data.0.sha256', null)->assertJsonPath('data.0.upload_reason', null);
        $this->getJson("/api/v1/core/ope/$id/files/{$upload['id']}")->assertForbidden();
        $this->postJson("/api/v1/core/ope/$id/files", [], $this->key())->assertForbidden();
        $this->getJson("/api/v1/audit/business?subject_type=ope&subject_id=$id&category=bast")->assertOk()->assertJsonPath('meta.total', 2);

        $this->asUser($client);
        $this->getJson("/api/v1/core/ope/$id/plan")->assertForbidden();
        $this->getJson("/api/v1/core/ope/$id/files")->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/core/ope/$id/files/{$upload['id']}")->assertForbidden();
        $this->asUser($this->actor('project_leader'));
        $this->getJson("/api/v1/core/ope/$id/files/{$upload['id']}")->assertNotFound();
    }

    public function test_project_task_plan_generates_weights_and_supports_multiple_subtask_assignees(): void
    {
        $this->travelTo(Carbon::parse('2026-12-21 18:30:00', 'UTC'));
        $this->numbering();
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $first = $this->actor('project_member');
        $second = $this->actor('project_member');
        $other = $this->actor('project_member');
        $this->asUser($manager);
        $id = $this->postJson('/api/v1/core/project', [
            'name' => 'Penggantian pompa', 'leader_id' => $leader->id, 'budget_year' => 2027,
            'area_department_id' => $leader->engineering_department_id, 'location' => 'Plant',
            'classification' => 'capex', 'target_date' => '2027-03-01',
        ], $this->key())->assertCreated()->json('data.id');
        $base = "/api/v1/core/project/$id";
        $this->postJson("$base/actions/approve", ['version' => 1], $this->key())->assertOk();
        $this->asUser($leader);
        foreach ([$first, $second] as $index => $member) {
            $this->postJson("$base/members", [
                'version' => 2 + $index, 'user_id' => $member->id, 'active' => true, 'reason' => 'Tim pompa',
            ], $this->key())->assertOk();
        }
        $dates = ['start_date' => '2027-01-01', 'due_date' => '2027-02-01'];
        $task = ['title' => 'Tugas A', 'description' => 'Pekerjaan dasar', 'assignee_ids' => [$leader->id], 'subtasks' => []] + $dates;
        for ($i = 1; $i <= 5; $i++) {
            $task['subtasks'][] = ['title' => "Subtugas $i", 'assignee_ids' => [$first->id, $second->id]] + $dates;
        }
        $invalid = $task;
        $invalid['subtasks'][0]['assignee_ids'] = [$other->id];
        $this->putJson("$base/task-plan", ['version' => 0, 'task' => $invalid], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('task.subtasks.0.assignee_ids');
        $invalid['subtasks'][0]['assignee_ids'] = [$first->id, $first->id];
        $this->putJson("$base/task-plan", ['version' => 0, 'task' => $invalid], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('task.subtasks.0.assignee_ids');
        $this->assertDatabaseCount('engineering_work_plans', 0);

        $this->putJson("$base/task-plan", ['version' => 0, 'task' => $task], $this->key())->assertOk()->assertJsonPath('data.version', 1);
        $this->getJson("$base/plan")->assertOk()->assertJsonPath('data.active', true)
            ->assertJsonPath('data.nodes.0.weight', '100.00');
        $standalone = array_replace($task, ['title' => 'Tugas B', 'assignee_ids' => [$first->id], 'subtasks' => []]);
        $this->putJson("$base/task-plan", ['version' => 0, 'task' => $standalone], $this->key())->assertConflict();
        $this->putJson("$base/task-plan", ['version' => 1, 'task' => $standalone], $this->key())->assertOk();
        $plan = $this->getJson("$base/plan")->assertOk()->assertJsonPath('data.can_edit_tasks', true)
            ->assertJsonPath('data.nodes.0.weight', '50.00')->assertJsonPath('data.nodes.1.weight', '50.00')
            ->assertJsonPath('data.project_tasks.0.description', 'Pekerjaan dasar')
            ->assertJsonPath('data.project_tasks.0.subtasks.0.assignee_ids', [$first->id, $second->id])
            ->assertJsonCount(6, 'data.tasks')->json('data');
        $this->assertSame(array_fill(0, 5, '20.00'), array_column(array_slice($plan['tasks'], 0, 5), 'weight'));
        $this->putJson("$base/plan", [
            'version' => 2, 'activate' => false, 'reason' => 'Coba timpa', 'nodes' => [], 'tasks' => [], 'milestones' => [],
        ], $this->key())->assertConflict();
        $this->getJson("$base/plan/history/1")->assertOk()->assertJsonPath('data.snapshot.nodes.0.weight', '100.00');

        $report = "$base/tasks/{$plan['tasks'][0]['id']}";
        $this->asUser($second);
        $this->getJson("$base/plan")->assertOk()->assertJsonPath('data.can_edit_tasks', false)->assertJsonPath('data.tasks.0.can_report', true);
        $this->getJson('/api/v1/core/dashboard')->assertOk()->assertJsonCount(5, 'data.project.assigned_tasks');
        $submitted = $this->postJson("$report/report", [
            'version' => $plan['tasks'][0]['version'], 'progress' => '100.00', 'work_date' => now('Asia/Jakarta')->toDateString(), 'notes' => 'Pemasangan selesai',
        ], $this->key())->assertOk()->json('data.version');
        $this->asUser($first);
        $this->postJson("$report/verify", ['version' => $submitted, 'accept' => true, 'notes' => 'Verifikasi sendiri'], $this->key())->assertForbidden();
        $this->asUser($leader);
        $this->postJson("$report/verify", ['version' => $submitted, 'accept' => true, 'notes' => 'Sesuai'], $this->key())->assertOk();
        $this->getJson("$base/plan")->assertOk()->assertJsonPath('data.progress', '10.00');

        $edited = $plan['project_tasks'][0];
        $edited['subtasks'] = array_map(fn ($row) => array_diff_key($row, ['subtasks' => true]), $edited['subtasks']);
        $edited['subtasks'][0]['assignee_ids'] = [$first->id];
        $this->putJson("$base/task-plan", ['version' => 2, 'task' => $edited], $this->key())->assertConflict();
        $this->asUser($this->actor('administrator'));
        $this->getJson("$base/plan")->assertOk()->assertJsonPath('data.can_edit_tasks', false);
        $this->asUser($other);
        $this->getJson("$base/plan")->assertOk()->assertJsonPath('data.can_edit_tasks', false);
    }

    public function test_project_task_plan_preserves_existing_task_identity_milestone_and_progress(): void
    {
        $this->travelTo(Carbon::parse('2026-12-21 18:30:00', 'UTC'));
        $this->numbering();
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $this->asUser($manager);
        $id = $this->postJson('/api/v1/core/project', [
            'name' => 'Project lama', 'leader_id' => $leader->id, 'budget_year' => 2027,
            'area_department_id' => $leader->engineering_department_id, 'location' => 'Plant',
            'classification' => 'capex', 'target_date' => '2027-03-01',
        ], $this->key())->assertCreated()->json('data.id');
        $base = "/api/v1/core/project/$id";
        $this->postJson("$base/actions/approve", ['version' => 1], $this->key())->assertOk();
        $this->asUser($leader);
        $start = now('Asia/Jakarta')->subDay()->toDateString();
        $due = now('Asia/Jakarta')->addDay()->toDateString();
        $this->putJson("$base/plan", [
            'version' => 0, 'activate' => true, 'reason' => 'Rencana sebelum revisi D36',
            'nodes' => [['key' => 'W1', 'title' => 'Paket lama', 'weight' => '100']],
            'tasks' => [['key' => 'T1', 'node_key' => 'W1', 'title' => 'Tugas lama', 'weight' => '100', 'assignee_id' => $leader->id, 'start_date' => $start, 'due_date' => $due, 'predecessors' => []]],
            'milestones' => [['key' => 'M1', 'node_key' => 'W1', 'title' => 'Tahap lama', 'planned_date' => $due, 'criteria' => 'Fixture']],
            'schedule_points' => [['date' => $start, 'percent' => '0'], ['date' => $due, 'percent' => '100']],
        ], $this->key())->assertOk();
        $taskId = $this->getJson("$base/plan")->assertOk()->json('data.tasks.0.id');
        $this->postJson("$base/tasks/$taskId/report", [
            'version' => 1, 'progress' => '50', 'notes' => 'Pekerjaan lama', 'work_date' => now('Asia/Jakarta')->toDateString(),
        ], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("$base/tasks/$taskId/verify", ['version' => 2, 'accept' => true, 'notes' => 'Terima'], $this->key())->assertOk();
        $this->asUser($leader);
        $this->putJson("$base/task-plan", ['version' => 1, 'task' => [
            'title' => 'Tugas baru', 'assignee_ids' => [$leader->id], 'start_date' => $start, 'due_date' => $due, 'subtasks' => [],
        ]], $this->key())->assertOk()->assertJsonPath('data.version', 2);
        $this->getJson("$base/plan")->assertOk()->assertJsonPath('data.progress', '25.00')
            ->assertJsonPath('data.tasks.0.id', $taskId)->assertJsonPath('data.tasks.0.verified', '50.00')
            ->assertJsonPath('data.milestones.0.node_key', 'W1')->assertJsonPath('data.planned_progress', '50.00');
        $this->getJson("$base/plan/history/1")->assertOk()->assertJsonPath('data.snapshot.nodes.0.weight', '100.00');
        $this->postJson("$base/milestones/M1", ['version' => 2, 'actual_date' => now('Asia/Jakarta')->toDateString(), 'reason' => 'Selesai'], $this->key())->assertOk();
        $this->getJson("$base/plan")->assertOk()->assertJsonPath('data.project_tasks.0.title', 'Tugas baru');
    }

    public function test_core_plan_milestone_links_schedule_and_revision_history_are_scoped(): void
    {
        $this->travelTo(Carbon::parse('2026-12-21 18:30:00', 'UTC'));
        $this->numbering();
        $client = $this->actor('client');
        $leader = $this->actor('project_leader');
        $manager = $this->actor('engineering_manager');
        $this->asUser($client);
        $id = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $path = "/api/v1/core/ope/$id";
        $this->postJson("$path/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("$path/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();
        $this->asUser($leader);
        $today = now('Asia/Jakarta');
        $start = $today->copy()->subDays(2)->toDateString();
        $finish = $today->copy()->addDays(2)->toDateString();
        $plan = ['version' => 0, 'activate' => true, 'reason' => 'Initial curve',
            'nodes' => [['key' => 'W1', 'title' => 'Inspection', 'weight' => '100']],
            'tasks' => [['key' => 'T1', 'node_key' => 'W1', 'title' => 'Inspect', 'weight' => '100', 'assignee_id' => $leader->id, 'start_date' => $start, 'due_date' => $finish, 'predecessors' => []]],
            'milestones' => [['key' => 'M1', 'node_key' => 'W1', 'title' => 'Acceptance', 'planned_date' => $start, 'criteria' => 'Inspection passed']],
            'schedule_points' => [['date' => $start, 'percent' => '0'], ['date' => $finish, 'percent' => '100']]];
        $bad = $plan;
        $bad['milestones'][0]['node_key'] = 'OTHER-WBS';
        $this->putJson("$path/plan", $bad, $this->key())->assertUnprocessable();
        $bad = $plan;
        $bad['schedule_points'][1]['date'] = $start;
        $this->putJson("$path/plan", $bad, $this->key())->assertUnprocessable();
        $bad['schedule_points'] = [$plan['schedule_points'][0]];
        $this->putJson("$path/plan", $bad, $this->key())->assertUnprocessable();
        $this->assertDatabaseCount('engineering_work_plans', 0);
        $this->putJson("$path/plan", $plan, $this->key())->assertOk();
        $node = DB::table('engineering_plan_nodes')->where('key', 'W1')->value('id');
        $this->assertDatabaseHas('engineering_plan_milestones', ['key' => 'M1', 'node_id' => $node]);
        $this->getJson("$path/plan")->assertOk()->assertJsonPath('data.milestone_links_ready', true)
            ->assertJsonPath('data.milestones.0.node_key', 'W1')->assertJsonPath('data.planned_progress', '50.00')
            ->assertJsonPath('data.schedule_variance', '-50.00')->assertJsonPath('data.schedule_as_of', $today->toDateString());
        $task = DB::table('engineering_plan_tasks')->where('key', 'T1')->value('id');
        $progress = ['version' => 1, 'progress' => '75', 'notes' => 'Work done', 'work_date' => $today->toDateString()];
        $this->postJson("$path/tasks/$task/report", [...$progress, 'work_date' => $today->copy()->addDay()->toDateString()], $this->key())->assertUnprocessable()->assertJsonValidationErrors(['work_date']);
        $this->postJson("$path/tasks/$task/report", $progress, $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("$path/tasks/$task/verify", ['version' => 2, 'accept' => true, 'notes' => 'Reviewed'], $this->key())->assertOk();
        $this->getJson("$path/plan")->assertOk()->assertJsonPath('data.schedule_variance', '25.00');
        $this->asUser($leader);
        $milestone = ['version' => 1, 'actual_date' => $today->toDateString(), 'reason' => 'Accepted'];
        $this->postJson("$path/milestones/M1", [...$milestone, 'actual_date' => $today->copy()->addDay()->toDateString()], $this->key())->assertUnprocessable()->assertJsonValidationErrors(['actual_date']);
        $this->postJson("$path/milestones/M1", $milestone, $this->key())->assertOk();
        $this->getJson("$path/plan")->assertOk()->assertJsonPath('data.milestones.0.delay_days', 2)->assertJsonPath('data.schedule_variance', '25.00');
        // Existing API clients omitting the new fields retain the stored link and curve.
        $legacy = array_replace($plan, ['version' => 2, 'reason' => 'Legacy caller revision']);
        unset($legacy['schedule_points'], $legacy['milestones'][0]['node_key']);
        $this->putJson("$path/plan", $legacy, $this->key())->assertOk();
        $this->getJson("$path/plan")->assertOk()->assertJsonPath('data.milestones.0.node_key', 'W1')->assertJsonPath('data.planned_progress', '50.00');
        $revision = array_replace($plan, ['version' => 3, 'reason' => 'Remove curve', 'schedule_points' => []]);
        $revision['milestones'][0]['node_key'] = null;
        $this->putJson("$path/plan", $revision, $this->key())->assertOk();
        $this->getJson("$path/plan")->assertOk()->assertJsonPath('data.milestones.0.node_key', null)->assertJsonPath('data.planned_progress', null)->assertJsonPath('data.schedule_variance', null);
        $this->getJson("$path/plan/history")->assertOk()->assertJsonCount(4, 'data')->assertJsonPath('data.0.version', 4)->assertJsonPath('data.1.version', 3)->assertJsonMissingPath('data.1.snapshot');
        $this->getJson("$path/plan/history/1")->assertOk()->assertJsonPath('data.snapshot.milestones.0.node_key', 'W1')->assertJsonPath('data.snapshot.milestones.0.actual_date', null)->assertJsonPath('data.schedule_variance', '-50.00');
        $this->getJson("$path/plan/history/2")->assertOk()->assertJsonPath('data.snapshot.milestones.0.delay_days', 2)->assertJsonPath('data.schedule_variance', '25.00');
        $this->getJson("$path/plan/history/99")->assertNotFound();
        $this->asUser($this->actor('project_leader'));
        $this->getJson("$path/plan/history")->assertOk();
        $this->getJson("$path/plan/history/1")->assertOk();
        $this->asUser($client);
        $this->getJson("$path/plan/history")->assertForbidden();
        $this->getJson("$path/plan/history/1")->assertForbidden();
        $this->getJson("$path/client-progress")->assertOk()->assertJsonMissingPath('data.milestones.0.node_key')->assertJsonMissingPath('data.schedule_points');
    }

    public function test_hierarchical_progress_rounds_only_after_all_local_weights_are_applied(): void
    {
        $this->numbering();
        $leader = $this->actor('project_leader');
        $manager = $this->actor('engineering_manager');
        $otherLeader = $this->actor('project_leader');
        $member = $this->actor('project_member');
        $this->asUser($this->actor('client'));
        $id = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $path = "/api/v1/core/ope/$id";
        $this->postJson("$path/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("$path/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();
        $this->asUser($leader);
        $nodes = [
            ['key' => 'A', 'title' => 'Root A', 'weight' => '50'],
            ['key' => 'B', 'title' => 'Root B', 'weight' => '50'],
            ['key' => 'A1', 'title' => 'Child A1', 'parent_key' => 'A', 'weight' => '50'],
            ['key' => 'A2', 'title' => 'Child A2', 'parent_key' => 'A', 'weight' => '50'],
        ];
        $tasks = array_map(fn ($key) => ['key' => 'T'.$key, 'node_key' => $key, 'title' => 'Task '.$key,
            'assignee_id' => $leader->id, 'weight' => '100', 'start_date' => '2026-12-01', 'due_date' => '2027-03-01', 'predecessors' => []], ['A1', 'A2', 'B']);
        $tasks[1]['assignee_id'] = $otherLeader->id;
        $tasks[2]['assignee_id'] = $member->id;
        $plan = ['version' => 0, 'activate' => true, 'reason' => 'Fixture with local weights', 'nodes' => $nodes, 'tasks' => $tasks, 'milestones' => []];
        $this->putJson("$path/plan", $plan, $this->key())->assertUnprocessable();
        $this->postJson("$path/members", ['version' => 3, 'user_id' => $otherLeader->id, 'active' => true, 'reason' => 'Other Leader assigned'], $this->key())->assertOk();
        $this->postJson("$path/members", ['version' => 4, 'user_id' => $member->id, 'active' => true, 'reason' => 'Member assigned'], $this->key())->assertOk();
        $this->putJson("$path/plan", $plan, $this->key())->assertOk();
        $this->asUser($otherLeader);
        $this->getJson("$path/plan")->assertOk()->assertJsonPath('data.tasks.1.can_report', true)->assertJsonPath('data.tasks.0.can_report', false);
        $otherTask = DB::table('engineering_plan_tasks')->where('key', 'TA2')->value('id');
        $this->postJson("$path/tasks/$otherTask/report", ['version' => 1, 'progress' => '10', 'notes' => 'Other Leader progress', 'work_date' => '2026-12-01'], $this->key())->assertOk();
        $this->asUser($leader);
        $this->postJson("$path/tasks/$otherTask/verify", ['version' => 2, 'accept' => false, 'notes' => 'Revision required'], $this->key())->assertOk();
        $this->asUser($member);
        $this->getJson("$path/plan")->assertOk()->assertJsonPath('data.tasks.2.can_report', true);
        $this->asUser($leader);
        $workVersion = DB::table('engineering_opes')->where('id', $id)->value('version');
        $this->postJson("$path/members", ['version' => $workVersion, 'user_id' => $member->id, 'active' => false, 'reason' => 'Assignment revoked'], $this->key())->assertOk();
        $this->asUser($member);
        $this->getJson("$path/plan")->assertOk();
        $memberTask = DB::table('engineering_plan_tasks')->where('key', 'TB')->value('id');
        $this->postJson("$path/tasks/$memberTask/report", ['version' => 1, 'progress' => '100', 'notes' => 'Former member', 'work_date' => '2026-12-01'], $this->key())->assertNotFound();
        $this->asUser($leader);
        $task = DB::table('engineering_plan_tasks')->where('key', 'TA1')->value('id');
        $this->postJson("$path/tasks/$task/report", ['version' => 1, 'progress' => '0.01', 'notes' => 'Small verified increment', 'work_date' => '2026-12-01'], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("$path/tasks/$task/verify", ['version' => 2, 'accept' => true, 'notes' => 'Verified'], $this->key())->assertOk();
        $this->getJson("$path/plan")->assertOk()->assertJsonPath('data.progress', '0.00');
        $this->asUser($leader);
        $this->postJson("$path/tasks/$task/report", ['version' => 3, 'progress' => '100', 'notes' => 'Completed child', 'work_date' => '2026-12-01'], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("$path/tasks/$task/verify", ['version' => 4, 'accept' => true, 'notes' => 'Verified'], $this->key())->assertOk();
        $this->getJson("$path/plan")->assertOk()->assertJsonPath('data.progress', '25.00');
    }

    public function test_hierarchical_batch_is_atomic_and_progress_requires_independent_verification(): void
    {
        $this->numbering();
        $client = $this->actor('client');
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $this->asUser($client);
        $id = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/core/ope/$id/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("/api/v1/core/ope/$id/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();
        $this->asUser($leader);
        $plan = ['version' => 0, 'activate' => true, 'reason' => 'Fixture baseline', 'weight_suggestion' => 'duration', 'nodes' => [['key' => 'W1', 'title' => 'Root', 'parent_key' => null, 'weight' => '100'], ['key' => 'W1.1', 'title' => 'Leaf', 'parent_key' => 'W1', 'weight' => '100']],
            'tasks' => [['key' => 'T1', 'title' => 'Self assignment', 'node_key' => 'W1.1', 'weight' => '100', 'assignee_id' => $leader->id, 'start_date' => '2026-12-01', 'due_date' => '2027-03-01', 'predecessors' => []]], 'milestones' => []];
        $bad = $plan;
        $bad['nodes'][1]['weight'] = '99';
        $this->putJson("/api/v1/core/ope/$id/plan", $bad, $this->key())->assertUnprocessable();
        $this->assertDatabaseCount('engineering_work_plans', 0);
        $duplicate = $plan;
        $duplicate['nodes'][] = ['key' => 'w1', 'title' => 'Duplicate root', 'weight' => '0'];
        $this->putJson("/api/v1/core/ope/$id/plan", $duplicate, $this->key())->assertUnprocessable();
        $duplicate = $plan;
        $duplicate['milestones'] = [
            ['key' => 'M1', 'title' => 'First', 'planned_date' => '2027-03-01', 'criteria' => 'Inspection'],
            ['key' => 'm1', 'title' => 'Second', 'planned_date' => '2027-03-01', 'criteria' => 'Inspection'],
        ];
        $this->putJson("/api/v1/core/ope/$id/plan", $duplicate, $this->key())->assertUnprocessable();
        $this->assertDatabaseCount('engineering_work_plans', 0);
        $this->putJson("/api/v1/core/ope/$id/plan", $plan, $this->key())->assertOk();
        $this->getJson("/api/v1/core/ope/$id/plan")->assertOk()->assertJsonPath('data.tasks.0.can_report', true)
            ->assertJsonPath('data.tasks.0.can_verify', false)->assertJsonPath('data.weight_suggestion', 'duration');
        $this->assertDatabaseCount('engineering_plan_history', 1);
        $task = DB::table('engineering_plan_tasks')->first();
        $this->postJson("/api/v1/core/ope/$id/tasks/{$task->id}/report", ['version' => 1, 'progress' => '100', 'notes' => 'Finished fixture', 'work_date' => '2026-12-01'], $this->key())->assertOk();
        $this->postJson("/api/v1/core/ope/$id/tasks/{$task->id}/verify", ['version' => 2, 'accept' => true, 'notes' => 'Self verify forbidden'], $this->key())->assertForbidden();
        $this->getJson("/api/v1/core/ope/$id/plan")->assertOk()->assertJsonPath('data.tasks.0.can_report', false)
            ->assertJsonPath('data.tasks.0.can_verify', false);
        $draft = array_replace($plan, ['version' => 1, 'activate' => false]);
        $this->putJson("/api/v1/core/ope/$id/plan", $draft, $this->key())->assertConflict();
        $draft['tasks'] = [];
        $this->putJson("/api/v1/core/ope/$id/plan", $draft, $this->key())->assertConflict();
        $caseChange = array_replace($plan, ['version' => 1]);
        $caseChange['tasks'][0]['key'] = 't1';
        $this->putJson("/api/v1/core/ope/$id/plan", $caseChange, $this->key())->assertUnprocessable();
        $this->assertDatabaseCount('engineering_plan_history', 1);
        $this->assertDatabaseHas('engineering_plan_tasks', ['id' => $task->id, 'active' => true, 'status' => 'awaiting_review', 'version' => 2]);
        $this->asUser($manager);
        $this->getJson('/api/v1/core/dashboard')->assertOk()
            ->assertJsonPath('data.ope.review_tasks.0.id', $task->id)
            ->assertJsonPath('data.ope.approval.0.approval_status', 'approved')
            ->assertJsonPath('data.ope.execution.0.work_status', 'planning')
            ->assertJsonPath('data.ope.work_progress.average_verified_percent', 0);
        $this->getJson("/api/v1/core/ope/$id/plan")->assertOk()->assertJsonPath('data.tasks.0.can_verify', true);
        $this->postJson("/api/v1/core/ope/$id/tasks/{$task->id}/verify", ['version' => 2, 'accept' => true, 'notes' => 'Independent verification'], $this->key())->assertOk();
        $this->getJson("/api/v1/core/ope/$id/plan")->assertOk()->assertJsonPath('data.progress', '100.00');
        $this->asUser($manager);
        $this->getJson('/api/v1/core/dashboard')->assertOk()
            ->assertJsonPath('data.ope.work_progress.tracked_work_items', 1)
            ->assertJsonPath('data.ope.work_progress.average_verified_percent', 100);
        $this->asUser($client);
        $this->getJson('/api/v1/core/dashboard')->assertOk()
            ->assertJsonStructure(['data' => ['ope' => ['work_progress']]])
            ->assertJsonMissingPath('data.project')
            ->assertJsonMissingPath('data.ope.material_procurement');
        $this->getJson("/api/v1/core/ope/$id/files")->assertOk()->assertJsonCount(0, 'data');
        $progress = $this->getJson("/api/v1/core/ope/$id/client-progress")->assertOk()
            ->assertJsonPath('data.work_status', 'planning')
            ->assertJsonPath('data.progress', '100.00')
            ->assertJsonMissingPath('data.tasks')
            ->assertJsonMissingPath('data.milestones.0.criteria');
        $this->getJson('/api/v1/core/notices')->assertOk();
        $this->asUser($leader);
        $version = DB::table('engineering_opes')->where('id', $id)->value('version');
        $this->postJson("/api/v1/core/ope/$id/actions/work-status", ['version' => $version, 'work_status' => 'completed'], $this->key())
            ->assertOk()->assertJsonPath('data.approval_status', 'approved');
        $this->asUser($client);
        $this->getJson("/api/v1/core/ope/$id/client-progress")->assertOk()
            ->assertJsonPath('data.work_status', 'completed')->assertJsonPath('data.progress', '100.00');
        $this->assertDatabaseCount('engineering_projects', 0);
    }

    public function test_planning_effort_is_optional_and_versioned_with_scoped_assignees(): void
    {
        $this->numbering();
        $lead = $this->actor('project_leader');
        $anotherLeader = $this->actor('project_leader');
        $member = $this->actor('project_member');
        $manager = $this->actor('engineering_manager');
        $this->asUser($lead);
        $id = (string) $this->seedInitiatedProject([
            'name' => 'Effort fixture', 'budget_year' => 2027, 'area_department_id' => $lead->engineering_department_id,
            'location' => 'Plant', 'classification' => 'capex', 'target_date' => '2027-03-01',
        ])->id;
        $work = "/api/v1/core/project/$id";
        $planPath = "$work/plan";
        $this->postJson("$work/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("$work/actions/approve", ['version' => 2, 'leader_id' => $lead->id], $this->key())->assertOk();
        $this->asUser($lead);
        $task = ['node_key' => 'W1', 'start_date' => '2026-12-01', 'due_date' => '2027-03-01', 'predecessors' => []];
        $plan = [
            'version' => 0, 'activate' => true, 'reason' => 'Effort plan', 'weight_suggestion' => 'effort',
            'nodes' => [['key' => 'W1', 'title' => 'Root', 'weight' => '100']],
            'tasks' => [
                ['key' => 'T1', 'title' => 'Member task', 'assignee_id' => $member->id, 'weight' => '25', 'effort_points' => 1] + $task,
                ['key' => 'T2', 'title' => 'Other Leader task', 'assignee_id' => $anotherLeader->id, 'weight' => '75', 'effort_points' => 3] + $task,
            ],
            'milestones' => [],
        ];
        $this->putJson($planPath, $plan, $this->key())->assertUnprocessable();
        $this->postJson("$work/members", ['version' => 3, 'user_id' => $member->id, 'active' => true, 'reason' => 'Add member'], $this->key())->assertOk();
        $this->postJson("$work/members", ['version' => 4, 'user_id' => $anotherLeader->id, 'active' => true, 'reason' => 'Add Leader'], $this->key())->assertOk();
        $invalid = $plan;
        $invalid['tasks'][1]['effort_points'] = -1;
        $this->putJson($planPath, $invalid, $this->key())->assertUnprocessable()->assertJsonValidationErrors('tasks.1.effort_points');
        $this->putJson($planPath, $plan, $this->key())->assertOk()->assertJsonPath('data.version', 1);

        // Existing API clients can omit the field. An explicit null clears the current value.
        $plan['version'] = 1;
        $plan['weight_suggestion'] = 'manual';
        unset($plan['tasks'][0]['effort_points']);
        $plan['tasks'][1]['effort_points'] = null;
        $this->putJson($planPath, $plan, $this->key())->assertOk()->assertJsonPath('data.version', 2);
        $this->getJson($planPath)->assertOk()->assertJsonPath('data.tasks.0.effort_points', 1)->assertJsonPath('data.tasks.1.effort_points', null);
        $this->getJson("$planPath/history/1")->assertOk()
            ->assertJsonPath('data.snapshot.weight_suggestion', 'effort')->assertJsonPath('data.snapshot.tasks.1.effort_points', 3);

        $this->asUser($member);
        $tasks = $this->getJson($planPath)->assertOk()
            ->assertJsonPath('data.tasks.0.can_report', true)->assertJsonPath('data.tasks.1.can_report', false)->json('data.tasks');
        $report = ['version' => $tasks[0]['version'], 'progress' => '100', 'notes' => 'Member reported', 'work_date' => '2026-12-01'];
        $this->postJson("$work/tasks/{$tasks[0]['id']}/report", $report, $this->key())->assertOk();
        $this->asUser($anotherLeader);
        $this->getJson($planPath)->assertOk()->assertJsonPath('data.tasks.1.can_report', true);
        $this->asUser($lead);
        $this->postJson("$work/tasks/{$tasks[0]['id']}/verify", [
            'version' => $tasks[0]['version'] + 1, 'accept' => true, 'notes' => 'Independent verification',
        ], $this->key())->assertOk();
        $this->getJson($planPath)->assertOk()->assertJsonPath('data.progress', '25.00');
    }

    public function test_external_spp_correction_approval_handoff_and_historical_quantities(): void
    {
        Storage::fake('local');
        Process::fake();
        $this->numbering();
        $this->asUser($this->actor('administrator'));
        $this->putJson('/api/v1/core/settings/attachment_policy', ['version' => 0, 'reason' => 'Fixture policy', 'value' => ['max_files' => 5, 'aggregate_mb' => 5, 'retention_days' => 365, 'types' => [['mime' => 'application/pdf', 'max_mb' => 1]]]], $this->key())->assertOk();
        $leader = $this->actor('project_leader');
        $manager = $this->actor('engineering_manager');
        $corrector = $this->actor('engineering_manager');
        $corrector->assignRole('engineering_administration');
        $ea = $this->actor('engineering_administration');
        $analyst = $this->actor('engineering_analyst');
        $this->asUser($leader);
        $id = (string) $this->seedInitiatedProject(['name' => 'SPP revision fixture', 'budget_year' => 2027, 'area_department_id' => $leader->engineering_department_id, 'location' => 'Plant', 'classification' => 'capex', 'target_date' => '2027-03-01'])->id;
        $project = "/api/v1/core/project/$id";
        $path = "/api/v1/core/materials/$id";
        $this->postJson("$project/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("$project/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();
        $this->asUser($leader);
        $item = ['year' => 2027, 'code' => 'RAB-001', 'description' => 'Bearing', 'vendor' => 'Estimated vendor', 'required_date' => '2027-03-01', 'priority' => 'normal', 'quantity' => '10', 'unit' => 'PCS', 'estimate_price' => null, 'reason' => 'Fixture estimate'];
        $one = $this->postJson("$path/items", $item, $this->key())->assertCreated()->json('data');
        $two = $this->postJson("$path/items", array_replace($item, ['code' => 'RAB-002', 'description' => 'Valve']), $this->key())->assertCreated()->json('data');
        $this->asUser($ea);
        $this->postJson("$path/items/{$one['id']}/process", ['version' => 1, 'action' => 'start', 'reason' => 'Preparing external SPP'], $this->key())->assertOk();
        $spp = ['number' => 'EXT-001', 'document_date' => '2026-12-01', 'reason' => 'Actual document', 'items' => [
            ['item_id' => $one['id'], 'item_version_id' => $one['version_id'], 'quantity' => '4', 'vendor' => 'Actual vendor', 'location' => 'Line A', 'notes' => 'Required spare'],
            ['item_id' => $two['id'], 'item_version_id' => $two['version_id'], 'quantity' => '2'],
        ]];
        $key = $this->key();
        $duplicate = array_replace($spp, ['items' => [$spp['items'][0], $spp['items'][0]]]);
        $this->postJson("$path/spp", $duplicate, $this->key())->assertUnprocessable()->assertJsonValidationErrors(['items.1.item_id']);
        $result = $this->postJson("$path/spp", $spp, $key)->assertCreated()->json();
        $this->postJson("$path/spp", $spp, $key)->assertExactJson($result);
        $sppId = $result['data']['id'];
        $detail = "$path/spp/$sppId";
        $before = $this->getJson($detail)->assertOk()->assertJsonPath('data.context.project_id', $id)->assertJsonPath('data.context.leader_name', $leader->name)
            ->assertJsonPath('data.lines.0.vendor', 'Actual vendor')->assertJsonPath('data.lines.0.location', 'Line A')->assertJsonPath('data.lines.0.quantity', '4.0000')->assertJsonPath('data.lines.1.vendor', 'Estimated vendor')->json('data');
        $hash = $before['content_hash'];
        $workVersion = DB::table('engineering_projects')->where('id', $id)->value('version');
        $file = $this->post("$project/files", ['purpose' => 'operation', 'version' => $workVersion, 'reason' => 'Handoff evidence', 'file' => UploadedFile::fake()->createWithContent('handoff.pdf', "%PDF-1.4\n%%EOF\n")], $this->key() + ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $handoff = ['version' => 1, 'action' => 'handoff', 'handoff_date' => '2026-12-02', 'external_reference' => 'PROC-REF-1', 'reason' => 'External delivery fact', 'evidence_id' => $file];
        $this->postJson("$detail/action", array_replace($handoff, ['evidence_id' => 999999]), $this->key())->assertNotFound();
        $this->postJson("$detail/action", array_replace($handoff, ['handoff_date' => '2026-11-30']), $this->key())->assertUnprocessable();
        $this->postJson("$detail/action", $handoff, $this->key())->assertOk();
        $this->getJson($detail)->assertOk()->assertJsonPath('data.status', 'recorded')->assertJsonPath('data.handoff.handoff_date', '2026-12-02')->assertJsonPath('data.handoff.matches_current_content', true)->assertJsonPath('data.handoff.evidence.id', $file)->assertJsonPath('data.approval', null)->assertJsonPath('data.content_hash', $hash);
        $this->asUser($this->actor('administrator'));
        $this->getJson($detail)->assertOk()->assertJsonPath('data.handoff.handoff_date', '2026-12-02')
            ->assertJsonMissingPath('data.handoff.evidence')->assertJsonPath('data.can_decide', false)
            ->assertJsonPath('data.can_correct', false)->assertJsonPath('data.can_handoff', false);
        $this->getJson("$path?year=2027")->assertOk()->assertJsonPath('data.items.0.code', 'RAB-001')
            ->assertDontSee('handoff.pdf');
        $this->getJson("$project/files/$file")->assertForbidden();
        $this->getJson('/api/v1/core/approvals?section=monitor')->assertOk()->assertJsonFragment(['type' => 'spp', 'document_number' => 'EXT-001']);
        $this->get('/api/v1/reports/procurement-aging/export')->assertOk();
        $this->asUser($analyst);
        $this->getJson('/api/v1/core/notices')->assertOk()->assertJsonPath('data.0.event', 'handoff');
        $this->asUser($manager);
        $approve = ['version' => 2, 'action' => 'approve', 'content_hash' => $hash, 'reason' => 'Reviewed content'];
        $this->getJson('/api/v1/core/approvals')->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.type', 'spp')->assertJsonPath('data.0.document_number', 'EXT-001')
            ->assertJsonPath('data.0.work_year', 2027);
        $this->postJson("$detail/action", array_replace($approve, ['version' => 1]), $this->key())->assertConflict();
        $this->postJson("$detail/action", array_replace($approve, ['content_hash' => str_repeat('a', 64)]), $this->key())->assertConflict();
        $this->postJson("$detail/action", $approve, $this->key())->assertOk();
        $this->getJson($detail)->assertOk()->assertJsonPath('data.status', 'approved')->assertJsonPath('data.approval.verified', true)->assertJsonPath('data.approval.hash', $hash)->assertJsonPath('data.handoff.handoff_date', '2026-12-02');
        $approvalEvent = DB::table('engineering_material_events')->where('entity', 'external_spp')->where('entity_id', $sppId)->where('event', 'approve')->firstOrFail();
        $tampered = json_decode($approvalEvent->snapshot, true, 512, JSON_THROW_ON_ERROR);
        $tampered['content']['items'][0]['quantity'] = '999.0000';
        DB::table('engineering_material_events')->where('id', $approvalEvent->id)->update(['snapshot' => json_encode($tampered, JSON_THROW_ON_ERROR)]);
        $this->getJson($detail)->assertOk()->assertJsonPath('data.approval.verified', false);
        DB::table('engineering_material_events')->where('id', $approvalEvent->id)->update(['snapshot' => $approvalEvent->snapshot]);
        $this->asUser($corrector);
        $correction = array_replace($spp, ['version' => 3, 'number' => 'EXT-001-C', 'reason' => 'External correction', 'external_reference' => 'CORR-REF', 'items' => [array_replace($spp['items'][0], ['quantity' => '5'])]]);
        $this->patchJson($detail, $correction, $this->key())->assertOk()->assertJsonPath('data.version', 4);
        $after = $this->getJson($detail)->assertOk()->assertJsonPath('data.status', 'recorded')->assertJsonPath('data.approved_by', null)->assertJsonPath('data.approval', null)->assertJsonPath('data.handoff.matches_current_content', false)->assertJsonPath('data.handoff.evidence.id', $file)
            ->assertJsonPath('data.lines.0.id', $before['lines'][0]['id'])->assertJsonPath('data.lines.0.quantity', '5.0000')->assertJsonPath('data.lines.1.active', false)->assertJsonPath('data.lines.1.quantity', '2.0000')
            ->assertJsonPath('data.history.0.snapshot.before.lines.0.quantity', '4.0000')->assertJsonPath('data.history.1.snapshot.content_hash', $hash)->assertJsonPath('data.can_decide', false)->json('data');
        $this->assertNotSame($hash, $after['content_hash']);
        $this->getJson('/api/v1/core/approvals')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/core/approvals?section=waiting')->assertOk()->assertJsonPath('data.0.document_number', 'EXT-001-C');
        $this->postJson("$detail/action", ['version' => 4, 'action' => 'approve', 'reason' => 'Self approve attempted'], $this->key())->assertForbidden();
        $this->getJson("$path?year=2027")->assertOk()->assertJsonPath('data.items.0.used', '5.0000')->assertJsonPath('data.items.0.coverage_status', 'partial')->assertJsonPath('data.items.1.used', '0.0000')->assertJsonPath('data.items.1.coverage_status', 'not_recorded')->assertJsonPath('data.items.1.spps.0.active', false);
        $this->asUser($manager);
        $this->postJson("$detail/action", ['version' => 4, 'action' => 'return', 'reason' => 'Confirm corrected header'], $this->key())->assertOk();
        $this->getJson($detail)->assertOk()->assertJsonPath('data.status', 'returned')->assertJsonPath('data.handoff.handoff_date', '2026-12-02');
        $this->asUser($ea);
        $this->getJson('/api/v1/core/approvals?section=returned')->assertOk()->assertJsonPath('data.0.reason', 'Confirm corrected header');
        $this->patchJson($detail, array_replace($correction, ['version' => 5, 'reason' => 'Confirmed external reference']), $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("$detail/action", ['version' => 6, 'action' => 'approve', 'reason' => 'Independent corrected content approval'], $this->key())->assertOk();
        $this->asUser($ea);
        $this->postJson("$detail/action", array_replace($handoff, ['version' => 7, 'handoff_date' => '2026-12-03', 'external_reference' => 'PROC-REF-2']), $this->key())->assertOk();
        $this->getJson($detail)->assertOk()->assertJsonPath('data.approval.verified', true)->assertJsonPath('data.handoff.matches_current_content', true);
        $this->postJson("$detail/action", ['version' => 8, 'action' => 'cancel', 'reason' => 'External cancellation', 'external_reference' => 'CANCEL-REF'], $this->key())->assertOk();
        $this->patchJson($detail, array_replace($correction, ['version' => 9]), $this->key())->assertConflict();
        $this->getJson("$path?year=2027")->assertOk()->assertJsonPath('data.items.0.used', '0.0000')->assertJsonPath('data.items.0.coverage_status', 'not_recorded')->assertJsonPath('data.items.1.used', '0.0000')->assertJsonPath('data.actual', null);
        $this->asUser($analyst);
        $this->getJson($detail)->assertOk()->assertJsonPath('data.status', 'cancelled')->assertJsonPath('data.history.0.snapshot.external_reference', 'CANCEL-REF')->assertJsonPath('data.handoff.handoff_date', '2026-12-03');
        // Pre-upgrade SPP records have neither line metadata nor a content hash.
        $legacy = DB::table('engineering_external_spps')->insertGetId(['project_id' => $id, 'number' => 'EXT-LEGACY', 'document_date' => '2026-12-01', 'reason' => 'Existing recorded document', 'status' => 'approved', 'created_by' => $ea->id, 'approved_by' => $manager->id, 'approved_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $source = DB::table('engineering_material_versions')->where('id', $one['version_id'])->firstOrFail();
        DB::table('engineering_external_spp_items')->insert(['spp_id' => $legacy, 'item_id' => $one['id'], 'item_version_id' => $one['version_id'], 'quantity' => '1', 'snapshot' => json_encode($source, JSON_THROW_ON_ERROR)]);
        $this->getJson("$path/spp/$legacy")->assertOk()->assertJsonPath('data.status', 'approved')->assertJsonPath('data.approval', null)->assertJsonPath('data.context', null)->assertJsonPath('data.lines.0.active', true)->assertJsonPath('data.lines.0.quantity', '1.0000');
        $this->asUser($this->actor('project_leader'));
        $this->getJson($detail)->assertOk()->assertJsonPath('data.can_correct', false);
        $this->asUser($this->actor('client'));
        $this->getJson($detail)->assertForbidden();
    }

    public function test_material_unit_catalog_controls_new_choices_and_preserves_history(): void
    {
        $this->numbering();
        $admin = $this->actor('administrator');
        $leader = $this->actor('project_leader');
        $manager = $this->actor('engineering_manager');
        $this->asUser($leader);
        $id = (string) $this->seedInitiatedProject(['name' => 'Unit fixture', 'budget_year' => 2027, 'area_department_id' => $leader->engineering_department_id, 'location' => 'Plant', 'classification' => 'capex', 'target_date' => '2027-03-01'])->id;
        $project = "/api/v1/core/project/$id";
        $path = "/api/v1/core/materials/$id";
        $this->postJson("$project/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("$project/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();

        $settings = '/api/v1/core/settings/material_units';
        $value = ['code' => 'DRUM', 'name' => 'Drum', 'group' => 'Kemasan', 'order' => 5, 'active' => true];
        $payload = ['version' => 0, 'reason' => 'Fixture catalog', 'value' => [$value]];
        $this->putJson($settings, $payload, $this->key())->assertForbidden();
        $this->asUser($admin);
        $this->getJson('/api/v1/core/settings')->assertOk()->assertJsonPath('data.material_units.version', 0);
        $unused = array_replace($value, ['code' => 'CRATE', 'name' => 'Peti']);
        $duplicate = array_replace($value, ['code' => 'drum']);
        $this->putJson($settings, array_replace($payload, ['value' => [$value, $duplicate]]), $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('value');
        $this->putJson($settings, array_replace($payload, ['value' => [$value, $unused]]), $this->key())->assertOk()->assertJsonPath('data.version', 1);
        $this->putJson($settings, $payload, $this->key())->assertConflict();

        $this->asUser($leader);
        $this->getJson("$path?year=2027")->assertOk()->assertJsonFragment($value);
        $item = ['year' => 2027, 'code' => 'MAT-A', 'description' => 'Material fixture', 'required_date' => '2027-03-01', 'priority' => 'normal', 'quantity' => '1', 'unit' => 'UNKNOWN', 'estimate_price' => null, 'reason' => 'Fixture unit'];
        $this->postJson("$path/items", $item, $this->key())->assertUnprocessable()->assertJsonValidationErrors('unit');
        $item['unit'] = 'DRUM';
        $itemId = $this->postJson("$path/items", $item, $this->key())->assertCreated()->json('data.id');

        $this->asUser($admin);
        $this->putJson($settings, ['version' => 1, 'reason' => 'Cannot remove used unit', 'value' => []], $this->key())->assertConflict();
        $value['name'] = 'Drum Kemasan';
        $value['active'] = false;
        $this->putJson($settings, ['version' => 1, 'reason' => 'Disable used unit and remove unused', 'value' => [$value]], $this->key())->assertOk();
        $this->getJson('/api/v1/audit/system?subject_type=settings')->assertOk()->assertJsonFragment(['action' => 'configure_material_units']);

        $this->asUser($leader);
        $this->getJson("$path?year=2027")->assertOk()->assertJsonPath('data.material_units', [])
            ->assertJsonPath('data.items.0.active.unit', 'DRUM');
        $this->postJson("$path/items", array_replace($item, ['code' => 'MAT-B']), $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('unit');
        $this->patchJson("$path/items/$itemId", array_replace($item, ['version' => 1, 'quantity' => '2']), $this->key())->assertOk();
        $this->getJson("$path?year=2027")->assertOk()->assertJsonPath('data.items.0.versions.1.unit', 'DRUM');

        $this->asUser($admin);
        $value['active'] = true;
        $this->putJson($settings, ['version' => 2, 'reason' => 'Reactivate unit', 'value' => [$value]], $this->key())->assertOk();
        $this->asUser($leader);
        $this->postJson("$path/items", array_replace($item, ['code' => 'MAT-B']), $this->key())->assertCreated();
    }

    public function test_leader_manages_project_team_categories_and_access(): void
    {
        $this->numbering();
        $leader = $this->actor('project_leader');
        $secondary = $this->actor('project_leader');
        $manager = $this->actor('engineering_manager');
        $this->asUser($leader);
        $id = $this->seedInitiatedProject([
            'name' => 'Project team fixture', 'budget_year' => 2027, 'area_department_id' => $leader->engineering_department_id,
            'location' => 'Plant', 'classification' => 'capex', 'target_date' => '2027-03-01',
        ])->id;
        $path = "/api/v1/core/project/$id";
        $this->postJson("$path/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("$path/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();
        $this->asUser($leader);
        $command = ['version' => 3, 'user_id' => $secondary->id, 'team_action' => 'add', 'category' => 'direct'];
        $this->postJson("$path/members", array_replace($command, ['user_id' => $leader->id]), $this->key())->assertUnprocessable();
        $this->postJson("$path/members", $command, $this->key())->assertOk();
        $this->asUser($secondary);
        $this->getJson($path)->assertOk()->assertJsonPath('data.project_team.0.category', 'direct');
        $this->postJson("$path/members", array_replace($command, ['version' => 4, 'team_action' => 'remove']), $this->key())->assertForbidden();
        $this->asUser($leader);
        $this->postJson("$path/members", array_replace($command, ['version' => 4, 'team_action' => 'category', 'category' => 'indirect']), $this->key())->assertOk();
        $this->postJson("$path/members", array_replace($command, ['version' => 5, 'team_action' => 'deactivate']), $this->key())->assertOk();
        $this->getJson($path)->assertOk()->assertJsonPath('data.project_team.0.active', false)
            ->assertJsonPath('data.project_team.0.category', 'indirect')->assertJsonCount(0, 'data.members');
        $this->postJson("$path/members", array_replace($command, ['version' => 6, 'team_action' => 'activate']), $this->key())->assertOk();
        $this->getJson($path)->assertOk()->assertJsonPath('data.project_team.0.active', true)->assertJsonCount(1, 'data.members');
        $this->postJson("$path/members", array_replace($command, ['version' => 7, 'team_action' => 'remove']), $this->key())->assertOk();
        $this->getJson($path)->assertOk()->assertJsonCount(0, 'data.project_team');
    }

    public function test_manager_approves_selected_official_budgets_atomically_without_note(): void
    {
        $this->numbering();
        $leader = $this->actor('project_leader');
        $manager = $this->actor('engineering_manager');
        $this->asUser($leader);
        $id = (string) $this->seedInitiatedProject([
            'name' => 'Bulk Budget fixture', 'budget_year' => 2027, 'area_department_id' => $leader->engineering_department_id,
            'location' => 'Plant', 'classification' => 'capex', 'target_date' => '2027-03-01',
        ])->id;
        $project = "/api/v1/core/project/$id";
        $path = "/api/v1/core/materials/$id/budgets";
        $this->postJson("$project/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("$project/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();
        $year = $this->postJson('/api/v1/annual-budgets', ['year' => 2027], $this->key())->assertCreated()->json('data.id');
        $this->patchJson("/api/v1/annual-budgets/$year/cap", ['version' => 1, 'cap_amount' => '70', 'reason' => 'Fixture'], $this->key())->assertOk();

        $this->asUser($leader);
        $draft = ['year' => 2027, 'amount' => '40', 'reason' => 'Fixture'];
        $ins = $this->postJson($path, $draft + ['category' => 'INS'], $this->key())->assertCreated()->json('data.id');
        $me = $this->postJson($path, $draft + ['category' => 'ME'], $this->key())->assertCreated()->json('data.id');
        DB::table('engineering_official_budgets')->where('id', $me)->update(['status' => 'recommended', 'version' => 2]);
        $batch = ['year' => 2027, 'items' => [['id' => $ins, 'version' => 1], ['id' => $me, 'version' => 2]]];
        $this->postJson("$path/approve", $batch, $this->key())->assertForbidden();

        $this->asUser($manager);
        $this->postJson("$path/approve", array_replace($batch, ['items' => [$batch['items'][0], $batch['items'][0]]]), $this->key())
            ->assertUnprocessable();
        $this->postJson("$path/approve", $batch, $this->key())->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->assertDatabaseMissing('engineering_number_issues', ['kind' => 'budget']);
        $this->assertDatabaseHas('engineering_official_budgets', ['id' => $ins, 'status' => 'draft', 'version' => 1]);
        $this->patchJson("/api/v1/annual-budgets/$year/cap", ['version' => 2, 'cap_amount' => '100', 'reason' => 'Fixture'], $this->key())->assertOk();
        $stale = $batch;
        $stale['items'][1]['version'] = 1;
        $this->postJson("$path/approve", $stale, $this->key())->assertConflict();
        $this->assertDatabaseMissing('engineering_number_issues', ['kind' => 'budget']);

        $key = $this->key();
        $result = $this->postJson("$path/approve", $batch, $key)->assertOk()->assertJsonCount(2, 'data')->json();
        $this->postJson("$path/approve", $batch, $key)->assertExactJson($result);
        $this->assertDatabaseHas('engineering_official_budgets', ['id' => $ins, 'code' => 'INS1 27-0001', 'status' => 'approved']);
        $this->assertDatabaseHas('engineering_official_budgets', ['id' => $me, 'code' => 'ME1 27-0001', 'status' => 'approved']);
        $this->assertDatabaseHas('engineering_material_events', ['entity_id' => $ins, 'event' => 'budget_approve', 'reason' => '']);
    }

    public function test_budget_catalog_and_material_year_unit_and_impact_scope(): void
    {
        $this->numbering();
        $leader = $this->actor('project_leader');
        $manager = $this->actor('engineering_manager');
        $ea = $this->actor('engineering_administration');
        $analyst = $this->actor('engineering_analyst');
        $this->asUser($leader);
        $id = (string) $this->seedInitiatedProject(['name' => 'F7 fixture', 'budget_year' => 2027, 'area_department_id' => $leader->engineering_department_id, 'location' => 'Plant', 'classification' => 'capex', 'target_date' => '2027-03-01'])->id;
        $project = "/api/v1/core/project/$id";
        $path = "/api/v1/core/materials/$id";
        $this->postJson("$project/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("$project/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();
        $year = $this->postJson('/api/v1/annual-budgets', ['year' => 2027], $this->key())->assertCreated()->json('data.id');
        $this->patchJson("/api/v1/annual-budgets/$year/cap", ['version' => 1, 'cap_amount' => '100', 'reason' => 'Fixture cap'], $this->key())->assertOk();
        $this->asUser($leader);
        $this->postJson("$project/members", ['version' => 3, 'user_id' => $ea->id, 'active' => true, 'reason' => 'External SPP role'], $this->key())->assertOk();
        $this->postJson("$project/members", ['version' => 4, 'user_id' => $analyst->id, 'active' => true, 'reason' => 'Analyst role'], $this->key())->assertOk();
        $plant = $this->getJson($project)->assertOk()->json('data.organization.plant_id');
        $this->getJson("/api/v1/core/budget/projects?plant_id=$plant&q=F7")->assertOk()->assertJsonCount(1, 'data.projects')->assertJsonPath('data.projects.0.id', $id)->assertJsonPath('data.years.0', 2027);
        $item = ['year' => 2027, 'code' => 'RAB-001', 'description' => 'Item', 'vendor' => null, 'specification' => null, 'required_date' => '2027-03-01', 'priority' => 'normal', 'quantity' => '10', 'unit' => 'PCS', 'estimate_price' => '2.50', 'reason' => 'Fixture estimate'];
        $first = $this->postJson("$path/items", $item, $this->key())->assertCreated()->json('data');
        $second = $this->postJson("$path/items", array_replace($item, ['year' => 2028]), $this->key())->assertCreated()->json('data');
        $this->postJson("$path/items", array_replace($item, ['code' => 'RAB-002', 'estimate_price' => null]), $this->key())->assertCreated();
        $this->getJson("$path?year=2027")->assertOk()->assertJsonPath('data.estimate_summary.known_subtotal', '25.00')->assertJsonPath('data.estimate_summary.total', null)->assertJsonPath('data.estimate_summary.unpriced_items', 1)->assertJsonPath('data.items.0.active.estimate_subtotal', '25.00');
        $this->patchJson("$path/items/{$first['id']}", array_replace($item, ['version' => 1, 'code' => 'RENAMED']), $this->key())->assertUnprocessable();
        $this->asUser($ea);
        $cancelledProcessPath = "$path/items/{$second['id']}/process";
        $opened = $this->postJson($cancelledProcessPath, ['version' => 1, 'action' => 'start', 'reason' => 'Started for next year'], $this->key())
            ->assertOk()->assertJsonPath('data.version', 2)->json('data.id');
        $this->postJson($cancelledProcessPath, ['version' => 2, 'action' => 'cancel'], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->postJson($cancelledProcessPath, ['version' => 2, 'action' => 'cancel', 'reason' => 'External request withdrawn'], $this->key())
            ->assertOk()->assertJsonPath('data.id', $opened)->assertJsonPath('data.version', 3);
        $storedProcess = DB::table('engineering_spp_processes')->where('id', $opened)->firstOrFail();
        $this->assertSame('cancelled', $storedProcess->status);
        $this->assertSame('External request withdrawn', $storedProcess->reason);
        $this->assertSame((int) $second['version_id'], (int) json_decode($storedProcess->snapshot, true)['id']);
        $this->assertDatabaseHas('engineering_material_events', ['entity_id' => $second['id'], 'event' => 'process_cancel']);
        $spp = ['number' => 'EXT-001', 'document_date' => '2026-12-01', 'reason' => 'External fact', 'items' => [['item_id' => $first['id'], 'item_version_id' => $first['version_id'], 'quantity' => '4']]];
        $mixed = $spp;
        $mixed['items'][] = ['item_id' => $second['id'], 'item_version_id' => $second['version_id'], 'quantity' => '1'];
        $this->postJson("$path/spp", $mixed, $this->key())->assertUnprocessable();
        $this->assertDatabaseCount('engineering_external_spps', 0);
        $this->postJson("$path/items/{$first['id']}/process", ['version' => 1, 'action' => 'start', 'reason' => 'External work started'], $this->key())->assertOk();
        $this->asUser($leader);
        $revision = $this->patchJson("$path/items/{$first['id']}", array_replace($item, ['version' => 2, 'quantity' => '12', 'unit' => 'SET']), $this->key())->assertOk()->json('data');
        $this->asUser($ea);
        $this->getJson("$path?year=2027")->assertOk()->assertJsonPath('data.items.0.versions.0.can_resolve', false);
        $invalid = $spp;
        $invalid['items'][0]['item_version_id'] = $revision['version_id'];
        $this->postJson("$path/spp", $invalid, $this->key())->assertConflict();
        $this->postJson("$path/spp", $spp, $this->key())->assertCreated();
        $this->asUser($this->actor('administrator'));
        $this->putJson('/api/v1/core/settings/spp_reviewers', ['version' => 0, 'value' => [$ea->id], 'reason' => 'Designated reviewer'], $this->key())->assertOk();
        $this->asUser($ea);
        $this->getJson("$path?year=2027")->assertOk()->assertJsonPath('data.items.0.versions.0.can_resolve', true);
        $decision = ['version' => 3, 'accept' => true, 'resolution' => 'Reconciled impact', 'external_reference' => 'QA-123'];
        $this->postJson("$path/revisions/{$revision['version_id']}/resolve", $decision, $this->key())->assertConflict();
        $this->postJson("$path/revisions/{$revision['version_id']}/resolve", array_replace($decision, ['version' => 4]), $this->key())->assertOk();
        $this->getJson("$path?year=2027")->assertOk()->assertJsonPath('data.items.0.active.unit', 'SET')->assertJsonPath('data.items.0.used', null)->assertJsonPath('data.items.0.remaining', null)->assertJsonPath('data.items.0.used_by_unit.0.unit', 'PCS')->assertJsonPath('data.items.0.used_by_unit.0.quantity', '4.0000')->assertJsonPath('data.items.0.versions.1.status', 'superseded');
        $newFact = ['number' => 'EXT-002', 'document_date' => '2026-12-02', 'reason' => 'Second fact', 'items' => [['item_id' => $first['id'], 'item_version_id' => $revision['version_id'], 'quantity' => '2']]];
        $sppId = $this->postJson("$path/spp", $newFact, $this->key())->assertCreated()->json('data.id');
        $this->getJson("$path?year=2027")->assertOk()->assertJsonCount(2, 'data.items.0.used_by_unit')->assertJsonCount(2, 'data.spps');
        $this->getJson("$path?year=2028")->assertOk()->assertJsonCount(0, 'data.spps');
        $this->postJson("$path/spp/$sppId/action", ['version' => 1, 'action' => 'cancel', 'reason' => 'External cancellation'], $this->key())->assertOk();
        $this->getJson("$path?year=2027")->assertOk()->assertJsonPath('data.items.0.version', 7)->assertJsonCount(1, 'data.items.0.used_by_unit');
        $this->assertDatabaseCount('engineering_official_budgets', 0);
        $this->asUser($leader);
        $budget = $this->postJson("$path/budgets", ['year' => 2027, 'category' => 'ME', 'amount' => '50', 'reason' => 'Separate allocation'], $this->key())->assertCreated()->json('data.id');
        $decision = ['version' => 1, 'action' => 'approve', 'reason' => 'Decision'];
        $action = "$path/budgets/$budget/action";
        $this->asUser($analyst);
        $this->getJson("$path/budgets?year=2027")->assertOk()->assertJsonPath('data.0.can_recommend', false)
            ->assertJsonPath('data.0.can_approve', false)->assertJsonPath('data.0.can_return', false);
        $this->getJson('/api/v1/core/approvals')->assertOk()->assertJsonMissing(['type' => 'budget', 'entry_id' => (int) $budget]);
        $this->getJson('/api/v1/annual-budgets?q=2027')->assertOk()->assertJsonPath('data.0.official_pending_total', '50.00')->assertJsonPath('data.0.unallocated_cap', null)->assertJsonPath('data.0.rollup_scope', 'all');
        $this->postJson($action, [...$decision, 'action' => 'recommend'], $this->key())->assertUnprocessable()->assertJsonValidationErrors('action');
        $this->postJson($action, [...$decision, 'action' => 'return'], $this->key())->assertForbidden();
        $this->postJson($action, $decision, $this->key())->assertForbidden();
        $this->asUser($leader);
        $leader->assignRole('engineering_manager');
        $this->postJson($action, $decision, $this->key())->assertForbidden();
        $leader->removeRole('engineering_manager');
        $this->asUser($manager);
        $this->getJson('/api/v1/core/notices')->assertOk()->assertJsonFragment(['event' => 'budget_proposed']);
        $this->getJson('/api/v1/core/approvals')->assertOk()->assertJsonFragment([
            'type' => 'budget', 'status' => 'draft', 'entry_id' => (int) $budget, 'assignee' => 'Engineering Manager',
        ]);
        $this->getJson("$path/budgets?year=2027")->assertOk()->assertJsonPath('data.0.can_approve', true)->assertJsonPath('data.0.can_return', true);
        $this->postJson($action, [...$decision, 'version' => 2], $this->key())->assertConflict();
        $key = $this->key();
        $withoutNote = ['version' => 1, 'action' => 'approve'];
        $result = $this->postJson($action, $withoutNote, $key)->assertOk()->assertJsonPath('data.version', 2)->json();
        $this->postJson($action, $withoutNote, $key)->assertExactJson($result);
        $this->getJson('/api/v1/annual-budgets?q=2027')->assertOk()->assertJsonPath('data.0.approved_project_total', '50.00')->assertJsonPath('data.0.unallocated_cap', '50.00');
        $this->getJson("$path/budgets?year=2027")->assertOk()->assertJsonPath('data.0.approval_integrity', 'verified');
        $this->asUser($analyst);
        $this->getJson("$path/budgets?year=2027")->assertOk()->assertJsonPath('data.0.approval_snapshot', null)->assertJsonPath('data.0.approval_integrity', 'verified');
        $this->asUser($manager);
        $snapshot = json_decode(DB::table('engineering_official_budgets')->where('id', $budget)->value('approval_snapshot'), true);
        $snapshot['reason'] = 'Tampered fixture';
        DB::table('engineering_official_budgets')->where('id', $budget)->update(['approval_snapshot' => json_encode($snapshot)]);
        $this->getJson("$path/budgets?year=2027")->assertOk()->assertJsonPath('data.0.approval_integrity', 'mismatch');
        unset($snapshot['hash']);
        DB::table('engineering_official_budgets')->where('id', $budget)->update(['approval_snapshot' => json_encode($snapshot)]);
        $this->getJson("$path/budgets?year=2027")->assertOk()->assertJsonPath('data.0.approval_integrity', 'mismatch');
        unset($snapshot['authority'], $snapshot['code'], $snapshot['reason']);
        DB::table('engineering_official_budgets')->where('id', $budget)->update(['approval_snapshot' => json_encode($snapshot)]);
        $this->getJson("$path/budgets?year=2027")->assertOk()->assertJsonPath('data.0.approval_integrity', 'historical');

        $this->asUser($leader);
        $revision = $this->postJson("$path/budgets", ['year' => 2027, 'category' => 'ME', 'amount' => '55',
            'previous_id' => (int) $budget, 'reason' => 'Historical recommendation fixture'], $this->key())->assertCreated()->json('data.id');
        DB::table('engineering_official_budgets')->where('id', $revision)->update(['status' => 'recommended', 'version' => 2, 'reviewed_by' => $analyst->id]);
        $this->asUser($manager);
        $this->getJson('/api/v1/core/approvals')->assertOk()->assertJsonFragment([
            'type' => 'budget', 'status' => 'recommended', 'entry_id' => (int) $revision, 'assignee' => 'Engineering Manager',
        ]);
        $this->postJson("$path/budgets/$revision/action", [...$decision, 'version' => 2], $this->key())->assertOk();
        $originalCode = DB::table('engineering_official_budgets')->where('id', $budget)->value('code');
        $this->assertNotNull($originalCode);
        $this->assertDatabaseHas('engineering_official_budgets', ['id' => $revision, 'code' => $originalCode, 'status' => 'approved', 'active' => true]);
        $this->assertDatabaseHas('engineering_official_budgets', ['id' => $budget, 'active' => false]);
        $this->asUser($leader);
        $returned = $this->postJson("$path/budgets", ['year' => 2027, 'category' => 'BP', 'amount' => '10',
            'reason' => 'Fixture for direct return'], $this->key())->assertCreated()->json('data.id');
        $this->asUser($manager);
        $this->postJson("$path/budgets/$returned/action", ['version' => 1, 'action' => 'return'], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->postJson("$path/budgets/$returned/action", [...$decision, 'action' => 'return', 'reason' => 'Lengkapi dasar nominal'], $this->key())->assertOk();
        $this->assertDatabaseHas('engineering_official_budgets', ['id' => $returned, 'status' => 'returned', 'active' => false, 'code' => null]);
        $this->assertDatabaseHas('engineering_material_events', ['entity' => 'official_budget', 'entity_id' => $returned, 'event' => 'budget_return', 'reason' => 'Lengkapi dasar nominal']);

        $this->getJson("$path/budgets?year=2028")->assertOk()->assertJsonCount(0, 'data');
        $this->asUser($this->actor('project_leader'));
        $this->getJson('/api/v1/core/budget/projects')->assertOk()->assertJsonCount(1, 'data.projects');
        $this->get("/work/budget/$id")->assertOk();
        $this->asUser($this->actor('client'));
        $this->getJson('/api/v1/core/budget/projects')->assertForbidden();
        $this->get('/work/budget')->assertForbidden();
    }

    public function test_rab_batch_rolls_back_changes_and_replays_a_successful_batch(): void
    {
        $this->numbering();
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $member = $this->actor('project_member');
        $this->asUser($manager);
        $project = $this->postJson('/api/v1/core/project', [
            'name' => 'RAB batch', 'leader_id' => $leader->id, 'budget_year' => 2027,
            'area_department_id' => $leader->engineering_department_id, 'location' => 'Plant',
            'classification' => 'capex', 'target_date' => '2027-03-01',
        ], $this->key())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/core/project/$project/actions/approve", ['version' => 1], $this->key())->assertOk();
        $this->asUser($leader);

        $path = "/api/v1/core/materials/$project";
        $row = [
            'code' => 'RAB-A', 'description' => 'Existing item', 'quantity' => '2.0000', 'unit' => 'PCS',
            'estimate_price' => '10.25', 'required_date' => '2027-03-01', 'priority' => 'normal', 'reason' => 'RAB fixture',
        ];
        $this->asUser($manager);
        $yearId = $this->postJson('/api/v1/annual-budgets', ['year' => 2027], $this->key())->assertCreated()->json('data.id');
        DB::table('engineering_official_budgets')->insert([
            'project_id' => $project, 'funding_year_id' => $yearId, 'category' => 'capex', 'amount' => 100, 'code' => 'QA-BUDGET',
            'active' => true, 'status' => 'approved', 'created_by' => $manager->id, 'reason' => 'Fixture',
        ]);
        $this->asUser($leader);
        $row['budget_code'] = 'QA-BUDGET';
        $this->getJson("$path?year=2028")->assertOk()->assertJsonCount(0, 'data.budget_codes');
        $this->postJson("$path/items/batch", ['year' => 2028, 'items' => [$row]], $this->key())->assertUnprocessable()->assertJsonValidationErrors('items.0.budget_code');
        $item = $this->postJson("$path/items", ['year' => 2027] + $row, $this->key())->assertCreated()->json('data');
        $update = array_replace($row, ['id' => $item['id'], 'version' => 1, 'quantity' => '3.0000']);
        $create = array_replace($row, ['code' => 'RAB-B', 'estimate_price' => null]);
        $batch = ['year' => 2027, 'items' => [$update, $create]];

        $this->postJson("$path/items/batch", ['year' => 2027, 'items' => [$row, $update]], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.code');
        $this->postJson("$path/items/batch", ['year' => 2027, 'items' => [$update, array_replace($create, ['unit' => 'NONEXISTENT'])]], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('items.1.unit');
        $this->assertDatabaseCount('engineering_material_items', 1);
        $this->assertDatabaseCount('engineering_material_versions', 1);
        $this->assertDatabaseCount('engineering_material_events', 1);
        $this->assertDatabaseHas('engineering_material_items', ['id' => $item['id'], 'version' => 1]);

        $headers = $this->key();
        $saved = $this->postJson("$path/items/batch", $batch, $headers)->assertOk()
            ->assertJsonPath('data.0.id', $item['id'])->assertJsonPath('data.0.version', 2)
            ->assertJsonPath('data.1.status', 'active')->json();
        $this->postJson("$path/items/batch", $batch, $headers)->assertOk()->assertExactJson($saved);
        $this->postJson("$path/items/batch", ['year' => 2027, 'items' => [array_replace($create, ['code' => 'RAB-C']), $update]], $this->key())
            ->assertConflict()->assertJsonFragment(['message' => 'Baris 2 (RAB-A): Versi data berubah. Muat ulang sebelum menyimpan.']);
        $this->assertDatabaseCount('engineering_material_items', 2);
        $this->assertDatabaseCount('engineering_material_versions', 3);
        $this->assertDatabaseCount('engineering_material_events', 3);
        $this->getJson("$path?year=2027")->assertOk()
            ->assertJsonPath('data.items.0.active.budget_code', 'QA-BUDGET')
            ->assertJsonPath('data.items.1.active.budget_code', 'QA-BUDGET')
            ->assertJsonPath('data.estimate_summary.known_subtotal', '30.75')
            ->assertJsonPath('data.estimate_summary.unpriced_items', 1);

        $recorder = $this->actor('engineering_administration');
        $projectVersion = $this->getJson("/api/v1/core/project/$project")->assertOk()->json('data.version');
        $this->postJson("/api/v1/core/project/$project/members", [
            'version' => $projectVersion, 'user_id' => $recorder->id, 'active' => true, 'reason' => 'SPP fixture',
        ], $this->key())->assertOk();
        $this->asUser($recorder);
        $this->postJson("$path/items/{$item['id']}/process", [
            'version' => 2, 'action' => 'start', 'reason' => 'SPP in process',
        ], $this->key())->assertOk();

        $this->asUser($leader);
        $proposal = ['year' => 2027, 'items' => [array_replace($update, ['version' => 3, 'quantity' => '4.0000'])]];
        $this->postJson("$path/items/batch", $proposal, $this->key())->assertOk()
            ->assertJsonPath('data.0.status', 'awaiting_impact');
        $this->postJson("$path/items/batch", ['year' => 2027, 'items' => [
            array_replace($create, ['code' => 'RAB-C']), array_replace($update, ['version' => 4]),
        ]], $this->key())->assertConflict();
        $this->assertDatabaseCount('engineering_material_items', 2);
        $this->getJson("$path?year=2027")->assertOk()->assertJsonPath('data.items.0.active.quantity', '3.0000');

        $this->asUser($member);
        $this->postJson("$path/items/batch", $batch, $this->key())->assertNotFound();
    }

    public function test_rab_batch_limit_rejects_oversized_payload_and_replays_one_hundred_items(): void
    {
        $this->numbering();
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $this->asUser($manager);
        $project = $this->postJson('/api/v1/core/project', [
            'name' => 'RAB capacity', 'leader_id' => $leader->id, 'budget_year' => 2027,
            'area_department_id' => $leader->engineering_department_id, 'location' => 'Plant',
            'classification' => 'capex', 'target_date' => '2027-03-01',
        ], $this->key())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/core/project/$project/actions/approve", ['version' => 1], $this->key())->assertOk();
        $this->asUser($leader);

        $path = "/api/v1/core/materials/$project";
        $items = array_map(fn (int $number) => [
            'code' => 'CAP-'.$number, 'description' => 'Capacity fixture '.$number,
            'quantity' => '2.0000', 'unit' => 'PCS',
            'estimate_price' => $number % 2 === 0 ? '10.25' : null,
            'required_date' => '2027-03-01', 'priority' => 'normal', 'reason' => 'Capacity acceptance',
        ], range(1, 101));

        $this->postJson("$path/items/batch", ['year' => 2027, 'items' => $items], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertDatabaseCount('engineering_material_items', 0);
        $this->assertDatabaseCount('engineering_material_versions', 0);

        $payload = ['year' => 2027, 'items' => array_slice($items, 0, 100)];
        $key = $this->key();
        $saved = $this->postJson("$path/items/batch", $payload, $key)
            ->assertOk()->assertJsonCount(100, 'data')->json();
        $this->postJson("$path/items/batch", $payload, $key)->assertOk()->assertExactJson($saved);
        $this->assertDatabaseCount('engineering_material_items', 100);
        $this->assertDatabaseCount('engineering_material_versions', 100);
        $this->assertDatabaseCount('engineering_material_events', 100);
        $this->getJson("$path?year=2027")->assertOk()->assertJsonCount(100, 'data.items')
            ->assertJsonPath('data.estimate_summary.known_subtotal', '1025.00')
            ->assertJsonPath('data.estimate_summary.unpriced_items', 50);
    }

    public function test_spp_rejects_cross_project_lines_and_register_respects_project_filter(): void
    {
        $this->numbering();
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $ea = $this->actor('engineering_administration');
        $lines = [];
        foreach (['Utara', 'Selatan'] as $name) {
            $this->asUser($manager);
            $project = $this->postJson('/api/v1/core/project', [
                'name' => $name, 'leader_id' => $leader->id, 'budget_year' => 2027,
                'area_department_id' => $leader->engineering_department_id, 'location' => 'Plant',
                'classification' => 'capex', 'target_date' => '2027-03-01',
            ], $this->key())->assertCreated()->json('data.id');
            $this->postJson("/api/v1/core/project/$project/actions/approve", ['version' => 1], $this->key())->assertOk();
            $this->asUser($leader);
            $item = $this->postJson("/api/v1/core/materials/$project/items", ['year' => 2027, 'code' => 'RAB-A', 'description' => $name, 'quantity' => '2', 'unit' => 'PCS', 'required_date' => '2027-03-01', 'priority' => 'normal', 'reason' => 'Fixture'], $this->key())->assertCreated()->json('data');
            $lines[] = ['project_id' => $project, 'item_id' => $item['id'], 'item_version_id' => $item['version_id'], 'quantity' => '1'];
        }
        $this->asUser($ea);
        $path = '/api/v1/core/materials/'.$lines[0]['project_id'].'/spp';
        $payload = ['number' => 'MULTI-1', 'document_date' => '2026-12-01', 'reason' => 'Fixture', 'items' => $lines];
        $this->postJson($path, $payload, $this->key())->assertUnprocessable()->assertJsonValidationErrors('items.1.item_id');
        $this->assertDatabaseCount('engineering_external_spps', 0);
        $payload['items'] = [$lines[0]];
        $id = $this->postJson($path, $payload, $this->key())->assertCreated()->json('data.id');
        $this->postJson($path, array_replace($payload, ['number' => 'MULTI-2']), $this->key())->assertCreated();
        $register = $this->get('/work/spp?project='.$lines[0]['project_id'])->assertOk()->inertiaPage()['props']['sppRegister']['data'];
        $this->assertCount(2, $register);
        $this->assertEquals([$lines[0]['project_id']], $register[0]['project_ids']);
        $this->assertEmpty($this->get('/work/spp?project='.$lines[1]['project_id'])->assertOk()->inertiaPage()['props']['sppRegister']['data']);
        $this->asUser($manager);
        $this->postJson("$path/$id/action", ['action' => 'approve', 'reason' => 'Verified', 'version' => 1], $this->key())->assertOk();
        $this->getJson("$path/$id")->assertOk()->assertJsonPath('data.approval.verified', true)->assertJsonCount(1, 'data.lines');
        $this->assertCount(1, ManualProcurement::sppItems((int) $lines[0]['project_id'])->where('status', 'approved'));
        $this->assertCount(0, ManualProcurement::sppItems((int) $lines[1]['project_id']));
        $this->asUser($this->actor('client'));
        $this->get('/work/spp')->assertForbidden();
    }

    public function test_material_estimates_and_external_spp_preserve_active_revision_and_null_price(): void
    {
        $this->numbering();
        $leader = $this->actor('project_leader');
        $manager = $this->actor('engineering_manager');
        $ea = $this->actor('engineering_administration');
        $this->asUser($leader);
        $id = (string) $this->seedInitiatedProject(['name' => 'Material fixture', 'budget_year' => 2027, 'area_department_id' => $leader->engineering_department_id, 'location' => 'Plant', 'classification' => 'capex', 'target_date' => '2027-03-01'])->id;
        $this->postJson("/api/v1/core/project/$id/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("/api/v1/core/project/$id/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();
        $this->asUser($leader);
        $this->postJson("/api/v1/core/project/$id/members", ['version' => 3, 'user_id' => $ea->id, 'active' => true, 'reason' => 'Fixture admin SPP'], $this->key())->assertOk();
        $item = ['year' => 2027, 'code' => 'RAB-001', 'description' => 'Part fixture', 'required_date' => '2027-03-01', 'priority' => 'normal', 'quantity' => '10', 'unit' => 'PCS', 'estimate_price' => null, 'reason' => 'Fixture estimate'];
        $i = $this->postJson("/api/v1/core/materials/$id/items", $item, $this->key())->assertCreated()->json('data');
        $this->asUser($ea);
        $this->postJson("/api/v1/core/materials/$id/items/{$i['id']}/process", ['version' => 1, 'action' => 'start', 'reason' => 'Fixture external process'], $this->key())->assertOk();
        $this->postJson("/api/v1/core/materials/$id/spp", ['number' => 'EXT-001', 'document_date' => '2026-12-01', 'reason' => 'Fixture actual external document', 'items' => [['item_id' => $i['id'], 'item_version_id' => $i['version_id'], 'quantity' => '4']]], $this->key())->assertCreated();
        $this->getJson('/api/v1/core/dashboard')->assertOk()
            ->assertJsonPath('data.project.work_progress.without_active_plan', 1)
            ->assertJsonPath('data.project.material_procurement.recorded_spps', 1)
            ->assertJsonPath('data.project.material_procurement.awaiting_decision', 1)
            ->assertJsonPath('data.project.material_procurement.integration_enabled', false);
        $this->asUser($leader);
        $revision = $this->patchJson("/api/v1/core/materials/$id/items/{$i['id']}", [...$item, 'version' => 3, 'quantity' => '12'], $this->key())->assertOk()->json('data');
        $this->assertSame('awaiting_impact', $revision['status']);
        $this->getJson("/api/v1/core/materials/$id?year=2027")->assertOk()->assertJsonPath('data.items.0.active.quantity', '10.0000')->assertJsonPath('data.items.0.active.estimate_price', null)->assertJsonPath('data.items.0.used', '4.0000')->assertJsonPath('data.actual', null);
        $this->assertDatabaseCount('engineering_official_budgets', 0);
        $this->asUser($this->actor('administrator'));
        $this->putJson('/api/v1/core/settings/spp_reviewers', ['version' => 0, 'value' => [$ea->id], 'reason' => 'Fixture designated reviewer'], $this->key())->assertOk();
        $this->asUser($ea);
        $this->postJson("/api/v1/core/materials/$id/revisions/{$revision['version_id']}/resolve", ['version' => 4, 'accept' => true, 'resolution' => 'Fixture external impacts reconciled', 'external_reference' => 'FIXTURE-COORD-001'], $this->key())->assertOk();
        $this->getJson("/api/v1/core/materials/$id?year=2027")->assertOk()->assertJsonPath('data.items.0.active.quantity', '12.0000')->assertJsonPath('data.items.0.used', '4.0000');
        $analyst = $this->actor('engineering_analyst');
        $this->asUser($manager);
        $year = $this->postJson('/api/v1/annual-budgets', ['year' => 2027], $this->key())->assertCreated()->json('data.id');
        $this->patchJson("/api/v1/annual-budgets/$year/cap", ['version' => 1, 'cap_amount' => '100', 'reason' => 'Fixture cap'], $this->key())->assertOk();
        $this->asUser($leader);
        $version = DB::table('engineering_projects')->where('id', $id)->value('version');
        $this->postJson("/api/v1/core/project/$id/members", ['version' => $version, 'user_id' => $analyst->id, 'active' => true, 'reason' => 'Fixture Analyst'], $this->key())->assertOk();
        $project = "/api/v1/core/project/$id";
        $this->getJson($project)->assertOk()->assertJsonPath('data.project_cancellation_review', null);
        $this->asUser($manager);
        $beforeBudget = $this->getJson($project)->assertOk()
            ->assertJsonPath('data.project_cancellation_review.impact.recorded_spp', 1)
            ->json('data');
        $endpoint = "/api/v1/core/materials/$id/budgets";
        foreach ([['ME', '60', 200], ['NBME', '50', 422]] as [$category, $amount, $status]) {
            $this->asUser($leader);
            $proposal = $this->postJson($endpoint, ['year' => 2027, 'category' => $category, 'amount' => $amount, 'reason' => 'Fixture allocation'], $this->key())->assertCreated()->json('data.id');
            $this->asUser($manager);
            $this->postJson("$endpoint/$proposal/action", ['action' => 'approve', 'version' => 1, 'reason' => 'Manager reviewed'], $this->key())->assertStatus($status);
        }
        $this->assertDatabaseHas('engineering_official_budgets', ['project_id' => $id, 'code' => 'ME1 27-0001', 'active' => true]);
        $this->assertDatabaseHas('engineering_official_budgets', ['project_id' => $id, 'category' => 'NBME', 'code' => null, 'active' => false]);
        $cancel = [
            'version' => $beforeBudget['version'], 'work_status' => 'cancelled',
            'reason' => 'Kebutuhan telah berubah', 'impact_review' => 'Koordinasikan SPP tercatat dan alokasi aktif.',
        ];
        $this->postJson("$project/actions/work-status", $cancel, $this->key())->assertUnprocessable()->assertJsonValidationErrors('impact_hash');
        $latest = $this->getJson($project)->assertOk()
            ->assertJsonPath('data.project_cancellation_review.impact.active_allocations', 1)
            ->assertJsonPath('data.project_cancellation_review.impact.rab_items', 1)->json('data');
        $cancel['version'] = $latest['version'];
        $this->postJson("$project/actions/work-status", $cancel + ['impact_hash' => $beforeBudget['project_cancellation_review']['review_hash']], $this->key())->assertConflict();
        $cancel['impact_hash'] = $latest['project_cancellation_review']['review_hash'];
        $this->asUser($leader);
        $this->postJson("$project/actions/work-status", $cancel, $this->key())->assertForbidden();
        $this->asUser($manager);
        $key = $this->key();
        $result = $this->postJson("$project/actions/work-status", $cancel, $key)->assertOk()->assertJsonPath('data.approval_status', 'approved')->json();
        $this->postJson("$project/actions/work-status", $cancel, $key)->assertExactJson($result);
        $this->getJson($project)->assertOk()->assertJsonPath('data.work_status', 'cancelled')->assertJsonPath('data.code', $latest['code'])
            ->assertJsonPath('data.history.0.impact_review', $cancel['impact_review'])
            ->assertJsonPath('data.history.0.cancellation_impact.recorded_spp', 1);
        $this->assertDatabaseHas('engineering_external_spps', ['project_id' => $id, 'status' => 'recorded']);
        $this->assertDatabaseHas('engineering_official_budgets', ['project_id' => $id, 'active' => true]);
        $this->asUser($leader);
        $this->postJson("/api/v1/core/materials/$id/items", $item, $this->key())->assertConflict();
        $this->getJson($project)->assertOk()->assertJsonMissingPath('data.history.0.cancellation_impact');
        $this->asUser($this->actor('client'));
        $this->getJson($project)->assertForbidden();
    }

    public function test_project_completion_with_external_evidence_and_independent_decisions(): void
    {
        $this->travelTo(Carbon::parse('2026-12-21 18:30:00', 'UTC'));
        Storage::fake('local');
        Process::fake();
        $this->numbering();
        $this->putJson('/api/v1/core/settings/attachment_policy', [
            'version' => 0, 'reason' => 'Fixture attachment policy',
            'value' => ['max_files' => 5, 'aggregate_mb' => 5, 'retention_days' => 365, 'types' => [['mime' => 'application/pdf', 'max_mb' => 1]]],
        ], $this->key())->assertOk();
        $leader = $this->actor('project_leader');
        $manager = $this->actor('engineering_manager');
        $preparer = $this->actor('engineering_administration');
        $archiver = $this->actor('engineering_administration');
        $member = $this->actor('project_member');
        $this->asUser($leader);
        $id = (string) $this->seedInitiatedProject([
            'name' => 'Completion fixture', 'budget_year' => 2027, 'area_department_id' => $leader->engineering_department_id,
            'location' => 'Plant', 'classification' => 'capex', 'target_date' => '2027-03-01',
        ])->id;
        $work = "/api/v1/core/project/$id";
        $completion = "/api/v1/core/completion/$id";
        $this->postJson("$work/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("$work/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();
        $this->asUser($leader);
        foreach ([$preparer, $archiver, $member] as $index => $officer) {
            $this->postJson("$work/members", ['version' => 3 + $index, 'user_id' => $officer->id, 'active' => true, 'reason' => 'Fixture role'], $this->key())->assertOk();
        }
        $this->putJson("$work/plan", [
            'version' => 0, 'activate' => true, 'reason' => 'Fixture baseline',
            'nodes' => [['key' => 'W1', 'title' => 'Fixture WBS', 'weight' => '100']],
            'tasks' => [['key' => 'T1', 'node_key' => 'W1', 'title' => 'Fixture task', 'weight' => '100',
                'assignee_id' => $leader->id, 'start_date' => '2026-12-01', 'due_date' => '2027-03-01', 'predecessors' => []]],
            'milestones' => [],
        ], $this->key())->assertOk();
        $task = DB::table('engineering_plan_tasks')->value('id');
        $this->postJson("$work/tasks/$task/report", ['version' => 1, 'progress' => '100', 'notes' => 'Finished', 'work_date' => '2026-12-01'], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("$work/tasks/$task/verify", ['version' => 2, 'accept' => true, 'notes' => 'Verified'], $this->key())->assertOk();
        $this->asUser($leader);
        $this->postJson("/api/v1/projects/$id/asset-impact", ['version' => 0, 'status' => 'not_applicable', 'reason' => 'No asset impact in fixture'], $this->key())->assertOk();
        $upload = function (string $purpose, int $status = 201) use ($id, $work) {
            return $this->post("$work/files", [
                'purpose' => $purpose, 'version' => DB::table('engineering_projects')->where('id', $id)->value('version'),
                'reason' => 'Fixture proof', 'file' => UploadedFile::fake()->createWithContent($purpose.'.pdf', "%PDF-1.4\n%%EOF\n"),
            ], $this->key() + ['Accept' => 'application/json'])->assertStatus($status)->json('data.id');
        };
        $proof = $upload('operation');
        foreach (['technical', 'external_uat'] as $type) {
            $this->asUser($leader);
            $testInput = [
                'type' => $type, 'title' => $type, 'criteria' => 'Fixture criteria', 'result' => 'Fixture result',
                'external_party' => 'External Client', 'performed_on' => now('Asia/Jakarta')->toDateString(), 'document_id' => $proof, 'passed' => true,
            ];
            $this->postJson("$completion/tests", [...$testInput, 'performed_on' => now('Asia/Jakarta')->addDay()->toDateString()], $this->key())->assertUnprocessable()->assertJsonValidationErrors(['performed_on']);
            $test = $this->postJson("$completion/tests", $testInput, $this->key())->assertCreated()->json('data.id');
            $verify = ['version' => 1, 'accept' => true, 'reason' => 'Fixture result checked'];
            $this->postJson("$completion/tests/$test/verify", $verify, $this->key())->assertForbidden();
            $this->asUser($manager);
            $this->postJson("$completion/tests/$test/verify", $verify, $this->key())->assertOk();
        }
        $this->asUser($leader);
        $minor = $this->postJson("$completion/findings", [
            'severity' => 'minor', 'description' => 'Label replacement', 'owner_id' => $member->id,
            'due_on' => now('Asia/Jakarta')->addDays(7)->toDateString(),
        ], $this->key())->assertCreated()->json('data.id');
        $this->asUser($preparer);
        $bast = [
            'document_id' => $upload('project_bast'), 'manager_id' => $manager->id, 'external_client' => 'External Client',
            'signed_on' => now('Asia/Jakarta')->toDateString(), 'acceptance' => 'conditional', 'asset_related' => true, 'reason' => 'Fixture handover',
        ];
        $this->postJson("$completion/handovers", [...$bast, 'asset_related' => false, 'signed_on' => now('Asia/Jakarta')->addDay()->toDateString()], $this->key())->assertUnprocessable()->assertJsonValidationErrors(['signed_on']);
        $this->postJson("$completion/handovers", $bast, $this->key())->assertUnprocessable();
        $handover = $this->postJson("$completion/handovers", [...$bast, 'asset_related' => false], $this->key())->assertCreated()->json('data.id');
        $action = "$completion/handovers/$handover/action";
        $this->asUser($leader);
        $this->postJson($action, ['version' => 1, 'action' => 'verify', 'reason' => 'Verified'], $this->key())->assertOk();
        $this->asUser($manager);
        $release = ['version' => 2, 'action' => 'release', 'reason' => 'Released', 'password' => 'password'];
        $this->getJson('/api/v1/core/approvals')->assertOk()->assertJsonPath('data.0.type', 'bast_release')
            ->assertJsonPath('data.0.assignee', $manager->name);
        $this->asUser($this->actor('engineering_manager'));
        $this->getJson('/api/v1/core/approvals')->assertOk()->assertJsonPath('meta.total', 0);
        $this->asUser($manager);
        $this->postJson($action, [...$release, 'document_hash' => str_repeat('0', 64)], $this->key())->assertConflict();
        $hash = DB::table('engineering_work_handovers')->where('id', $handover)->value('document_hash');
        $this->postJson($action, [...$release, 'document_hash' => $hash], $this->key())->assertOk();
        $archive = ['version' => 3, 'action' => 'archive', 'reason' => 'Signatures inspected', 'manager_signed' => true, 'client_signed' => true, 'document_hash' => $hash, 'password' => ''];
        $this->asUser($preparer);
        $this->postJson($action, $archive, $this->key())->assertForbidden();
        $this->asUser($archiver);
        $this->postJson($action, $archive, $this->key())->assertOk();
        $this->asUser($preparer);
        $internal = $this->postJson("$completion/handovers", [...$bast, 'asset_related' => false, 'signature_method' => 'manager_in_app'], $this->key())->assertCreated()->json('data.id');
        $internalAction = "$completion/handovers/$internal/action";
        $this->asUser($leader);
        $this->postJson($internalAction, ['version' => 1, 'action' => 'verify', 'reason' => 'Verified'], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson($internalAction, [...$release, 'document_hash' => $hash], $this->key())->assertOk();
        $this->asUser($archiver);
        $this->postJson($internalAction, $archive, $this->key())->assertConflict();
        $sign = ['version' => 3, 'action' => 'sign-manager', 'reason' => 'I reviewed this PDF', 'document_hash' => $hash, 'password' => 'password', 'consent' => true];
        $this->asUser($this->actor('engineering_manager'));
        $this->postJson($internalAction, $sign, $this->key())->assertForbidden();
        $this->asUser($manager);
        $this->postJson($internalAction, [...$sign, 'consent' => false], $this->key())->assertUnprocessable();
        $this->postJson($internalAction, $sign, $this->key())->assertOk();
        $evidence = json_decode(DB::table('engineering_work_handovers')->where('id', $internal)->value('manager_signature'), true);
        $this->assertSame($manager->id, $evidence['actor_id']);
        $this->assertSame($hash, $evidence['document_hash']);
        $this->asUser($archiver);
        $this->postJson($internalAction, [...$archive, 'version' => 4, 'manager_signed' => false, 'client_signed' => false], $this->key())->assertUnprocessable();
        $this->postJson($internalAction, [...$archive, 'version' => 4, 'manager_signed' => false], $this->key())->assertOk();
        $this->assertDatabaseHas('engineering_documents', [
            'id' => $bast['document_id'], 'retain_until' => now('Asia/Jakarta')->addYearsNoOverflow(10)->toDateString(),
        ]);
        $this->asUser($leader);
        $closeoutInput = [
            'document_id' => $proof, 'material_review' => 'No material demands in fixture', 'reason' => 'Closure',
            'obligations' => [['kind' => 'documents', 'owner_id' => $member->id, 'due_on' => now('Asia/Jakarta')->toDateString(), 'reason' => 'File final notes']],
        ];
        $this->postJson("$completion/closeouts", array_replace_recursive($closeoutInput, ['obligations' => [['due_on' => now('Asia/Jakarta')->subDay()->toDateString()]]]), $this->key())->assertUnprocessable()->assertJsonValidationErrors(['obligations.0.due_on']);
        $closeout = $this->postJson("$completion/closeouts", $closeoutInput, $this->key())->assertCreated()->json('data.id');
        $this->asUser($manager);
        $this->getJson('/api/v1/core/approvals')->assertOk()->assertJsonPath('data.0.type', 'closeout');
        $decision = [
            'version' => 1, 'accept' => true, 'reason' => 'Closure verified', 'known_material_complete' => true, 'ledger_reconciled' => true,
        ];
        $this->postJson("$completion/closeouts/$closeout/decision", $decision, $this->key())->assertUnprocessable();
        $this->postJson("$completion/closeouts/$closeout/decision", [...$decision, 'password' => 'password'], $this->key())->assertOk();
        $this->assertDatabaseHas('engineering_projects', ['id' => $id, 'status' => 'closed', 'work_status' => 'completed']);
        $this->asUser($archiver);
        $upload('closeout_followup', 403);
        $upload('operation', 409);
        $this->asUser($member);
        $this->getJson($work)->assertOk()->assertJsonPath('data.can_upload_followup', true);
        $repair = $upload('closeout_followup');
        $this->postJson("$completion/findings/$minor/action", [
            'version' => 1, 'action' => 'resolve', 'document_id' => $repair, 'reason' => 'Label replaced',
        ], $this->key())->assertOk();
        $review = ['version' => 2, 'action' => 'verify', 'accept' => true, 'reason' => 'Replacement confirmed'];
        $this->postJson("$completion/findings/$minor/action", $review, $this->key())->assertForbidden();
        $this->asUser($leader);
        $this->postJson("$completion/findings/$minor/action", $review, $this->key())->assertOk();
        $this->assertDatabaseHas('engineering_work_findings', ['id' => $minor, 'status' => 'resolved']);
        $this->assertDatabaseHas('engineering_projects', ['id' => $id, 'status' => 'closed']);
        $this->asUser($manager);
        $followups = "$completion/closeouts/$closeout/followups";
        $submission = ['obligation_key' => 'administrative:1', 'document_id' => $repair, 'action' => 'submit_completion', 'note' => 'Final notes filed'];
        $followup = $this->postJson($followups, $submission, $this->key())->assertCreated()->json('data.id');
        $this->postJson($followups, $submission, $this->key())->assertConflict();
        $review = ['version' => 1, 'accept' => true, 'reason' => 'Final notes checked'];
        $this->postJson("$followups/$followup/decision", $review, $this->key())->assertForbidden();
        $this->asUser($this->actor('engineering_manager'));
        $this->postJson("$followups/$followup/decision", $review, $this->key())->assertOk()->assertJsonPath('data.status', 'fulfilled');
        $this->postJson($followups, $submission, $this->key())->assertConflict();
    }
}
