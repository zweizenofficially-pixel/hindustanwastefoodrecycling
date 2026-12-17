<?php

namespace App\Libraries;

use Throwable;

/**
 * Attack log of the Security Center (adapted from the Kivotec admin).
 *
 *   SecurityLog::record($category, $rule, $severity, $score, $payload, $location, $opts)
 *
 * writes a security_events row, checks the IP against the auto-block thresholds
 * (Settings > Security: N high/critical events or M events of any kind within the window),
 * blocks the IP in blocked_ips when they are reached (repeat offenders for longer) and emails
 * the security recipients (max 1 per IP per hour) after the response has been sent.
 *
 * It never throws: a database problem must never take the website down.
 * Allow/deny rules and active blocks are cached for 60 s so the shield's clean path needs no query.
 * No remote IP-geolocation lookups are made: visitor IPs are never sent to third parties.
 */
class SecurityLog
{
    public const CATEGORIES = [
        'sqli'           => 'SQL injection',
        'xss'            => 'Cross-site scripting',
        'path_traversal' => 'Path traversal',
        'lfi_rfi'        => 'File inclusion (LFI/RFI)',
        'rce'            => 'Command / code injection',
        'scanner'        => 'Attack scanner',
        'probe'          => 'Recon probe',
        'bruteforce'     => 'Brute force',
        'csrf'           => 'CSRF failure',
        'ratelimit'      => 'Rate limit',
        'upload'         => 'Rejected upload',
        'honeypot'       => 'Bot / form guard',
        'blocked'        => 'Blocked IP',
        'other'          => 'Other',
    ];

    public const SEVERITIES = ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Critical'];

    public const ACTIONS = ['logged' => 'Logged', 'blocked' => 'Blocked', 'banned' => 'IP blocked'];

    /** Rules that are not attacks: never counted towards an automatic block, excluded from attack KPIs. */
    public const NON_ATTACK_RULES = ['admin-2fa-enabled', 'admin-2fa-disabled', 'manual-block', 'auto-block', 'blocked-request', 'deny-rule'];

    private const LISTS_KEY = 'hwfr_sec_lists';

    /** Set by the last record() call: true when it blocked the IP. */
    public static bool $justBanned = false;

    private static array $queue = [];

    private static bool $shutdownRegistered = false;

    /**
     * @param int    $score    informational risk points (-1 = derive from severity)
     * @param string $payload  offending snippet (plain text, stored max 500 chars, always escaped on output)
     * @param string $location where it was found: uri | query:<name> | body:<name> | header:User-Agent | cookie | ...
     * @param array  $opts     action (logged|blocked|banned), status, ip, throttle (seconds; default 1800 for low),
     *                         throttle_key, no_autoban, no_notify, system (admin action: no request URL / UA stored)
     *
     * @return int event id (0 when skipped / failed)
     */
    public static function record(string $category, string $rule, string $severity, int $score = -1, string $payload = '', string $location = '', array $opts = []): int
    {
        self::$justBanned = false;

        try {
            $severity = isset(Waf::SEVERITY_SCORE[$severity]) ? $severity : 'low';
            $category = isset(self::CATEGORIES[$category]) ? $category : 'other';
            $score    = $score < 0 ? Waf::SEVERITY_SCORE[$severity] : $score;
            $action   = isset(self::ACTIONS[$opts['action'] ?? '']) ? $opts['action'] : 'logged';
            $http     = service('request') instanceof \CodeIgniter\HTTP\IncomingRequest; // false for spark commands
            $request  = ! $http || ! empty($opts['system']) ? null : service('request');
            $ip       = (string) ($opts['ip'] ?? ($http ? service('request')->getIPAddress() : '0.0.0.0'));
            $ip       = IpRange::normalize($ip) ?: mb_substr($ip, 0, 64);

            $throttle = (int) ($opts['throttle'] ?? ($severity === 'low' ? 1800 : 0));
            if ($throttle > 0) {
                $tkey = 'hwfr_sec_t_' . md5($ip . '|' . $rule . '|' . ($opts['throttle_key'] ?? ''));
                if (cache($tkey)) {
                    return 0;
                }
                cache()->save($tkey, 1, $throttle);
            }

            $qs  = $request ? (string) ($_SERVER['QUERY_STRING'] ?? '') : '';
            $row = [
                'ip'              => $ip,
                'method'          => $request ? mb_substr(strtoupper($request->getMethod()), 0, 10) : (! empty($opts['system']) ? 'ADMIN' : 'CLI'),
                'uri'             => $request ? self::clip('/' . ltrim((string) $request->getUri()->getPath(), '/'), 500) : null,
                'query'           => $qs !== '' ? self::clip($qs, 1000) : null,
                'category'        => $category,
                'rule'            => mb_substr($rule, 0, 60),
                'severity'        => $severity,
                'score'           => $score,
                'payload_excerpt' => $payload !== '' ? self::clip($payload, 500) : null,
                'location'        => $location !== '' ? self::clip($location, 80) : null,
                'user_agent'      => $request ? (self::clip((string) $request->getHeaderLine('User-Agent'), 255) ?: null) : null,
                'referer'         => $request ? (self::clip((string) $request->getHeaderLine('Referer'), 255) ?: null) : null,
                'action'          => $action,
                'status_code'     => isset($opts['status']) ? (int) $opts['status'] : ($action === 'logged' ? null : 403),
                'created_at'      => date('Y-m-d H:i:s'),
            ];

            $db = db_connect();
            $db->table('security_events')->insert($row);
            $id = (int) $db->insertID();

            if (empty($opts['no_autoban']) && $category !== 'blocked' && ! in_array($rule, self::NON_ATTACK_RULES, true)) {
                self::maybeAutoBlock($ip, $id);
            }
            if (empty($opts['no_notify']) && $severity === 'critical' && ! self::$justBanned) {
                self::queueAlert($ip, 'event', $id);
            }

            return $id;
        } catch (Throwable $e) {
            log_message('error', 'SecurityLog::record failed: ' . $e->getMessage());

            return 0;
        }
    }

    // ── Blocks, allow / deny lists ───────────────────────────────────

    /** Settings list (comma, space or newline separated) as an array of valid rules. */
    public static function settingList(string $key): array
    {
        $out = [];
        foreach (preg_split('/[\s,;]+/', (string) setting($key, '')) ?: [] as $r) {
            if ($r !== '' && IpRange::isValidRule($r)) {
                $out[] = IpRange::canonicalRule($r);
            }
        }

        return $out;
    }

    /** Cached lists: allow (rules + Settings allowlist), deny (rules), bans (ip => expires_at|null), admins (recent admin IPs). */
    public static function lists(): array
    {
        $cached = cache(self::LISTS_KEY);
        if (is_array($cached)) {
            return $cached;
        }

        $lists = ['allow' => self::settingList('security_allowlist'), 'deny' => [], 'bans' => [], 'admins' => []];

        try {
            $db = db_connect();
            foreach ($db->table('security_ip_rules')->select('ip_or_cidr, type')->get()->getResultArray() as $r) {
                $lists[$r['type'] === 'allow' ? 'allow' : 'deny'][] = $r['ip_or_cidr'];
            }
            $now = date('Y-m-d H:i:s');
            foreach ($db->table('blocked_ips')->select('ip, expires_at')->groupStart()->where('expires_at', null)->orWhere('expires_at >', $now)->groupEnd()->get()->getResultArray() as $r) {
                $lists['bans'][$r['ip']] = $r['expires_at'];
            }
            foreach ($db->table('admins')->select('last_login_ip')->where('status', 'active')->where('deleted_at', null)->where('last_login_at >=', date('Y-m-d H:i:s', time() - 30 * 86400))->get()->getResultArray() as $r) {
                if (! empty($r['last_login_ip'])) {
                    $lists['admins'][] = IpRange::normalize($r['last_login_ip']) ?: $r['last_login_ip'];
                }
            }
        } catch (Throwable $e) {
            log_message('error', 'SecurityLog::lists failed (shield lists empty): ' . $e->getMessage());
        }

        $lists['allow'] = array_values(array_unique($lists['allow']));
        cache()->save(self::LISTS_KEY, $lists, 60);

        return $lists;
    }

    public static function flushLists(): void
    {
        try {
            cache()->delete(self::LISTS_KEY);
        } catch (Throwable $e) {
        }
    }

    /** expires_at string, '' for permanent, or null when not blocked. */
    public static function activeBan(string $ip, ?array $lists = null): ?string
    {
        $lists ??= self::lists();
        $ip = IpRange::normalize($ip);
        if ($ip === '' || ! array_key_exists($ip, $lists['bans'])) {
            return null;
        }
        $until = $lists['bans'][$ip];
        if ($until === null) {
            return '';
        }

        return strtotime((string) $until) > time() ? (string) $until : null;
    }

    public static function countHit(string $ip): void
    {
        try {
            db_connect()->table('blocked_ips')->where('ip', IpRange::normalize($ip) ?: $ip)->set('hits', 'hits + 1', false)->update();
        } catch (Throwable $e) {
        }
    }

    /** Never auto-block this IP? (allowlist; loopback unless the security_block_localhost test switch is on) */
    public static function isProtected(string $ip, ?array $lists = null): bool
    {
        $lists ??= self::lists();
        if (IpRange::matchesAny($ip, $lists['allow'])) {
            return true;
        }

        // 0.0.0.0 / :: are never a real remote client (CLI and test requests use them).
        if (in_array($ip, ['0.0.0.0', '::'], true)) {
            return true;
        }

        return IpRange::isLoopback($ip) && setting('security_block_localhost') !== '1';
    }

    /** Insert or update a block. $minutes 0/null = permanent. $source auto|manual. */
    public static function ban(string $ip, string $reason, ?int $minutes, string $by = 'system', int $events = 0, string $source = 'auto'): bool
    {
        $ip = IpRange::normalize($ip);
        if ($ip === '') {
            return false;
        }

        try {
            $db    = db_connect();
            $now   = date('Y-m-d H:i:s');
            $until = $minutes ? date('Y-m-d H:i:s', time() + $minutes * 60) : null;
            $data  = ['reason' => mb_substr($reason, 0, 255), 'source' => $source === 'manual' ? 'manual' : 'auto', 'events_count' => $events,
                'expires_at' => $until, 'created_by' => mb_substr($by, 0, 20), 'updated_at' => $now];
            $old = $db->table('blocked_ips')->where('ip', $ip)->get()->getRowArray();
            if ($old) {
                $db->table('blocked_ips')->where('id', $old['id'])->update($data + ['created_at' => $now, 'hits' => 0, 'block_count' => (int) $old['block_count'] + 1]);
            } else {
                $db->table('blocked_ips')->insert($data + ['ip' => $ip, 'created_at' => $now, 'hits' => 0, 'block_count' => 1]);
            }
            self::flushLists();

            return true;
        } catch (Throwable $e) {
            log_message('error', 'SecurityLog::ban failed: ' . $e->getMessage());

            return false;
        }
    }

    /** Lift a block; the row is kept as expired so repeat offenders are recognised. */
    public static function unban(string $ip): bool
    {
        $found = false;

        try {
            $ip  = IpRange::normalize($ip) ?: $ip;
            $now = date('Y-m-d H:i:s');
            $db  = db_connect();
            $row = $db->table('blocked_ips')->where('ip', $ip)->get()->getRowArray();
            if ($row) {
                $found  = true;
                $reason = (string) $row['reason'];
                $db->table('blocked_ips')->where('id', $row['id'])->update([
                    'expires_at' => $now,
                    'updated_at' => $now,
                    'reason'     => mb_substr(str_ends_with($reason, '(unblocked)') ? $reason : trim($reason . ' (unblocked)'), 0, 255),
                ]);
            }
        } catch (Throwable $e) {
            log_message('error', 'SecurityLog::unban failed: ' . $e->getMessage());
        }
        self::flushLists();

        return $found;
    }

    /** @return array{high: int, total: int, score: int, since: string} attack events of an IP inside the auto-block window */
    public static function windowStats(string $ip): array
    {
        $since = date('Y-m-d H:i:s', time() - self::thresholds()['window'] * 60);
        $db    = db_connect();

        // Events before the last block / unblock do not count again.
        $ban = $db->table('blocked_ips')->select('updated_at')->where('ip', $ip)->get()->getRowArray();
        if ($ban && $ban['updated_at'] > $since) {
            $since = $ban['updated_at'];
        }

        $row = $db->table('security_events')
            ->select("COUNT(*) AS n, COALESCE(SUM(score), 0) AS s, COALESCE(SUM(CASE WHEN severity IN ('high', 'critical') THEN 1 ELSE 0 END), 0) AS h", false)
            ->where('ip', $ip)->where('created_at >=', $since)->where('category !=', 'blocked')->whereNotIn('rule', self::NON_ATTACK_RULES)
            ->get()->getRowArray();

        return ['high' => (int) ($row['h'] ?? 0), 'total' => (int) ($row['n'] ?? 0), 'score' => (int) ($row['s'] ?? 0), 'since' => $since];
    }

    /** Thresholds from Settings > Security. */
    public static function thresholds(): array
    {
        $num = static function (string $key, int $default, int $min): int {
            $v = setting($key);

            return $v === null || $v === '' || ! is_numeric($v) ? $default : max($min, (int) $v);
        };

        return [
            'high'   => $num('autoban_high_threshold', 3, 1),
            'total'  => $num('autoban_total_threshold', 15, 1),
            'window' => $num('autoban_window_minutes', 10, 1),
            'hours'  => $num('ban_hours', 24, 0),        // 0 = permanent
            'repeat' => $num('repeat_ban_hours', 168, 0),
        ];
    }

    private static function maybeAutoBlock(string $ip, int $eventId): void
    {
        if (setting('waf_enabled') !== '1' || setting('autoban_enabled') !== '1') {
            return;
        }
        $lists = self::lists();
        if (self::activeBan($ip, $lists) !== null || self::isProtected($ip, $lists)) {
            return;
        }

        $t     = self::thresholds();
        $stats = self::windowStats($ip);
        if ($stats['high'] < $t['high'] && $stats['total'] < $t['total']) {
            return;
        }

        // Never lock out an admin automatically (IP of a recent admin sign-in).
        if (in_array($ip, $lists['admins'], true) && ! (IpRange::isLoopback($ip) && setting('security_block_localhost') === '1')) {
            log_message('warning', 'Security: auto-block skipped for {ip} (recent admin sign-in IP)', ['ip' => $ip]);

            return;
        }

        $repeat = false;

        try {
            $repeat = db_connect()->table('blocked_ips')->where('ip', $ip)->countAllResults() > 0;
        } catch (Throwable $e) {
        }
        $minutes = ($repeat ? $t['repeat'] : $t['hours']) * 60;
        $why     = $stats['high'] >= $t['high'] ? $stats['high'] . ' high-risk attack' . ($stats['high'] === 1 ? '' : 's') : $stats['total'] . ' suspicious requests';
        $reason  = 'Auto-block: ' . $why . ' within ' . $t['window'] . ' min' . ($repeat ? ' (repeat offender)' : '');

        if (! self::ban($ip, $reason, $minutes > 0 ? $minutes : null, 'system', $stats['total'], 'auto')) {
            return;
        }

        $blockEvent = self::record('blocked', 'auto-block', 'critical', 0, 'IP auto-blocked: ' . $reason . ', for ' . self::duration($minutes), 'shield', [
            'ip' => $ip, 'action' => 'banned', 'no_autoban' => true, 'no_notify' => true, 'throttle' => 0,
        ]);
        self::$justBanned = true;
        self::queueAlert($ip, 'ban', $blockEvent ?: $eventId, $reason . '. ' . ($minutes > 0 ? 'Blocked for ' . self::duration($minutes) . '.' : 'Permanent block.'));
    }

    // ── Alerts (email, after the response) ───────────────────────────

    /** Max 1 alert per IP per hour (per kind), max 12 per hour overall. */
    private static function queueAlert(string $ip, string $kind, int $eventId, string $summary = ''): void
    {
        if (setting('notify_security_email') !== '1' || ! Mailer::isConfigured() || ! self::recipients()) {
            return;
        }

        try {
            $ipKey = 'hwfr_sec_alert_' . $kind . '_' . md5($ip);
            if (cache($ipKey)) {
                return;
            }
            $global = (int) cache('hwfr_sec_alert_global');
            if ($global >= 12) {
                return;
            }
            cache()->save($ipKey, 1, 3600);
            cache()->save('hwfr_sec_alert_global', $global + 1, 3600);
        } catch (Throwable $e) {
            return;
        }

        self::$queue[] = [$ip, $kind, $eventId, $summary];
        if (is_cli()) {
            self::flushAlerts(false);

            return;
        }
        if (! self::$shutdownRegistered) {
            self::$shutdownRegistered = true;
            register_shutdown_function([self::class, 'flushAlerts']);
        }
    }

    public static function flushAlerts(bool $finishRequest = true): void
    {
        if (! self::$queue) {
            return;
        }
        if ($finishRequest && function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
        }
        ignore_user_abort(true);

        $queue       = self::$queue;
        self::$queue = [];
        foreach ($queue as [$ip, $kind, $eventId, $summary]) {
            try {
                $row   = $eventId ? db_connect()->table('security_events')->where('id', $eventId)->get()->getRowArray() : null;
                $title = $kind === 'ban' ? 'IP blocked automatically: ' . $ip : (self::CATEGORIES[$row['category'] ?? 'other'] ?? 'Attack') . ' from ' . $ip;
                $lines = [
                    'IP address' => $ip,
                    'What'       => $kind === 'ban' ? $summary : (self::CATEGORIES[$row['category'] ?? 'other'] ?? '') . ' · ' . ($row['rule'] ?? ''),
                    'Request'    => trim(($row['method'] ?? '') . ' ' . mb_substr((string) ($row['uri'] ?? ''), 0, 200)),
                    'User agent' => mb_substr((string) ($row['user_agent'] ?? ''), 0, 160),
                ];
                $html = '<h2 style="font-family:Arial,sans-serif">' . esc($title) . '</h2><table style="font-family:Arial,sans-serif;font-size:14px">';
                foreach ($lines as $k => $v) {
                    $html .= '<tr><td style="padding:4px 12px 4px 0;color:#555">' . esc($k) . '</td><td>' . esc($v) . '</td></tr>';
                }
                $html .= '</table><p style="font-family:Arial,sans-serif"><a href="' . esc(site_url($eventId ? 'admin/security/events/' . $eventId : 'admin/security'), 'attr') . '">Open the Security Center</a></p>'
                    . '<p style="font-family:Arial,sans-serif;color:#777;font-size:12px">At most one alert per IP address per hour. Turn these emails off in Admin > Settings > Security.</p>';
                (new Mailer())->send(self::recipients(), '[Security] ' . $title, $html);
            } catch (Throwable $e) {
                log_message('error', 'Security alert failed: ' . $e->getMessage());
            }
        }
    }

    /** Settings > Security recipients, falling back to the enquiry notification recipients. */
    public static function recipients(): array
    {
        $raw = (string) (setting('security_alert_emails') ?: setting('lead_notify_email') ?: setting('email'));

        return array_values(array_filter(array_map('trim', explode(',', $raw)), static fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
    }

    // ── Maintenance ──────────────────────────────────────────────────

    /** Delete events older than the retention period and expired blocks older than 90 days. */
    public static function purge(?int $days = null): int
    {
        $days ??= max(1, (int) (setting('log_retention_days') ?: 90));

        try {
            $db = db_connect();
            $db->table('security_events')->where('created_at <', date('Y-m-d H:i:s', time() - $days * 86400))->delete();
            $n = $db->affectedRows();
            $db->table('blocked_ips')->where('expires_at IS NOT NULL', null, false)->where('expires_at <', date('Y-m-d H:i:s', time() - 90 * 86400))->delete();
            self::flushLists();

            return $n;
        } catch (Throwable $e) {
            log_message('error', 'SecurityLog::purge failed: ' . $e->getMessage());

            return 0;
        }
    }

    // ── Helpers ──────────────────────────────────────────────────────

    public static function clip(string $s, int $max): string
    {
        $s = str_replace("\0", '', $s);
        $s = mb_convert_encoding($s, 'UTF-8', 'UTF-8');

        return mb_substr($s, 0, $max);
    }

    /** "user@example.com" → "us***@example.com" (failed sign-ins: the attempted address is never stored in full). */
    public static function maskEmail(string $email): string
    {
        $email = mb_substr(trim($email), 0, 190);
        if (! str_contains($email, '@')) {
            return mb_substr($email, 0, 2) . '***';
        }
        [$user, $domain] = explode('@', $email, 2);

        return mb_substr($user, 0, 2) . '***@' . $domain;
    }

    public static function duration(int $minutes): string
    {
        if ($minutes <= 0) {
            return 'permanent';
        }
        if ($minutes % 1440 === 0) {
            $d = intdiv($minutes, 1440);

            return $d . ' day' . ($d === 1 ? '' : 's');
        }
        if ($minutes % 60 === 0) {
            $h = intdiv($minutes, 60);

            return $h . ' hour' . ($h === 1 ? '' : 's');
        }

        return $minutes . ' minutes';
    }
}
