<?php

namespace Tests\Unit;

use App\Engineering\TrialDatabase;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class TrialDatabaseIsolationTest extends TestCase
{
    public function test_same_server_is_rejected_even_with_different_endpoint_aliases(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('trial manual');
        TrialDatabase::assertDistinctInstances(['host' => 'localhost'], ['host' => '127.0.0.1'], fn () => ['server_host' => 'fixture', 'data_path' => '/fixture/live/']);
    }

    public function test_separate_data_directory_accepts_the_same_database_name(): void
    {
        TrialDatabase::assertDistinctInstances(['socket' => 'live'], ['socket' => 'testing'], fn ($connection) => [
            'server_host' => 'fixture', 'data_path' => '/fixture/'.$connection['socket'],
        ]);
        $this->addToAssertionCount(1);
    }

    public function test_unreachable_server_fails_closed_without_leaking_credentials(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('tidak dapat diverifikasi');
        TrialDatabase::assertDistinctInstances([], [], fn () => throw new RuntimeException('fixture secret'));
    }

    public function test_incomplete_identity_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('tidak lengkap');
        TrialDatabase::assertDistinctInstances([], [], fn () => ['server_host' => '', 'data_path' => '']);
    }
}
