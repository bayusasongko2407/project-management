<?php

namespace Tests\Feature\Engineering;

use App\Engineering\ManualProcurement;
use App\Engineering\MaterialUnits;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CoreProcurementFixtures;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class PoCostLedgerTest extends TestCase
{
    use CoreProcurementFixtures, EngineeringRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureCoreWork();
        Process::fake();
        Storage::fake('local');
    }

    public function test_manual_po_uses_master_units_and_preserves_document_history(): void
    {
        $f = $this->coreProcurement();
        $admin = $this->coreActor('administrator');
        $settings = '/api/v1/core/settings/material_units';
        $base = MaterialUnits::catalog()['value'];
        $drum = ['code' => 'DRUM', 'name' => 'Drum', 'group' => 'Kemasan', 'order' => 100, 'active' => true];
        $this->coreAs($admin);
        $this->putJson($settings, ['version' => 0, 'value' => [...$base, $drum], 'reason' => 'Fixture unit'], $this->coreKey())->assertOk();
        $this->coreAs($f['analyst']);
        $this->getJson($f['path'])->assertOk()->assertJsonFragment($drum);
        $input = $f['input'];
        $input['lines'][0]['allocations'] = [];
        $input['lines'][0]['unlinked_reason'] = 'Official unlinked line';
        $input['lines'][0]['unit'] = 'UNKNOWN';
        $this->postJson($f['path'].'/orders', $input, $this->coreKey())->assertUnprocessable()->assertJsonValidationErrors('lines.0.unit');
        $input['lines'][0]['unit'] = 'DRUM';
        $id = $this->postJson($f['path'].'/orders', $input, $this->coreKey())->assertCreated()->json('data.id');

        $this->coreAs($admin);
        $this->putJson($settings, ['version' => 1, 'value' => $base, 'reason' => 'Remove used unit'], $this->coreKey())->assertConflict();
        $disabled = [...$drum, 'active' => false];
        $base = array_map(fn ($unit) => $unit['code'] === 'PCS' ? [...$unit, 'active' => false] : $unit, $base);
        $this->putJson($settings, ['version' => 1, 'value' => [...$base, $disabled], 'reason' => 'Disable used units'], $this->coreKey())->assertOk();
        $this->coreAs($f['analyst']);
        $choices = $this->getJson($f['path'])->assertOk()->json('data.material_units');
        $this->assertNotContains('DRUM', array_column($choices, 'code'));
        $this->assertNotContains('PCS', array_column($choices, 'code'));
        $this->postJson($f['path'].'/orders', [...$input, 'number' => 'PO-NEW'], $this->coreKey())->assertUnprocessable()->assertJsonValidationErrors('lines.0.unit');
        $this->patchJson($f['path']."/orders/$id", [...$input, 'version' => 1], $this->coreKey())->assertOk();
        $input['lines'][0]['unit'] = 'SET';
        $this->patchJson($f['path']."/orders/$id", [...$input, 'version' => 2], $this->coreKey())->assertOk();
        $this->coreAs($admin);
        $this->putJson($settings, ['version' => 2, 'value' => $base, 'reason' => 'Remove historical unit'], $this->coreKey())->assertConflict();

        $order = $this->coreOrder($f, ['number' => 'PO-LINKED']);
        $receipt = $this->coreMovement($f, $order, $this->coreMovementInput($f, '10'));
        $this->coreVerify($f, $order, $receipt)->assertOk();
        $this->coreRead($f)->assertJsonFragment(['unit' => 'PCS', 'received' => '10.0000']);
    }

    public function test_manual_actual_uses_only_approved_versions_and_replay_does_not_duplicate_cost(): void
    {
        $f = $this->coreProcurement();
        $order = $this->coreOrder($f, approve: false);
        $this->coreRead($f)->assertJsonPath('data.actual_idr', null);
        $key = $this->coreKey();
        $saved = $this->coreDecision($f, $order, 'approve', 1, $key)->assertOk()->json();
        $this->coreDecision($f, $order, 'approve', 1, $key)->assertExactJson($saved);
        $this->coreRead($f)->assertJsonPath('data.actual_idr', '1000');
        $this->coreDecision($f, $order, 'return', 2)->assertOk();
        $this->coreRead($f)->assertJsonPath('data.actual_idr', null);
        $this->coreAs($f['analyst']);
        $input = array_replace_recursive($f['input'], ['version' => 3, 'lines' => [['unit_price' => '120']]]);
        $this->patchJson($f['path']."/orders/$order", $input, $this->coreKey())->assertOk();
        $this->coreDecision($f, $order, 'approve', 4)->assertOk();
        $this->coreRead($f)->assertJsonPath('data.actual_idr', '1200')->assertJsonPath('data.orders.0.version', 5);
        $this->getJson($f['path']."/orders/$order/history")->assertOk()->assertJsonPath('meta.total', 5);
        $this->assertDatabaseCount(ManualProcurement::ORDERS, 1);
        $this->assertDatabaseCount('engineering_cost_entries', 0);
    }

    public function test_manual_net_vat_fx_half_up_and_year_of_issue_are_explicit(): void
    {
        $f = $this->coreProcurement();
        $this->coreOrder($f, ['currency' => 'USD', 'rate' => '15000.05', 'lines' => [['unit_price' => '1.01', 'discount' => '0.10', 'extra' => '0.02', 'vat' => '0.03', 'vat_noncreditable' => true]]]);
        // Net USD 10.05, conversion rounds IDR 150750.5025 to 150751.
        $this->coreRead($f)->assertJsonPath('data.orders.0.lines.0.amount', '10.05')->assertJsonPath('data.actual_idr', '150751');
        $this->getJson('/api/v1/dashboard/financial?year=2026')->assertOk()->assertJsonPath('data.actual_idr', '150751.00');
        $this->getJson('/api/v1/dashboard/financial?year=2027')->assertOk()->assertJsonPath('data.actual_idr', null);
        $this->coreAs($f['analyst']);
        $this->postJson($f['path'].'/orders', array_replace($f['input'], ['number' => 'PO-BAD-RATE', 'rate' => '2']), $this->coreKey())->assertUnprocessable()->assertJsonValidationErrors('terms.rate');
    }

    public function test_manual_actual_preserves_rab_and_yearly_budget_and_does_not_claim_complete_forecast(): void
    {
        $f = $this->coreProcurement();
        $rab = DB::table('engineering_material_versions')->get()->toJson();
        $budget = DB::table('engineering_official_budgets')->get()->toJson();
        $this->coreOrder($f, ['lines' => [['unit_price' => '999']]]);
        $this->coreRead($f)->assertJsonPath('data.actual_idr', '9990');
        $this->getJson('/api/v1/dashboard/financial?year=2026')->assertOk()->assertJsonPath('data.actual_idr', '9990.00')->assertJsonPath('data.available_idr', null);
        $this->assertSame($rab, DB::table('engineering_material_versions')->get()->toJson());
        $this->assertSame($budget, DB::table('engineering_official_budgets')->get()->toJson());
    }

    public function test_manual_po_requires_approved_spp_and_independent_manager(): void
    {
        $f = $this->coreProcurement(false);
        $this->coreAs($f['analyst']);
        $this->postJson($f['path'].'/orders', $f['input'], $this->coreKey())->assertUnprocessable()->assertJsonValidationErrors('lines.0.allocations.0.spp_item_id');
        $this->assertDatabaseCount(ManualProcurement::ORDERS, 0);
        $this->coreAs($f['manager']);
        $detail = $this->getJson($f['materials'].'/spp/'.$f['spp'])->assertOk()->json('data');
        $this->postJson($f['materials'].'/spp/'.$f['spp'].'/action', ['version' => 1, 'action' => 'approve', 'content_hash' => $detail['content_hash'], 'reason' => 'Approved'], $this->coreKey())->assertOk();
        $order = $this->coreOrder($f, approve: false);
        $f['analyst']->assignRole('engineering_manager');
        $this->coreAs($f['analyst']);
        $this->postJson($f['path']."/orders/$order/decision", ['version' => 1, 'action' => 'approve', 'reason' => 'Self decision'], $this->coreKey())->assertForbidden();
        $this->coreDecision($f, $order, 'approve', 1)->assertOk();
    }

    public function test_cancellation_releases_coverage_and_reverses_actual_once(): void
    {
        $f = $this->coreProcurement();
        $order = $this->coreOrder($f);
        $this->coreRead($f)->assertJsonPath('data.spp_items.0.remaining', '0.0000');
        $key = $this->coreKey();
        $saved = $this->coreDecision($f, $order, 'cancel', 2, $key)->assertOk()->json();
        $this->coreDecision($f, $order, 'cancel', 2, $key)->assertExactJson($saved);
        $this->coreDecision($f, $order, 'cancel', 2)->assertConflict();
        $this->coreRead($f)->assertJsonPath('data.spp_items.0.remaining', '10.0000')->assertJsonPath('data.actual_idr', null)->assertJsonPath('data.orders.0.status', 'cancelled');
        $this->getJson($f['path']."/orders/$order/history")->assertOk()->assertJsonPath('meta.total', 3);
    }

    public function test_receipt_return_and_cancellation_reconcile_without_second_actual(): void
    {
        $f = $this->coreProcurement();
        $order = $this->coreOrder($f);
        $receipt = $this->coreMovement($f, $order, $this->coreMovementInput($f, '6'));
        $this->coreDecision($f, $order, 'cancel', 2)->assertConflict();
        $this->coreVerify($f, $order, $receipt)->assertOk();
        $this->coreDecision($f, $order, 'cancel', 2)->assertConflict();
        $return = $this->coreMovement($f, $order, $this->coreMovementInput($f, '6', 'return', 'RET1'));
        $this->coreVerify($f, $order, $return)->assertOk();
        $this->coreRead($f)->assertJsonPath('data.orders.0.lines.0.received', '0.0000')->assertJsonPath('data.actual_idr', '1000');
        $this->coreDecision($f, $order, 'cancel', 2)->assertOk();
        $this->coreRead($f)->assertJsonPath('data.actual_idr', null);
    }

    public function test_pending_or_returned_po_cannot_receive_material(): void
    {
        $f = $this->coreProcurement();
        $order = $this->coreOrder($f, approve: false);
        $this->coreAs($f['member']);
        $this->postJson($f['path']."/orders/$order/receipts", $this->coreMovementInput($f, '1'), $this->coreKey())->assertConflict();
        $this->coreDecision($f, $order, 'return', 1)->assertOk();
        $this->coreAs($f['member']);
        $this->postJson($f['path']."/orders/$order/receipts", $this->coreMovementInput($f, '1'), $this->coreKey())->assertConflict();
        $this->assertDatabaseCount(ManualProcurement::RECEIPTS, 0);
    }

    public function test_unknown_spp_estimate_and_unsynced_forecast_remain_unknown(): void
    {
        $f = $this->coreProcurement();
        $this->coreRead($f)->assertJsonPath('data.actual_idr', null);
        $this->getJson('/api/v1/dashboard/financial?year=2027')->assertOk()->assertJsonPath('data.recorded_spp_unknown_items', 1)->assertJsonPath('data.forecast_idr', null);
        $this->coreOrder($f);
        $this->coreRead($f)->assertJsonPath('data.spp_items.0.ordered', '10.0000');
        $this->getJson('/api/v1/dashboard/financial?year=2026')->assertOk()->assertJsonPath('data.forecast_idr', null);
    }

    public function test_cost_and_evidence_access_are_scoped_and_legacy_routes_stay_disabled(): void
    {
        $f = $this->coreProcurement();
        $order = $this->coreOrder($f);
        $this->coreAs($f['member']);
        $this->getJson($f['path'])->assertOk()->assertJsonMissingPath('data.actual_idr')->assertJsonMissingPath('data.orders.0.lines.0.unit_price');
        $this->getJson($f['path']."/orders/$order/history")->assertForbidden();
        $this->coreAs($this->coreActor('client'));
        $this->getJson($f['path'])->assertForbidden();
        $this->coreAs($this->coreActor('project_leader'));
        $this->getJson($f['path'])->assertOk()->assertJsonMissingPath('data.orders.0.evidence_id')
            ->assertJsonMissingPath('data.actual_idr')->assertJsonMissingPath('data.orders.0.lines.0.unit_price');
        $history = $this->getJson($f['path']."/orders/$order/history")->assertOk()->json('data');
        $recorded = collect($history)->firstWhere('action', 'manual_procurement_recorded')['changes']['after'];
        $this->assertArrayNotHasKey('rate', $recorded);
        $this->assertArrayNotHasKey('total_idr', $recorded);
        $this->assertArrayNotHasKey('unit_price', json_decode($recorded['lines'], true)[0]);
        $this->coreAs($this->coreActor('administrator'));
        $this->getJson($f['path'])->assertOk()->assertJsonPath('data.actual_idr', '1000')->assertJsonMissingPath('data.orders.0.evidence_id');
        $this->getJson('/api/v1/purchase-orders')->assertServiceUnavailable();
    }

    public function test_validation_duplicate_and_failed_transaction_leave_no_partial_order(): void
    {
        $f = $this->coreProcurement();
        $this->coreAs($f['analyst']);
        $this->postJson($f['path'].'/orders', array_replace_recursive($f['input'], ['lines' => [['quantity' => '9']]]), $this->coreKey())->assertUnprocessable()->assertJsonValidationErrors('lines.0.quantity');
        $this->assertDatabaseCount(ManualProcurement::ORDERS, 0);
        $armed = true;
        DB::listen(function ($query) use (&$armed) {
            if ($armed && str_starts_with($query->sql, 'insert into `engineering_audit`')) {
                $armed = false;
                throw new \RuntimeException('Injected PO audit failure');
            }
        });
        $this->withoutExceptionHandling();
        try {
            $this->postJson($f['path'].'/orders', $f['input'], $this->coreKey());
            $this->fail('Expected injected failure');
        } catch (\RuntimeException $e) {
            $this->assertSame('Injected PO audit failure', $e->getMessage());
        }
        $armed = false;
        $this->withExceptionHandling();
        $this->assertDatabaseCount(ManualProcurement::ORDERS, 0);
        $this->coreOrder($f);
        $this->coreAs($f['analyst']);
        $this->postJson($f['path'].'/orders', $f['input'], $this->coreKey())->assertConflict();
        $this->assertDatabaseCount(ManualProcurement::ORDERS, 1);
    }

    public function test_separate_projects_cannot_share_unverified_evidence_or_spp_items(): void
    {
        $first = $this->coreProcurement();
        $second = $this->coreProcurement();
        $this->coreAs($second['analyst']);
        $this->postJson($second['path'].'/orders', array_replace($second['input'], ['evidence_id' => $first['proof']]), $this->coreKey())->assertNotFound();
        $this->postJson($second['path'].'/orders', array_replace_recursive($second['input'], ['lines' => [['allocations' => [['spp_item_id' => $first['sppItem']]]]]]), $this->coreKey())->assertUnprocessable()->assertJsonValidationErrors('lines.0.allocations.0.spp_item_id');
        $this->coreOrder($first);
        $this->coreOrder($second, ['lines' => [['unit_price' => '99']]]);
        $this->coreRead($first)->assertJsonPath('data.actual_idr', '1000');
        $this->coreRead($second)->assertJsonPath('data.actual_idr', '990');
    }

    public function test_legacy_cost_routes_remain_disabled_and_overreceipt_has_visible_reconciliation(): void
    {
        $f = $this->coreProcurement();
        $order = $this->coreOrder($f);
        $receipt = $this->coreMovement($f, $order, $this->coreMovementInput($f, '11'));
        $this->coreVerify($f, $order, $receipt)->assertOk();
        $this->coreRead($f)->assertJsonPath('data.orders.0.lines.0.remaining', '-1.0000')->assertJsonPath('data.orders.0.lines.0.reconciliation_required', true)->assertJsonPath('data.actual_idr', '1000');
        $this->getJson('/api/v1/projects/'.$f['project'].'/cost-summary?year=2026')->assertServiceUnavailable();
        $this->getJson('/api/v1/material-receipts')->assertServiceUnavailable();
        $this->assertDatabaseCount('engineering_cost_entries', 0);
    }
}
