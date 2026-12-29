<?php

namespace Tests\Unit\Helper;

use Tests\TestCase;

class RateLimitTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        require_once APPPATH . 'helpers/rate_limit_helper.php';
        $this->directory = sys_get_temp_dir() . '/meet-rate-limit-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $path) {
            @unlink($path);
        }

        @rmdir($this->directory);
    }

    public function testRequestsInsideTheLimitAreAllowed(): void
    {
        $this->assertTrue(rate_limit_allow('booking', 2, 60, $this->directory));
        $this->assertTrue(rate_limit_allow('booking', 2, 60, $this->directory));
    }

    public function testRequestOverTheLimitIsRejected(): void
    {
        rate_limit_allow('booking', 2, 60, $this->directory);
        rate_limit_allow('booking', 2, 60, $this->directory);

        $this->assertFalse(rate_limit_allow('booking', 2, 60, $this->directory));
    }

    public function testSeparateBucketsDoNotShareACount(): void
    {
        rate_limit_allow('hours', 1, 60, $this->directory);

        $this->assertTrue(rate_limit_allow('register', 1, 60, $this->directory));
    }
}
