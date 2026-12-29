<?php

namespace Tests\Unit\Helper;

use Tests\TestCase;

class CompanyLogoTest extends TestCase
{
    protected function setUp(): void
    {
        require_once APPPATH . 'helpers/company_logo_helper.php';
    }

    public function testPngDataUrlDecodesToImageBytes(): void
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
            true,
        );
        $stored = 'data:image/png;base64,' . base64_encode((string) $png);

        $logo = decode_company_logo($stored);

        $this->assertNotNull($logo);
        $this->assertSame('image/png', $logo['mime']);
        $this->assertSame($png, $logo['bytes']);
        $this->assertSame(16, strlen($logo['hash']));
    }

    public function testMismatchedTypeIsRejected(): void
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
            true,
        );

        $this->assertNull(decode_company_logo('data:image/jpeg;base64,' . base64_encode((string) $png)));
    }

    public function testUnsafeSvgIsRejected(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

        $this->assertNull(decode_company_logo('data:image/svg+xml;base64,' . base64_encode($svg)));
    }

    public function testSafeSvgIsAccepted(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"><rect width="1" height="1"/></svg>';
        $logo = decode_company_logo('data:image/svg+xml;base64,' . base64_encode($svg));

        $this->assertNotNull($logo);
        $this->assertSame('image/svg+xml', $logo['mime']);
    }

    public function testPreviewUrlsUseHttps(): void
    {
        $this->assertSame(
            'https://meet.alebatistella.com/index.php/booking/logo',
            preview_https_url('http://meet.alebatistella.com/index.php/booking/logo'),
        );
    }

    public function testBookingLayoutUsesThePreviewComponent(): void
    {
        $layout = (string) file_get_contents(APPPATH . 'views/layouts/booking_layout.php');
        $meta = (string) file_get_contents(APPPATH . 'views/components/booking_preview_meta.php');

        $this->assertStringContainsString("component('booking_preview_meta')", $layout);
        $this->assertStringContainsString('twitter:card', $meta);
        $this->assertStringContainsString('summary', $meta);
        $this->assertStringNotContainsString('summary_large_image', $meta);
        $this->assertStringContainsString('og:url', $meta);
        $this->assertStringContainsString('og:type', $meta);
        $this->assertStringContainsString('og:image:alt', $meta);
        $this->assertStringContainsString("lang('booking_preview_description')", $meta);
    }
}
