<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class InventoryLegacyRequests extends Command
{
    protected $signature = 'engineering:legacy-requests:inventory
        {--details : Include internal record IDs for private operator review}';

    protected $description = 'Inventory historical Client Request ownership and links without changing records';

    public function handle(): int
    {
        foreach (['engineering_requests', 'engineering_projects', 'engineering_documents', 'engineering_request_notices', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->error("Schema belum lengkap: {$table}.");

                return self::FAILURE;
            }
        }

        $summary = ['requests' => 0, 'with_legacy_project' => 0, 'attachments' => 0, 'notices' => 0, 'owner_status' => []];
        $requests = DB::table('engineering_requests as r')
            ->leftJoin('users as owner', 'owner.id', '=', 'r.requester_id')
            ->leftJoin('engineering_projects as p', 'p.request_id', '=', 'r.id')
            ->select([
                'r.id as request_id', 'r.requester_id', 'r.leader_id', 'r.status',
                'owner.id as owner_id', 'owner.active as owner_active', 'p.id as legacy_project_id',
            ])
            ->selectSub(DB::table('engineering_documents')->whereColumn('request_id', 'r.id')->selectRaw('COUNT(*)'), 'attachments')
            ->selectSub(DB::table('engineering_request_notices')->whereColumn('request_id', 'r.id')->selectRaw('COUNT(*)'), 'notices');

        foreach ($requests->lazyById(500, 'r.id', 'request_id') as $row) {
            $ownerStatus = match (true) {
                $row->owner_id === null => 'missing',
                ! (bool) $row->owner_active => 'inactive',
                default => 'active',
            };
            $summary['requests']++;
            $summary['with_legacy_project'] += (int) ($row->legacy_project_id !== null);
            $summary['attachments'] += (int) $row->attachments;
            $summary['notices'] += (int) $row->notices;
            $summary['owner_status'][$ownerStatus] = ($summary['owner_status'][$ownerStatus] ?? 0) + 1;

            if ($this->option('details')) {
                $this->line(json_encode([
                    'request_id' => (int) $row->request_id,
                    'historical_requester_id' => (int) $row->requester_id,
                    'historical_leader_id' => $row->leader_id === null ? null : (int) $row->leader_id,
                    'legacy_project_id' => $row->legacy_project_id === null ? null : (int) $row->legacy_project_id,
                    'legacy_status' => $row->status,
                    'owner_status' => $ownerStatus,
                    'attachments' => (int) $row->attachments,
                    'notices' => (int) $row->notices,
                ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
            }
        }

        $this->line(json_encode(['summary' => $summary], JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
