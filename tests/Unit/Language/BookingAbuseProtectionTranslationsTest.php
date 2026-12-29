<?php

namespace Tests\Unit\Language;

use Tests\TestCase;

class BookingAbuseProtectionTranslationsTest extends TestCase
{
    private const KEYS = [
        'booking_limit_reached',
        'login_locked',
        'booking_limit_per_email',
        'booking_limit_per_email_hint',
        'booking_limit_per_ip',
        'booking_limit_per_ip_hint',
        'booking_limit_window_days',
        'booking_daily_cap',
        'booking_daily_cap_hint',
        'api_enabled',
        'api_enabled_hint',
    ];

    /**
     * Full strings that are genuinely the same word in that language.
     * Leave this empty unless a translated value must stay identical to English.
     *
     * @var array<string, list<string>>
     */
    private const IDENTICAL_ALLOWLIST = [];

    public function testBookingProtectionKeysAreTranslatedInEveryLanguage(): void
    {
        $lang = [];
        include APPPATH . 'language/english/translations_lang.php';
        $english = $lang;

        $files = glob(APPPATH . 'language/*/translations_lang.php');
        $this->assertNotEmpty($files);

        $checked = 0;

        foreach ($files as $file) {
            $language = basename(dirname($file));

            if ($language === 'english') {
                continue;
            }

            $lang = [];
            include $file;
            $checked++;

            foreach (self::KEYS as $key) {
                $this->assertArrayHasKey($key, $english, 'english ' . $key);
                $this->assertArrayHasKey($key, $lang, $language . ' ' . $key);
                $this->assertNotSame('', trim((string) $lang[$key]), $language . ' ' . $key);

                $allowed = in_array($key, self::IDENTICAL_ALLOWLIST[$language] ?? [], true);

                if ($allowed) {
                    continue;
                }

                $this->assertNotSame(
                    $english[$key],
                    $lang[$key],
                    $language . ' still uses the English text for ' . $key,
                );
            }
        }

        $this->assertSame(41, $checked);
    }
}
