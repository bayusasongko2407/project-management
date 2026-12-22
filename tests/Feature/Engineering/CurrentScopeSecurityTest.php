<?php

namespace Tests\Feature\Engineering;

use App\Engineering\DocumentNumbering;
use App\Engineering\Organization;
use App\Models\EngineeringDocument;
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
use Tests\Support\EngineeringCsrfMiddleware;
use Tests\Support\ProjectInitiativeFixtures;
use Tests\Support\WorkManagementDatabase;
use Tests\TestCase;

final class CurrentScopeSecurityTest extends TestCase
{
    use ProjectInitiativeFixtures;
    use WorkManagementDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed([EngineeringRolesSeeder::class, EngineeringOrganizationSeeder::class]);
        $admin = $this->actor('administrator');
        DB::transaction(function () use ($admin) {
            foreach (['ope', 'project'] as $kind) {
                DocumentNumbering::configure($admin, $kind, ['scope' => 'year', 'format' => strtoupper($kind).'/{year}/{sequence}', 'digits' => 4, 'start' => 1], '2026-01-01 00:00:00', 'Fixture');
            }
            Organization::set('attachment_policy', ['max_files' => 5, 'aggregate_mb' => 5, 'retention_days' => 30, 'types' => [['mime' => 'application/pdf', 'max_mb' => 1]]], $admin->id, 0);
        });
    }

    public function test_system_administration_requires_the_role_and_the_relevant_permission(): void
    {
        $admin = $this->actor('administrator');
        $manager = $this->actor('engineering_manager')->givePermissionTo('settings.manage');
        $policy = [
            'value' => ['max_files' => 5, 'aggregate_mb' => 30, 'retention_days' => 90, 'types' => [
                ['mime' => 'application/pdf', 'max_mb' => 5],
            ]],
            'reason' => 'Fixture configuration', 'version' => 1,
        ];

        $this->as($manager);
        $this->getJson('/api/v1/core/settings')->assertForbidden();
        $this->putJson('/api/v1/core/settings/attachment_policy', $policy, $this->key())->assertForbidden();
        $this->putJson('/api/v1/core/settings/spp_reviewers', ['value' => [], 'reason' => 'Fixture configuration', 'version' => 0], $this->key())->assertForbidden();

        $this->as($admin);
        $this->getJson('/api/v1/core/settings')->assertOk();
        $this->getJson('/api/v1/core/organizations')->assertOk();
        $this->putJson('/api/v1/core/settings/attachment_policy', $policy, $this->key())->assertOk();
        $this->getJson('/api/v1/core/project')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/core/ope')->assertOk()->assertJsonPath('meta.total', 0);

        $role = $admin->roles()->firstOrFail();
        $role->revokePermissionTo('roles.manage');
        $this->as($admin->fresh());
        $this->getJson('/api/v1/users')->assertOk();
        $this->postJson('/api/v1/users', [], $this->key())->assertForbidden();
        $this->patchJson("/api/v1/users/{$manager->id}/capabilities", [], $this->key())->assertForbidden();

        $role->revokePermissionTo('users.manage');
        $this->as($admin->fresh());
        $this->getJson('/api/v1/core/organizations')->assertOk();
        $this->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_client_scope_is_enforced_before_list_detail_download_and_mutations(): void
    {
        $owner = $this->actor('client');
        $other = $this->actor('client');
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $first = $this->ope($owner);
        $second = $this->ope($other);
        $project = $this->approvedProject($leader, $manager, 'Project private');
        $this->as($owner);
        $this->getJson('/api/v1/core/ope')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', (string) $first);
        $this->getJson('/api/v1/core/dashboard')->assertOk()->assertJsonPath('data.ope.total', 1)->assertJsonMissingPath('data.project');
        foreach (["core/ope/$second", "core/ope/$second/files", "core/ope/$second/files/1", "core/ope/$second/client-progress"] as $path) {
            $this->getJson('/api/v1/'.$path)->assertNotFound();
        }
        $this->postJson("/api/v1/core/ope/$second/actions/submit", ['version' => 1], $this->key())->assertNotFound();
        foreach (['core/project', "core/project/$project", "core/project/$project/files", "core/project/$project/files/1", "core/project/$project/plan", "core/materials/$project", "core/completion/$project", 'core/budget/projects', 'projects', "projects/$project", 'files/1', 'reports', 'reports/procurement-aging/export', 'dashboard/financial?year=2027', 'dashboard/financial/projects/export?year=2027', 'audit/business'] as $path) {
            $this->getJson('/api/v1/'.$path)->assertForbidden();
        }
        $this->postJson("/api/v1/core/project/$project/actions/work-status", ['version' => 3, 'status' => 'completed'], $this->key())->assertForbidden();
        $this->assertDatabaseHas('engineering_opes', ['id' => $second, 'version' => 1, 'approval_status' => 'draft']);
    }

    public function test_read_scope_does_not_grant_operational_access_and_only_assigned_leader_proposes_header_changes(): void
    {
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $outsider = $this->actor('project_member');
        $member = $this->actor('project_member');
        $admin = $this->actor('administrator');
        $project = $this->approvedProject($leader, $manager, 'Project scoped');
        $other = $this->approvedProject($this->actor('project_leader'), $manager, 'Other project');
        // Legacy membership is intentionally injected as a stale historical relationship.
        DB::table('engineering_project_members')->insert(['project_id' => $project, 'user_id' => $outsider->id]);
        $this->as($outsider);
        $this->getJson('/api/v1/core/project')->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson("/api/v1/core/project/$project")->assertOk()->assertJsonPath('data.can_operate', false);
        $this->getJson("/api/v1/projects/$project")->assertOk();
        $this->getJson('/api/v1/projects')->assertOk()->assertJsonPath('meta.total', 2);
        $this->patchJson("/api/v1/core/project/$project", $this->projectHeader('Stale membership') + ['version' => 3, 'reason' => 'Fixture'], $this->key())->assertNotFound();
        $this->as($leader);
        $this->getJson("/api/v1/core/project/$other")->assertOk()->assertJsonPath('data.can_operate', false);
        $this->patchJson("/api/v1/core/project/$project", $this->projectHeader('Leader proposed') + ['version' => 3, 'reason' => 'Fixture'], $this->key())->assertOk();
        $this->postJson("/api/v1/core/project/$project/members", ['version' => 4, 'user_id' => $member->id, 'active' => true, 'reason' => 'Fixture'], $this->key())->assertOk();
        $this->as($member);
        $this->getJson("/api/v1/core/project/$project")->assertOk();
        $this->getJson("/api/v1/core/project/$other")->assertOk()->assertJsonPath('data.can_operate', false);
        $this->patchJson("/api/v1/core/project/$project", $this->projectHeader('Unauthorized member edit') + ['version' => 5, 'reason' => 'Fixture'], $this->key())->assertForbidden();
        $this->as($admin);
        $this->getJson("/api/v1/core/project/$project")->assertOk()->assertJsonPath('data.can_operate', false);
        $this->as($manager);
        $this->patchJson("/api/v1/core/project/$project", $this->projectHeader('Manager edited') + ['version' => 5, 'reason' => 'Minor update'], $this->key())->assertForbidden();
        $this->assertDatabaseHas('engineering_projects', ['id' => $project, 'name' => 'Project scoped', 'version' => 5]);
        $this->as($leader);
        $this->postJson("/api/v1/core/project/$project/members", ['version' => 5, 'user_id' => $member->id, 'active' => false, 'reason' => 'Assignment ended'], $this->key())->assertOk();
        $this->as($member);
        $this->getJson("/api/v1/core/project/$project")->assertOk()->assertJsonPath('data.can_operate', false);
        $this->getJson("/api/v1/projects/$project")->assertOk();
    }

    public function test_core_documents_cannot_bypass_hash_validation_and_client_reasons_are_redacted(): void
    {
        Storage::fake('local');
        Process::fake();
        config(['engineering.clamd_socket' => null]);
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $client = $this->actor('client');
        $project = $this->approvedProject($leader, $manager, 'Project document');
        $this->as($leader);
        $projectFile = $this->upload('project', $project, 3, 'operation', 'Private operation')->assertCreated()->json('data.id');
        $this->getJson("/api/v1/files?subject_type=project&subject_id=$project")->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson("/api/v1/files/$projectFile")->assertNotFound();
        $this->get("/api/v1/core/project/$project/files/$projectFile")->assertDownload('fixture.pdf');
        $doc = EngineeringDocument::findOrFail($projectFile);
        Storage::disk('local')->put($doc->storagePath(), 'tampered');
        $this->getJson("/api/v1/core/project/$project/files/$projectFile")->assertStatus(503);
        $this->getJson("/api/v1/files/$projectFile")->assertNotFound();
        $ope = $this->ope($client);
        $this->as($client);
        $this->upload('ope', $ope, 1, 'submission', 'Client reason')->assertCreated();
        $this->postJson("/api/v1/core/ope/$ope/actions/submit", ['version' => 2], $this->key())->assertOk();
        $this->as($manager);
        $this->postJson("/api/v1/core/ope/$ope/actions/approve", ['version' => 3, 'leader_id' => $leader->id], $this->key())->assertOk();
        $this->as($leader);
        $this->upload('ope', $ope, 4, 'submission', 'Internal confidential note')->assertCreated();
        $this->as($client);
        $this->getJson("/api/v1/core/ope/$ope/files")->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.upload_reason', null)->assertJsonPath('data.1.upload_reason', 'Client reason');
    }

    public function test_po_receipt_gate_disables_manual_routes_and_core_cost_legacy_readiness(): void
    {
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $project = $this->approvedProject($leader, $manager, 'Project integration');
        $this->as($manager);
        foreach (['purchase-orders', 'purchase-orders/1', 'material-receipts', 'material-receipts/1', "projects/$project/delivery-allocations", "projects/$project/delivery-allocations/1/history", "projects/$project/cost-summary?year=2027", "projects/$project/cost-entries?year=2027", "projects/$project/asset-cost-sources"] as $path) {
            $this->getJson('/api/v1/'.$path)->assertStatus(503);
        }
        foreach (['purchase-orders', 'purchase-orders/1/cost-revisions', 'purchase-orders/1/cost-decision', 'purchase-orders/1/cancel', 'purchase-orders/1/delivery', 'material-receipts', 'material-receipts/1/verify'] as $path) {
            $this->postJson('/api/v1/'.$path, [], $this->key())->assertStatus(503);
        }
        $this->getJson('/api/v1/core/options')->assertOk()->assertJsonPath('data.integration.enabled', false)->assertJsonPath('data.integration.data_complete', false);
        $this->getJson('/api/v1/dashboard/financial?year=2027')->assertOk()->assertJsonPath('data.actual_idr', null);
        $this->getJson("/api/v1/core/project/$project")->assertOk();
        $this->assertDatabaseCount('engineering_purchase_orders', 0);
        $this->assertDatabaseCount('engineering_material_receipts', 0);
        $this->assertDatabaseCount('engineering_cost_entries', 0);
    }

    public function test_core_ope_web_session_requires_valid_csrf_and_replays_once(): void
    {
        config(['sanctum.middleware.validate_csrf_token' => EngineeringCsrfMiddleware::class]);
        $this->actingAs($this->actor('client'), 'web');
        $this->withCredentials()->withHeader('Referer', 'http://localhost/');
        $this->withSession(['_token' => 'csrf-f13-fixture']);
        $path = '/api/v1/core/ope';
        $draft = ['title' => 'Fixture CSRF', 'background' => 'Need', 'current_condition' => 'Current', 'expected_condition' => 'Expected', 'location' => 'Fixture', 'priority' => 'normal', 'required_date' => '2027-03-01'];
        $key = $this->key();
        $this->postJson($path, $draft, $key)->assertStatus(419);
        $this->withHeader('X-CSRF-TOKEN', 'incorrect')->postJson($path, $draft, $key)->assertStatus(419);
        $this->assertDatabaseCount('engineering_opes', 0);
        $this->withHeader('X-CSRF-TOKEN', 'csrf-f13-fixture');
        $saved = $this->postJson($path, $draft, $key)->assertCreated()->json();
        $this->postJson($path, $draft, $key)->assertCreated()->assertExactJson($saved);
        $this->assertDatabaseCount('engineering_opes', 1);
    }

    private function actor(string $role): User
    {
        return User::factory()->create(['active' => true, 'engineering_department_id' => Organization::setting('default_department_id')])->assignRole($role);
    }

    public function test_manual_po_allocations_approval_and_net_receipts_operate_without_sync(): void
    {
        $this->travelTo(Carbon::parse('2026-12-21 18:30:00', 'UTC'));
        Storage::fake('local');
        Process::fake();
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $analyst = $this->actor('engineering_analyst');
        $member = $this->actor('project_member');
        $recorder = $this->actor('engineering_administration');
        $project = $this->approvedProject($leader, $manager, 'Manual procurement');
        $path = "/api/v1/core/procurement/$project";
        $materials = "/api/v1/core/materials/$project";
        $this->as($leader);
        foreach ([$analyst, $member, $recorder] as $i => $participant) {
            $this->postJson("/api/v1/core/project/$project/members", [
                'version' => 3 + $i, 'user_id' => $participant->id, 'active' => true, 'reason' => 'Fixture membership',
            ], $this->key())->assertOk();
        }
        $proof = $this->upload('project', $project, 6, 'operation', 'Fixture procurement evidence')->assertCreated()->json('data.id');
        $item = $this->postJson("$materials/items", [
            'year' => 2027, 'code' => 'D39-001', 'description' => 'Bearing', 'required_date' => '2027-03-01',
            'priority' => 'normal', 'quantity' => '10', 'unit' => 'PCS', 'reason' => 'Fixture item',
        ], $this->key())->assertCreated()->json('data');
        $links = [];
        foreach ([6, 4] as $qty) {
            $this->as($recorder);
            $spp = $this->postJson("$materials/spp", [
                'number' => "D39-SPP-$qty", 'document_date' => '2026-12-01', 'reason' => 'Official SPP',
                'items' => [['item_id' => $item['id'], 'item_version_id' => $item['version_id'], 'quantity' => (string) $qty]],
            ], $this->key())->assertCreated()->json('data.id');
            $this->as($manager);
            $detail = $this->getJson("$materials/spp/$spp")->assertOk()->json('data');
            $this->postJson("$materials/spp/$spp/action", ['version' => 1, 'action' => 'approve',
                'content_hash' => $detail['content_hash'], 'reason' => 'Approved SPP'], $this->key())->assertOk();
            $links[] = ['spp_item_id' => $detail['lines'][0]['id'], 'quantity' => (string) $qty];
        }

        $input = ['number' => 'PO-D39-1', 'ordered_on' => now('Asia/Jakarta')->toDateString(), 'vendor' => 'Vendor', 'currency' => 'IDR', 'rate' => '1',
            'evidence_id' => $proof, 'reason' => 'Official PO', 'lines' => [[
                'reference' => '1', 'description' => 'Bearing', 'unit' => 'PCS', 'quantity' => '10', 'unit_price' => '100',
                'discount' => '25', 'extra' => '10', 'allocations' => $links,
            ]]];
        $this->as($analyst);
        $this->postJson("$path/orders", array_replace_recursive($input, ['lines' => [['quantity' => '9']]]), $this->key())->assertUnprocessable()->assertJsonValidationErrors(['lines.0.quantity']);
        $this->postJson("$path/orders", [...$input, 'ordered_on' => now('Asia/Jakarta')->addDay()->toDateString()], $this->key())->assertUnprocessable()->assertJsonValidationErrors(['ordered_on']);
        $order = $this->postJson("$path/orders", $input, $this->key())->assertCreated()->json('data.id');
        $this->postJson("$path/orders", $input, $this->key())->assertConflict();
        $this->postJson("$path/orders/$order/decision", ['version' => 1, 'action' => 'approve', 'reason' => 'Verified'], $this->key())->assertForbidden();
        $this->as($manager);
        $this->postJson("$path/orders/$order/decision", ['version' => 1, 'action' => 'approve', 'reason' => 'Verified'], $this->key())->assertOk();
        $this->getJson($path)->assertOk()->assertJsonPath('data.actual_idr', '985')
            ->assertJsonPath('data.orders.0.lines.0.received', '0.0000');
        $this->getJson('/api/v1/dashboard/financial?year=2026')->assertOk()->assertJsonPath('data.actual_idr', '985.00');
        $this->getJson('/api/v1/dashboard/financial?year=2027')->assertOk()->assertJsonPath('data.actual_idr', null);

        foreach ([['receipt', '7', 'R1'], ['receipt', '3', 'R2'], ['return', '1', 'RT1']] as [$kind, $qty, $reference]) {
            $this->as($member);
            $payload = ['line' => 0, 'kind' => $kind, 'quantity' => $qty, 'reference' => $reference, 'evidence_id' => $proof,
                'occurred_on' => now('Asia/Jakarta')->toDateString(), 'reason' => 'Physical evidence'];
            $this->postJson("$path/orders/$order/receipts", [...$payload, 'occurred_on' => now('Asia/Jakarta')->addDay()->toDateString()], $this->key())->assertUnprocessable()->assertJsonValidationErrors(['occurred_on']);
            $movement = $this->postJson("$path/orders/$order/receipts", $payload, $this->key())->assertCreated()->json('data.id');
            $this->postJson("$path/orders/$order/receipts", $payload, $this->key())->assertConflict();
            $this->as($leader);
            $this->postJson("$path/orders/$order/receipts/$movement/decision", ['action' => 'verify', 'reason' => 'Verified'], $this->key())->assertOk();
        }
        $this->getJson($path)->assertOk()->assertJsonPath('data.actual_idr', '985')
            ->assertJsonPath('data.orders.0.lines.0.received', '9.0000')->assertJsonPath('data.orders.0.lines.0.remaining', '1.0000')
            ->assertJsonPath('data.spp_items.0.remaining', '0.0000');
        $this->getJson("$path/orders/$order/history")->assertOk()->assertJsonPath('meta.total', 8);
        $this->as($member);
        $this->getJson($path)->assertOk()->assertJsonMissingPath('data.actual_idr')->assertJsonMissingPath('data.orders.0.lines.0.amount');
        $this->as($this->actor('client'));
        $this->getJson($path)->assertForbidden();
        $this->as($this->actor('administrator'));
        $this->getJson($path)->assertOk()->assertJsonPath('data.actual_idr', '985')
            ->assertJsonMissingPath('data.orders.0.evidence_id');
        $this->getJson('/api/v1/purchase-orders')->assertServiceUnavailable();
    }

    private function as(User $user): void
    {
        auth()->forgetGuards();
        Sanctum::actingAs($user, ['engineering:api']);
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }

    private function ope(User $client): int
    {
        $this->as($client);

        return (int) $this->postJson('/api/v1/core/ope', ['title' => 'Fixture OPE', 'background' => 'Need', 'current_condition' => 'Current', 'expected_condition' => 'Expected', 'location' => 'Fixture', 'priority' => 'normal', 'required_date' => '2027-03-01'], $this->key())->assertCreated()->json('data.id');
    }

    private function approvedProject(User $leader, User $manager, string $name): int
    {
        $this->as($leader);
        $id = (int) $this->seedInitiatedProject($this->projectHeader($name))->id;
        $this->postJson("/api/v1/core/project/$id/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->as($manager);
        $this->postJson("/api/v1/core/project/$id/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();

        return $id;
    }

    private function projectHeader(string $name): array
    {
        return ['name' => $name, 'budget_year' => 2027, 'area_department_id' => Organization::setting('default_department_id'), 'location' => 'Fixture', 'classification' => 'capex', 'target_date' => '2027-03-01'];
    }

    private function upload(string $kind, int $id, int $version, string $purpose, string $reason)
    {
        return $this->post("/api/v1/core/$kind/$id/files", ['purpose' => $purpose, 'version' => $version, 'reason' => $reason, 'file' => UploadedFile::fake()->createWithContent('fixture.pdf', "%PDF-1.4\n%%EOF\n")], $this->key() + ['Accept' => 'application/json']);
    }
}
