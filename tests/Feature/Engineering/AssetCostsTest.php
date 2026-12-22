<?php

namespace Tests\Feature\Engineering;

use App\Engineering\AssetCosts;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\Support\AssetCostFixtures;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\Support\PoCostFixtures;
use Tests\TestCase;

final class AssetCostsTest extends TestCase
{
    use EngineeringRefreshDatabase, PoCostFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
        Process::fake();
        Storage::fake('local');
    }

    public function test_shared_source_cap_replay_version_release_and_actual_remain_consistent(): void
    {
        $f = $this->assetsFixture();
        $second = $this->createAsset($f);
        $this->as($f['officer']);
        $source = $this->getJson('/api/v1/projects/'.$f['project']->id.'/asset-cost-sources')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.actual_idr', '120')->json('data.0');
        $this->assertArrayNotHasKey('document_id', $source);
        $this->assertArrayNotHasKey('vendor', $source);
        $input = $this->allocationInput($f, '80');
        $key = $this->key();
        $response = $this->postJson('/api/v1/assets/'.$f['asset'].'/costs', $input, $key)->assertOk()->assertJsonPath('data.cost_version', 1)->json();
        $this->postJson('/api/v1/assets/'.$f['asset'].'/costs', $input, $key)->assertExactJson($response);
        $this->allocate($f, '90')->assertConflict();
        $other = [...$f, 'asset' => $second['asset'], 'asset_version' => $second['asset_version']];
        $this->allocate($other, '50')->assertUnprocessable()->assertJsonValidationErrors('allocations.0.amount_idr');
        $this->allocate($other, '40')->assertOk();
        $this->as($f['officer']);
        $this->getJson('/api/v1/projects/'.$f['project']->id.'/asset-cost-summary')->assertOk()->assertJsonPath('data.allocated_idr', '120')->assertJsonPath('data.available_idr', '0');
        $this->allocate($f, '30', 1)->assertOk()->assertJsonPath('data.cost_version', 2);
        $this->allocate($f, null, 2)->assertOk()->assertJsonPath('data.status', 'unallocated');
        $this->allocate($other, '120', 1)->assertOk();
        $this->summary($f)->assertJsonPath('data.actual_idr', '120');
        $this->assertSame('120', DB::table('engineering_asset_cost_allocations')->sum('amount_idr'));
        $this->assertDatabaseCount('engineering_cost_entries', 1);
        $this->as($f['officer']);
        $this->getJson('/api/v1/assets/'.$f['asset'].'/costs/history?per_page=1')->assertOk()->assertJsonPath('meta.total', 3)->assertJsonPath('data.0.kind', 'allocation')->assertJsonPath('data.0.snapshot.allocations', []);
    }

    public function test_independent_cost_verification_preserves_technical_verification_and_audited_basis(): void
    {
        $f = $this->assetsFixture();
        $this->allocate($f, '100')->assertOk();
        $review = $this->review($f)->assertOk()->assertJsonPath('data.status', 'pending_verification')->assertJsonPath('data.can_verify', false)->json('data');
        $this->verifyCosts($f, $review, $f['officer'])->assertForbidden();
        $stale = [...$review, 'basis_hash' => str_repeat('a', 64)];
        $this->verifyCosts($f, $stale, $f['verifier'])->assertConflict();
        $this->as($f['verifier']);
        $input = $this->verificationInput($f, $review);
        $key = $this->key();
        $result = $this->postJson('/api/v1/assets/'.$f['asset'].'/costs/verify', $input, $key)->assertCreated()->assertJsonPath('data.status', 'verified')->json();
        $this->postJson('/api/v1/assets/'.$f['asset'].'/costs/verify', $input, $key)->assertExactJson($result);
        $this->verifyCosts($f, $review, $f['verifier'])->assertConflict();
        $this->review($f)->assertJsonPath('data.status', 'verified');
        $this->assertDatabaseHas('engineering_assets', ['id' => $f['asset'], 'status' => 'verified', 'version' => $f['asset_version']]);
        $this->assertDatabaseCount('engineering_asset_cost_verifications', 1);
        $stored = DB::table('engineering_asset_cost_verifications')->first();
        $this->assertSame(hash('sha256', $stored->snapshot), $stored->basis_hash);
        $this->as($f['leader']);
        $this->getJson('/api/v1/notifications/workflows')->assertOk()->assertJsonFragment(['event' => 'verify_asset_cost']);
    }

    public function test_pending_or_rejected_po_does_not_change_verified_basis_but_approved_revision_does(): void
    {
        $f = $this->assetsFixture();
        $this->allocate($f, '80')->assertOk();
        $review = $this->review($f)->json('data');
        $this->verifyCosts($f, $review, $f['verifier'])->assertCreated();
        $this->assertSame(4, $this->propose($f, '150', 3)['version']);
        $this->review($f)->assertJsonPath('data.status', 'verified');
        $this->assertSame('rejected', $this->decide($f, 4, 'reject')['status']);
        $this->review($f)->assertJsonPath('data.status', 'verified');
        $this->assertSame(6, $this->propose($f, '150', 5)['version']);
        $this->assertSame('approved', $this->decide($f, 6)['status']);
        $new = $this->review($f)->assertJsonPath('data.status', 'source_changed')->assertJsonPath('data.allocations.0.source.actual_idr', '150')->json('data');
        $this->verifyCosts($f, $review, $f['verifier'])->assertConflict();
        $this->assertDatabaseCount('engineering_asset_cost_source_events', 1);
        AssetCosts::sourceChanged([$f['project']->id], (int) $f['po'], (int) $new['allocations'][0]['source']['source_event_id'], $f['manager']);
        $this->assertDatabaseCount('engineering_asset_cost_source_events', 1);
        $this->verifyCosts($f, $new, $f['verifier'])->assertCreated();
        $this->review($f)->assertJsonPath('data.status', 'verified');
        $this->assertDatabaseCount('engineering_asset_cost_verifications', 2);
        $this->as($f['officer']);
        $this->getJson('/api/v1/assets/'.$f['asset'].'/costs/history?per_page=100')->assertOk()->assertJsonPath('meta.total', 4)->assertJsonFragment(['kind' => 'source_change']);
        $sourceEvent = DB::table('engineering_asset_cost_source_events')->first();
        $this->assertSame(hash('sha256', $sourceEvent->snapshot), $sourceEvent->snapshot_hash);
        $this->as($f['officer']);
        $this->getJson('/api/v1/notifications/workflows')->assertOk()->assertJsonFragment(['event' => 'asset_cost_source_changed']);
    }

    public function test_po_decrease_and_cancellation_flag_discrepancy_without_erasing_asset_values(): void
    {
        $f = $this->assetsFixture();
        $this->allocate($f, '100')->assertOk();
        $review = $this->review($f)->json('data');
        $this->verifyCosts($f, $review, $f['verifier'])->assertCreated();
        $this->assertSame(4, $this->propose($f, '60', 3)['version']);
        $this->assertSame('approved', $this->decide($f, 4)['status']);
        $review = $this->review($f)->assertJsonPath('data.status', 'overallocated')->assertJsonPath('data.total_idr', '100')->json('data');
        $this->verifyCosts($f, $review, $f['verifier'])->assertConflict();
        $f['event'] = $review['allocations'][0]['source']['source_event_id'];
        $this->allocate($f, '60', 1)->assertOk();
        $review = $this->review($f)->json('data');
        $this->verifyCosts($f, $review, $f['verifier'])->assertCreated();
        $this->cancel($f, 5);
        $this->assertDatabaseHas('engineering_purchase_orders', ['id' => $f['po'], 'cancelled' => true]);
        $this->review($f)->assertJsonPath('data.status', 'invalid_source')->assertJsonPath('data.total_idr', '60');
        $this->allocate($f, null, 2)->assertOk();
        $this->summary($f)->assertJsonPath('data.actual_idr', '0');
        $this->assertDatabaseCount('engineering_asset_cost_verifications', 2);
    }

    public function test_eligibility_denies_unapproved_or_stale_po_and_outside_project_ids(): void
    {
        $f = $this->assetsFixture(approvedPo: false);
        $this->allocate($f, '50')->assertConflict();
        $this->assertSame('approved', $this->decide($f, 2)['status']);
        $f['event'] = DB::table('engineering_po_cost_events')->where('action', 'approve')->value('id');
        $this->allocate($f, '50')->assertOk();
        $this->assertSame(4, $this->propose($f, '130', 3)['version']);
        $this->assertSame('approved', $this->decide($f, 4)['status']);
        $this->allocate($f, '60', 1)->assertConflict();
        $f['event'] = DB::table('engineering_po_cost_events')->where('action', 'approve')->orderByDesc('id')->value('id');
        $other = $this->fixture(budgetYear: 2027);
        $this->as($f['officer']);
        $input = $this->allocationInput($f, '60', 1);
        $input['allocations'][0]['allocation_id'] = $other['allocation'];
        $this->postJson('/api/v1/assets/'.$f['asset'].'/costs', $input, $this->key())->assertNotFound();
        $this->getJson('/api/v1/projects/'.$other['project']->id.'/asset-cost-sources')->assertNotFound();
    }

    public function test_read_and_write_scope_hides_costs_from_ea_client_member_and_unassigned_leader(): void
    {
        $f = $this->assetsFixture();
        $this->allocate($f, '80')->assertOk();
        foreach (['administrator', 'client', 'engineering_administration', 'project_member'] as $role) {
            $this->as($this->actor($role));
            $this->getJson('/api/v1/assets/'.$f['asset'].'/costs')->assertForbidden();
            $this->getJson('/api/v1/assets/'.$f['asset'].'/costs/history')->assertForbidden();
            $this->getJson('/api/v1/projects/'.$f['project']->id.'/asset-cost-sources')->assertForbidden();
            $this->postJson('/api/v1/assets/'.$f['asset'].'/costs', $this->allocationInput($f, '50'), $this->key())->assertForbidden();
        }
        $this->as($this->actor('project_leader'));
        $this->getJson('/api/v1/assets/'.$f['asset'].'/costs')->assertNotFound();
        foreach ([$f['leader'], $f['manager'], $f['analyst'], $this->assignedAssetOfficer($f)] as $actor) {
            $this->as($actor);
            $this->getJson('/api/v1/assets/'.$f['asset'].'/costs')->assertOk();
        }
        $this->as($f['officer']);
        $this->getJson('/api/v1/files/'.DB::table('engineering_purchase_orders')->where('id', $f['po'])->value('document_id'))->assertNotFound();
    }

    public function test_cost_verification_requires_technical_verification_proof_and_valid_amount_fields(): void
    {
        $f = $this->assetsFixture(technical: false);
        $input = $this->allocationInput($f, '50');
        $this->as($f['officer']);
        foreach (['0', '-1', '1.50', '01', '100000000000000000000000'] as $amount) {
            $this->postJson('/api/v1/assets/'.$f['asset'].'/costs', [...$input, 'allocations' => [[...$input['allocations'][0], 'amount_idr' => $amount]]], $this->key())->assertUnprocessable();
        }
        $this->allocate($f, '50')->assertOk();
        $review = $this->review($f)->json('data');
        $this->verifyCosts($f, $review, $f['verifier'])->assertConflict();
        $this->as($f['verifier']);
        $this->postJson('/api/v1/assets/'.$f['asset'].'/verify', ['version' => $f['asset_version'], 'document_id' => $f['proof']], $this->key())->assertOk();
        $f['asset_version']++;
        $review = $this->review($f)->json('data');
        $this->as($f['verifier']);
        $this->postJson('/api/v1/assets/'.$f['asset'].'/costs/verify', [...$this->verificationInput($f, $review), 'document_id' => 999999], $this->key())->assertUnprocessable();
        $this->verifyCosts($f, $review, $f['verifier'])->assertCreated();
    }

    public function test_ledger_tampering_is_flagged_and_never_used_as_eligible_cost(): void
    {
        $f = $this->assetsFixture();
        $this->allocate($f, '80')->assertOk();
        DB::table('engineering_cost_entries')->update(['delta_idr' => '500']);
        $this->review($f)->assertJsonPath('data.status', 'invalid_source')->assertJsonPath('data.total_idr', '80');
        $this->allocate($f, '90', 1)->assertConflict();
        $this->allocate($f, null, 1)->assertOk();
    }

    public function test_failed_allocation_transaction_restores_values_versions_and_history(): void
    {
        $f = $this->assetsFixture();
        $this->allocate($f, '80')->assertOk();
        $this->withoutExceptionHandling();
        $armed = true;
        DB::listen(function ($q) use (&$armed) {
            if ($armed && str_starts_with($q->sql, 'insert into `engineering_asset_cost_events`')) {
                $armed = false;
                throw new \RuntimeException('Injected asset allocation failure');
            }
        });
        try {
            $this->allocate($f, '90', 1);
            $this->fail('Expected injected failure');
        } catch (\RuntimeException $e) {
            $this->assertSame('Injected asset allocation failure', $e->getMessage());
        }
        $armed = false;
        $this->review($f)->assertJsonPath('data.cost_version', 1)->assertJsonPath('data.total_idr', '80');
        $this->assertDatabaseCount('engineering_asset_cost_events', 1);
        $this->assertDatabaseCount('engineering_asset_cost_allocations', 1);
        $this->summary($f)->assertJsonPath('data.actual_idr', '120');
    }

    public function test_technical_corrector_cannot_verify_value_and_missing_ledger_remains_visible(): void
    {
        $f = $this->assetsFixture(technical: false);
        $this->as($f['verifier']);
        $this->patchJson('/api/v1/assets/'.$f['asset'], ['version' => 2, 'location' => 'Corrected fixture', 'reason' => 'Technical correction fixture'], $this->key())->assertOk();
        $corrector = $f['verifier'];
        $f['verifier'] = $this->assignedAssetOfficer($f);
        $this->as($f['verifier']);
        $this->postJson('/api/v1/assets/'.$f['asset'].'/verify', ['version' => 3, 'document_id' => $f['proof']], $this->key())->assertOk();
        $f['asset_version'] = 4;
        $this->allocate($f, '80')->assertOk();
        $review = $this->review($f)->json('data');
        $this->verifyCosts($f, $review, $corrector)->assertForbidden();
        $this->verifyCosts($f, $review, $f['verifier'])->assertCreated();
        DB::table('engineering_cost_entries')->delete();
        $this->review($f)->assertJsonPath('data.status', 'invalid_source');
        $this->as($f['officer']);
        $this->getJson('/api/v1/projects/'.$f['project']->id.'/asset-cost-summary')->assertOk()->assertJsonPath('data.allocated_idr', '80')->assertJsonPath('data.invalid_sources', 1);
    }

    use AssetCostFixtures;
}
