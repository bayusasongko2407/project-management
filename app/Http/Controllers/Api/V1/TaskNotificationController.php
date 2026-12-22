<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\TaskNotifications;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class TaskNotificationController
{
    public function index(Request $request): JsonResponse
    {
        $input = $request->validate(['page' => 'sometimes|integer|min:1', 'per_page' => 'sometimes|integer|min:1|max:100']);
        $visible = TaskNotifications::visible($request->user());
        $unread = (clone $visible)->whereNull('notice.read_at')->count();
        $page = $visible->orderByDesc('notice.id')->paginate($input['per_page'] ?? 25, ['notice.*', 'task.title', 'project.name as project_name']);
        return response()->json(['data' => $page->getCollection()->map(fn ($row) => [
            'id' => (string) $row->id, 'task_id' => (string) $row->task_id, 'task_title' => $row->title,
            'project_name' => $row->project_name, 'event' => $row->event, 'task_version' => (int) $row->task_version,
            'created_at' => Carbon::parse($row->created_at)->utc()->toISOString(),
            'read_at' => $row->read_at === null ? null : Carbon::parse($row->read_at)->utc()->toISOString(),
        ]), 'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(), 'unread_count' => $unread]]);
    }

    public function read(Request $request, int $id): JsonResponse
    {
        $notice = TaskNotifications::visible($request->user())->where('notice.id', $id)->first(['notice.read_at']);
        abort_unless($notice, 404);
        $readAt = $notice->read_at === null ? now()->startOfSecond() : Carbon::parse($notice->read_at);
        DB::table('engineering_task_notices')->where('user_id', $request->user()->id)->where('id', $id)->whereNull('read_at')->update(['read_at' => $readAt]);
        return response()->json(['data' => ['id' => (string) $id, 'read_at' => $readAt->utc()->toISOString()]]);
    }
}
