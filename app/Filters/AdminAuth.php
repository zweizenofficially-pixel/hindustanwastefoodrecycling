<?php

namespace App\Filters;

use App\Models\AdminModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Protects /admin/*: needs a signed-in, active admin. Re-checked on every request. */
class AdminAuth implements FilterInterface
{
    /** Session key holding a fingerprint of the password hash the session was created with. */
    public const PW_KEY = 'admin_pwv';

    /** Changing the password signs out every other session of that account. */
    public static function fingerprint(string $passwordHash, int $adminId): string
    {
        return $adminId . '|' . substr(hash_hmac('sha256', $passwordHash, 'hwfr-admin-session'), 0, 24);
    }

    public function before(RequestInterface $request, $arguments = null)
    {
        $id = (int) session('admin_id');
        if ($id === 0) {
            // Remember only real page visits, not background polls (e.g. the chat badge), as the after-login target.
            if (strtolower($request->getMethod()) === 'get' && ! $request->isAJAX()) {
                session()->set('admin_redirect', current_url());
            }

            return redirect()->to(site_url('admin/login'));
        }

        // Deleted (soft) or disabled accounts and password changes take effect immediately.
        $admin = (new AdminModel())->find($id);
        if (! $admin || $admin['status'] !== 'active'
            || ! hash_equals((string) session(self::PW_KEY), self::fingerprint((string) $admin['password_hash'], $id))) {
            session()->destroy();

            return redirect()->to(site_url('admin/login'))->with('error', 'Your session has ended. Please sign in again.');
        }

        session()->set('admin_name', $admin['name']);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->setHeader('Cache-Control', 'no-store, private');
        $response->setHeader('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
