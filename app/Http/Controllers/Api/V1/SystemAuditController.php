<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\AccountRoles;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class SystemAuditController
{
    private const ACTIONS = ['bootstrap_admin', 'create', 'activate', 'deactivate', 'update_roles', 'approve_email'];

    private const CONFIGURATION_ACTIONS = ['configure_organization', 'configure_numbering', 'configure_default_department_id', 'configure_attachment_policy', 'configure_spp_reviewers', 'configure_ope_types', 'configure_material_units', 'configure_project_summary_template', 'master_import_applied', 'settings_reason'];

    public function index(Request $request): JsonResponse
    {
        Access::administer($request->user(), 'audit.system.view');
        $input = $request->validate([
            'subject_type' => ['sometimes', 'in:all,user,plants,divisions,departments,number_config,settings'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $events = DB::table('engineering_audit as audit')
            ->leftJoin('users as actor', 'actor.id', '=', 'audit.actor_id')
            ->leftJoin('users as account', fn ($join) => $join->on('account.id', '=', 'audit.entity_id')->where('audit.entity', 'user'))
            ->where(function (Builder $scope): void {
                $scope->where(fn ($q) => $q->where('audit.entity', 'user')->whereIn('audit.action', self::ACTIONS))
                    ->orWhere(fn ($q) => $q->whereIn('audit.entity', ['plants', 'divisions', 'departments', 'number_config', 'settings'])->whereIn('audit.action', self::CONFIGURATION_ACTIONS));
            })
            ->when(($input['subject_type'] ?? 'user') !== 'all', fn ($q) => $q->where('audit.entity', $input['subject_type'] ?? 'user'))
            ->orderByDesc('audit.id')
            ->paginate($input['per_page'] ?? 25, [
                'audit.id', 'audit.action', 'audit.actor_id', 'audit.entity', 'audit.entity_id',
                'audit.changes', 'audit.request_id', 'audit.created_at',
                'actor.name as actor_name', 'account.name as account_name',
            ]);

        $roleKeys = AccountRoles::keys();
        $events->through(function (object $event) use ($roleKeys): array {
            $changes = json_decode($event->changes, true, 512, JSON_THROW_ON_ERROR);
            $roleChange = null;
            if ($event->action === 'update_roles') {
                $roleChange = [
                    'from' => $this->publicRoles($changes['roles']['from'] ?? [], $roleKeys),
                    'to' => $this->publicRoles($changes['roles']['to'] ?? [], $roleKeys),
                ];
            }

            $reason = $event->action === 'configure_project_summary_template' ? ($changes['value']['reason'] ?? null) : ($changes['reason'] ?? null);
            $version = $changes['version'] ?? null;
            if ($event->action === 'configure_project_summary_template' && is_int($version)) {
                $version++;
            }

            return [
                'id' => (string) $event->id,
                'action' => $event->action,
                'actor' => ['id' => (string) $event->actor_id, 'name' => $event->actor_name],
                'account' => $event->entity === 'user' ? ['id' => (string) $event->entity_id, 'name' => $event->account_name] : null,
                'subject_type' => $event->entity,
                'subject_id' => (string) $event->entity_id,
                'detail' => $this->configurationDetails($event, $changes),
                'role_change' => $roleChange,
                'reason' => ($event->action === 'approve_email' || in_array($event->action, self::CONFIGURATION_ACTIONS, true)) && is_string($reason) ? $reason : null,
                'require_email_verification' => in_array($event->action, ['create', 'approve_email'], true) && is_bool($changes['require_email_verification'] ?? null)
                    ? $changes['require_email_verification'] : null,
                'version' => is_int($version) ? $version : null,
                'request_id' => $event->request_id,
                'created_at' => Carbon::parse($event->created_at)->utc()->toISOString(),
            ];
        });

        return response()->json([
            'data' => $events->items(),
            'meta' => [
                'current_page' => $events->currentPage(),
                'last_page' => $events->lastPage(),
                'per_page' => $events->perPage(),
                'total' => $events->total(),
            ],
        ]);
    }

    private function configurationDetails(object $event, array $changes): ?array
    {
        if ($event->action === 'configure_organization') {
            $fields = array_flip(['code', 'name', 'active', 'budget_prefix', 'plant_id', 'division_id']);

            return ['before' => isset($changes['before']) ? array_intersect_key($changes['before'], $fields) : null,
                'after' => array_intersect_key($changes, $fields)];
        }
        if ($event->action === 'configure_numbering') {
            return ['kind' => $changes['kind'] ?? null, 'effective_at' => $changes['effective_at'] ?? null,
                'definition' => array_intersect_key($changes['definition'] ?? [], array_flip(['format', 'scope', 'digits', 'start']))];
        }
        if ($event->entity === 'settings') {
            return ['key' => $changes['key'] ?? str_replace('configure_', '', $event->action)];
        }

        return null;
    }

    private function publicRoles(mixed $roles, array $keys): array
    {
        return is_array($roles) ? array_values(array_intersect($keys, array_filter($roles, 'is_string'))) : [];
    }
}
