<?php defined('BASEPATH') or exit('No direct script access allowed');

/* ----------------------------------------------------------------------------
 * Easy!Appointments - Online Appointment Scheduler
 *
 * @package     EasyAppointments
 * @license     https://opensource.org/licenses/GPL-3.0 - GPLv3
 * ---------------------------------------------------------------------------- */

if (!function_exists('ensure_database_connection')) {
    /**
     * Reopen the database connection when MySQL has closed it.
     *
     * PHP 8.1 and later make mysqli throw "MySQL server has gone away" instead of
     * returning false. CodeIgniter 3 only retries a query when mysqli returns
     * false, so a connection dropped during a Google or CalDAV call is never
     * replaced unless the application checks it first.
     */
    function ensure_database_connection(): void
    {
        if (!function_exists('get_instance')) {
            return;
        }

        /** @var EA_Controller $CI */
        $CI = &get_instance();

        if (!isset($CI->db) || !method_exists($CI->db, 'initialize')) {
            return;
        }

        $connection = $CI->db->conn_id ?? false;

        if ($connection !== false && (!is_object($connection) || !method_exists($connection, 'ping'))) {
            return;
        }

        $alive = false;

        if (is_object($connection)) {
            try {
                $alive = (bool) $connection->ping();
            } catch (Throwable) {
                $alive = false;
            }
        }

        if ($alive) {
            return;
        }

        try {
            if (method_exists($CI->db, 'close')) {
                $CI->db->close();
            }
        } catch (Throwable) {
            $CI->db->conn_id = false;
        }

        $CI->db->conn_id = false;
        $CI->db->initialize();
    }
}

if (!function_exists('acquire_console_sync_lock')) {
    /**
     * Take an exclusive lock so two console sync runs cannot overlap.
     *
     * @return resource|false Lock handle, or false when another sync already holds it.
     */
    function acquire_console_sync_lock()
    {
        $directory = FCPATH . 'storage/cache';

        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Could not create the sync lock directory.');
        }

        $handle = fopen($directory . '/console-sync.lock', 'c');

        if ($handle === false) {
            throw new RuntimeException('Could not open the sync lock file.');
        }

        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);

            return false;
        }

        return $handle;
    }
}
