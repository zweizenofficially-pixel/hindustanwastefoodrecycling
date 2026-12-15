<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Admin session timeouts: 60 minutes idle, 12 hours absolute. Runs before AdminAuth. */
class AdminSession implements FilterInterface
{
    public const IDLE_SECONDS     = 3600;
    public const ABSOLUTE_SECONDS = 43200;

    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        if (! $session->get('admin_id')) {
            return null;
        }

        $now   = time();
        $idle  = $now - (int) $session->get('admin_last_seen') > self::IDLE_SECONDS;
        $total = $now - (int) $session->get('admin_login_at') > self::ABSOLUTE_SECONDS;
        if ($idle || $total) {
            $session->remove(['admin_id', 'admin_name', 'admin_last_seen', 'admin_login_at', AdminAuth::PW_KEY]);
            $session->regenerate(true);

            return redirect()->to(site_url('admin/login'))->with('error', $idle
                ? 'You were signed out after 60 minutes of inactivity. Please sign in again.'
                : 'For security, admin sessions end after 12 hours. Please sign in again.');
        }
        $session->set('admin_last_seen', $now);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
