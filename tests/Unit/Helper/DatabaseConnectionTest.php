<?php

namespace Tests\Unit\Helper;

use mysqli;
use mysqli_sql_exception;
use Tests\TestCase;

class DatabaseConnectionTest extends TestCase
{
    public function testMysqliThrowsWhenTheServerClosesTheConnection(): void
    {
        $connection = $this->connect();
        $killer = $this->connect();

        $killer->query('KILL ' . $connection->thread_id);

        $this->expectException(mysqli_sql_exception::class);
        $this->expectExceptionMessage('MySQL server has gone away');

        $connection->query('SELECT 1');
    }

    public function testANewConnectionWorksAfterTheServerClosesTheOldOne(): void
    {
        $connection = $this->connect();
        $killer = $this->connect();

        $killer->query('KILL ' . $connection->thread_id);

        try {
            $connection->query('SELECT 1');
            $this->fail('The closed connection should not accept a query.');
        } catch (mysqli_sql_exception) {
            $connection->close();
        }

        $replacement = $this->connect();
        $result = $replacement->query('SELECT 1 AS alive');

        $this->assertSame('1', $result->fetch_assoc()['alive']);
    }

    public function testConsoleSyncLockRejectsASecondHolder(): void
    {
        $path = sys_get_temp_dir() . '/meet-console-sync-lock-test';
        $first = fopen($path, 'c');
        $this->assertNotFalse($first);
        $this->assertTrue(flock($first, LOCK_EX | LOCK_NB));

        $script =
            '$handle = fopen(' .
            var_export($path, true) .
            ', "c"); exit(flock($handle, LOCK_EX | LOCK_NB) ? 0 : 2);';

        exec('php -r ' . escapeshellarg($script), $output, $status);

        flock($first, LOCK_UN);
        fclose($first);
        @unlink($path);

        $this->assertSame(2, $status);
    }

    private function connect(): mysqli
    {
        $config = dirname(__DIR__, 3) . '/config.php';

        if (!is_file($config) || !class_exists(mysqli::class)) {
            $this->markTestSkipped('Database configuration is not available.');
        }

        require_once $config;

        try {
            $connection = @new mysqli(\Config::DB_HOST, \Config::DB_USERNAME, \Config::DB_PASSWORD, \Config::DB_NAME);
        } catch (\Throwable) {
            $this->markTestSkipped('Database is not available.');
        }

        if ($connection->connect_errno) {
            $this->markTestSkipped('Database is not available.');
        }

        return $connection;
    }
}
