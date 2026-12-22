<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\Audit;
use App\Engineering\CurrencyCatalog;
use App\Engineering\DocumentNumbering;
use App\Engineering\MaterialUnits;
use App\Engineering\OfficialBudget;
use App\Engineering\Organization;
use App\Engineering\OrganizationMaster;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class WorkSettingsController
{
    public function organizations(Request $r)
    {
        abort_unless(Access::canAdminister($r->user(), 'users.manage')
            || Access::canAdminister($r->user(), 'settings.manage'), 403, 'Akses Administrator diperlukan.');
        Organization::ready();

        $list = fn (string $table, string $order) => DB::table($table)->orderBy($order)->get()->map(function ($row) {
            $row->active = (bool) $row->active;

            return $row;
        });

        return response()->json(['data' => [
            'plants' => $list('engineering_plants', 'code'),
            'divisions' => $list('engineering_divisions', 'code'),
            'departments' => $list('engineering_departments', 'name'),
        ]]);
    }

    public function organization(Request $r, string $type, ?int $id = null)
    {
        Access::administer($r->user(), 'settings.manage');
        Organization::ready();
        $input = $r->validate(OrganizationMaster::rules($type) + ['reason' => 'required|string|max:2000']
            + ($id ? ['version' => 'required|integer|min:1'] : []));

        return response()->json(['data' => OrganizationMaster::save($type, $input, $id, $r->user()->id, Organization::lockDefault())]);
    }

    public function settings(Request $r)
    {
        Access::administer($r->user(), 'settings.manage');
        Organization::ready();
        $numbering = DB::table('engineering_number_configs as c')->join('users as u', 'u.id', '=', 'c.actor_id')
            ->orderByDesc('c.id')->get(['c.*', 'u.name as actor_name'])
            ->map(fn ($row) => (array) $row + ['definition_parsed' => json_decode($row->definition, true)]);

        $integrationVersion = (int) DB::table('engineering_settings')->where('key', 'po_integration_enabled')->value('version');

        return response()->json(['data' => ['settings' => DB::table('engineering_settings')->whereIn('key', ['default_department_id', 'attachment_policy', 'spp_reviewers', 'ope_types', 'quantity_format'])->get()->map(fn ($row) => ['key' => $row->key, 'version' => (int) $row->version, 'value' => json_decode($row->value, true)]), 'ope_types_ready' => Schema::hasColumns('engineering_opes', ['ope_type_key', 'ope_attachment_requirements']) && Schema::hasColumn('engineering_documents', 'ope_category'), 'numbering' => $numbering, 'material_units' => MaterialUnits::catalog(), 'currencies' => CurrencyCatalog::catalog(), 'integration' => ['enabled' => false, 'state' => 'deferred', 'version' => $integrationVersion, 'reason' => 'Sinkronisasi eksternal menunggu readiness/security acceptance. Pencatatan mandiri berbasis bukti mengikuti D39.']]]);
    }

    public function setting(Request $r, string $key)
    {
        Access::administer($r->user(), 'settings.manage');
        Organization::ready();
        $base = ['version' => 'required|integer|min:0', 'reason' => 'required|string|max:2000'];
        if ($key === MaterialUnits::KEY) {
            $v = $r->validate($base + [
                'value' => 'present|array|list|max:'.MaterialUnits::LIMIT,
                'value.*' => 'required|array:code,name,group,order,active',
            ] + MaterialUnits::rules('value.*.'));
        } elseif ($key === CurrencyCatalog::KEY) {
            $v = $r->validate($base + [
                'value' => 'required|array|list|max:'.CurrencyCatalog::LIMIT,
                'value.*' => 'required|array:code,name,symbol,order,active,decimal_places,decimal_separator,group_separator',
                'value.*.code' => 'required|string|regex:/^[A-Z]{3}$/D',
                'value.*.name' => 'required|string|max:100',
                'value.*.symbol' => 'required|string|max:12|regex:/^[^\p{Cc}\p{Cf}]+$/u',
                'value.*.decimal_places' => 'sometimes|nullable|integer|between:0,6',
                'value.*.decimal_separator' => 'sometimes|required|in:comma,dot',
                'value.*.group_separator' => 'sometimes|required|in:comma,dot,space,none',
                'value.*.order' => 'required|integer|min:0|max:9999',
                'value.*.active' => 'required|boolean',
            ]);
        } elseif ($key === 'quantity_format') {
            $v = $r->validate($base + [
                'value' => 'required|array:decimal_places,decimal_separator,group_separator',
                'value.decimal_places' => 'present|nullable|integer|between:0,4',
                'value.decimal_separator' => 'required|in:comma,dot',
                'value.group_separator' => 'required|in:comma,dot,space,none|different:value.decimal_separator',
            ]);
            if ($v['value']['decimal_places'] !== null) {
                $v['value']['decimal_places'] = (int) $v['value']['decimal_places'];
            }
        } elseif ($key === 'po_integration_enabled') {
            $v = $r->validate($base + ['value' => 'required|boolean']);
            abort_if((bool) $v['value'], 409, 'Integrasi PO/Receipt menunggu adapter dan acceptance tersendiri.');
            $v['value'] = false;
        } elseif ($key === 'ope_types') {
            abort_unless(Schema::hasColumns('engineering_opes', ['ope_type_key', 'ope_attachment_requirements']) && Schema::hasColumn('engineering_documents', 'ope_category'), 503, 'Migrasi jenis OPE belum diterapkan.');
            $v = $r->validate($base + ['value' => 'present|array|max:100', 'value.*' => 'required|array:key,name,active,required_categories', 'value.*.key' => 'required|string|max:40|distinct|regex:/^[a-z0-9_-]+$/D', 'value.*.name' => 'required|string|max:120', 'value.*.active' => 'required|boolean', 'value.*.required_categories' => 'present|array|max:20', 'value.*.required_categories.*' => 'required|string|max:100']);
            foreach ($v['value'] as $type) {
                abort_unless(count($type['required_categories']) === count(array_unique($type['required_categories'])), 422, 'Kategori wajib tidak boleh berulang dalam satu jenis OPE.');
            }
        } elseif ($key === 'default_department_id') {
            $v = $r->validate($base + ['value' => 'required|integer|min:1']);
            Organization::lockDefault();
            if (! Organization::activeSnapshot((int) $v['value'], true)) {
                throw ValidationException::withMessages(['value' => 'Pilih Departemen dengan Divisi dan Plant aktif.']);
            }
            $v['value'] = (int) $v['value'];
        } elseif ($key === 'spp_reviewers') {
            $v = $r->validate($base + ['value' => 'present|array|max:50', 'value.*' => 'integer|distinct|min:1']);
            foreach ($v['value'] as $id) {
                $u = User::query()->where('active', true)->findOrFail($id);
                abort_unless(! $u->hasRole('client') && $u->can('spp.impact.review'), 422, 'Reviewer harus Engineering aktif dengan izin review dampak SPP.');
            }
        } elseif ($key === 'attachment_policy') {
            $v = $r->validate($base + ['value' => 'required|array', 'value.max_files' => 'required|integer|min:1|max:1000', 'value.aggregate_mb' => 'required|integer|min:1|max:100000', 'value.retention_days' => 'required|integer|min:1|max:36500', 'value.types' => 'required|array|min:1|max:20', 'value.types.*.mime' => 'required|distinct|in:application/pdf,image/png,image/jpeg', 'value.types.*.max_mb' => 'required|integer|min:1|max:1000']);
        } else {
            abort(404);
        }
        if ($key === MaterialUnits::KEY) {
            MaterialUnits::replace($v['value'], $r->user()->id, (int) $v['version'], $v['reason']);

            return response()->json(['data' => ['version' => (int) $v['version'] + 1]]);
        }
        if ($key === CurrencyCatalog::KEY) {
            CurrencyCatalog::replace($v['value'], $r->user()->id, (int) $v['version'], $v['reason']);

            return response()->json(['data' => ['version' => (int) $v['version'] + 1]]);
        }
        Organization::set($key, $v['value'], $r->user()->id, (int) $v['version']);
        Audit::record($r->user()->id, 'settings_reason', 'settings', 0, ['key' => $key, 'reason' => $v['reason'], 'version' => (int) $v['version'] + 1]);

        return response()->json(['data' => ['version' => (int) $v['version'] + 1]]);
    }

    public function configureNumber(Request $r)
    {
        Access::administer($r->user(), 'settings.manage');
        Organization::ready();
        $v = $r->validate($this->numberDefinitionRules() + ['kind' => 'required|in:'.implode(',', DocumentNumbering::KINDS), 'effective_at' => 'required|date', 'reason' => 'required|string|max:2000']);
        $effective = Carbon::parse($v['effective_at'], 'UTC')->utc()->toDateTimeString();
        $id = DocumentNumbering::configure($r->user(), $v['kind'], array_intersect_key($v, array_flip(['format', 'scope', 'digits', 'start'])), $effective, $v['reason']);

        return response()->json(['data' => ['id' => (string) $id]], 201);
    }

    public function previewNumber(Request $r)
    {
        Access::administer($r->user(), 'settings.manage');
        Organization::ready();
        $v = $r->validate([
            'kind' => 'required|in:'.implode(',', DocumentNumbering::KINDS),
            'context' => 'present|array:plant_id,plant,division,department,budget_prefix,category,sequence_category,unit,year,calendar_year,budget_year,month',
            'context.plant_id' => 'nullable|integer|min:1',
            'definition' => 'sometimes|required|array:format,scope,digits,start',
        ] + $this->numberDefinitionRules('definition.') + array_fill_keys(
            ['context.plant', 'context.division', 'context.department', 'context.budget_prefix', 'context.category', 'context.sequence_category', 'context.unit', 'context.year', 'context.calendar_year', 'context.budget_year', 'context.month'],
            'nullable|string|max:40',
        ));
        $context = $v['context'];
        if ($v['kind'] === 'budget' && ! empty($context['plant_id'])) {
            $r->validate(['context.category' => 'required|in:'.implode(',', OfficialBudget::CATEGORIES), 'context.year' => 'required|integer|between:2000,2200']);
            $plant = DB::table('engineering_plants')->where('active', true)->where('id', $context['plant_id'])->first();
            abort_unless($plant, 422, 'Pilih Plant aktif untuk pratinjau Budget Code.');
            $context = OfficialBudget::numberContext([
                'plant_code' => $plant->code,
                'budget_prefix' => $plant->budget_prefix,
                'division_code' => $context['division'] ?? null,
                'department_code' => $context['department'] ?? null,
            ], $context['category'], (int) $context['year']) + $context;
        }
        $result = DocumentNumbering::preview($v['kind'], $context, $v['definition'] ?? null);
        Audit::record($r->user()->id, 'preview_number', 'number_config', (int) $result['config_id'], ['kind' => $v['kind'], 'draft' => isset($v['definition'])]);

        return response()->json(['data' => $result]);
    }

    private function numberDefinitionRules(string $prefix = ''): array
    {
        $required = $prefix === '' ? 'required' : 'required_with:definition';

        return [
            $prefix.'format' => [$required, 'string', 'max:100', 'regex:/^[A-Za-z0-9{} _\.\/\-]+$/D'],
            $prefix.'scope' => $required.'|in:'.implode(',', DocumentNumbering::SCOPES),
            $prefix.'digits' => $required.'|integer|min:1|max:12',
            $prefix.'start' => $required.'|integer|min:1|max:999999999',
        ];
    }
}
