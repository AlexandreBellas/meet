<?php

namespace Tests\Unit\Library;

use Booking_limits;
use Tests\TestCase;

class BookingLimitsTest extends TestCase
{
    public function testNormalizeEmailLowercasesAndTrims(): void
    {
        require_once APPPATH . 'libraries/Booking_limits.php';

        $this->assertSame('alex@example.com', Booking_limits::normalize_email('  Alex@Example.COM '));
    }

    public function testGmailDotsAndPlusTagsCountAsTheSameAddress(): void
    {
        require_once APPPATH . 'libraries/Booking_limits.php';

        $this->assertSame('alexbatistella@gmail.com', Booking_limits::normalize_email('Alex.Batistella+meet@gmail.com'));
        $this->assertSame('alexbatistella@gmail.com', Booking_limits::normalize_email('alexbatistella@googlemail.com'));
    }

    public function testOtherDomainsKeepDotsAndPlusTags(): void
    {
        require_once APPPATH . 'libraries/Booking_limits.php';

        $this->assertSame('alex.b+meet@example.com', Booking_limits::normalize_email('Alex.B+meet@Example.com'));
    }
}
