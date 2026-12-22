<?php

namespace Tests\Support;

use Illuminate\Support\Facades\Schema;

/** Isolated behavior fixtures; SQLite is never reported as MariaDB/locking acceptance. */
trait WorkManagementDatabase
{
    use EngineeringRefreshDatabase { beforeRefreshingDatabase as private requireMariaDbFixture; }

    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') === 'sqlite') {
            if (! app()->environment('testing') || app()->configurationIsCached() || config('database.connections.sqlite.database') !== ':memory:') {
                throw new \RuntimeException('Only isolated in-memory SQLite fixtures are allowed.');
            }

            return;
        }
        $this->requireMariaDbFixture();
    }

    protected function afterRefreshingDatabase(): void
    {
        $required = [
            'engineering_documents' => ['attachment_policy_version', 'retain_until'],
            'engineering_work_handovers' => ['signature_method', 'manager_signature'],
            'engineering_work_followups' => ['status', 'reviewed_by'],
        ];

        foreach ($required as $table => $columns) {
            if (! Schema::hasColumns($table, $columns)) {
                throw new \RuntimeException("WorkManagement fixture schema is incomplete after refresh: {$table} needs ".implode(', ', $columns).'. Check the private migration output.');
            }
        }
    }
}
