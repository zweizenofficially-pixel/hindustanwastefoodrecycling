<?php

namespace App\Libraries;

/**
 * Autofill-proof anti-spam check for public forms.
 *
 * Every page embeds a signed timestamp (<meta name="form-token">); app.js sends it
 * as the X-Form-Token header with every API POST. A request is accepted when the
 * signature is valid and the page was loaded at least MIN_SECONDS ago (bots post
 * instantly) and not more than MAX_AGE ago. Hidden "honeypot" inputs were dropped
 * because Chrome autofill fills them and real visitors got rejected.
 */
class FormGuard
{
    private const MIN_SECONDS = 2;
    private const MAX_AGE     = 86400; // 24 h

    /** @param int|null $issuedAt page load time; defaults to now (tests pass an earlier one) */
    public static function token(?int $issuedAt = null): string
    {
        $ts = (string) ($issuedAt ?? time());

        return $ts . '.' . substr(hash_hmac('sha256', $ts, self::secret()), 0, 32);
    }

    /** @return string|null error message, or null when the token is acceptable */
    public static function check(?string $token): ?string
    {
        $token = trim((string) $token);
        if (! preg_match('/^(\d{9,11})\.([a-f0-9]{32})$/', $token, $m)) {
            return 'Your session has expired. Please refresh the page and try again.';
        }
        $expected = substr(hash_hmac('sha256', $m[1], self::secret()), 0, 32);
        if (! hash_equals($expected, $m[2])) {
            return 'Your session has expired. Please refresh the page and try again.';
        }
        $age = time() - (int) $m[1];
        if ($age > self::MAX_AGE) {
            return 'This page has been open for a long time. Please refresh the page and try again.';
        }
        if ($age < self::MIN_SECONDS) {
            return 'That was a little too fast — please wait a moment and try again.';
        }

        return null;
    }

    private static function secret(): string
    {
        $key = (string) (config('Encryption')->key ?? '');

        return 'hwfr-form-guard|' . ($key !== '' ? bin2hex($key) : (string) env('app.baseURL', 'hwfr'));
    }
}
