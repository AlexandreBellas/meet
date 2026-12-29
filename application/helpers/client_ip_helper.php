<?php defined('BASEPATH') or exit('No direct script access allowed');

/* ----------------------------------------------------------------------------
 * Easy!Appointments - Online Appointment Scheduler
 *
 * @package     EasyAppointments
 * @license     https://opensource.org/licenses/GPL-3.0 - GPLv3
 * ---------------------------------------------------------------------------- */

if (!function_exists('client_ip')) {
    /**
     * Return the visitor IP address.
     *
     * Forwarded headers are used only when the TCP peer is a trusted proxy.
     * A direct client cannot choose its address by sending X-Forwarded-For.
     *
     * @param array|null $server Request server values. Defaults to $_SERVER.
     * @param array|null $trusted_proxies Trusted proxy IPs or CIDR ranges.
     */
    function client_ip(?array $server = null, ?array $trusted_proxies = null): string
    {
        $server ??= $_SERVER;
        $remote = trim((string) ($server['REMOTE_ADDR'] ?? ''));

        if (!filter_var($remote, FILTER_VALIDATE_IP)) {
            return '0.0.0.0';
        }

        $trusted_proxies ??= trusted_proxy_ranges();

        if (!ip_in_ranges($remote, $trusted_proxies)) {
            return $remote;
        }

        $forwarded = (string) ($server['HTTP_X_FORWARDED_FOR'] ?? '');
        $chain = array_values(
            array_filter(array_map('trim', explode(',', $forwarded)), static function (string $candidate): bool {
                return filter_var($candidate, FILTER_VALIDATE_IP) !== false;
            }),
        );

        for ($index = count($chain) - 1; $index >= 0; $index--) {
            if (!ip_in_ranges($chain[$index], $trusted_proxies)) {
                return $chain[$index];
            }
        }

        return $remote;
    }
}

if (!function_exists('trusted_proxy_ranges')) {
    /**
     * Proxy ranges allowed to supply X-Forwarded-For.
     *
     * Hostinger shared hosting reaches PHP through a local reverse proxy, so
     * private and loopback peers are trusted. Extra ranges can be listed in
     * the PROXY_IPS environment variable.
     *
     * @return string[]
     */
    function trusted_proxy_ranges(): array
    {
        $ranges = ['127.0.0.0/8', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', '::1/128', 'fc00::/7', 'fe80::/10'];

        $configured = getenv('PROXY_IPS') ?: '';

        foreach (explode(',', $configured) as $range) {
            $range = trim($range);

            if ($range !== '') {
                $ranges[] = $range;
            }
        }

        return $ranges;
    }
}

if (!function_exists('ip_in_ranges')) {
    /**
     * Tell whether an IP address belongs to one of the given addresses or CIDR ranges.
     *
     * @param string[] $ranges
     */
    function ip_in_ranges(string $ip, array $ranges): bool
    {
        foreach ($ranges as $range) {
            if (ip_in_range($ip, $range)) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('ip_in_range')) {
    /**
     * Tell whether an IP address belongs to an address or CIDR range.
     */
    function ip_in_range(string $ip, string $range): bool
    {
        if (!str_contains($range, '/')) {
            return $ip === $range;
        }

        [$subnet, $bits] = explode('/', $range, 2);
        $ip_bin = @inet_pton($ip);
        $subnet_bin = @inet_pton($subnet);

        if ($ip_bin === false || $subnet_bin === false || strlen($ip_bin) !== strlen($subnet_bin)) {
            return false;
        }

        $bits = (int) $bits;
        $max_bits = strlen($ip_bin) * 8;

        if ($bits < 0 || $bits > $max_bits) {
            return false;
        }

        $bytes = intdiv($bits, 8);
        $remainder = $bits % 8;

        if ($bytes > 0 && substr($ip_bin, 0, $bytes) !== substr($subnet_bin, 0, $bytes)) {
            return false;
        }

        if ($remainder === 0) {
            return true;
        }

        $mask = (0xff << (8 - $remainder)) & 0xff;

        return (ord($ip_bin[$bytes]) & $mask) === (ord($subnet_bin[$bytes]) & $mask);
    }
}
