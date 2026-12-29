<?php defined('BASEPATH') or exit('No direct script access allowed');

/* ----------------------------------------------------------------------------
 * Easy!Appointments - Online Appointment Scheduler
 *
 * @package     EasyAppointments
 * @license     https://opensource.org/licenses/GPL-3.0 - GPLv3
 * ---------------------------------------------------------------------------- */

/**
 * Booking abuse limits.
 *
 * Counts recent public bookings and rejects a new one when a limit is reached.
 */
class Booking_limits
{
    /**
     * @var EA_Controller|CI_Controller
     */
    protected EA_Controller|CI_Controller $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
    }

    /**
     * Normalize an email so equivalent addresses count as one person.
     *
     * Gmail and Googlemail ignore dots and anything after a plus tag.
     */
    public static function normalize_email(string $email): string
    {
        $email = strtolower(trim($email));
        $at = strrpos($email, '@');

        if ($at === false) {
            return $email;
        }

        $local = substr($email, 0, $at);
        $domain = substr($email, $at + 1);

        if ($domain === 'googlemail.com') {
            $domain = 'gmail.com';
        }

        if ($domain === 'gmail.com') {
            $local = explode('+', $local, 2)[0];
            $local = str_replace('.', '', $local);
        }

        return $local . '@' . $domain;
    }

    /**
     * Reject a new public booking when a configured limit is already reached.
     *
     * @throws RuntimeException When the booking is not allowed.
     */
    public function assert_can_book(string $email, string $ip, string $provider_timezone): void
    {
        $window_days = $this->setting_int('booking_limit_window_days', 7);
        $email_limit = $this->setting_int('booking_limit_per_email', 5);
        $ip_limit = $this->setting_int('booking_limit_per_ip', 5);
        $daily_cap = $this->setting_int('booking_daily_cap', 10);

        $window_start = date('Y-m-d H:i:s', strtotime('-' . $window_days . ' days'));
        $now = date('Y-m-d H:i:s');
        $email_key = self::normalize_email($email);

        if ($email_limit > 0 && $this->count_recent_email_bookings($email_key, $window_start, $now) >= $email_limit) {
            throw new RuntimeException(lang('booking_limit_reached'));
        }

        if ($ip_limit > 0 && $this->count_recent_ip_bookings($ip, $window_start, $now) >= $ip_limit) {
            throw new RuntimeException(lang('booking_limit_reached'));
        }

        if ($daily_cap > 0 && $this->count_bookings_created_today($provider_timezone) >= $daily_cap) {
            throw new RuntimeException(lang('booking_limit_reached'));
        }
    }

    private function setting_int(string $name, int $default): int
    {
        $value = setting($name, (string) $default);

        return is_numeric($value) ? max(0, (int) $value) : $default;
    }

    private function count_recent_email_bookings(string $email_key, string $window_start, string $now): int
    {
        $rows = $this->CI->db
            ->select('users.email')
            ->from('appointments')
            ->join('users', 'users.id = appointments.id_users_customer', 'inner')
            ->where('appointments.is_unavailability', 0)
            ->where('appointments.start_datetime >', $now)
            ->where('appointments.create_datetime >=', $window_start)
            ->get()
            ->result_array();

        $count = 0;

        foreach ($rows as $row) {
            if (self::normalize_email((string) $row['email']) === $email_key) {
                $count++;
            }
        }

        return $count;
    }

    private function count_recent_ip_bookings(string $ip, string $window_start, string $now): int
    {
        if ($ip === '' || !$this->CI->db->field_exists('booking_ip', 'appointments')) {
            return 0;
        }

        return $this->CI->db
            ->where('is_unavailability', 0)
            ->where('booking_ip', $ip)
            ->where('start_datetime >', $now)
            ->where('create_datetime >=', $window_start)
            ->count_all_results('appointments');
    }

    private function count_bookings_created_today(string $provider_timezone): int
    {
        $timezone = new DateTimeZone($provider_timezone ?: date_default_timezone_get());
        $start = new DateTime('today', $timezone);
        $end = new DateTime('tomorrow', $timezone);

        return $this->CI->db
            ->where('is_unavailability', 0)
            ->where('create_datetime >=', $start->format('Y-m-d H:i:s'))
            ->where('create_datetime <', $end->format('Y-m-d H:i:s'))
            ->count_all_results('appointments');
    }
}
