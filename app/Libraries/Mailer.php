<?php

namespace App\Libraries;

use Throwable;

/**
 * Sends email over SMTP using Admin → Settings → Email (SMTP). The password is stored encrypted.
 * Never throws: send() returns false and lastError() says why (the caller records it).
 */
class Mailer
{
    private ?string $lastError = null;

    public function lastError(): ?string
    {
        return $this->lastError;
    }

    public static function isConfigured(): bool
    {
        return setting('smtp_host') && setting('smtp_user') && service('settings')->secret('smtp_pass') !== '';
    }

    /** @param string|list<string> $to comma-separated string or list; invalid addresses are dropped */
    public function send($to, string $subject, string $html, ?string $replyTo = null): bool
    {
        $this->lastError = null;
        $list            = is_array($to) ? $to : explode(',', (string) $to);
        $recipients      = array_values(array_filter(array_map('trim', $list), static fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));

        if (! $recipients) {
            $this->lastError = 'No valid recipient address (Settings → Send new enquiries to).';

            return false;
        }
        if (! self::isConfigured()) {
            $this->lastError = 'SMTP is not configured (Settings → Email).';

            return false;
        }

        try {
            $email = \Config\Services::email(null, false);
            $email->initialize([
                'protocol'    => 'smtp',
                'SMTPHost'    => (string) setting('smtp_host'),
                'SMTPUser'    => (string) setting('smtp_user'),
                'SMTPPass'    => service('settings')->secret('smtp_pass'),
                'SMTPPort'    => (int) (setting('smtp_port') ?: 587),
                'SMTPCrypto'  => (string) (setting('smtp_crypto') ?: 'tls'),
                'SMTPTimeout' => 10,
                'mailType'    => 'html',
                'charset'     => 'UTF-8',
                'wordWrap'    => false,
                'newline'     => "\r\n",
                'CRLF'        => "\r\n",
            ]);
            $email->setFrom((string) (setting('mail_from_email') ?: setting('smtp_user')), (string) (setting('mail_from_name') ?: setting('company_name')));
            $email->setTo($recipients);
            if ($replyTo !== null && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                $email->setReplyTo($replyTo);
            }
            $email->setSubject(str_replace(["\r", "\n"], ' ', $subject));
            $email->setMessage($html);
            $email->setAltMessage(trim(html_entity_decode(strip_tags(preg_replace('#<(br|/p|/tr|/h\d)>#i', "\n", $html)))));

            if (! $email->send(false)) {
                $debug           = preg_replace('/\s+/', ' ', trim(strip_tags($email->printDebugger(['headers']))));
                $this->lastError = mb_substr($debug ?: 'The mail server refused the message.', 0, 480);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            $this->lastError = mb_substr($e->getMessage(), 0, 480);

            return false;
        }
    }
}
