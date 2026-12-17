<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Security response headers on every response, 404 pages included (required "after" filter).
 * The Content-Security-Policy allows scripts only from this site, Google Tag Manager/Analytics and inline
 * scripts carrying this request's nonce (the GTM/GA4 snippets). Style attributes stay allowed (style-src
 * 'unsafe-inline'): they cannot run code. Tag Manager passes the nonce on to its own tags.
 */
class SecurityHeaders implements FilterInterface
{
    private static ?string $nonce = null;

    /** Per-request nonce for the few inline scripts (see partials/analytics_head). */
    public static function nonce(): string
    {
        return self::$nonce ??= base64_encode(random_bytes(16));
    }

    public function before(RequestInterface $request, $arguments = null)
    {
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }
        $response->setHeader('X-Content-Type-Options', 'nosniff');
        $response->setHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->setHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->setHeader('X-Permitted-Cross-Domain-Policies', 'none');
        $response->setHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $google = 'https://www.googletagmanager.com https://*.googletagmanager.com https://*.google-analytics.com https://*.analytics.google.com';
        $response->setHeader('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            // The development debug toolbar injects inline scripts; everywhere else only nonce-carrying ones run.
            "script-src 'self' " . (ENVIRONMENT === 'development' ? "'unsafe-inline' " : "'nonce-" . self::nonce() . "' ") . $google,
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com", // Google Fonts chosen in Admin > Theme
            "img-src 'self' data: https:",
            "font-src 'self' https://fonts.gstatic.com",
            "connect-src 'self' " . $google,
            'frame-src https://www.googletagmanager.com',
            "frame-ancestors 'self'",
            "form-action 'self'",
            "base-uri 'self'",
            "object-src 'none'",
        ]));
        $response->setHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        if (ENVIRONMENT === 'production' && $request instanceof \CodeIgniter\HTTP\IncomingRequest && $request->isSecure()) {
            $response->setHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
