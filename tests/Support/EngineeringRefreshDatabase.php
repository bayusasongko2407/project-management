<?php

namespace Tests\Support;

use App\Engineering\TrialDatabase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

trait EngineeringRefreshDatabase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (! app()->environment('testing') || app()->configurationIsCached() || config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'engineering_test') {
            throw new \RuntimeException('Refusing destructive test: use dedicated engineering_test database and uncached testing config.');
        }
        TrialDatabase::protectTestRun();
        $db = DB::selectOne('SELECT DATABASE() AS db_name, VERSION() AS db_version');
        if ($db->db_name !== 'engineering_test' || ! str_contains(strtolower($db->db_version), 'mariadb')) {
            throw new \RuntimeException('Dedicated MariaDB engineering_test required.');
        }
    }
}
