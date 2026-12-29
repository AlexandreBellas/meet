<?php defined('BASEPATH') or exit('No direct script access allowed');

/* ----------------------------------------------------------------------------
 * Easy!Appointments - Online Appointment Scheduler
 *
 * @package     EasyAppointments
 * @license     https://opensource.org/licenses/GPL-3.0 - GPLv3
 * ---------------------------------------------------------------------------- */

if (!function_exists('decode_company_logo')) {
    /**
     * Decode a stored company logo when it is a safe image data URL.
     *
     * @return array{bytes: string, mime: string, hash: string}|null
     */
    function decode_company_logo(?string $stored): ?array
    {
        $stored = trim((string) $stored);

        if ($stored === '' || !preg_match('#^data:(image/(?:png|jpeg|jpg|webp|gif|svg\+xml));base64,([A-Za-z0-9+/=\s]+)$#i', $stored, $matches)) {
            return null;
        }

        $declared = strtolower($matches[1]);
        if ($declared === 'image/jpg') {
            $declared = 'image/jpeg';
        }

        $bytes = base64_decode(preg_replace('/\s+/', '', $matches[2]) ?? '', true);

        if ($bytes === false || $bytes === '') {
            return null;
        }

        $mime = company_logo_mime($bytes);

        if ($mime === null || $mime !== $declared) {
            return null;
        }

        if ($mime === 'image/svg+xml' && !company_logo_svg_is_safe($bytes)) {
            return null;
        }

        return [
            'bytes' => $bytes,
            'mime' => $mime,
            'hash' => substr(hash('sha256', $bytes), 0, 16),
        ];
    }
}

if (!function_exists('company_logo_mime')) {
    function company_logo_mime(string $bytes): ?string
    {
        if (str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            return 'image/png';
        }

        if (str_starts_with($bytes, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }

        if (str_starts_with($bytes, 'GIF87a') || str_starts_with($bytes, 'GIF89a')) {
            return 'image/gif';
        }

        if (strlen($bytes) >= 12 && str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP') {
            return 'image/webp';
        }

        $start = ltrim($bytes);

        if (str_starts_with($start, '<svg') || str_starts_with($start, '<?xml')) {
            return 'image/svg+xml';
        }

        return null;
    }
}

if (!function_exists('company_logo_svg_is_safe')) {
    function company_logo_svg_is_safe(string $svg): bool
    {
        if (!str_contains($svg, '<svg')) {
            return false;
        }

        $patterns = [
            '/<script\b/i',
            '/<foreignObject\b/i',
            '/<iframe\b/i',
            '/<embed\b/i',
            '/<object\b/i',
            '/<link\b/i',
            '/\son[a-z]+\s*=/i',
            '/javascript\s*:/i',
            '/data\s*:/i',
            '/<use\b[^>]*(?:href|xlink:href)\s*=\s*["\']?\s*(?:https?:|\/\/)/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $svg)) {
                return false;
            }
        }

        return true;
    }
}

if (!function_exists('preview_https_url')) {
    function preview_https_url(string $url): string
    {
        return preg_replace('#^http://#i', 'https://', $url) ?? $url;
    }
}

if (!function_exists('booking_preview_image')) {
    /**
     * Absolute preview image for the public booking pages.
     *
     * @return array{url: string, alt: string}
     */
    function booking_preview_image(): array
    {
        $host = (string) parse_url(base_url(), PHP_URL_HOST);
        $logo = decode_company_logo(setting('company_logo'));

        if ($logo === null) {
            return [
                'url' => preview_https_url(base_url('assets/img/social-card.png')),
                'alt' => $host !== '' ? $host : 'Meet',
            ];
        }

        return [
            'url' => preview_https_url(site_url('booking/logo')) . '?v=' . $logo['hash'],
            'alt' => $host !== '' ? $host : 'Meet',
        ];
    }
}
