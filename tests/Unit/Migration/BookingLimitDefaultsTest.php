<?php

namespace Tests\Unit\Migration;

use Tests\TestCase;

class BookingLimitDefaultsTest extends TestCase
{
    public function testMigrationAddsOnlyTheNewSettingsAndLeavesExistingDefaultsAlone(): void
    {
        $root = dirname(__DIR__, 3);

        $this->assertFileDoesNotExist($root . '/application/migrations/072_update_booking_limit_defaults.php');

        $migration = (string) file_get_contents($root . '/application/migrations/071_add_booking_abuse_protection.php');

        $this->assertStringContainsString("insert_setting_if_missing('booking_limit_per_email', '5')", $migration);
        $this->assertStringContainsString("insert_setting_if_missing('booking_limit_per_ip', '5')", $migration);
        $this->assertStringContainsString("insert_setting_if_missing('booking_limit_window_days', '7')", $migration);
        $this->assertStringContainsString("insert_setting_if_missing('booking_daily_cap', '10')", $migration);
        $this->assertStringContainsString("insert_setting_if_missing('api_enabled', '0')", $migration);
        $this->assertStringNotContainsString('future_booking_limit', $migration);
        $this->assertStringNotContainsString('book_advance_timeout', $migration);
        $this->assertStringNotContainsString('replace_default', $migration);

        $availability = (string) file_get_contents($root . '/application/libraries/Availability.php');
        $this->assertStringContainsString("setting('book_advance_timeout', 0)", $availability);
        $this->assertStringContainsString("setting('future_booking_limit', 90)", $availability);

        $businessSettings = (string) file_get_contents($root . '/application/views/pages/business_settings.php');
        $this->assertMatchesRegularExpression(
            '/id="book-advance-timeout"[^>]*min="15"/',
            $businessSettings,
        );
        $this->assertMatchesRegularExpression(
            '/id="future-booking-limit"[^>]*min="15"/',
            $businessSettings,
        );
    }

    public function testMigrateDoesNotRewriteExistingNoticeOrHorizon(): void
    {
        $mysqli = $this->connect();

        if ($mysqli === null) {
            $this->markTestSkipped('The booking limit migration test needs a reachable application database.');
        }

        $beforeTimeout = $this->setting($mysqli, 'book_advance_timeout');
        $beforeHorizon = $this->setting($mysqli, 'future_booking_limit');

        $root = dirname(__DIR__, 3);
        $command = 'php ' . escapeshellarg($root . '/index.php') . ' console migrate';
        exec($command . ' 2>&1', $output, $status);
        $this->assertSame(0, $status, implode("\n", $output));

        $this->assertSame($beforeTimeout, $this->setting($mysqli, 'book_advance_timeout'));
        $this->assertSame($beforeHorizon, $this->setting($mysqli, 'future_booking_limit'));
        $this->assertNotSame('', $this->setting($mysqli, 'booking_limit_per_email'));
        $this->assertNotSame('', $this->setting($mysqli, 'booking_limit_per_ip'));
        $this->assertNotSame('', $this->setting($mysqli, 'booking_daily_cap'));
        $this->assertNotSame('', $this->setting($mysqli, 'api_enabled'));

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
