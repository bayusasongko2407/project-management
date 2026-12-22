<?php

namespace App\Engineering;

use App\Models\EngineeringAsset;
use App\Models\EngineeringPunchItem;
use App\Models\EngineeringTestingRecord;
use Illuminate\Support\Facades\DB;

final class HandoverReadiness
{
    public function assess(int $projectId, bool $locking = false): array
    {
        $uat = EngineeringTestingRecord::query()->where('project_id', $projectId)->whereNotNull('uat_number')
            ->orderByDesc('uat_number')->when($locking, fn ($query) => $query->lockForUpdate())->first(['uat_status', 'uat_number']);
        $open = EngineeringPunchItem::query()->where('project_id', $projectId)->where('severity', 'critical')
            ->where('status', '!=', 'resolved');
        $critical = $locking ? $open->lockForUpdate()->pluck('id')->count() : $open->count();
        $impact = DB::table('engineering_asset_impacts')->where('project_id', $projectId)
            ->when($locking, fn ($query) => $query->lockForUpdate())->first(['status', 'reason']);
        $assetStatus = 'unassessed';
        if ($impact?->status === 'not_applicable' && filled($impact->reason)) {
            $assetStatus = 'not_applicable';
        } elseif ($impact?->status === 'applicable') {
            $assets = EngineeringAsset::query()->where('project_id', $projectId);
            if ($locking) {
                $statuses = $assets->lockForUpdate()->pluck('status');
                $verified = $statuses->isNotEmpty() && $statuses->every(fn (string $status) => $status === 'verified');
            } else {
                $verified = $assets->exists() && ! $assets->where('status', '!=', 'verified')->exists();
            }
            $assetStatus = $verified ? 'verified' : 'pending';
        }

        return [
            'uat_status' => $uat?->uat_status, 'uat_number' => $uat?->uat_number,
            'open_critical_items' => $critical, 'asset_status' => $assetStatus,
            'prerequisites_met' => $uat?->uat_status === 'passed' && $critical === 0 && in_array($assetStatus, ['not_applicable', 'verified'], true),
        ];
    }
}
