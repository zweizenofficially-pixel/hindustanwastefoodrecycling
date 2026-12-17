<?php

namespace App\Libraries;

use Throwable;

/**
 * Time-based one-time passwords (RFC 6238 / RFC 4226) — compatible with Google Authenticator,
 * Microsoft Authenticator, Authy, 1Password, etc. SHA-1, 30-second steps, 6 digits, ±1 step.
 *
 * Secrets are stored encrypted with the same scheme as Settings secrets (CI Encryption key).
 * Recovery codes are stored as HMAC-SHA256 hashes and can be used once each.
 */
class Totp
{
    public const PERIOD = 30;
    public const DIGITS = 6;
    public const WINDOW = 1;

    private const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function generateSecret(int $bytes = 20): string
    {
        return self::base32Encode(random_bytes($bytes));
    }

    public static function base32Encode(string $bin): string
    {
        $bits = '';
        foreach (str_split($bin) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::B32[bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    public static function base32Decode(string $b32): string
    {
        $b32  = strtoupper((string) preg_replace('/[\s=-]+/', '', $b32));
        $bits = '';
        foreach (str_split($b32) as $c) {
            $p = strpos(self::B32, $c);
            if ($p === false) {
                return '';
            }
            $bits .= str_pad(decbin($p), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }

        return $out;
    }

    public static function step(?int $time = null): int
    {
        return intdiv($time ?? time(), self::PERIOD);
    }

    public static function code(string $secret, ?int $step = null): string
    {
        $key  = self::base32Decode($secret);
        $step ??= self::step();
        $msg  = pack('N*', 0) . pack('N*', $step); // 64-bit big-endian counter (fits in 32 bits until 2106)
        $hash = hash_hmac('sha1', $msg, $key, true);
        $off  = ord($hash[19]) & 0x0F;
        $bin  = ((ord($hash[$off]) & 0x7F) << 24) | (ord($hash[$off + 1]) << 16) | (ord($hash[$off + 2]) << 8) | ord($hash[$off + 3]);

        return str_pad((string) ($bin % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * Returns the matched time step, or null. Codes at or before $lastStep are rejected (no replay).
     */
    public static function verify(string $secret, string $code, ?int $lastStep = null, ?int $time = null): ?int
    {
        $code = (string) preg_replace('/\D+/', '', $code);
        if (strlen($code) !== self::DIGITS || $secret === '') {
            return null;
        }
        $now = self::step($time);
        for ($i = -self::WINDOW; $i <= self::WINDOW; $i++) {
            $s = $now + $i;
            if ($lastStep !== null && $s <= $lastStep) {
                continue;
            }
            if (hash_equals(self::code($secret, $s), $code)) {
                return $s;
            }
        }

        return null;
    }

    public static function uri(string $secret, string $account, string $issuer): string
    {
        $issuer = str_replace(':', '', $issuer);

        return 'otpauth://totp/' . rawurlencode($issuer) . ':' . rawurlencode($account)
            . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer)
            . '&algorithm=SHA1&digits=' . self::DIGITS . '&period=' . self::PERIOD;
    }

    /** Inline SVG QR code (bacon/bacon-qr-code), or '' when the library is unavailable. */
    public static function qrSvg(string $text, int $size = 220): string
    {
        if (! class_exists(\BaconQrCode\Writer::class)) {
            return '';
        }

        try {
            $renderer = new \BaconQrCode\Renderer\ImageRenderer(
                new \BaconQrCode\Renderer\RendererStyle\RendererStyle($size, 1),
                new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
            );
            $svg = (new \BaconQrCode\Writer($renderer))->writeString($text);

            return (string) preg_replace('/^<\?xml[^>]*>\s*/', '', $svg);
        } catch (Throwable $e) {
            log_message('error', 'QR render failed: ' . $e->getMessage());

            return '';
        }
    }

    // ── Recovery codes ───────────────────────────────────────────────

    /** @return list<string> e.g. "K7QD-9XRT-M2" */
    public static function recoveryCodes(int $n = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $n; $i++) {
            $raw     = self::base32Encode(random_bytes(7)); // 12 chars ≈ 56 bits
            $codes[] = substr($raw, 0, 4) . '-' . substr($raw, 4, 4) . '-' . substr($raw, 8, 4);
        }

        return $codes;
    }

    public static function hashRecovery(string $code): string
    {
        $norm = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code));

        return hash_hmac('sha256', $norm, self::pepper());
    }

    /**
     * Checks a recovery code against the stored JSON list; returns the remaining list (code consumed) or null.
     */
    public static function useRecovery(?string $storedJson, string $code): ?array
    {
        $list = json_decode((string) $storedJson, true);
        if (! is_array($list) || strlen((string) preg_replace('/[^A-Za-z0-9]/', '', $code)) < 10) {
            return null;
        }
        $h = self::hashRecovery($code);
        foreach ($list as $i => $stored) {
            if (is_string($stored) && hash_equals($stored, $h)) {
                unset($list[$i]);

                return array_values($list);
            }
        }

        return null;
    }

    // ── Secret storage (same scheme as App\Libraries\Settings) ───────

    public static function encrypt(string $plain): string
    {
        try {
            return 'enc:' . base64_encode(service('encrypter')->encrypt($plain));
        } catch (Throwable $e) {
            log_message('warning', 'Encryption unavailable, storing 2FA secret base64-encoded: ' . $e->getMessage());

            return 'b64:' . base64_encode($plain);
        }
    }

    public static function decrypt(?string $stored): string
    {
        $stored = (string) $stored;

        try {
            if (str_starts_with($stored, 'enc:')) {
                return (string) service('encrypter')->decrypt(base64_decode(substr($stored, 4), true) ?: '');
            }
            if (str_starts_with($stored, 'b64:')) {
                return (string) base64_decode(substr($stored, 4), true);
            }
        } catch (Throwable $e) {
            log_message('error', 'Could not decrypt a 2FA secret (encryption key changed?): ' . $e->getMessage());

            return '';
        }

        return $stored;
    }

    private static function pepper(): string
    {
        $key = (string) (config('Encryption')->key ?? '');

        return 'hwfr-2fa-recovery|' . ($key !== '' ? bin2hex($key) : 'no-key');
    }
}
