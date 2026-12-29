<?php

namespace Tests\Unit\Helper;

use Tests\TestCase;

class ClientIpTest extends TestCase
{
    protected function setUp(): void
    {
        require_once APPPATH . 'helpers/client_ip_helper.php';
    }

    public function testDirectRequestIgnoresForwardedHeader(): void
    {
        $ip = client_ip(
            [
                'REMOTE_ADDR' => '203.0.113.10',
                'HTTP_X_FORWARDED_FOR' => '198.51.100.20',
            ],
            ['127.0.0.1'],
        );

        $this->assertSame('203.0.113.10', $ip);
    }

    public function testTrustedProxyUsesTheForwardedClient(): void
    {
        $ip = client_ip(
            [
                'REMOTE_ADDR' => '10.0.0.8',
                'HTTP_X_FORWARDED_FOR' => '198.51.100.20, 10.0.0.8',
            ],
            ['10.0.0.0/8'],
        );

        $this->assertSame('198.51.100.20', $ip);
    }

    public function testSpoofedLeftmostAddressIsIgnoredBehindATrustedProxy(): void
    {
        $ip = client_ip(
            [
                'REMOTE_ADDR' => '192.168.1.4',
                'HTTP_X_FORWARDED_FOR' => '203.0.113.9, 198.51.100.20',
            ],
            ['192.168.0.0/16'],
        );

        $this->assertSame('198.51.100.20', $ip);
    }
}
