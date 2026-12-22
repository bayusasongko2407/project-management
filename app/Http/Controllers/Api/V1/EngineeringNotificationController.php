<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\ProcurementAging;
use App\Engineering\SppAccess;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class EngineeringNotificationController
{
    public function index(Request $request, ProcurementAging $aging): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'notifications.own');
        $query = $this->visible($user, $aging);
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $pageSize = (int) ($filters['per_page'] ?? 25);
        $unread = (clone $query)->whereNull('notice.read_at')->count();
        $rows = $query->select([
            'notice.id', 'notice.spp_id', 'notice.follow_up_date', 'notice.read_at', 'notice.created_at',
            'spp.number', 'project.id as project_id', 'project.name as project_name',
        ])->orderByDesc('notice.created_at')->orderByDesc('notice.id')->paginate($pageSize);

        return ProjectPlanController::collection($rows, fn ($row) => [
            'id' => (string) $row->id,
            'type' => 'procurement_follow_up_due',
            'spp_id' => (string) $row->spp_id,
            'number' => $row->number,
            'project_id' => (string) $row->project_id,
            'project_name' => $row->project_name,
            'follow_up_date' => $row->follow_up_date,
            'read_at' => $row->read_at === null ? null : Carbon::parse($row->read_at)->utc()->toISOString(),
            'created_at' => Carbon::parse($row->created_at)->utc()->toISOString(),
        ], ['unread_count' => $unread]);
    }

    public function markRead(Request $request, ProcurementAging $aging, int $id): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'notifications.own');
        $notice = $this->visible($user, $aging)->where('notice.id', $id)->first();
        abort_unless($notice, 404);
        $readAt = $notice->read_at === null ? now()->startOfSecond() : Carbon::parse($notice->read_at);
        if ($notice->read_at === null) {
            DB::table('engineering_notifications')->where('id', $id)->where('user_id', $user->id)
                ->whereNull('read_at')->update(['read_at' => $readAt]);
        }

        return response()->json(['data' => ['id' => (string) $id, 'read_at' => $readAt->utc()->toISOString()]]);
    }

    private function visible(User $user, ProcurementAging $aging): Builder
    {
        $query = DB::table('engineering_notifications as notice')
            ->join('engineering_spps as spp', 'spp.id', '=', 'notice.spp_id')
            ->join('engineering_projects as project', 'project.id', '=', 'spp.project_id')
            ->where('notice.user_id', $user->id);

        if (! ProcurementAging::canView($user)) {
            return $query->whereRaw('1 = 0');
        }

        $sppScope = SppAccess::scope($user)->select('engineering_spps.id');
        $currentDue = $aging->query($user, now('Asia/Jakarta'), ['follow_up' => 'due'])
            ->select('id as spp_id', 'next_follow_up_date as follow_up_date');

        return $query->whereIn('notice.spp_id', $sppScope)
            ->joinSub($currentDue, 'current_due', function ($join): void {
                $join->on('current_due.spp_id', '=', 'notice.spp_id')
                    ->on('current_due.follow_up_date', '=', 'notice.follow_up_date');
            });
    }
}
