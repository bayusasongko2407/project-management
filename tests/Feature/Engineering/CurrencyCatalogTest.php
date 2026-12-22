<?php

namespace Tests\Feature\Engineering;

use App\Engineering\CurrencyCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CoreProcurementFixtures;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class CurrencyCatalogTest extends TestCase
{
    use CoreProcurementFixtures, EngineeringRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureCoreWork();
        Process::fake();
        Storage::fake('local');
    }

    public function test_administrator_manages_versioned_currency_symbols_and_active_base(): void
    {
        $path = '/api/v1/core/settings/currencies';
        $admin = $this->coreActor('administrator');
        $this->coreAs($admin);
        $catalog = $this->getJson('/api/v1/core/settings')->assertOk()->assertJsonPath('data.currencies.version', 0)->json('data.currencies.value');
        $this->assertSame('Rp', collect($catalog)->firstWhere('code', 'IDR')['symbol']);
        $new = ['code' => 'THB', 'name' => 'Baht Thailand', 'symbol' => '฿', 'order' => 100, 'active' => true];
        $new += ['decimal_places' => 3, 'decimal_separator' => 'dot', 'group_separator' => 'comma'];
        $input = ['version' => 0, 'reason' => 'Fixture Mata Uang', 'value' => [...$catalog, $new]];
        $this->coreAs($this->coreActor('engineering_manager'));
        $this->putJson($path, $input, $this->coreKey())->assertForbidden();
        $this->coreAs($admin);
        $invalid = [...$input, 'value' => [...$catalog, array_replace($new, ['group_separator' => 'dot'])]];
        $this->putJson($path, $invalid, $this->coreKey())->assertUnprocessable()->assertJsonValidationErrors('value.'.count($catalog).'.group_separator');
        $duplicate = [...$input, 'value' => [...$input['value'], $new]];
        $this->putJson($path, $duplicate, $this->coreKey())->assertUnprocessable()->assertJsonValidationErrors('value');
        $this->putJson($path, $input, $this->coreKey())->assertOk()->assertJsonPath('data.version', 1);
        $this->putJson($path, $input, $this->coreKey())->assertConflict();
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.currency_symbols.THB', '฿')
            ->assertJsonPath('data.currency_formats.THB.decimal_places', 3)
            ->assertJsonPath('data.currency_formats.THB.group_separator', 'comma');
        $current = CurrencyCatalog::catalog()['value'];
        $withoutIdr = array_values(array_filter($current, fn ($currency) => $currency['code'] !== 'IDR'));
        $this->putJson($path, ['version' => 1, 'reason' => 'Invalid removal', 'value' => $withoutIdr], $this->coreKey())->assertUnprocessable();
        $inactiveIdr = array_map(fn ($currency) => $currency['code'] === 'IDR' ? [...$currency, 'active' => false] : $currency, $current);
        $this->putJson($path, ['version' => 1, 'reason' => 'Invalid deactivation', 'value' => $inactiveIdr], $this->coreKey())->assertUnprocessable();
        $edited = array_map(fn ($currency) => $currency['code'] === 'THB' ? [...$currency, 'symbol' => 'THB', 'active' => false] : $currency, $current);
        $this->putJson($path, ['version' => 1, 'reason' => 'Fixture edit', 'value' => $edited], $this->coreKey())->assertOk();
        $this->assertSame(false, collect(CurrencyCatalog::catalog()['value'])->firstWhere('code', 'THB')['active']);
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.currency_symbols.THB', 'THB');
        $this->putJson($path, ['version' => 2, 'reason' => 'Remove unused', 'value' => array_values(array_filter($edited, fn ($item) => $item['code'] !== 'THB'))], $this->coreKey())->assertOk();
        $this->assertDatabaseHas('engineering_audit', ['action' => 'configure_currencies']);
    }

    public function test_quantity_format_is_versioned_and_visible_to_engineering(): void
    {
        $path = '/api/v1/core/settings/quantity_format';
        $input = ['version' => 0, 'reason' => 'Fixture quantity format', 'value' => [
            'decimal_places' => 2, 'decimal_separator' => 'dot', 'group_separator' => 'comma',
        ]];
        $manager = $this->coreActor('engineering_manager');
        $this->coreAs($manager);
        $this->putJson($path, $input, $this->coreKey())->assertForbidden();
        $this->coreAs($this->coreActor('administrator'));
        $invalid = array_replace_recursive($input, ['value' => ['group_separator' => 'dot']]);
        $this->putJson($path, $invalid, $this->coreKey())->assertUnprocessable()->assertJsonValidationErrors('value.group_separator');
        $invalid = array_replace_recursive($input, ['value' => ['decimal_places' => 5]]);
        $this->putJson($path, $invalid, $this->coreKey())->assertUnprocessable()->assertJsonValidationErrors('value.decimal_places');
        $this->putJson($path, $input, $this->coreKey())->assertOk()->assertJsonPath('data.version', 1);
        $this->putJson($path, $input, $this->coreKey())->assertConflict();
        $this->getJson('/api/v1/core/settings')->assertOk()->assertJsonFragment(['key' => 'quantity_format', 'version' => 1, 'value' => $input['value']]);
        $this->coreAs($manager);
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.quantity_format', $input['value']);
        $this->assertDatabaseHas('engineering_audit', ['action' => 'configure_quantity_format']);
    }

    public function test_po_uses_active_currency_and_retains_historical_code_and_locked_rate(): void
    {
        $f = $this->coreProcurement();
        $this->coreAs($f['analyst']);
        $this->getJson($f['path'])->assertOk()->assertJsonFragment(['code' => 'USD', 'symbol' => 'US$']);
        $this->postJson($f['path'].'/orders', [...$f['input'], 'currency' => 'ZZZ'], $this->coreKey())->assertUnprocessable()->assertJsonValidationErrors('currency');
        $order = $this->coreOrder($f, ['currency' => 'USD', 'rate' => '15000', 'lines' => [['unit_price' => '10.25']]], false);
        $this->assertDatabaseHas('engineering_manual_orders', ['id' => $order, 'currency' => 'USD', 'rate' => '15000']);
        $this->coreAs($this->coreActor('administrator'));
        $path = '/api/v1/core/settings/currencies';
        $catalog = CurrencyCatalog::catalog()['value'];
        $withoutUsd = array_values(array_filter($catalog, fn ($currency) => $currency['code'] !== 'USD'));
        $this->putJson($path, ['version' => 0, 'reason' => 'Remove used currency', 'value' => $withoutUsd], $this->coreKey())->assertConflict();
        $disabled = array_map(fn ($currency) => $currency['code'] === 'USD' ? [...$currency, 'active' => false, 'symbol' => '$US'] : $currency, $catalog);
        $this->putJson($path, ['version' => 0, 'reason' => 'Deactivate used currency', 'value' => $disabled], $this->coreKey())->assertOk();
        $this->coreAs($f['analyst']);
        $this->postJson($f['path'].'/orders', [...$f['input'], 'number' => 'PO-NEW', 'currency' => 'USD', 'rate' => '15000'], $this->coreKey())->assertUnprocessable()->assertJsonValidationErrors('currency');
        $input = array_replace_recursive($f['input'], ['version' => 1, 'currency' => 'USD', 'rate' => '15000', 'lines' => [['unit_price' => '10.25']]]);
        $this->patchJson($f['path']."/orders/$order", $input, $this->coreKey())->assertOk();
        $this->coreDecision($f, $order, 'approve', 2)->assertOk();
        $this->coreRead($f)->assertJsonPath('data.orders.0.currency', 'USD')->assertJsonPath('data.orders.0.lines.0.amount', '102.50')->assertJsonPath('data.actual_idr', '1537500');
        $this->assertSame('15000.00000000', (string) DB::table('engineering_manual_orders')->where('id', $order)->value('rate'));
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.currency_symbols.USD', '$US');
        $this->coreAs($f['member']);
        $this->getJson($f['path'])->assertOk()->assertJsonMissingPath('data.actual_idr')->assertJsonMissingPath('data.currencies');
    }
}
