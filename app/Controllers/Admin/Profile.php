<?php

namespace App\Controllers\Admin;

use App\Filters\AdminAuth;
use App\Libraries\RateLimiter;
use App\Libraries\SecurityLog;
use App\Libraries\Totp;
use App\Models\AdminModel;

/** The signed-in admin's own name, password and two-factor sign-in. */
class Profile extends AdminController
{
    private const SETUP_TTL = 900;

    public function index()
    {
        return $this->render('profile/index', ['user' => (new AdminModel())->find($this->adminId())], 'My profile');
    }

    public function update()
    {
        $model   = new AdminModel();
        $user    = $model->find($this->adminId());
        $name    = trim((string) $this->request->getPost('name'));
        $current = (string) $this->request->getPost('current_password');
        $new     = (string) $this->request->getPost('new_password');

        if (! password_verify($current, $user['password_hash'])) {
            return $this->invalid(['Your current password is not correct.']);
        }
        $data = ['name' => $name];
        if ($new !== '') {
            if (mb_strlen($new) < Users::MIN_PASSWORD) {
                return $this->invalid(['The new password must be at least ' . Users::MIN_PASSWORD . ' characters.']);
            }
            if ($new !== (string) $this->request->getPost('new_password_confirm')) {
                return $this->invalid(['The two new passwords do not match.']);
            }
            $data['password_hash']       = password_hash($new, PASSWORD_DEFAULT);
            $data['password_changed_at'] = date('Y-m-d H:i:s');
        }
        if (! $model->update($user['id'], $data + ['id' => $user['id'], 'email' => $user['email']])) {
            return $this->invalid($model->errors());
        }
        if (isset($data['password_hash'])) {
            // Keep this session; other sessions of this account are signed out by AdminAuth.
            session()->set(AdminAuth::PW_KEY, AdminAuth::fingerprint($data['password_hash'], (int) $user['id']));
        }
        session()->set('admin_name', $name);
        self::log('profile_update', isset($data['password_hash']) ? 'Changed own password' : 'Updated own profile', 'admin', (int) $user['id']);

        return redirect()->to(site_url('admin/profile'))->with('success', 'Profile saved.');
    }

    // Two-factor sign-in (authenticator app codes, recovery codes)

    public function twoFactor()
    {
        $user  = (new AdminModel())->find($this->adminId());
        $data  = [
            'enabled'   => ! empty($user['totp_enabled']),
            'remaining' => count((array) json_decode((string) ($user['recovery_codes'] ?? '[]'), true)),
            'newCodes'  => session()->getFlashdata('totp_new_codes'),
            'setup'     => null,
        ];
        $setup = session('totp_setup');
        if (! $data['enabled'] && is_array($setup) && time() - (int) $setup['at'] < self::SETUP_TTL) {
            $uri           = Totp::uri($setup['secret'], $user['email'], setting('company_name', 'HWFR') . ' Admin');
            $data['setup'] = ['secret' => $setup['secret'], 'uri' => $uri, 'qr' => Totp::qrSvg($uri, 208)];
        }

        return $this->render('profile/2fa', $data, 'Two-factor sign-in');
    }

    public function twoFactorStart()
    {
        session()->set('totp_setup', ['secret' => Totp::generateSecret(), 'at' => time()]);

        return redirect()->to(site_url('admin/profile/2fa'));
    }

    public function twoFactorEnable()
    {
        $model = new AdminModel();
        $user  = $model->find($this->adminId());
        $setup = session('totp_setup');
        if (! empty($user['totp_enabled'])) {
            return $this->back2fa('success', 'Two-factor sign-in is already on.');
        }
        if (! is_array($setup) || time() - (int) $setup['at'] > self::SETUP_TTL) {
            session()->remove('totp_setup');

            return $this->back2fa('error', 'The setup expired. Please start again.');
        }
        if ($limited = $this->codeLimit()) {
            return $limited;
        }
        $step = Totp::verify($setup['secret'], (string) $this->request->getPost('code'));
        if ($step === null) {
            return $this->back2fa('error', 'That code did not match. Make sure the time on your phone is set automatically, then enter the current code.');
        }

        $codes = Totp::recoveryCodes();
        $model->update($user['id'], [
            'totp_secret'    => Totp::encrypt($setup['secret']),
            'totp_enabled'   => 1,
            'totp_last_step' => $step,
            'recovery_codes' => json_encode(array_map([Totp::class, 'hashRecovery'], $codes)),
        ]);
        session()->remove('totp_setup');
        session()->setFlashdata('totp_new_codes', $codes);
        SecurityLog::record('other', 'admin-2fa-enabled', 'low', 0, 'Two-factor sign-in turned on for "' . SecurityLog::maskEmail($user['email']) . '"', 'profile', ['throttle' => 0, 'no_autoban' => true]);
        self::log('2fa_enabled', 'Turned on two-factor sign-in', 'admin', (int) $user['id']);

        return $this->back2fa('success', 'Two-factor sign-in is on. Save your recovery codes now.');
    }

    public function twoFactorDisable()
    {
        $model = new AdminModel();
        $user  = $model->find($this->adminId());
        if (empty($user['totp_enabled'])) {
            return $this->back2fa('success', 'Two-factor sign-in is already off.');
        }
        if ($limited = $this->codeLimit()) {
            return $limited;
        }
        if (! password_verify((string) $this->request->getPost('current_password'), $user['password_hash'])) {
            return $this->back2fa('error', 'Your current password is not correct.');
        }
        if (! $this->checkCode($user, (string) $this->request->getPost('code'))) {
            return $this->back2fa('error', 'The authentication code is not valid.');
        }
        $model->update($user['id'], ['totp_secret' => null, 'totp_enabled' => 0, 'recovery_codes' => null, 'totp_last_step' => null]);
        SecurityLog::record('other', 'admin-2fa-disabled', 'medium', 0, 'Two-factor sign-in turned OFF for "' . SecurityLog::maskEmail($user['email']) . '"', 'profile', ['throttle' => 0, 'no_autoban' => true, 'no_notify' => true]);
        self::log('2fa_disabled', 'Turned off two-factor sign-in', 'admin', (int) $user['id']);

        return $this->back2fa('success', 'Two-factor sign-in is off.');
    }

    public function twoFactorRecovery()
    {
        $model = new AdminModel();
        $user  = $model->find($this->adminId());
        if (empty($user['totp_enabled'])) {
            return $this->back2fa('error', 'Turn on two-factor sign-in first.');
        }
        if ($limited = $this->codeLimit()) {
            return $limited;
        }
        $step = Totp::verify(Totp::decrypt($user['totp_secret']), (string) $this->request->getPost('code'), isset($user['totp_last_step']) ? (int) $user['totp_last_step'] : null);
        if ($step === null) {
            return $this->back2fa('error', 'Enter the current code from your authenticator app to create new recovery codes.');
        }
        $codes = Totp::recoveryCodes();
        $model->update($user['id'], ['recovery_codes' => json_encode(array_map([Totp::class, 'hashRecovery'], $codes)), 'totp_last_step' => $step]);
        session()->setFlashdata('totp_new_codes', $codes);

        return $this->back2fa('success', 'New recovery codes created. The old ones no longer work.');
    }

    /** Authenticator code (with replay protection) or a recovery code; consumes it on success. */
    private function checkCode(array $user, string $code): bool
    {
        $model = new AdminModel();
        $step  = Totp::verify(Totp::decrypt($user['totp_secret']), $code, isset($user['totp_last_step']) ? (int) $user['totp_last_step'] : null);
        if ($step !== null) {
            $model->update($user['id'], ['totp_last_step' => $step]);

            return true;
        }
        $remaining = Totp::useRecovery($user['recovery_codes'] ?? null, $code);
        if ($remaining !== null) {
            $model->update($user['id'], ['recovery_codes' => json_encode($remaining)]);

            return true;
        }

        return false;
    }

    /** 5 code or password attempts per 15 minutes on this page. */
    private function codeLimit()
    {
        if (RateLimiter::hit('totp_profile_' . $this->adminId(), 5, 900)) {
            SecurityLog::record('bruteforce', 'admin-2fa-profile-throttled', 'high', 10, 'Too many wrong codes or passwords on the two-factor settings page (user #' . $this->adminId() . ')', 'body:code', ['throttle' => 300]);

            return $this->back2fa('error', 'Too many attempts. Please wait 15 minutes.');
        }

        return null;
    }

    private function back2fa(string $type, string $msg)
    {
        return redirect()->to(site_url('admin/profile/2fa'))->with($type, $msg);
    }
}
