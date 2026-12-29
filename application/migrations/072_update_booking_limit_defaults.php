<?php defined('BASEPATH') or exit('No direct script access allowed');

/* ----------------------------------------------------------------------------
 * Easy!Appointments - Online Appointment Scheduler
 *
 * @package     EasyAppointments
 * @license     https://opensource.org/licenses/GPL-3.0 - GPLv3
 * ---------------------------------------------------------------------------- */

class Migration_Update_booking_limit_defaults extends EA_Migration
{
    /**
     * Upgrade method.
     *
     * Production already has the installer settings. This updates those stored
     * defaults, and also the values written by the first version of migration 071.
     */
    public function up(): void
    {
        $this->replace_default('booking_limit_per_email', ['3'], '5');
        $this->replace_default('booking_limit_per_ip', ['3'], '5');
        $this->replace_default('future_booking_limit', ['60', '90'], '30');
        $this->replace_default('book_advance_timeout', ['30'], '240');
    }

    /**
     * Downgrade method.
     */
    public function down(): void
    {
        $this->replace_default('booking_limit_per_email', ['5'], '3');
        $this->replace_default('booking_limit_per_ip', ['5'], '3');
        $this->replace_default('future_booking_limit', ['30'], '60');
    }

    /**
     * @param string[] $previous
     */
    private function replace_default(string $name, array $previous, string $next): void
    {
        $row = $this->db->get_where('settings', ['name' => $name])->row_array();

        if (empty($row) || !in_array((string) $row['value'], $previous, true)) {
            return;
        }

        $this->db->update('settings', ['value' => $next], ['name' => $name]);
    }
}
