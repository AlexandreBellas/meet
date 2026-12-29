<?php defined('BASEPATH') or exit('No direct script access allowed');

/* ----------------------------------------------------------------------------
 * Easy!Appointments - Open Source Web Scheduler
 *
 * @package     EasyAppointments
 * @license     http://opensource.org/licenses/GPL-3.0 - GPLv3
 * ---------------------------------------------------------------------------- */

if (!function_exists('rate_limit')) {
    /**
     * Rate-limit requests for one client and bucket.
     *
     * The counter lives in a locked file under storage/cache, so it works on
     * shared hosting and concurrent requests cannot skip the count.
     *
     * @param string $ip Client IP address.
     * @param int $max_requests Number of allowed requests.
     * @param int $duration Window length in seconds.
     * @param string $bucket Separate counter name, so endpoints do not share one budget.
     */
    function rate_limit(string $ip, int $max_requests = 100, int $duration = 120, string $bucket = 'global'): void
    {
        if (is_cli()) {
            return;
        }

        $CI = function_exists('get_instance') ? get_instance() : null;

        if ($CI && $CI->config->item('rate_limiting') === false) {
            return;
        }

        if (!rate_limit_allow($bucket . '|' . $ip, $max_requests, $duration)) {
            http_response_code(429);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Retry-After: ' . $duration);
            echo 'Too many requests. Please try again later.';
            exit();
        }
    }
}

if (!function_exists('rate_limit_allow')) {
    /**
     * Count one hit and tell whether it is still inside the limit.
     */
    function rate_limit_allow(string $key, int $max_requests, int $duration, ?string $directory = null): bool
    {
        $directory ??= rtrim(FCPATH, '/') . '/storage/cache';

        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            return true;
        }

        rate_limit_cleanup($directory);

        $path = $directory . '/rate_limit_' . hash('sha256', $key) . '.json';
        $handle = fopen($path, 'c+');

        if ($handle === false) {
            return true;
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                return true;
            }

            $raw = stream_get_contents($handle);
            $state = json_decode($raw ?: '', true);
            $now = time();

            if (!is_array($state) || ($state['expires'] ?? 0) <= $now) {
                $state = ['count' => 0, 'expires' => $now + $duration];
            }

            $state['count'] = (int) $state['count'] + 1;

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($state));
            fflush($handle);
            flock($handle, LOCK_UN);

            return $state['count'] <= $max_requests;
        } finally {
            fclose($handle);
        }
    }
}

if (!function_exists('rate_limit_cleanup')) {
    /**
     * Delete expired rate-limit files. Runs at most once a minute.
     */
    function rate_limit_cleanup(string $directory): void
    {
        $stamp = $directory . '/rate_limit_cleanup';

        if (is_file($stamp) && filemtime($stamp) > time() - 60) {
            return;
        }

        touch($stamp);

        foreach (glob($directory . '/rate_limit_*.json') ?: [] as $path) {
            $state = json_decode((string) file_get_contents($path), true);

            if (!is_array($state) || ($state['expires'] ?? 0) <= time()) {
                @unlink($path);
            }
        }
    }
}
