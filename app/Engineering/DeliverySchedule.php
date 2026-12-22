<?php

namespace App\Engineering;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DeliverySchedule
{
    public static function entries(): Builder
    {
        return DB::table('engineering_delivery_updates');
    }

    public static function latest(array $allocationIds): Collection
    {
        $latestIds = self::entries()->whereIn('allocation_id', $allocationIds)
            ->selectRaw('MAX(id)')->groupBy('allocation_id');

        return self::entries()->whereIn('id', $latestIds)->get(['allocation_id', 'version', 'expected_on'])->keyBy('allocation_id');
    }

    public function record(User $user, int $poId, array $input): array
    {
        abort_unless(ReceiptAccess::canTrackDelivery($user), 403);
        $project = ReceiptAccess::projects($user)->lockForUpdate()->findOrFail($input['project_id'], ['id']);
        $allocation = DeliveryQuantities::allocations($project->id)->where('po.id', $poId)->where('allocation.id', $input['allocation_id'])
            ->lockForUpdate()->first(['allocation.id', 'po.issued_on']);
        abort_unless($allocation, 404);

        $last = self::entries()->where('allocation_id', $allocation->id)->orderByDesc('version')->lockForUpdate()->first();
        $version = (int) ($last?->version ?? 0);
        abort_unless($version === (int) $input['version'], 409, 'Versi estimasi tiba berubah. Muat ulang data pengiriman.');
        $expected = $input['expected_on'];
        if ($expected !== null && $expected < $allocation->issued_on) {
            throw ValidationException::withMessages(['expected_on' => 'Estimasi tiba tidak boleh sebelum tanggal terbit PO.']);
        }
        if ($expected === $last?->expected_on) {
            throw ValidationException::withMessages(['expected_on' => 'Ubah atau kosongkan tanggal estimasi sebelum menyimpan.']);
        }

        $id = self::entries()->insertGetId([
            'allocation_id' => $allocation->id, 'version' => $version + 1,
            'expected_on' => $expected, 'note' => $input['note'] ?? null,
            'recorded_by' => $user->id, 'created_at' => now(),
        ]);
        Audit::record($user->id, 'update_delivery_eta', 'project', $project->id, [
            'purchase_order_id' => $poId, 'allocation_id' => $allocation->id, 'delivery_update_id' => $id, 'version' => $version + 1,
        ]);

        return ['id' => (string) $id, 'version' => $version + 1];
    }
}
