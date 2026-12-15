<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Filters\AdminAuth;
use App\Models\AdminModel;

/** Admin sign-in and sign-out. Five wrong passwords lock the account for 15 minutes; the route is also throttled per IP. */
class Auth extends BaseController
{
    public const MAX_FAILS    = 5;
    public const LOCK_SECONDS = 900;

    public function login()
    {
        if (session('admin_id')) {
            return redirect()->to(site_url('admin'));
        }

        return $this->noStore(view('admin/login'));
    }

    public function attempt()
    {
        $email    = mb_strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        $generic  = 'Invalid email or password.';
        $fail     = static fn (string $msg) => redirect()->to(site_url('admin/login'))->with('error', $msg)->withInput();

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || strlen($password) > 4096) {
            return $fail($generic);
        }

        $model = new AdminModel();
        $admin = $model->where('email', $email)->first();

        if ($admin && $admin['locked_until'] !== null && strtotime($admin['locked_until']) > time()) {
            return $fail('Too many failed attempts. Please try again in 15 minutes.');
        }

        // Always run password_verify so unknown emails take as long as known ones.
        $ok = password_verify($password, $admin['password_hash'] ?? '$2y$10$KvsOERjgHooJwKdDTM3K/eTH88BkZqOkzN/HGJp/tABGnqxw.foB2');

        if (! $admin || ! $ok || $admin['status'] !== 'active') {
            if ($admin) {
                $fails = (int) $admin['failed_logins'] + 1;
                $model->update($admin['id'], [
                    'failed_logins' => $fails >= self::MAX_FAILS ? 0 : $fails,
                    'locked_until'  => $fails >= self::MAX_FAILS ? date('Y-m-d H:i:s', time() + self::LOCK_SECONDS) : null,
                ]);
                AdminController::log('login_failed', 'Failed sign-in', 'admin', (int) $admin['id'], (int) $admin['id']);
            }
            log_message('notice', 'Admin sign-in failed for {email} from {ip}', ['email' => $email, 'ip' => $this->request->getIPAddress()]);

            return $fail($generic);
        }

        $update = ['failed_logins' => 0, 'locked_until' => null, 'last_login_at' => date('Y-m-d H:i:s'), 'last_login_ip' => $this->request->getIPAddress()];
        if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
            $update['password_hash'] = $admin['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        $model->update($admin['id'], $update);

        $session  = session();
        $redirect = (string) $session->get('admin_redirect');
        $session->regenerate(true);
        $session->remove('admin_redirect');
        $session->set([
            'admin_id'        => (int) $admin['id'],
            'admin_name'      => $admin['name'],
            'admin_login_at'  => time(),
            'admin_last_seen' => time(),
            AdminAuth::PW_KEY => AdminAuth::fingerprint($admin['password_hash'], (int) $admin['id']),
        ]);
        AdminController::log('login', 'Signed in', 'admin', (int) $admin['id']);

        return redirect()->to($this->safeRedirect($redirect));
    }

    /** POST only, so the global CSRF filter protects it. */
    public function logout()
    {
        AdminController::log('logout', 'Signed out', 'admin', (int) session('admin_id'));
        session()->destroy();

        return redirect()->to(site_url('admin/login'))->with('success', 'You have signed out.');
    }

    /** Only follow a stored redirect that stays inside /admin on this site. */
    private function safeRedirect(string $url): string
    {
        $admin = rtrim(site_url('admin'), '/');
        if (str_starts_with($url, $admin . '/') && ! preg_match('#^/(login|logout)\b#', substr($url, strlen($admin))) && ! str_contains(substr($url, strlen($admin)), '//')) {
            return $url;
        }

        return $admin;
    }

    private function noStore(string $html)
    {
        return $this->response->setHeader('Cache-Control', 'no-store, private')->setHeader('X-Robots-Tag', 'noindex, nofollow')->setBody($html);
    }
}
