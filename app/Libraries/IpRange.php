<?php

namespace App\Libraries;

/**
 * IP helpers for the Security Center: validation, single-IP / IPv4-CIDR matching,
 * private/reserved detection. Pure functions, no I/O.
 */
class IpRange
{
    /** Normalised single IP (IPv6 compressed form) or '' when invalid. */
    public static function normalize(string $ip): string
    {
        $ip = trim($ip);
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return '';
        }
        $bin = @inet_pton($ip);

        return $bin === false ? '' : (string) inet_ntop($bin);
    }

    /** Valid rule: a single IPv4/IPv6 address or an IPv4 CIDR (a.b.c.d/0-32). */
    public static function isValidRule(string $rule): bool
    {
        $rule = trim($rule);
        if (str_contains($rule, '/')) {
            [$net, $bits] = explode('/', $rule, 2);

            return filter_var($net, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
                && ctype_digit($bits) && (int) $bits >= 0 && (int) $bits <= 32;
        }

        return self::normalize($rule) !== '';
    }

    /** Canonical form of a rule (normalised IP, or network address/bits for CIDR). */
    public static function canonicalRule(string $rule): string
    {
        $rule = trim($rule);
        if (str_contains($rule, '/')) {
            [$net, $bits] = explode('/', $rule, 2);
            $bits         = (int) $bits;
            $mask         = $bits === 0 ? 0 : (~0 << (32 - $bits)) & 0xFFFFFFFF;

            return long2ip(ip2long($net) & $mask) . '/' . $bits;
        }

        return self::normalize($rule);
    }

    public static function matches(string $ip, string $rule): bool
    {
        $ip   = self::normalize($ip);
        $rule = trim($rule);
        if ($ip === '' || $rule === '') {
            return false;
        }
        if (! str_contains($rule, '/')) {
            return $ip === self::normalize($rule);
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            return false;
        }
        [$net, $bits] = explode('/', $rule, 2);
        if (filter_var($net, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false || ! ctype_digit($bits) || (int) $bits > 32) {
            return false;
        }
        $bits = (int) $bits;
        $mask = $bits === 0 ? 0 : (~0 << (32 - $bits)) & 0xFFFFFFFF;

        return (ip2long($ip) & $mask) === (ip2long($net) & $mask);
    }

    /** @param string[] $rules */
    public static function matchesAny(string $ip, array $rules): bool
    {
        foreach ($rules as $r) {
            if (self::matches($ip, (string) $r)) {
                return true;
            }
        }

        return false;
    }

    public static function isLoopback(string $ip): bool
    {
        $ip = self::normalize($ip);

        return $ip === '::1' || str_starts_with($ip, '127.');
    }

    /** Private, loopback, link-local or reserved — no public geolocation exists. */
    public static function isPrivate(string $ip): bool
    {
        $ip = self::normalize($ip);
        if ($ip === '') {
            return true;
        }

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }
}
