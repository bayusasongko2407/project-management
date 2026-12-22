<?php

namespace Tests\Feature\Engineering;

use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;
use Tests\TestCase;

/** Engine acceptance fixtures, not financial business-policy approval. */
class MariaDbRuntimeTest extends TestCase
{
    private PDO $first;

    private PDO $second;

    private string $table;

    protected function setUp(): void
    {
        parent::setUp();
        if (config('database.default') !== 'mysql') {
            $this->markTestSkipped('Requires the isolated MariaDB acceptance runner.');
        }
        $connection = DB::connection();
        $this->assertSame('engineering_test', $connection->getDatabaseName());
        $this->first = $connection->getPdo();
        $this->assertStringContainsString('mariadb', strtolower($this->first->query('SELECT VERSION()')->fetchColumn()));
        $config = $connection->getConfig();
        $dsn = ! empty($config['unix_socket']) ? 'mysql:unix_socket='.$config['unix_socket'] : 'mysql:host='.$config['host'].';port='.$config['port'];
        $this->second = new PDO($dsn.';dbname=engineering_test;charset=utf8mb4', $config['username'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->table = 'eng_acceptance_fixture_'.bin2hex(random_bytes(6));
        $this->first->exec("CREATE TABLE `$this->table` (id BIGINT PRIMARY KEY, reference_code VARCHAR(40) UNIQUE, amount DECIMAL(20,4) NOT NULL CHECK(amount >= 0)) ENGINE=InnoDB");
        $this->first->exec("INSERT INTO `$this->table` VALUES (1, 'labelled-fixture', 999999999999.1234)");
    }

    protected function tearDown(): void
    {
        foreach (['first', 'second'] as $name) {
            if (isset($this->$name) && $this->$name->inTransaction()) {
                $this->$name->rollBack();
            }
        }
        if (isset($this->table)) {
            $this->first->exec("DROP TABLE IF EXISTS `$this->table`");
        }
        parent::tearDown();
    }

    public function test_decimal_precision_and_transaction_rollback(): void
    {
        $this->assertSame('999999999999.1234', $this->first->query("SELECT amount FROM `$this->table` WHERE id = 1")->fetchColumn());
        $this->first->beginTransaction();
        $this->first->exec("UPDATE `$this->table` SET amount = 0.0001 WHERE id = 1");
        $this->first->rollBack();
        $this->assertSame('999999999999.1234', $this->second->query("SELECT amount FROM `$this->table` WHERE id = 1")->fetchColumn());
    }

    public function test_for_update_blocks_an_independent_connection_and_releases_after_rollback(): void
    {
        $this->second->exec('SET SESSION innodb_lock_wait_timeout = 1');
        $this->first->beginTransaction();
        $this->first->query("SELECT id FROM `$this->table` WHERE id = 1 FOR UPDATE")->fetchColumn();
        $this->second->beginTransaction();
        try {
            $this->second->exec("UPDATE `$this->table` SET amount = 1.0001 WHERE id = 1");
            $this->fail('An independent connection must not update the locked row.');
        } catch (PDOException $error) {
            $this->assertSame(1205, $error->errorInfo[1]);
        } finally {
            $this->second->rollBack();
            $this->first->rollBack();
        }
        $this->second->exec("UPDATE `$this->table` SET amount = 1.0001 WHERE id = 1");
        $this->assertSame('1.0001', $this->first->query("SELECT amount FROM `$this->table` WHERE id = 1")->fetchColumn());
    }

    public function test_unique_and_check_constraints_are_enforced(): void
    {
        foreach ([
            ["INSERT INTO `$this->table` VALUES (2, 'labelled-fixture', 1)", 1062],
            ["INSERT INTO `$this->table` VALUES (3, 'negative-fixture', -1)", 4025],
        ] as [$statement, $code]) {
            try {
                $this->first->exec($statement);
                $this->fail('Constraint violation must be rejected by MariaDB.');
            } catch (PDOException $error) {
                $this->assertSame($code, $error->errorInfo[1]);
            }
        }
        $this->assertSame(1, (int) $this->first->query("SELECT COUNT(*) FROM `$this->table`")->fetchColumn());
    }
}
