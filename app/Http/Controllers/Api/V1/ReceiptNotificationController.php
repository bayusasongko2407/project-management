<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\ReceiptNotifications;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class ReceiptNotificationController
{
    public function index(Request $request): JsonResponse
    {
        $input = $request->validate(['page' => 'sometimes|integer|min:1', 'per_page' => 'sometimes|integer|min:1|max:100']);
        $visible = ReceiptNotifications::visible($request->user());
        $unread = (clone $visible)->whereNull('notice.read_at')->count();
        $page = $visible->orderByDesc('notice.id')->paginate($input['per_page'] ?? 25, ['notice.*', 'project.name as title', 'receipt.number as document_number', 'receipt.source_receipt_id']);
        return response()->json(['data' => $page->getCollection()->map(fn ($row) => [
            'id' => (string) $row->id, 'receipt_id' => (string) $row->receipt_id, 'title' => $row->title,
            'event' => $row->event, 'receipt_version' => (int) $row->receipt_version, 'document_number' => $row->document_number, 'kind' => $row->source_receipt_id === null ? 'receipt' : 'return',
            'created_at' => Carbon::parse($row->created_at)->utc()->toISOString(),
            'read_at' => $row->read_at === null ? null : Carbon::parse($row->read_at)->utc()->toISOString(),
        ]), 'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(), 'unread_count' => $unread]]);
    }

    public function read(Request $request, int $id): JsonResponse
    {
        $notice = ReceiptNotifications::visible($request->user())->where('notice.id', $id)->first(['notice.read_at']);
        abort_unless($notice, 404);
        $readAt = $notice->read_at === null ? now()->startOfSecond() : Carbon::parse($notice->read_at);
        DB::table('engineering_receipt_notices')->where('user_id', $request->user()->id)->where('id', $id)->whereNull('read_at')->update(['read_at' => $readAt]);
        return response()->json(['data' => ['id' => (string) $id, 'read_at' => $readAt->utc()->toISOString()]]);
    }
}
