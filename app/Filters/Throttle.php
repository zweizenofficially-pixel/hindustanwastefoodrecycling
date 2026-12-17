<?php

namespace App\Filters;

use App\Libraries\RateLimiter;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Route filter "throttle:5,600" = at most 5 requests per IP per 600 seconds for that route. */
class Throttle implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $max     = (int) ($arguments[0] ?? 10);
        $seconds = (int) ($arguments[1] ?? 60);
        $bucket  = 'throttle|' . $request->getIPAddress() . '|' . trim($request->getUri()->getPath(), '/');

        if (! RateLimiter::hit($bucket, $max, $seconds)) {
            return null;
        }
        log_message('notice', 'Rate limit reached for {ip} on {path}', ['ip' => $request->getIPAddress(), 'path' => $request->getUri()->getPath()]);
        \App\Libraries\SecurityLog::record('ratelimit', 'rate-limit', 'medium', 3, $max . ' requests per ' . $seconds . ' s exceeded', 'uri', ['action' => 'blocked', 'status' => 429, 'throttle' => 300]);
        $msg      = 'Too many requests. Please wait a few minutes and try again.';
        $response = service('response')->setStatusCode(429)->setHeader('Retry-After', (string) $seconds);

        return $request->isAJAX() || str_contains(strtolower($request->getHeaderLine('Accept')), 'json')
            ? $response->setJSON(['ok' => false, 'error' => $msg])
            : redirect()->back()->with('error', $msg);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
