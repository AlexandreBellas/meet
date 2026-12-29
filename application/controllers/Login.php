<?php defined('BASEPATH') or exit('No direct script access allowed');

/* ----------------------------------------------------------------------------
 * Easy!Appointments - Online Appointment Scheduler
 *
 * @package     EasyAppointments
 * @author      A.Tselegidis <alextselegidis@gmail.com>
 * @copyright   Copyright (c) Alex Tselegidis
 * @license     https://opensource.org/licenses/GPL-3.0 - GPLv3
 * @link        https://easyappointments.org
 * @since       v1.5.0
 * ---------------------------------------------------------------------------- */

/**
 * Login controller.
 *
 * Handles the login page functionality.
 *
 * @package Controllers
 */
class Login extends EA_Controller
{
    /**
     * Login constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->load->library('accounts');
        $this->load->library('ldap_client');
        $this->load->library('email_messages');

        script_vars([
            'dest_url' => session('dest_url', site_url('calendar')),
        ]);
    }

    /**
     * Render the login page.
     */
    public function index(): void
    {
        method('get');

        if (session('user_id')) {
            redirect('calendar');
            return;
        }

        html_vars([
            'page_title' => lang('login'),
            'base_url' => config('base_url'),
            'dest_url' => session('dest_url', site_url('calendar')),
            'company_name' => setting('company_name'),
            'require_captcha' => setting('require_captcha'),
            'altcha_enabled' => setting('altcha_enabled'),
        ]);

        $this->load->view('pages/login');
    }

    /**
     * Validate the provided credentials and start a new session if the validation was successful.
     */
    public function validate(): void
    {
        try {
            method('post');

            if (!$this->apply_login_rate_limit((string) request('username'))) {
                json_response(
                    [
                        'success' => false,
                        'message' => lang('login_locked'),
                    ],
                    429,
                );

                return;
            }

            check('username', 'string');
            check('password', 'string');
            check('captcha', 'string|null');

            $require_captcha = (bool) setting('require_captcha');

            // Validate CAPTCHA or ALTCHA
            if ($require_captcha) {
                $altcha_enabled = setting('altcha_enabled') === '1';

                if ($altcha_enabled) {
                    check('altcha_payload', 'string|null');
                    $altcha_payload = request('altcha_payload');

                    $this->load->library('altcha_client');

                    if (!$this->altcha_client->verify($altcha_payload)) {
                        json_response([
                            'success' => false,
                            'altcha_verification' => false,
                        ]);
                        return;
                    }
                } else {
                    $captcha = request('captcha');
                    $captcha_phrase = session('captcha_phrase');

                    // A phrase is valid for a single attempt, so that one solved image cannot be replayed
                    $this->session->unset_userdata('captcha_phrase');

                    if (
                        empty($captcha_phrase) ||
                        empty($captcha) ||
                        strtoupper($captcha_phrase) !== strtoupper($captcha)
                    ) {
                        json_response([
                            'success' => false,
                            'captcha_verification' => false,
                        ]);
                        return;
                    }
                }
            }

            $username = request('username');

            if (empty($username)) {
                throw new InvalidArgumentException('No username value provided.');
            }

            // Validate username format to prevent injection
            if (!preg_match('/^[a-zA-Z0-9_@.\-]+$/', $username) || strlen($username) > 255) {
                throw new InvalidArgumentException(lang('invalid_credentials_provided'));
            }

            $password = request('password');

            if (empty($password)) {
                throw new InvalidArgumentException('No password value provided.');
            }

            // Password length check
            if (strlen($password) > MAX_PASSWORD_LENGTH) {
                throw new InvalidArgumentException(lang('invalid_credentials_provided'));
            }

            $user_data = $this->accounts->check_login($username, $password);

            if (empty($user_data)) {
                $user_data = $this->ldap_client->check_login($username, $password);
            }

            if (empty($user_data)) {
                // Log failed login attempt
                $this->record_login_failure($username);

                log_message(
                    'info',
                    'Failed login attempt for username: ' . $username . ' from IP: ' . client_ip(),
                );

                // Use constant time response to prevent username enumeration
                usleep(random_int(100000, 300000)); // 100-300ms delay

                json_response([
                    'success' => false,
                    'message' => lang('invalid_credentials_provided'),
                ]);

                return;
            }

            $this->clear_login_rate_limit($username);

            $this->session->sess_regenerate(true); // Regenerate session ID and delete old session

            session($user_data); // Save data in the session.

            log_message('info', 'Successful login for user: ' . $username . ' from IP: ' . client_ip());

            json_response([
                'success' => true,
            ]);
        } catch (Throwable $e) {
            json_exception($e);
        }
    }

    /**
     * Get the rate limiting cache key of the requesting client.
     *
     * @return string|null Null when the cache driver is not available.
     */
    private function login_limit_path(string $key): string
    {
        return rtrim(FCPATH, '/') . '/storage/cache/login_limit_' . hash('sha256', $key) . '.json';
    }

    private function read_login_limit(string $key): array
    {
        $path = $this->login_limit_path($key);

        if (!is_file($path)) {
            return ['failures' => 0, 'locked_until' => 0, 'lock_seconds' => LOGIN_RATE_LIMIT_WINDOW];
        }

        $state = json_decode((string) file_get_contents($path), true);

        return is_array($state)
            ? $state
            : ['failures' => 0, 'locked_until' => 0, 'lock_seconds' => LOGIN_RATE_LIMIT_WINDOW];
    }

    private function write_login_limit(string $key, array $state): void
    {
        $path = $this->login_limit_path($key);
        $handle = fopen($path, 'c+');

        if ($handle === false) {
            return;
        }

        flock($handle, LOCK_EX);
        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, json_encode($state));
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
    }

    /**
     * Tell whether this IP or username is currently locked out.
     */
    private function apply_login_rate_limit(string $username): bool
    {
        $keys = ['ip:' . client_ip()];

        if ($username !== '') {
            $keys[] = 'user:' . strtolower($username);
        }

        foreach ($keys as $key) {
            $state = $this->read_login_limit($key);

            if ((int) ($state['locked_until'] ?? 0) > time()) {
                log_message('error', 'Login rate limit exceeded for ' . $key);

                return false;
            }
        }

        return true;
    }

    private function record_login_failure(string $username): void
    {
        $keys = ['ip:' . client_ip(), 'user:' . strtolower($username)];

        foreach ($keys as $key) {
            $state = $this->read_login_limit($key);
            $state['failures'] = (int) ($state['failures'] ?? 0) + 1;
            $state['lock_seconds'] = (int) ($state['lock_seconds'] ?? LOGIN_RATE_LIMIT_WINDOW);

            if ($state['failures'] >= LOGIN_RATE_LIMIT_ATTEMPTS) {
                $state['locked_until'] = time() + $state['lock_seconds'];
                $state['lock_seconds'] = min($state['lock_seconds'] * 2, 7200);
                $state['failures'] = 0;
            }

            $this->write_login_limit($key, $state);
        }
    }

    private function clear_login_rate_limit(string $username): void
    {
        @unlink($this->login_limit_path('ip:' . client_ip()));
        @unlink($this->login_limit_path('user:' . strtolower($username)));
    }
}
