<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\Audit;
use App\Engineering\Organization;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class DepartmentController
{
    public function index(Request $request): JsonResponse
    {
        Access::administer($request->user(), 'users.manage');
        $input = $request->validate(['page' => 'sometimes|integer|min:1', 'q' => 'nullable|string|max:120', 'active' => 'sometimes|boolean']);
        $rows = DB::table('engineering_departments')
            ->when(isset($input['active']), fn ($q) => $q->where('active', (bool) $input['active']))
            ->when(filled($input['q'] ?? null), fn ($q) => $q->where('name', 'like', '%'.$input['q'].'%'))
            ->orderBy('name')->orderBy('id')->paginate(25);

        return response()->json(['data' => $rows->getCollection()->map(fn ($row) => [
            'id' => (string) $row->id, 'code' => $row->code, 'name' => $row->name,
            'version' => (int) $row->version, 'active' => (bool) $row->active,
        ]), 'meta' => ['current_page' => $rows->currentPage(), 'last_page' => $rows->lastPage(), 'total' => $rows->total()]]);
    }

    public function store(Request $request): JsonResponse
    {
        Access::administer($request->user(), 'settings.manage');
        $input = $request->validate(['code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]*$/D'], 'name' => 'required|string|max:120']);
        $code = strtoupper($input['code']);
        $nameKey = mb_strtolower($input['name']);
        if (Organization::available()) {
            Organization::lockDefault();
            // Legacy rows have no parent, so the composite unique index does not cover them.
            abort_if(DB::table('engineering_departments')->whereNull('division_id')
                ->where(fn ($query) => $query->where('code', $code)->orWhere('name_key', $nameKey))
                ->lockForUpdate()->first(['id']), 409, 'Kode atau nama departemen sudah digunakan.');
        }
        try {
            $id = DB::table('engineering_departments')->insertGetId(['code' => $code, 'name' => $input['name'], 'name_key' => $nameKey]);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Kode atau nama departemen sudah digunakan.');
        }
        Audit::record($request->user()->id, 'create_department', 'department', $id, ['code' => $code]);

        return response()->json(['data' => ['id' => (string) $id, 'version' => 1]], 201);
    }

    public function status(Request $request, int $id): JsonResponse
    {
        Access::administer($request->user(), 'settings.manage');
        $input = $request->validate(['active' => 'required|boolean', 'version' => 'required|integer|min:1']);
        $default = Organization::available() ? Organization::lockDefault() : 0;
        $row = DB::table('engineering_departments')->where('id', $id)->lockForUpdate()->first();
        abort_if(! $row, 404);
        $version = (int) $row->version;
        abort_unless($version === (int) $input['version'], 409);
        $active = (bool) $input['active'];
        if ((bool) $row->active !== $active) {
            if (! $active && $default) {
                Organization::preventDefaultDeactivation('departments', $id, $default);
            } elseif ($active && isset($row->division_id)) {
                Organization::requireActiveParent('division_id', (int) $row->division_id);
            }
            $version++;
            DB::table('engineering_departments')->where('id', $id)->update(['active' => $active, 'version' => $version]);
            Audit::record($request->user()->id, 'department_status', 'department', $id, ['active' => $active, 'version' => $version]);
        }

        return response()->json(['data' => ['id' => (string) $id, 'version' => $version]]);
    }
}
