<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\AccountRoles;
use App\Engineering\Audit;
use App\Engineering\CurrencyCatalog;
use App\Engineering\Organization;
use App\Http\Requests\Engineering\ApproveAccountEmail;
use App\Http\Requests\Engineering\UpdateAccountRoles;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

final class IdentityController
{
    public function me(Request $r)
    {
        $u = $r->user();

        return response()->json(['data' => ['id' => (string) $u->id, 'name' => $u->name, 'email' => $u->email, 'department' => $u->department, 'roles' => $u->getRoleNames()->values(), 'permissions' => $u->getAllPermissions()->pluck('name')->values(), 'business_monitor' => Access::monitorsBusiness($u), 'application_version' => config('engineering.application_version'), 'currency_symbols' => $u->hasRole('client') ? (object) [] : CurrencyCatalog::symbols(), 'currency_formats' => $u->hasRole('client') ? (object) [] : (object) CurrencyCatalog::formats(), 'quantity_format' => $u->hasRole('client') || ! Schema::hasTable('engineering_settings') ? (object) [] : (object) Organization::setting('quantity_format', [])]]);
    }

    public function users(Request $r)
    {
        Access::administer($r->user(), 'users.manage');
        $v = $r->validate(['page' => 'sometimes|integer|min:1', 'per_page' => 'sometimes|integer|min:1|max:100', 'q' => 'sometimes|nullable|string|max:120', 'status' => 'sometimes|nullable|in:active,inactive,pending_email']);
        $query = User::query()->with('roles');
        if (! empty($v['q'])) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $v['q']).'%';
            $query->where(fn ($filter) => $filter->whereRaw("name LIKE ? ESCAPE '!'", [$term])->orWhereRaw("email LIKE ? ESCAPE '!'", [$term]));
        }
        if (($v['status'] ?? '') === 'active') {
            $query->where('active', true);
        }
        if (($v['status'] ?? '') === 'inactive') {
            $query->where('active', false);
        }
        if (($v['status'] ?? '') === 'pending_email') {
            $query->whereNull('email_verified_at');
        }
        $p = $query->latest('id')->paginate($v['per_page'] ?? 25);

        return response()->json(['data' => $p->getCollection()->map(fn ($u) => [
            'id' => (string) $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'department' => $u->department,
            'department_id' => $u->engineering_department_id === null ? null : (string) $u->engineering_department_id,
            'active' => (bool) $u->active,
            'email_verified' => $u->hasVerifiedEmail(),
            'version' => (int) $u->engineering_account_version,
            'roles' => $u->getRoleNames(),
        ]), 'meta' => ['current_page' => $p->currentPage(), 'last_page' => $p->lastPage(), 'per_page' => $p->perPage(), 'total' => $p->total()]]);
    }

    public function candidates(Request $r)
    {
        $v = $r->validate(['role' => 'required|in:project_leader,project_member', 'page' => 'sometimes|integer|min:1']);
        Access::require($r->user(), $v['role'] === 'project_leader' ? 'projects.assign' : 'projects.plan');
        $p = User::role($v['role'])->where('active', true)->orderBy('name')->orderBy('id')->paginate(50, ['id', 'name', 'department']);

        return response()->json(['data' => $p->getCollection()->map(fn ($u) => ['id' => (string) $u->id, 'name' => $u->name, 'department' => $u->department]), 'meta' => ['current_page' => $p->currentPage(), 'last_page' => $p->lastPage()]]);
    }

    public function create(Request $request)
    {
        Access::administer($request->user(), 'users.manage');
        Access::administer($request->user(), 'roles.manage');
        $input = $request->validate(AccountRoles::validationRules() + [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'department' => ['required_without:department_id', 'string', 'max:120'],
            'department_id' => ['sometimes', 'integer', 'min:1'],
            'password' => ['required', 'string', 'max:128', Password::min(12)->letters()->numbers()],
            'require_email_verification' => ['sometimes', 'boolean'],
        ]);
        $client = in_array('client', $input['roles'], true);
        if ($client) {
            abort_unless(count($input['roles']) === 1, 422, 'Role Client tidak dapat digabung dengan role internal.');
            Organization::ready();
            if (! isset($input['department_id'])) {
                throw ValidationException::withMessages(['department_id' => 'Pilih organisasi berjenjang untuk Client.']);
            }
        }
        $query = DB::table('engineering_departments')->lockForUpdate();
        if (isset($input['department_id'])) {
            $department = $query->where('id', $input['department_id'])->first();
        } else {
            $matches = $query->where('name_key', mb_strtolower($input['department']))->limit(2)->get();
            if ($matches->count() > 1) {
                throw ValidationException::withMessages(['department' => 'Nama Departemen merujuk ke lebih dari satu organisasi. Pilih berdasarkan ID.']);
            }
            $department = $matches->first();
        }
        if ($client || isset($department->division_id)) {
            Organization::snapshot((int) $department?->id, true);
        }
        if ((isset($input['department_id']) && ! $department) || ($department && ! $department->active)
            || ($department && isset($input['department']) && mb_strtolower($input['department']) !== $department->name_key)) {
            throw ValidationException::withMessages(['department' => 'Pilih departemen aktif yang sesuai.']);
        }

        // The API guard wraps creation, roles, audit and idempotency in one transaction.
        $verificationRequired = (bool) ($input['require_email_verification'] ?? true);
        $account = new User;
        $account->name = $input['name'];
        $account->email = $input['email'];
        $account->department = $department->name ?? $input['department'];
        $account->engineering_department_id = $department->id ?? null;
        $account->active = true;
        $account->password = Hash::make($input['password']);
        $account->email_verified_at = $verificationRequired ? null : now();
        $account->save();
        $account->syncRoles($input['roles']);
        Audit::record($request->user()->id, 'create', 'user', $account->id, [
            'roles' => $input['roles'],
            'require_email_verification' => $verificationRequired,
        ]);

        return response()->json(['data' => ['id' => (string) $account->id]], 201);
    }

    public function updateStatus(Request $request, int $id)
    {
        $actor = $request->user();
        Access::administer($actor, 'users.manage');
        abort_if((int) $actor->id === $id, 403, 'Status akun sendiri tidak boleh diubah.');

        $input = $request->validate([
            'active' => ['required', 'boolean'],
            'version' => ['required', 'integer', 'min:1'],
            'password' => ['required', 'string', 'max:128', 'current_password'],
        ]);

        // EngineeringApiGuard wraps this command, its audit, and its idempotency result in one transaction.
        $account = $this->lockAccount($id, (int) $input['version']);
        $previous = (bool) $account->active;
        $active = (bool) $input['active'];
        if ($previous !== $active) {
            $account->active = $active;
            $this->advanceAccountVersion($account);
            if (! $active) {
                $account->tokens()->delete();
            }
            Audit::record($actor->id, $active ? 'activate' : 'deactivate', 'user', $account->id, [
                'active' => ['from' => $previous, 'to' => $active],
                'version' => (int) $account->engineering_account_version,
            ]);
        }

        return response()->json(['data' => [
            'id' => (string) $account->id,
            'active' => (bool) $account->active,
            'version' => (int) $account->engineering_account_version,
        ]]);
    }

    public function updateRoles(UpdateAccountRoles $request, int $id)
    {
        $input = $request->validated();
        $account = $this->lockAccount($id, (int) $input['version']);
        $previous = $account->getRoleNames()->sort()->values()->all();
        $roles = $input['roles'];
        abort_if(in_array('client', $roles, true) && count($roles) !== 1, 422, 'Role Client tidak dapat digabung dengan role internal.');
        $clearDirectPermissions = false;
        if (in_array('client', $roles, true)) {
            Organization::ready();
            Organization::snapshot((int) $account->engineering_department_id, true);
            $clearDirectPermissions = $account->getDirectPermissions()->isNotEmpty();
        }
        sort($roles, SORT_STRING);

        if ($previous !== $roles || $clearDirectPermissions) {
            if ($clearDirectPermissions) {
                $account->syncPermissions([]);
            }
            $account->syncRoles($roles);
            $this->advanceAccountVersion($account);
            $account->tokens()->delete();
            Audit::record($request->user()->id, 'update_roles', 'user', $id, [
                'roles' => ['from' => $previous, 'to' => $roles],
                'version' => (int) $account->engineering_account_version,
            ] + ($clearDirectPermissions ? ['direct_permissions_cleared' => true] : []));
        }

        return response()->json(['data' => [
            'id' => (string) $id,
            'roles' => $roles,
            'version' => (int) $account->engineering_account_version,
        ]]);
    }

    public function approveEmail(ApproveAccountEmail $request, int $id)
    {
        $input = $request->validated();
        $account = $this->lockAccount($id, (int) $input['version']);
        abort_unless($account->active, 409, 'Aktifkan akun terlebih dahulu sebelum menyetujui akses email.');
        abort_unless($account->email === $input['email'], 409, 'Alamat email akun berubah. Muat ulang daftar pengguna.');

        if (! $account->hasVerifiedEmail()) {
            $account->email_verified_at = now();
            $this->advanceAccountVersion($account);
            $account->tokens()->delete();
            Audit::record($request->user()->id, 'approve_email', 'user', $account->id, [
                'require_email_verification' => false,
                'reason' => $input['reason'],
                'version' => (int) $account->engineering_account_version,
            ]);
        }

        return response()->json(['data' => [
            'id' => (string) $account->id,
            'email_verified' => $account->hasVerifiedEmail(),
            'version' => (int) $account->engineering_account_version,
        ]]);
    }

    public function organization(Request $request, int $id)
    {
        Access::administer($request->user(), 'users.manage');
        Organization::ready();
        abort_if((int) $request->user()->id === $id, 403);
        $v = $request->validate(['department_id' => 'required|integer|min:1', 'version' => 'required|integer|min:1', 'reason' => 'required|string|max:2000', 'password' => 'required|string|current_password']);
        $account = $this->lockAccount($id, (int) $v['version']);
        $org = Organization::snapshot((int) $v['department_id'], true);
        $previousDepartment = $account->engineering_department_id;
        $account->engineering_department_id = $org['department_id'];
        $account->department = $org['department_name'];
        $this->advanceAccountVersion($account);
        $account->tokens()->delete();
        Audit::record($request->user()->id, 'update_organization', 'user', $id, ['department_id' => $org['department_id'], 'previous_department_id' => $previousDepartment, 'version' => $account->engineering_account_version, 'reason' => $v['reason']]);

        return response()->json(['data' => ['id' => (string) $id, 'version' => (int) $account->engineering_account_version]]);
    }

    public function capabilities(Request $request, int $id)
    {
        Access::administer($request->user(), 'users.manage');
        Access::administer($request->user(), 'roles.manage');
        abort_if((int) $request->user()->id === $id, 403);
        $v = $request->validate(['version' => 'required|integer|min:1', 'create_project' => 'required|boolean', 'password' => 'required|string|current_password', 'reason' => 'required|string|max:2000']);
        $account = $this->lockAccount($id, (int) $v['version']);
        abort_if($account->hasRole('client'), 403, 'Client tidak dapat diberi akses Project.');
        $managed = ['projects.create_draft', 'projects.view'];
        $before = $account->getDirectPermissions()->pluck('name')->all();
        $after = array_values(array_diff($before, $managed));
        if ($v['create_project']) {
            $after = array_merge($after, $managed);
        }
        $account->syncPermissions($after);
        $account->tokens()->delete();
        $this->advanceAccountVersion($account);
        Audit::record($request->user()->id, 'project_creation_capability', 'user', $id, ['before' => array_values(array_intersect($before, $managed)), 'after' => $v['create_project'] ? $managed : [], 'reason' => $v['reason'], 'version' => $account->engineering_account_version]);

        return response()->json(['data' => ['id' => (string) $id, 'version' => (int) $account->engineering_account_version]]);
    }

    private function lockAccount(int $id, int $version): User
    {
        $account = User::query()->lockForUpdate()->findOrFail($id);
        abort_unless((int) $account->engineering_account_version === $version, 409, 'Versi akun berubah. Muat ulang daftar pengguna.');

        return $account;
    }

    private function advanceAccountVersion(User $account): void
    {
        $account->engineering_account_version++;
        $account->setRememberToken(null);
        $account->save();
    }
}
