<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Filters\AdminAuth;
use App\Libraries\RateLimiter;
use App\Libraries\SecurityLog;
use App\Libraries\Totp;
use App\Models\AdminModel;

/**
 * Admin sign-in and sign-out. Five wrong passwords lock the account for 15 minutes; the route is also throttled per IP.
 * Accounts with two-factor sign-in on are parked after the password until a code (or a recovery code) is entered.
 * Failures are recorded in the Security Center attack log, which can block the IP.
 */
class Auth extends BaseController
{
    public const MAX_FAILS    = 5;
    public const LOCK_SECONDS = 900;
    public const PENDING_TTL  = 300;
    public const MAX_CODES    = 5;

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
            $this->logFailure('admin-login-failed', 'Failed sign-in for "' . SecurityLog::maskEmail($email) . '"' . ($admin ? '' : ' (no such account)'), 'body:email');

            return $fail($generic);
        }

        $update = ['failed_logins' => 0, 'locked_until' => null];
        if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
            $update['password_hash'] = $admin['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        $model->update($admin['id'], $update);

        // Second factor required: park the sign-in until the code is verified.
        if (! empty($admin['totp_enabled']) && ! empty($admin['totp_secret'])) {
            $redirect = (string) session('admin_redirect');
            session()->regenerate(true);
            session()->set('admin_2fa_pending', ['id' => (int) $admin['id'], 'at' => time(), 'redirect' => $redirect]);

            return redirect()->to(site_url('admin/login/2fa'));
        }

        return $this->complete($admin, (string) session('admin_redirect'));
    }

    public function twoFactor()
    {
        if (session('admin_id')) {
            return redirect()->to(site_url('admin'));
        }
        if (! $this->pending()) {
            return redirect()->to(site_url('admin/login'))->with('error', 'Please sign in again.');
        }

        return $this->noStore(view('admin/login_2fa'));
    }

    public function verifyTwoFactor()
    {
        $pending = $this->pending();
        if (! $pending) {
            return redirect()->to(site_url('admin/login'))->with('error', 'Your sign-in expired. Please enter your password again.');
        }
        $model = new AdminModel();
        $admin = $model->find($pending['id']);
        if (! $admin || $admin['status'] !== 'active' || empty($admin['totp_enabled'])) {
            session()->remove('admin_2fa_pending');

            return redirect()->to(site_url('admin/login'))->with('error', 'Please sign in again.');
        }

        $bucket = 'totp_' . $admin['id'];
        if (RateLimiter::hit($bucket, self::MAX_CODES, self::LOCK_SECONDS)) {
            SecurityLog::record('bruteforce', 'admin-2fa-throttled', 'high', 10, '2FA code attempt limit reached for "' . SecurityLog::maskEmail($admin['email']) . '"', 'body:code', ['throttle' => 300, 'action' => 'blocked', 'status' => 429]);
            session()->remove('admin_2fa_pending');

            return redirect()->to(site_url('admin/login'))->with('error', 'Too many incorrect codes. Please wait 15 minutes and sign in again.');
        }

        $input  = trim((string) $this->request->getPost('code'));
        $digits = (string) preg_replace('/\D+/', '', $input);
        $update = [];
        $step   = strlen($digits) === Totp::DIGITS && strlen($input) <= 8
            ? Totp::verify(Totp::decrypt($admin['totp_secret']), $digits, isset($admin['totp_last_step']) ? (int) $admin['totp_last_step'] : null) : null;
        if ($step !== null) {
            $update['totp_last_step'] = $step;
        } else {
            $remaining = Totp::useRecovery($admin['recovery_codes'] ?? null, $input);
            if ($remaining === null) {
                $this->logFailure('admin-2fa-failed', 'Wrong 2FA code for "' . SecurityLog::maskEmail($admin['email']) . '"', 'body:code', 'totp_' . $admin['id']);

                return redirect()->to(site_url('admin/login/2fa'))->with('error', 'That code is not valid. Check the time on your phone and try again.');
            }
            $update['recovery_codes'] = json_encode($remaining);
            session()->setFlashdata('warning', 'You signed in with a recovery code. ' . count($remaining) . ' left. Create new ones in My profile > Two-factor sign-in.');
        }

        RateLimiter::clear($bucket);
        $model->update($admin['id'], $update);
        session()->remove('admin_2fa_pending');

        return $this->complete($admin, (string) ($pending['redirect'] ?? ''));
    }

    /** Establishes the admin session after the password (and the code, when 2FA is on). */
    private function complete(array $admin, string $redirect)
    {
        (new AdminModel())->update($admin['id'], ['last_login_at' => date('Y-m-d H:i:s'), 'last_login_ip' => $this->request->getIPAddress()]);

        $session = session();
        $session->regenerate(true);
        $session->remove(['admin_redirect', 'admin_2fa_pending']);
        $session->set([
            'admin_id'        => (int) $admin['id'],
            'admin_name'      => $admin['name'],
            'admin_login_at'  => time(),
            'admin_last_seen' => time(),
            AdminAuth::PW_KEY => AdminAuth::fingerprint($admin['password_hash'], (int) $admin['id']),
        ]);
        SecurityLog::flushLists(); // the new admin IP is protected from automatic blocks
        AdminController::log('login', 'Signed in', 'admin', (int) $admin['id']);

        return redirect()->to($this->safeRedirect($redirect));
    }

    private function pending(): ?array
    {
        $p = session('admin_2fa_pending');

        return is_array($p) && ! empty($p['id']) && time() - (int) ($p['at'] ?? 0) <= self::PENDING_TTL ? $p : null;
    }

    /** Attack log: medium for the first failures from an IP, high from the 5th within 15 minutes. */
    private function logFailure(string $rule, string $what, string $location, ?string $counterKey = null): void
    {
        $key = 'hwfr_sec_lf_' . md5($counterKey ?? $this->request->getIPAddress());
        $c   = cache($key);
        $n   = is_array($c) && time() - (int) $c['t'] < self::LOCK_SECONDS ? (int) $c['n'] + 1 : 1;
        cache()->save($key, ['t' => is_array($c) && $n > 1 ? (int) $c['t'] : time(), 'n' => $n], self::LOCK_SECONDS);
        $high = $n >= self::MAX_FAILS;
        SecurityLog::record('bruteforce', $rule, $high ? 'high' : 'medium', $high ? 10 : 3, $what . ' (attempt ' . $n . ' in 15 min)', $location, ['throttle' => 0]);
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
