<?php

namespace Tests\Feature\Engineering;

use App\Models\EngineeringProject;
use App\Models\EngineeringRequest;
use App\Models\EngineeringWbsNode;
use App\Models\User;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class ProjectAssetTest extends TestCase
{
    use EngineeringRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
        Process::fake();
        Storage::fake('local');
    }

    public function test_asset_impact_controls_asset_only_project_access(): void
    {
        $leader = $this->actor('project_leader');
        $officer = $this->actor('engineering_fixed_asset');
        [$project, $node] = $this->project($leader);
        [$other] = $this->project($this->actor('project_leader'));
        $impact = "/api/v1/projects/$project->id/asset-impact";
        $input = ['version' => 0, 'status' => 'not_applicable', 'reason' => 'Pekerjaan pemeliharaan rutin'];
        $this->as($officer);
        $this->postJson('/api/v1/assets', $this->entry($project), $this->key())->assertNotFound();
        $this->postJson($impact, $input, $this->key())->assertForbidden();
        $this->getJson('/api/v1/asset-projects')->assertOk()->assertJsonPath('meta.total', 0);

        $this->as($leader);
        $this->getJson($impact)->assertOk()->assertJsonPath('data.status', 'unassessed')->assertJsonPath('data.can_assess', true);
        $this->postJson("/api/v1/projects/$other->id/asset-impact", $input, $this->key())->assertNotFound();
        $this->postJson($impact, [...$input, 'reason' => null], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $key = $this->key();
        $result = $this->postJson($impact, $input, $key)->assertOk()->assertJsonPath('data.version', 1)->json();
        $this->postJson($impact, $input, $key)->assertOk()->assertExactJson($result);
        $this->getJson($impact)->assertOk()->assertJsonPath('data.reason', $input['reason']);
        $this->postJson($impact, ['version' => 0, 'status' => 'applicable'], $this->key())->assertConflict();

        $this->as($officer);
        $this->getJson($impact)->assertNotFound();
        $this->getJson("/api/v1/projects/$project->id/asset-wbs")->assertNotFound();

        $this->as($leader);
        $this->postJson($impact, ['version' => 1, 'status' => 'applicable'], $this->key())->assertOk();
        $this->as($officer);
        $this->getJson('/api/v1/asset-projects')->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', (string) $project->id)->assertJsonMissingPath('data.0.client_id');
        $this->getJson($impact)->assertOk()->assertJsonPath('data.can_assess', false);
        $this->getJson("/api/v1/projects/$project->id/asset-wbs")->assertOk()->assertJsonPath('data.0.id', (string) $node->id);
        $this->getJson("/api/v1/projects/$other->id/asset-wbs")->assertNotFound();
        $this->getJson("/api/v1/projects/$project->id")->assertNotFound();
        $this->getJson('/api/v1/projects')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_asset_revision_evidence_and_independent_verification_are_scoped(): void
    {
        $leader = $this->actor('project_leader');
        $officer = $this->actor('engineering_fixed_asset');
        $editor = $this->actor('engineering_fixed_asset');
        $verifier = $this->actor('engineering_fixed_asset');
        [$project, $node] = $this->project($leader);
        [, $foreignNode] = $this->project($this->actor('project_leader'));
        $this->enable($leader, $project);
        $this->as($officer);
        $entry = $this->entry($project) + ['wbs_id' => $node->id];
        $this->postJson('/api/v1/assets', [...$entry, 'wbs_id' => $foreignNode->id], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('wbs_id');
        $this->postJson('/api/v1/assets', [...$entry, 'status' => 'verified'], $this->key())->assertUnprocessable();
        $key = $this->key();
        $response = $this->postJson('/api/v1/assets', $entry, $key)->assertCreated()->assertJsonPath('data.status', 'identified')->json();
        $id = $response['data']['id'];
        $this->postJson('/api/v1/assets', $entry, $key)->assertCreated()->assertExactJson($response);
        $this->postJson('/api/v1/assets', [...$entry, 'code' => 'aSt   001'], $this->key())->assertConflict();

        $path = "/api/v1/assets/$id";
        $proof = $this->upload($id, 1);
        $this->getJson($path)->assertOk()->assertJsonPath('data.wbs_id', (string) $node->id)
            ->assertJsonPath('data.version', 2)->assertJsonPath('data.can_verify', false);
        $this->as($editor);
        $edit = ['version' => 2, 'location' => 'Gudang B', 'reason' => 'Lokasi hasil inspeksi'];
        $this->patchJson($path, [...$edit, 'version' => 1], $this->key())->assertConflict();
        $this->patchJson($path, [...$edit, 'warranty_until' => '2000-01-01'], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('warranty_until');
        $this->patchJson($path, $edit, $this->key())->assertOk()->assertJsonPath('data.version', 3);
        $this->getJson($path.'/history')->assertOk()->assertJsonPath('data.0.before.location', $entry['location'])
            ->assertJsonPath('data.0.after.location', $edit['location'])->assertJsonPath('data.0.after.wbs_id', (string) $node->id)
            ->assertJsonPath('data.0.recorded_by.id', (string) $editor->id);
        $verify = ['version' => 3, 'document_id' => $proof];
        $this->postJson($path.'/verify', $verify, $this->key())->assertForbidden();
        $this->as($officer);
        $this->postJson($path.'/verify', $verify, $this->key())->assertForbidden();

        $this->as($leader);
        $this->getJson('/api/v1/files/'.$proof)->assertOk();
        $this->postJson($path.'/verify', $verify, $this->key())->assertForbidden();
        $this->postJson("/api/v1/projects/$project->id/asset-impact", [
            'version' => 1, 'status' => 'not_applicable', 'reason' => 'Uji penutupan',
        ], $this->key())->assertConflict();
        $outsider = $this->actor('project_leader');
        $this->as($outsider);
        $this->getJson($path)->assertNotFound();
        $this->getJson($path.'/history')->assertNotFound();
        $this->getJson('/api/v1/files/'.$proof)->assertNotFound();
        $this->getJson('/api/v1/assets?project_id='.$project->id)->assertOk()->assertJsonPath('meta.total', 0);
        $this->as($this->actor('administrator'));
        $this->getJson('/api/v1/assets')->assertForbidden();

        $this->as($verifier);
        $this->getJson($path)->assertOk()->assertJsonPath('data.can_verify', true);
        $this->postJson($path.'/verify', [...$verify, 'document_id' => 9999], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('document_id');
        $key = $this->key();
        $verified = $this->postJson($path.'/verify', $verify, $key)->assertOk()->assertJsonPath('data.status', 'verified')->json();
        $this->postJson($path.'/verify', $verify, $key)->assertOk()->assertExactJson($verified);
        $this->getJson($path)->assertOk()->assertJsonPath('data.verified_by.id', (string) $verifier->id)
            ->assertJsonPath('data.verification_document_id', $proof)->assertJsonPath('data.can_verify', false);
        $this->patchJson($path, [...$edit, 'version' => 4], $this->key())->assertConflict();
        $this->uploadRequest($id, 4)->assertConflict();
        $this->assertDatabaseCount('engineering_asset_revisions', 1);
        $this->assertDatabaseHas('engineering_audit', ['action' => 'verify_project_asset', 'entity_id' => $project->id]);
        $this->as($leader);
        $notice = $this->getJson('/api/v1/notifications/workflows')->assertOk()
            ->assertJsonPath('data.0.event', 'verify_project_asset')->json('data.0.id');
        $this->as($this->actor('client'));
        $this->postJson("/api/v1/notifications/workflows/$notice/read", [], $this->key())->assertNotFound();

    }

    public function test_asset_improvement_preserves_scope_of_its_verified_source(): void
    {
        $leader = $this->actor('project_leader');
        $otherLeader = $this->actor('project_leader');
        $officer = $this->actor('engineering_fixed_asset');
        $verifier = $this->actor('engineering_fixed_asset');
        [$project] = $this->project($leader);
        [$other] = $this->project($otherLeader);
        $this->enable($leader, $project);
        $this->enable($otherLeader, $other);
        $this->as($officer);
        $original = [...$this->entry($other), 'ready_on' => null];
        $id = $this->postJson('/api/v1/assets', $original, $this->key())->assertCreated()->json('data.id');
        $change = [...$this->entry($project), 'code' => 'MOD 001', 'improves_asset_id' => $id];
        $this->postJson('/api/v1/assets', $change, $this->key())->assertUnprocessable()
            ->assertJsonValidationErrors('improves_asset_id');
        $proof = $this->upload($id, 1);
        $this->as($verifier);
        $this->postJson("/api/v1/assets/$id/verify", ['version' => 2, 'document_id' => $proof], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('ready_on');
        $this->as($officer);
        $this->patchJson("/api/v1/assets/$id", [
            'version' => 2, 'reason' => 'Siap digunakan', 'ready_on' => now('Asia/Jakarta')->toDateString(),
        ], $this->key())->assertOk();
        $this->as($verifier);
        $this->postJson("/api/v1/assets/$id/verify", ['version' => 3, 'document_id' => $proof], $this->key())->assertOk();
        $this->as($officer);
        $improvement = $this->postJson('/api/v1/assets', $change, $this->key())->assertCreated()->json('data.id');
        $this->getJson("/api/v1/assets/$improvement")->assertOk()->assertJsonPath('data.kind', 'improvement')
            ->assertJsonPath('data.source_asset.id', $id);
        $this->as($leader);
        $this->getJson("/api/v1/assets/$improvement")->assertOk()->assertJsonPath('data.kind', 'improvement')
            ->assertJsonPath('data.source_asset', null);
        $this->getJson('/api/v1/assets?per_page=1')->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.source_asset', null);
        $this->getJson("/api/v1/assets/$id")->assertNotFound();
        $this->getJson('/api/v1/files/'.$proof)->assertNotFound();
    }

    private function project(User $leader): array
    {
        $client = $this->actor('client');
        $date = now('Asia/Jakarta')->toDateString();
        $request = EngineeringRequest::create([
            'number' => (string) Str::uuid(), 'requester_id' => $client->id, 'department' => 'Engineering',
            'title' => 'Fixture proyek aset', 'request_date' => $date, 'background' => 'Fixture', 'current_condition' => 'Fixture',
            'expected_condition' => 'Fixture', 'scope' => 'Fixture', 'location' => 'Plant', 'priority' => 'normal',
            'required_date' => $date, 'status' => 'approved',
        ]);
        $project = EngineeringProject::create([
            'code' => (string) Str::uuid(), 'request_id' => $request->id, 'client_id' => $client->id,
            'leader_id' => $leader->id, 'name' => 'Fixture proyek aset', 'department' => 'Engineering', 'location' => 'Plant',
            'classification' => 'capex', 'target_date' => $date, 'status' => 'planning',
        ]);
        $node = EngineeringWbsNode::create(['project_id' => $project->id, 'code' => '01', 'title' => 'Instalasi']);

        return [$project, $node];
    }

    private function entry(EngineeringProject $project): array
    {
        return [
            'project_id' => $project->id, 'code' => 'AST 001', 'name' => 'Motor fixture',
            'category' => 'Peralatan', 'location' => 'Gudang A', 'department' => 'Teknik',
            'model' => 'Fixture M1', 'serial' => 'Fixture S1', 'ready_on' => now('Asia/Jakarta')->toDateString(),
            'warranty_until' => now('Asia/Jakarta')->addYear()->toDateString(),
        ];
    }

    private function enable(User $leader, EngineeringProject $project): void
    {
        $this->as($leader);
        $this->postJson("/api/v1/projects/$project->id/asset-impact", [
            'version' => 0, 'status' => 'applicable',
        ], $this->key())->assertOk();
    }

    private function upload(string $id, int $version): string
    {
        return $this->uploadRequest($id, $version)->assertCreated()->json('data.id');
    }

    private function uploadRequest(string $id, int $version)
    {
        return $this->post('/api/v1/files', [
            'subject_type' => 'asset', 'subject_id' => $id, 'version' => $version,
            'file' => UploadedFile::fake()->createWithContent('fixture-asset.pdf', '%PDF-1.4 fixture'),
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
