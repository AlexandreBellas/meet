<?php defined('BASEPATH') or exit('No direct script access allowed');

/* ----------------------------------------------------------------------------
 * Easy!Appointments - Online Appointment Scheduler
 *
 * @package     EasyAppointments
 * @license     https://opensource.org/licenses/GPL-3.0 - GPLv3
 * ---------------------------------------------------------------------------- */

/**
 * Meeting labels.
 *
 * Public meeting URLs use a slug of the service name. A service named "30min"
 * is booked at /30min. Labels never replace an existing controller or route.
 */
class Meeting_labels
{
    public const PATTERN = '/^[a-z0-9-]{1,64}$/D';

    /**
     * Return true when a label is safe to look up.
     */
    public function is_valid(mixed $label): bool
    {
        return is_string($label) && preg_match(self::PATTERN, $label) === 1;
    }

    /**
     * Turn a service name into a URL label.
     */
    public function slugify(string $name): string
    {
        $slug = strtolower(trim($name));

        if (function_exists('iconv')) {
            $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $slug);

            if (is_string($transliterated) && $transliterated !== '') {
                $slug = strtolower($transliterated);
            }
        }

        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        $slug = substr($slug, 0, 64);
        $slug = trim($slug, '-');

        return $slug;
    }

    /**
     * Labels that must keep opening an existing controller or public path.
     *
     * @return list<string>
     */
    public function reserved_labels(): array
    {
        $reserved = [
            'api',
            'assets',
            'application',
            'build',
            'config',
            'docs',
            'index.php',
            'storage',
            'system',
            'vendor',
        ];

        $controllers = glob(APPPATH . 'controllers/*.php') ?: [];

        foreach ($controllers as $controller) {
            $reserved[] = strtolower(pathinfo($controller, PATHINFO_FILENAME));
        }

        $api_controllers = glob(APPPATH . 'controllers/api/v1/*.php') ?: [];

        foreach ($api_controllers as $controller) {
            $reserved[] = strtolower(pathinfo($controller, PATHINFO_FILENAME));
        }

        return array_values(array_unique($reserved));
    }

    /**
     * Return true when a label would shadow an existing route.
     */
    public function is_reserved(string $label): bool
    {
        return in_array(strtolower($label), $this->reserved_labels(), true);
    }

    /**
     * Assign a unique public label to each service.
     *
     * @param array<int, array<string, mixed>> $services
     *
     * @return array<int, string> Service id to label.
     */
    public function assign_labels(array $services): array
    {
        $labels = [];
        $used = [];

        foreach ($services as $service) {
            $id = (int) ($service['id'] ?? 0);
            $base = $this->slugify((string) ($service['name'] ?? ''));

            if ($base === '' || !$this->is_valid($base) || $this->is_reserved($base) || isset($used[$base])) {
                $suffix = '-' . $id;
                $trimmed = substr($base !== '' ? $base : 'meeting', 0, 64 - strlen($suffix));
                $base = trim($trimmed, '-') . $suffix;
            }

            if (!$this->is_valid($base) || $this->is_reserved($base) || isset($used[$base])) {
                $base = 'meeting-' . $id;
            }

            $labels[$id] = $base;
            $used[$base] = true;
        }

        return $labels;
    }

    /**
     * Find a publicly listed service by its assigned label.
     *
     * @param array<int, array<string, mixed>> $services
     *
     * @return array<string, mixed>|null
     */
    public function find_service(array $services, string $label): ?array
    {
        if (!$this->is_valid($label) || $this->is_reserved($label)) {
            return null;
        }

        $assigned = $this->assign_labels($services);

        foreach ($services as $service) {
            $id = (int) ($service['id'] ?? 0);

            if (($assigned[$id] ?? null) === $label) {
                return $service;
            }
        }

        return null;
    }
}
