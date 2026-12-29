<?php defined('BASEPATH') or exit('No direct script access allowed');

/* ----------------------------------------------------------------------------
 * Easy!Appointments - Online Appointment Scheduler
 *
 * @package     EasyAppointments
 * @license     https://opensource.org/licenses/GPL-3.0 - GPLv3
 * ---------------------------------------------------------------------------- */

class Migration_Add_slug_column_to_services_table extends EA_Migration
{
    /**
     * Upgrade method.
     */
    public function up(): void
    {
        if (!$this->db->field_exists('slug', 'services')) {
            $this->dbforge->add_column('services', [
                'slug' => [
                    'type' => 'VARCHAR',
                    'constraint' => '64',
                    'null' => true,
                    'after' => 'name',
                ],
            ]);
        }

        $table = $this->db->dbprefix('services');
        $index = $this->db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = 'services_slug_unique'")->row_array();

        if (empty($index)) {
            $this->db->query("ALTER TABLE `{$table}` ADD UNIQUE KEY `services_slug_unique` (`slug`)");
        }
    }

    /**
     * Downgrade method.
     */
    public function down(): void
    {
        $table = $this->db->dbprefix('services');
        $index = $this->db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = 'services_slug_unique'")->row_array();

        if (!empty($index)) {
            $this->db->query("ALTER TABLE `{$table}` DROP INDEX `services_slug_unique`");
        }

        if ($this->db->field_exists('slug', 'services')) {
            $this->dbforge->drop_column('services', 'slug');
        }
    }
}
