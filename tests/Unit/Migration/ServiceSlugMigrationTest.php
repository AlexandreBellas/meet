<?php

namespace Tests\Unit\Migration;

use Tests\TestCase;

class ServiceSlugMigrationTest extends TestCase
{
    public function testMigrationAddsAndRemovesTheSlugColumn(): void
    {
        $mysqli = $this->connect();

        if ($mysqli === null) {
            $this->markTestSkipped('The service slug migration test needs a reachable application database.');
        }

        $root = dirname(__DIR__, 3);

        $saved_slugs = [];

        try {
            $this->runConsole($root, 'migrate');
            $this->assertTrue($this->slugColumnExists($mysqli), 'The slug column should exist after migrate up.');
            $this->assertTrue($this->slugIndexExists($mysqli), 'The unique slug index should exist after migrate up.');
            $saved_slugs = $this->currentSlugs($mysqli);

            for ($step = 0; $step < 5 && $this->slugColumnExists($mysqli); $step++) {
                $this->runConsole($root, 'migrate down');
            }
            $this->assertFalse($this->slugColumnExists($mysqli), 'The slug column should be removed after migrate down.');
            $this->assertFalse($this->slugIndexExists($mysqli), 'The unique slug index should be removed after migrate down.');

            $this->runConsole($root, 'migrate');
            $this->assertTrue($this->slugColumnExists($mysqli), 'The slug column should exist again after migrate up.');
            $this->assertTrue($this->slugIndexExists($mysqli), 'The unique slug index should exist again after migrate up.');
        } finally {
            $this->runConsole($root, 'migrate');
            $this->restoreSlugs($mysqli, $saved_slugs);
            $mysqli->close();
        }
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

    private function runConsole(string $root, string $arguments): void
    {
        $command = 'php ' . escapeshellarg($root . '/index.php') . ' console ' . $arguments;
        exec($command . ' 2>&1', $output, $status);

        $this->assertSame(0, $status, implode("\n", $output));
    }

    private function slugColumnExists(\mysqli $mysqli): bool
    {
        $result = $mysqli->query("SHOW COLUMNS FROM ea_services LIKE 'slug'");

        return $result !== false && $result->num_rows > 0;
    }

    private function slugIndexExists(\mysqli $mysqli): bool
    {
        $result = $mysqli->query("SHOW INDEX FROM ea_services WHERE Key_name = 'services_slug_unique'");

        return $result !== false && $result->num_rows > 0;
    }

    /**
     * @return array<int, string|null>
     */
    private function currentSlugs(\mysqli $mysqli): array
    {
        $slugs = [];
        $result = $mysqli->query('SELECT id, slug FROM ea_services');

        if ($result === false) {
            return $slugs;
        }

        while ($row = $result->fetch_assoc()) {
            $slugs[(int) $row['id']] = $row['slug'];
        }

        return $slugs;
    }

    /**
     * @param array<int, string|null> $slugs
     */
    private function restoreSlugs(\mysqli $mysqli, array $slugs): void
    {
        if (!$this->slugColumnExists($mysqli)) {
            return;
        }

        $statement = $mysqli->prepare('UPDATE ea_services SET slug = ? WHERE id = ?');
        $clear = $mysqli->prepare('UPDATE ea_services SET slug = NULL WHERE id = ?');

        if ($statement === false || $clear === false) {
            return;
        }

        foreach ($slugs as $id => $slug) {
            if ($slug === null || $slug === '') {
                $clear->bind_param('i', $id);
                $clear->execute();
                continue;
            }

            $statement->bind_param('si', $slug, $id);
            $statement->execute();
        }

        $statement->close();
        $clear->close();
    }
}
