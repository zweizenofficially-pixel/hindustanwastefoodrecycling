<?php

namespace App\Filters;

use CodeIgniter\Filters\CSRF;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\Security\Exceptions\SecurityException;

/** CodeIgniter's CSRF filter, answering a failed check with a clean 403 (JSON for AJAX) instead of an exception page. */
class CsrfGuard extends CSRF
{
    public function before(RequestInterface $request, $arguments = null)
    {
        try {
            return parent::before($request, $arguments);
        } catch (SecurityException $e) {
            log_message('notice', 'CSRF check failed for {ip} on {path}', ['ip' => $request->getIPAddress(), 'path' => $request->getUri()->getPath()]);
            \App\Libraries\SecurityLog::record('csrf', 'csrf-token-invalid', 'medium', 3, 'Form or request without a valid security token', 'body', ['action' => 'blocked', 'status' => 403, 'throttle' => 300]);
            $msg      = 'This page has expired for security reasons. Please refresh the page and try again.';
            $response = service('response')->setStatusCode(403)->setHeader('Cache-Control', 'no-store, private');

            if ($request->isAJAX() || str_contains(strtolower($request->getHeaderLine('Accept')), 'json')) {
                return $response->setJSON(['ok' => false, 'error' => $msg, 'refresh' => true]);
            }

            return $response->setBody('<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="robots" content="noindex"><title>Page expired</title></head><body><p>'
                . esc($msg) . '</p><p><a href="' . esc(base_url(), 'attr') . '">Continue</a></p></body></html>');
        }
    }
}
