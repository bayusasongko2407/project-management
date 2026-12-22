<?php

namespace Tests\Feature\Engineering;

use App\Models\User;
use Database\Seeders\EngineeringOrganizationSeeder;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Support\WorkManagementDatabase;
use Tests\TestCase;

final class MasterTransferTest extends TestCase
{
    use WorkManagementDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed([EngineeringRolesSeeder::class, EngineeringOrganizationSeeder::class]);
    }

    public function test_units_preview_export_and_atomic_import_keep_current_catalog_and_audit(): void
    {
        $this->actor('administrator');
        $path = '/api/v1/core/master/material_units';
        $header = 'code,name,group,order,active,version';
        $template = $this->get("$path/template")->assertOk()->streamedContent();
        $this->assertSame("\xEF\xBB\xBF$header\n", $template);
        $export = $this->get("$path/export")->assertOk()->streamedContent();
        $this->postJson("$path/preview", ['csv' => $export], $this->key())->assertOk()
            ->assertJsonPath('data.counts.unchanged', 6)->assertJsonPath('data.basis', null);

        $csv = "\xEF\xBB\xBF$header\nPCS,Potong,Jumlah,10,0,0\nDRUM,Drum,Volume,70,1,";
        $preview = $this->postJson("$path/preview", ['csv' => $csv], $this->key())->assertOk()
            ->assertJsonPath('data.counts.update', 1)->assertJsonPath('data.counts.create', 1)
            ->assertJsonPath('data.rows.0.before.active', true)->assertJsonPath('data.rows.0.after.active', false);
        $this->assertDatabaseMissing('engineering_settings', ['key' => 'material_units']);
        $this->postJson("$path/import", ['csv' => "$csv\nKG,Kilogram,Berat,20,1,0", 'basis' => $preview->json('data.basis'), 'reason' => 'Edited after preview'], $this->key())->assertConflict();

        $key = $this->key();
        $payload = ['csv' => $csv, 'basis' => $preview->json('data.basis'), 'reason' => 'Fixture impor satuan'];
        $saved = $this->postJson("$path/import", $payload, $key)->assertOk()->assertJsonPath('data.update', 1);
        $this->postJson("$path/import", $payload, $key)->assertOk()->assertExactJson($saved->json());
        $this->postJson("$path/import", $payload, $this->key())->assertConflict();
        $export = $this->get("$path/export")->assertOk()->streamedContent();
        $this->assertStringContainsString('PCS,Potong,Jumlah,10,0,1', $export);
        $this->assertStringContainsString('DRUM,Drum,Volume,70,1,1', $export);
        $this->assertStringContainsString('KG,Kilogram,Berat,50,1,1', $export);
        $this->getJson('/api/v1/audit/system?subject_type=settings')->assertOk()
            ->assertJsonPath('data.0.action', 'master_import_applied')->assertJsonPath('data.0.reason', 'Fixture impor satuan');
    }

    public function test_invalid_rows_are_reported_and_csv_formula_text_round_trips_safely(): void
    {
        $this->actor('administrator');
        $path = '/api/v1/core/master/material_units';
        $header = 'code;name;group;order;active;version';
        $invalid = "$header\n\nBOX;Box;Jumlah;30;1;\nBOX;Duplikat;Jumlah;30;1;\nX;X;Jumlah;NaN;2;\nY;Y;Jumlah;5;1";
        $this->postJson("$path/preview", ['csv' => $invalid], $this->key())->assertOk()->assertJsonPath('data.counts.error', 3)
            ->assertJsonPath('data.rows.0.line', 3)->assertJsonPath('data.rows.1.line', 4)->assertJsonPath('data.basis', null);
        $this->assertDatabaseMissing('engineering_settings', ['key' => 'material_units']);
        $this->postJson("$path/preview", ['csv' => "wrong,headers\nXX,YY"], $this->key())->assertUnprocessable();
        $this->postJson("$path/preview", ['csv' => "$header\nBOX;\"Quoted\"bad;Jumlah;30;1;"], $this->key())
            ->assertOk()->assertJsonPath('data.counts.error', 1);
        $this->postJson("$path/preview", ['csv' => "$header\n"], $this->key())->assertUnprocessable();

        $csv = "$header\nMT;=SUM(1);\"Grup, spesial\";8;true;";
        $preview = $this->postJson("$path/preview", ['csv' => $csv], $this->key())->assertOk();
        $this->postJson("$path/import", ['csv' => $csv, 'basis' => $preview->json('data.basis'), 'reason' => 'Teks formula literal'], $this->key())->assertOk();
        $export = $this->get("$path/export")->assertOk()->streamedContent();
        $this->assertStringContainsString("MT,'=SUM(1),", $export);
        $this->postJson("$path/preview", ['csv' => $export], $this->key())->assertOk()->assertJsonPath('data.counts.unchanged', 7);
    }

    public function test_organization_uses_hierarchy_and_protects_default_before_import(): void
    {
        $this->actor('administrator');
        $plant = '/api/v1/core/master/plants';
        $division = '/api/v1/core/master/divisions';
        $department = '/api/v1/core/master/departments';
        $this->import($plant, "code,name,budget_prefix,address,active,version\nXP,Plant CSV,XP,\"Alamat, lengkap\nLantai 2\",1,");
        $this->import($division, "plant_code,code,name,active,version\nXP,QA,Quality,1,");
        $this->import($department, "plant_code,division_code,code,name,active,version\nXP,QA,LAB,Lab Test,1,");
        $lab = DB::table('engineering_departments')->where('code', 'LAB')->first();
        $this->assertSame('Lab Test', $lab->name);
        $export = $this->get("$plant/export")->assertOk()->streamedContent();
        $this->assertStringContainsString("Alamat, lengkap\nLantai 2", $export);
        $this->postJson("$plant/preview", ['csv' => $export], $this->key())->assertOk()->assertJsonPath('data.counts.unchanged', 5);

        $invalid = "plant_code,division_code,code,name,active,version\nXP,QA,LAB,Lab CSV,1,1\nSJA-I,OPS,ENG,Engineering,0,1\nUNKNOWN,QA,OTHER,Lain,1,";
        $proposal = $this->postJson("$department/preview", ['csv' => $invalid], $this->key())->assertOk()
            ->assertJsonPath('data.counts.error', 2)->assertJsonPath('data.counts.update', 1)->assertJsonPath('data.basis', null);
        $this->assertStringContainsString('default Engineering', $proposal->json('data.rows.1.errors.0'));
        $this->assertDatabaseHas('engineering_departments', ['id' => $lab->id, 'name' => 'Lab Test', 'version' => 1]);
        $this->postJson("$department/preview", ['csv' => "plant_code,division_code,code,name,active,version\nXP,QA,DUP,Lab Test,1,"], $this->key())
            ->assertOk()->assertJsonPath('data.counts.error', 1);
        $this->import($department, "plant_code,division_code,code,name,active,version\nXP,QA,LAB,Lab CSV,0,1");
        $this->assertDatabaseHas('engineering_departments', ['id' => $lab->id, 'name' => 'Lab CSV', 'active' => false, 'version' => 2]);
    }

    public function test_preview_becomes_stale_after_manual_change_and_requires_an_administrator(): void
    {
        $this->actor('administrator');
        $path = '/api/v1/core/master/plants';
        $csv = "code,name,budget_prefix,address,active,version\nX1,Plant Satu,X1,,1,\nX2,Plant Dua,X2,,1,";
        $preview = $this->postJson("$path/preview", ['csv' => $csv], $this->key())->assertOk();
        $this->postJson('/api/v1/core/organizations/plants', [
            'code' => 'X1', 'name' => 'Manual', 'budget_prefix' => 'X1', 'active' => true, 'reason' => 'Manual action while preview open',
        ], $this->key())->assertOk();
        $payload = ['csv' => $csv, 'basis' => $preview->json('data.basis'), 'reason' => 'Stale import'];
        $this->postJson("$path/import", $payload, $this->key())->assertConflict();
        $this->assertDatabaseMissing('engineering_plants', ['code' => 'X2']);

        $manager = $this->actor('engineering_manager');
        $manager->givePermissionTo('settings.manage');
        $this->getJson("$path/export")->assertForbidden();
        $this->getJson("$path/template")->assertForbidden();
        $this->postJson("$path/preview", ['csv' => $csv], $this->key())->assertForbidden();
        $this->postJson("$path/import", $payload, $this->key())->assertForbidden();
    }

    private function import(string $path, string $csv): void
    {
        $preview = $this->postJson("$path/preview", ['csv' => $csv], $this->key())->assertOk()->assertJsonPath('data.counts.error', 0);
        $this->postJson("$path/import", ['csv' => $csv, 'basis' => $preview->json('data.basis'), 'reason' => 'Impor organisasi fixture'], $this->key())->assertOk();
    }

    private function actor(string $role): User
    {
        $user = User::factory()->create(['active' => true])->assignRole($role);
        auth()->forgetGuards();
        Sanctum::actingAs($user, ['engineering:api']);

        return $user;
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }
}
