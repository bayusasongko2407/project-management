<?php

namespace Tests\Feature\Engineering;

use App\Engineering\ProjectCloseout;
use App\Models\EngineeringProject;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\Support\AssetCostFixtures;
use Tests\Support\CoreProcurementFixtures;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\Support\PoCostFixtures;
use Tests\TestCase;

final class CloseoutCostRulesTest extends TestCase
{
    use AssetCostFixtures, CoreProcurementFixtures, EngineeringRefreshDatabase, PoCostFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
        Storage::fake('local');
        Process::fake();
    }

    public function test_physical_delivery_and_ledger_mismatch_are_never_deferrable(): void
    {
        $f = $this->assetsFixture();
        $review = ProjectCloseout::evaluate($f['project']->fresh());
        $this->assertContains('delivery_outstanding', $review['blockers']);
        $this->assertNotContains('ledger_not_reconciled', $review['blockers']);
        DB::table('engineering_cost_entries')->where('project_id', $f['project']->id)->update(['delta_idr' => '119']);
        $this->assertContains('ledger_not_reconciled', ProjectCloseout::evaluate($f['project']->fresh())['blockers']);
    }

    public function test_asset_value_overallocation_blocks_but_unfinalized_value_is_an_explicit_exception(): void
    {
        $f = $this->assetsFixture();
        $this->allocate($f, '120')->assertOk();
        $review = ProjectCloseout::evaluate($f['project']->fresh());
        $this->assertContains('asset:'.$f['asset'], array_column($review['deferrable'], 'key'));
        DB::table('engineering_asset_cost_allocations')->where('asset_id', $f['asset'])->update(['amount_idr' => '121']);
        $this->assertContains('asset_value_discrepancy', ProjectCloseout::evaluate($f['project']->fresh())['blockers']);
    }

    public function test_manual_material_is_nondeferrable_until_quantities_and_decisions_reconcile(): void
    {
        $this->configureCoreWork();
        $f = $this->coreProcurement();
        $project = EngineeringProject::findOrFail($f['project']);
        $this->assertContains('spp_outstanding', ProjectCloseout::evaluate($project)['blockers']);
        $order = $this->coreOrder($f, approve: false);
        $this->assertContains('po_decision_pending', ProjectCloseout::evaluate($project)['blockers']);
        $this->coreDecision($f, $order, 'approve', 1)->assertOk();
        $this->assertContains('delivery_outstanding', ProjectCloseout::evaluate($project)['blockers']);
        $receipt = $this->coreMovement($f, $order, $this->coreMovementInput($f, '11'));
        $this->assertContains('receipts_pending', ProjectCloseout::evaluate($project)['blockers']);
        $this->coreVerify($f, $order, $receipt)->assertOk();
        $this->assertContains('delivery_outstanding', ProjectCloseout::evaluate($project)['blockers']);
        $return = $this->coreMovement($f, $order, $this->coreMovementInput($f, '1', 'return', 'RET1'));
        $this->coreVerify($f, $order, $return)->assertOk();
        $blockers = ProjectCloseout::evaluate($project)['blockers'];
        foreach (['spp_outstanding', 'po_decision_pending', 'delivery_outstanding', 'receipts_pending'] as $blocker) {
            $this->assertNotContains($blocker, $blockers);
        }
        $this->coreRead($f)->assertJsonPath('data.actual_idr', '1000');
    }
}
