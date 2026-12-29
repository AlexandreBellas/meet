<?php

namespace Tests\Unit\Migration;

use Tests\TestCase;

class BookingLimitDefaultsTest extends TestCase
{
    public function testMigratedDefaultsAreFiveBookingsAndThirtyDays(): void
    {
        $mysqli = $this->connect();

        if ($mysqli === null) {
            $this->markTestSkipped('The booking limit migration test needs a reachable application database.');
        }

        $root = dirname(__DIR__, 3);
        $command = 'php ' . escapeshellarg($root . '/index.php') . ' console migrate';
        exec($command . ' 2>&1', $output, $status);
        $this->assertSame(0, $status, implode("\n", $output));

        $this->assertSame('5', $this->setting($mysqli, 'booking_limit_per_email'));
        $this->assertSame('5', $this->setting($mysqli, 'booking_limit_per_ip'));
        $this->assertSame('30', $this->setting($mysqli, 'future_booking_limit'));
        $this->assertSame('240', $this->setting($mysqli, 'book_advance_timeout'));

        $mysqli->close();
    }

    private function connect(): ?\mysqli
    {
        $config = dirname(__DIR__, 3) . '/config.php';

        if (!is_file($config) || !class_exists(\mysqli::class)) {
            return null;
        }

        require_once $config;

        try {
            $mysqli = @new \mysqli(\Config::DB_HOST, \Config::DB_USERNAME, \Config::DB_PASSWORD, \Config::DB_NAME);
        } catch (\Throwable) {
            return null;
        }

        if ($mysqli->connect_errno) {
            return null;
        }

        return $mysqli;
    }

    private function setting(\mysqli $mysqli, string $name): string
    {
        $statement = $mysqli->prepare('SELECT value FROM ea_settings WHERE name = ?');
        $statement->bind_param('s', $name);
        $statement->execute();
        $result = $statement->get_result()->fetch_assoc();
        $statement->close();

        return (string) ($result['value'] ?? '');
    }
}
