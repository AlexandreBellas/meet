<?php defined('BASEPATH') or exit('No direct script access allowed');

/* ----------------------------------------------------------------------------
 * Easy!Appointments - Online Appointment Scheduler
 *
 * @package     EasyAppointments
 * @license     https://opensource.org/licenses/GPL-3.0 - GPLv3
 * ---------------------------------------------------------------------------- */

class Migration_Add_booking_abuse_protection extends EA_Migration
{
    /**
     * Upgrade method.
     */
    public function up(): void
    {
        if (!$this->db->field_exists('booking_ip', 'appointments')) {
            $this->dbforge->add_column('appointments', [
                'booking_ip' => [
                    'type' => 'VARCHAR',
                    'constraint' => '45',
                    'null' => true,
                ],
            ]);
        }

        $this->insert_setting_if_missing('booking_limit_per_email', '5');
        $this->insert_setting_if_missing('booking_limit_per_ip', '5');
        $this->insert_setting_if_missing('booking_limit_window_days', '7');
        $this->insert_setting_if_missing('booking_daily_cap', '10');
        $this->insert_setting_if_missing('api_enabled', '0');
    }

    /**
     * Downgrade method.
     */
    public function down(): void
    {
        if ($this->db->field_exists('booking_ip', 'appointments')) {
            $this->dbforge->drop_column('appointments', 'booking_ip');
        }

        foreach (
            [
                'booking_limit_per_email',
                'booking_limit_per_ip',
                'booking_limit_window_days',
                'booking_daily_cap',
                'api_enabled',
            ]
            as $name
        ) {
            $this->db->delete('settings', ['name' => $name]);
        }
    }

    private function insert_setting_if_missing(string $name, string $value): void
    {
        if ($this->db->get_where('settings', ['name' => $name])->num_rows()) {
            return;
        }

        $this->db->insert('settings', [
            'name' => $name,
            'value' => $value,
        ]);
    }
}
