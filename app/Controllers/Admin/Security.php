<?php

namespace App\Controllers\Admin;

use App\Filters\SecurityShield;
use App\Libraries\IpRange;
use App\Libraries\Mailer;
use App\Libraries\SecurityLog;
use CodeIgniter\CodeIgniter;
use CodeIgniter\Database\BaseBuilder;
use Throwable;

/**
 * Security Center (adapted from the Kivotec admin): attack dashboard, attack log with CSV export,
 * blocked IPs, allow/deny rules, security checklist and the email log. Route filter can:security.manage.
 */
class Security extends AdminController
{
    private const PER_PAGE = 30;

    public const BAN_DURATIONS = [60 => '1 hour', 1440 => '24 hours', 10080 => '7 days', 43200 => '30 days', 0 => 'Permanent'];

    public const EXPLAIN = [
        'sqli'           => ['SQL injection', 'Tried to manipulate the website\'s database queries through %s, usually to read or change stored data such as admin accounts or enquiries.'],
        'xss'            => ['Cross-site scripting (XSS)', 'Tried to inject JavaScript through %s, to run code in another visitor\'s or an admin\'s browser (for example to steal a signed-in session).'],
        'path_traversal' => ['Path traversal', 'Used "../" sequences in %s to climb out of the website folder and read other files on the server.'],
        'lfi_rfi'        => ['File inclusion', 'Tried to make the server open a system file or load code from another server through %s.'],
        'rce'            => ['Command / code injection', 'Tried to run operating-system commands or PHP code on the server through %s.'],
        'scanner'        => ['Attack scanner', 'An automated vulnerability scanner was detected (%s). Scanners try hundreds of known weaknesses in minutes.'],
        'probe'          => ['Recon probe', 'Requested %s that does not exist on this website (WordPress login, .env file, database tools). Bots do this to find a weak spot.'],
        'honeypot'       => ['Bot / form guard', 'A form was sent by a script: too fast, without the signed page token, or with the hidden field filled in (%s). Usually spam bots.'],
        'bruteforce'     => ['Brute force', 'Repeated sign-in or code attempts on the admin panel (%s): someone guessing passwords.'],
        'csrf'           => ['CSRF failure', 'A form arrived without a valid security token (%s). This can be an attack from another website, or a page that was left open for hours.'],
        'ratelimit'      => ['Rate limit', 'Too many requests in a short time (%s). Typical of spam or abuse; real visitors rarely hit this.'],
        'upload'         => ['Rejected upload', 'A file upload was refused because it is not an allowed image (%s).'],
        'blocked'        => ['Blocked IP', 'A request from a blocked or denied IP address was refused, or the IP was blocked (%s).'],
        'other'          => ['Security event', 'Recorded by the security system (%s).'],
    ];

    // Dashboard

    public function index()
    {
        $db     = db_connect();
        $d1     = date('Y-m-d H:i:s', time() - 86400);
        $d7     = date('Y-m-d H:i:s', time() - 7 * 86400);
        $attack = static fn () => $db->table('security_events')->whereNotIn('rule', SecurityLog::NON_ATTACK_RULES);

        $data = ['kpi' => [], 'chart' => [], 'top' => [], 'cats' => [], 'latest' => []];

        try {
            $data['kpi'] = [
                'events24'  => $attack()->where('created_at >=', $d1)->countAllResults(),
                'events7'   => $attack()->where('created_at >=', $d7)->countAllResults(),
                'blocked24' => $attack()->where('created_at >=', $d1)->whereIn('action', ['blocked', 'banned'])->countAllResults(),
                'bans'      => $db->table('blocked_ips')->groupStart()->where('expires_at', null)->orWhere('expires_at >', date('Y-m-d H:i:s'))->groupEnd()->countAllResults(),
                'ips7'      => (int) ($attack()->select('COUNT(DISTINCT ip) AS n', false)->where('created_at >=', $d7)->get()->getRow()->n ?? 0),
            ];
            $data['cats'] = $attack()->select('category, COUNT(*) AS n')->where('created_at >=', $d7)->where('category !=', 'blocked')
                ->groupBy('category')->orderBy('n', 'DESC')->get()->getResultArray();

            $days = [];
            for ($i = 13; $i >= 0; $i--) {
                $days[date('Y-m-d', strtotime("-{$i} days"))] = ['low' => 0, 'medium' => 0, 'high' => 0, 'critical' => 0];
            }
            $rows = $attack()->select('SUBSTR(created_at, 1, 10) AS d, severity, COUNT(*) AS c', false)
                ->where('created_at >=', array_key_first($days) . ' 00:00:00')->groupBy(['d', 'severity'])->get()->getResultArray();
            foreach ($rows as $r) {
                if (isset($days[$r['d']][$r['severity']])) {
                    $days[$r['d']][$r['severity']] = (int) $r['c'];
                }
            }
            $data['chart'] = $days;

            $data['top'] = $attack()->select("ip, COUNT(*) AS n, SUM(score) AS points, MAX(created_at) AS last_seen, SUM(CASE WHEN action IN ('blocked', 'banned') THEN 1 ELSE 0 END) AS blocked", false)
                ->where('created_at >=', $d7)->groupBy('ip')->orderBy('n', 'DESC')->limit(10)->get()->getResultArray();
            $data['latest'] = $attack()->whereIn('severity', ['high', 'critical'])->orderBy('id', 'DESC')->limit(8)->get()->getResultArray();
        } catch (Throwable $e) {
            log_message('error', 'Security dashboard: ' . $e->getMessage());
            session()->setFlashdata('error', 'Security tables are not available yet: run "php spark migrate".');
        }

        $data['bans']    = SecurityLog::lists()['bans'];
        $data['posture'] = $this->posture();
        $data['myIp']    = $this->request->getIPAddress();

        return $this->render('security/dashboard', $data, 'Security Center');
    }

    /** Asks this site over HTTP whether private files are reachable from the web (only when the admin clicks "Run check"). */
    public function runCheck()
    {
        $paths   = ['.env', '.git/config', 'composer.json', 'writable/logs/', 'app/Config/Database.php', 'spark'];
        $results = [];
        $client  = \Config\Services::curlrequest(['timeout' => 3, 'connect_timeout' => 2, 'http_errors' => false, 'allow_redirects' => false], null, null, false);
        $root    = rtrim(preg_replace('#/public/?$#', '/', base_url()), '/') . '/';

        foreach ($paths as $p) {
            try {
                $code   = $client->head($root . $p, ['headers' => ['X-HWFR-Selfcheck' => SecurityShield::selfCheckToken(), 'User-Agent' => 'HWFR-SelfCheck/1.0']])->getStatusCode();
                $status = $code === 200 ? 'bad' : 'ok';
            } catch (Throwable $e) {
                $code   = 0;
                $status = 'unknown';
            }
            $results[] = ['path' => '/' . $p, 'code' => $code, 'status' => $status];
        }
        cache()->save('hwfr_sec_check', ['at' => time(), 'results' => $results], 86400 * 7);
        $bad = count(array_filter($results, static fn ($r) => $r['status'] === 'bad'));

        return $this->back('admin/security', $bad ? 'error' : 'success', $bad
            ? $bad . ' private file' . ($bad === 1 ? ' is' : 's are') . ' reachable from the web: point the web server\'s document root at the public folder.'
            : 'Check complete: no private files were reachable from the web.');
    }

    // Attack log

    private function filters(): array
    {
        $g    = fn (string $k) => is_string($v = $this->request->getGet($k)) ? trim($v) : '';
        $date = static fn ($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';

        return [
            'ip'       => preg_match('/^[0-9a-fA-F:.]{2,64}$/', $g('ip')) ? $g('ip') : '',
            'category' => isset(SecurityLog::CATEGORIES[$g('category')]) ? $g('category') : '',
            'severity' => isset(SecurityLog::SEVERITIES[$g('severity')]) ? $g('severity') : '',
            'action'   => isset(SecurityLog::ACTIONS[$g('action')]) ? $g('action') : '',
            'from'     => $date($g('from')),
            'to'       => $date($g('to')),
        ];
    }

    private function filtered(array $f): BaseBuilder
    {
        $b = db_connect()->table('security_events');
        foreach (['ip', 'category', 'severity', 'action'] as $k) {
            if ($f[$k] !== '') {
                $b->where($k, $f[$k]);
            }
        }
        if ($f['from'] !== '') {
            $b->where('created_at >=', $f['from'] . ' 00:00:00');
        }
        if ($f['to'] !== '') {
            $b->where('created_at <=', $f['to'] . ' 23:59:59');
        }

        return $b;
    }

    public function events()
    {
        $f     = $this->filters();
        $total = $this->filtered($f)->countAllResults();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min(max(1, (int) $this->request->getGet('page')), $pages);
        $rows  = $this->filtered($f)->orderBy('id', 'DESC')->limit(self::PER_PAGE, ($page - 1) * self::PER_PAGE)->get()->getResultArray();
        $pager = service('pager');
        $pager->store('default', $page, self::PER_PAGE, $total);

        return $this->render('security/events', ['rows' => $rows, 'total' => $total, 'pager' => $pager, 'filters' => $f, 'bans' => SecurityLog::lists()['bans']], 'Attack log');
    }

    public function export()
    {
        $f    = $this->filters();
        $cols = ['id' => 'ID', 'created_at' => 'Time', 'ip' => 'IP', 'method' => 'Method', 'uri' => 'URL path', 'query' => 'Query string', 'category' => 'Category',
            'rule' => 'Rule', 'severity' => 'Severity', 'score' => 'Score', 'action' => 'Action', 'status_code' => 'HTTP status', 'location' => 'Where',
            'payload_excerpt' => 'Payload excerpt', 'user_agent' => 'User agent', 'referer' => 'Referer'];
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, array_values($cols), ',', '"', '\\');
        $lastId = PHP_INT_MAX;
        do {
            $rows = $this->filtered($f)->where('id <', $lastId)->orderBy('id', 'DESC')->limit(500)->get()->getResultArray();
            foreach ($rows as $r) {
                $line = [];
                foreach (array_keys($cols) as $c) {
                    $line[] = Leads::csvSafe(str_replace(["\r", "\n"], ' ', (string) ($r[$c] ?? '')));
                }
                fputcsv($fh, $line, ',', '"', '\\');
                $lastId = (int) $r['id'];
            }
        } while (count($rows) === 500);
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $this->response->setContentType('text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="attack-log-' . date('Y-m-d-His') . '.csv"')
            ->setHeader('Cache-Control', 'no-store, private')
            ->setBody($csv);
    }

    public function event($id)
    {
        $db  = db_connect();
        $row = $db->table('security_events')->where('id', (int) $id)->get()->getRowArray();
        if (! $row) {
            return $this->back('admin/security/events', 'error', 'Event not found.');
        }
        $ban = $db->table('blocked_ips')->where('ip', $row['ip'])->get()->getRowArray();

        return $this->render('security/event', [
            'row'      => $row,
            'ban'      => $ban && ($ban['expires_at'] === null || strtotime($ban['expires_at']) > time()) ? $ban : null,
            'allowed'  => IpRange::matchesAny($row['ip'], SecurityLog::lists()['allow']),
            'ipEvents' => $db->table('security_events')->where('ip', $row['ip'])->countAllResults(),
            'stats'    => SecurityLog::windowStats($row['ip']),
            'related'  => $db->table('security_events')->where('ip', $row['ip'])->where('id !=', $row['id'])->orderBy('id', 'DESC')->limit(6)->get()->getResultArray(),
            'isMe'     => IpRange::normalize($row['ip']) === IpRange::normalize($this->request->getIPAddress()),
        ], 'Event #' . $row['id']);
    }

    // Blocked IPs and rules

    public function bans()
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        return $this->render('security/bans', [
            'active'  => $db->table('blocked_ips')->groupStart()->where('expires_at', null)->orWhere('expires_at >', $now)->groupEnd()->orderBy('updated_at', 'DESC')->get()->getResultArray(),
            'expired' => $db->table('blocked_ips')->where('expires_at IS NOT NULL', null, false)->where('expires_at <=', $now)->orderBy('expires_at', 'DESC')->limit(10)->get()->getResultArray(),
            'rules'   => $db->table('security_ip_rules')->orderBy('type', 'ASC')->orderBy('id', 'DESC')->get()->getResultArray(),
            'myIp'    => $this->request->getIPAddress(),
            'prefill' => preg_match('/^[0-9a-fA-F:.]{2,64}$/', (string) $this->request->getGet('ip')) ? (string) $this->request->getGet('ip') : '',
        ], 'Blocked IPs & rules');
    }

    public function ban()
    {
        $back    = $this->backPath('admin/security/bans');
        $ip      = IpRange::normalize(trim((string) $this->request->getPost('ip')));
        $reason  = mb_substr(trim((string) $this->request->getPost('reason')), 0, 200);
        $minutes = (int) $this->request->getPost('minutes');
        if (! array_key_exists($minutes, self::BAN_DURATIONS)) {
            $minutes = 1440;
        }
        if ($ip === '') {
            return $this->back($back, 'error', 'Enter a valid IPv4 or IPv6 address to block.');
        }
        if (IpRange::isLoopback($ip) && setting('security_block_localhost') !== '1') {
            return $this->back($back, 'error', 'Loopback addresses (127.0.0.1, ::1) cannot be blocked: that would block the server itself.');
        }
        if ($ip === IpRange::normalize($this->request->getIPAddress()) && ! $this->request->getPost('confirm_self')) {
            return $this->back($back, 'error', 'That is your own current IP address (' . $ip . '). Blocking it would lock you out: tick "I understand" to confirm.');
        }
        $stats = SecurityLog::windowStats($ip);
        SecurityLog::ban($ip, 'Manual block' . ($reason !== '' ? ': ' . $reason : ''), $minutes ?: null, (string) $this->adminId(), $stats['total'], 'manual');
        SecurityLog::record('blocked', 'manual-block', 'low', 0, 'Blocked by ' . session('admin_name') . ' for ' . SecurityLog::duration($minutes) . ($reason !== '' ? ': ' . $reason : ''), 'admin',
            ['ip' => $ip, 'action' => 'banned', 'throttle' => 0, 'no_autoban' => true, 'no_notify' => true, 'system' => true]);
        self::log('ip_block', 'Blocked ' . $ip . ' (' . SecurityLog::duration($minutes) . ')', 'security');

        return $this->back($back, 'success', $ip . ' is blocked (' . SecurityLog::duration($minutes) . ').');
    }

    public function unban($id)
    {
        $row = db_connect()->table('blocked_ips')->where('id', (int) $id)->get()->getRowArray();
        if (! $row) {
            return $this->back('admin/security/bans', 'error', 'Block not found.');
        }
        SecurityLog::unban($row['ip']);
        self::log('ip_unblock', 'Unblocked ' . $row['ip'], 'security');

        return $this->back($this->backPath('admin/security/bans'), 'success', $row['ip'] . ' has been unblocked.');
    }

    public function extend($id)
    {
        $db  = db_connect();
        $row = $db->table('blocked_ips')->where('id', (int) $id)->get()->getRowArray();
        $min = (int) $this->request->getPost('minutes');
        if (! $row || ! array_key_exists($min, self::BAN_DURATIONS)) {
            return $this->back('admin/security/bans', 'error', 'Choose a valid block and duration.');
        }
        $base  = $row['expires_at'] !== null && strtotime($row['expires_at']) > time() ? strtotime($row['expires_at']) : time();
        $until = $min === 0 ? null : date('Y-m-d H:i:s', $base + $min * 60);
        $db->table('blocked_ips')->where('id', $row['id'])->update(['expires_at' => $until, 'updated_at' => date('Y-m-d H:i:s')]);
        SecurityLog::flushLists();

        return $this->back('admin/security/bans', 'success', $row['ip'] . ($until ? ' is now blocked until ' . date('d M Y, H:i', strtotime($until)) . '.' : ' is now blocked permanently.'));
    }

    public function addRule()
    {
        $back = $this->backPath('admin/security/bans');
        $raw  = trim((string) $this->request->getPost('ip_or_cidr'));
        $type = $this->request->getPost('type') === 'allow' ? 'allow' : 'deny';
        $note = mb_substr(trim((string) $this->request->getPost('note')), 0, 200);
        $myIp = $this->request->getIPAddress();

        if (! IpRange::isValidRule($raw)) {
            return $this->back($back, 'error', 'Enter a single IPv4/IPv6 address or an IPv4 range like 203.0.113.0/24.');
        }
        $rule = IpRange::canonicalRule($raw);
        if ($type === 'deny') {
            if (IpRange::matches('127.0.0.1', $rule) || $rule === '::1') {
                return $this->back($back, 'error', 'This rule would block the server\'s own loopback address.');
            }
            if (IpRange::matches($myIp, $rule) && ! $this->request->getPost('confirm_self')) {
                return $this->back($back, 'error', 'This deny rule includes your own current IP (' . $myIp . ') and would lock you out: tick "I understand" to confirm.');
            }
            if (str_contains($rule, '/') && (int) explode('/', $rule)[1] < 8) {
                return $this->back($back, 'error', 'That range is too broad (wider than /8). Use a narrower range.');
            }
        }
        $db = db_connect();
        if ($db->table('security_ip_rules')->where('ip_or_cidr', $rule)->where('type', $type)->countAllResults() > 0) {
            return $this->back($back, 'success', $rule . ' is already on the ' . $type . ' list.');
        }
        $db->table('security_ip_rules')->insert(['ip_or_cidr' => $rule, 'type' => $type, 'note' => $note !== '' ? $note : null, 'created_at' => date('Y-m-d H:i:s')]);
        if ($type === 'allow' && ! str_contains($rule, '/')) {
            SecurityLog::unban($rule);
        }
        SecurityLog::flushLists();
        self::log('ip_rule_add', ucfirst($type) . ' rule ' . $rule, 'security');

        return $this->back($back, 'success', $rule . ' added to the ' . ($type === 'allow' ? 'trusted list (still logged, never blocked)' : 'deny list (always blocked)') . '.');
    }

    public function deleteRule($id)
    {
        $db  = db_connect();
        $row = $db->table('security_ip_rules')->where('id', (int) $id)->get()->getRowArray();
        if ($row) {
            $db->table('security_ip_rules')->where('id', $row['id'])->delete();
            SecurityLog::flushLists();
            self::log('ip_rule_delete', 'Removed ' . $row['type'] . ' rule ' . $row['ip_or_cidr'], 'security');
        }

        return $this->back('admin/security/bans', 'success', 'Rule removed.');
    }

    public function purge()
    {
        $n = SecurityLog::purge();
        self::log('security_purge', 'Deleted ' . $n . ' old attack log entries', 'security');

        return $this->back('admin/security', 'success', 'Removed ' . $n . ' event' . ($n === 1 ? '' : 's') . ' older than ' . (int) (setting('log_retention_days') ?: 90) . ' days.');
    }

    // Email log

    public function emails()
    {
        $status = (string) $this->request->getGet('status');
        $status = in_array($status, ['sent', 'failed', 'skipped'], true) ? $status : '';
        $base   = static function () use ($status) {
            $b = db_connect()->table('email_log');

            return $status !== '' ? $b->where('status', $status) : $b;
        };
        $total = $base()->countAllResults();
        $pages = max(1, (int) ceil($total / 50));
        $page  = min(max(1, (int) $this->request->getGet('page')), $pages);
        $rows  = $base()->orderBy('id', 'DESC')->limit(50, ($page - 1) * 50)->get()->getResultArray();
        $pager = service('pager');
        $pager->store('default', $page, 50, $total);

        return $this->render('security/emails', ['rows' => $rows, 'pager' => $pager, 'status' => $status, 'smtp' => Mailer::isConfigured()], 'Email log');
    }

    // Security checklist

    private function posture(): array
    {
        $app   = config('App');
        $items = [];
        $add   = static function (string $label, string $status, string $detail, ?array $link = null) use (&$items): void {
            $items[] = compact('label', 'status', 'detail', 'link');
        };
        $prod = ENVIRONMENT === 'production';

        $add('Production mode', $prod ? 'ok' : 'bad', $prod ? 'CI_ENVIRONMENT is production: errors are hidden from visitors.' : 'CI_ENVIRONMENT is "' . ENVIRONMENT . '". Set CI_ENVIRONMENT = production in .env on the live server.');
        $https = $app->forceGlobalSecureRequests && str_starts_with($app->baseURL, 'https://');
        $add('HTTPS enforced', $https ? 'ok' : ($prod ? 'bad' : 'warn'), $https ? 'All requests are redirected to HTTPS.' : 'Set app.baseURL to https://... and app.forceGlobalSecureRequests = true in .env on the live server.');

        $waf  = setting('waf_enabled') === '1';
        $mode = (string) setting('waf_mode');
        $add('Security shield', $waf && $mode !== 'monitor' ? 'ok' : 'warn', ! $waf ? 'The shield is OFF: attacks are neither logged nor blocked.' : ($mode === 'monitor' ? 'Monitor mode: attacks are logged but NOT blocked.' : 'On: high-risk requests are blocked and logged.'), ['Settings', 'admin/settings/security']);

        $t = SecurityLog::thresholds();
        $add('Automatic IP blocking', setting('autoban_enabled') === '1' ? 'ok' : 'warn', setting('autoban_enabled') === '1'
            ? 'IPs with ' . $t['high'] . ' high-risk attacks or ' . $t['total'] . ' suspicious requests within ' . $t['window'] . ' min are blocked for ' . SecurityLog::duration($t['hours'] * 60) . ' (repeat offenders ' . SecurityLog::duration($t['repeat'] * 60) . ').'
            : 'Off: repeat attackers are not blocked automatically.', ['Settings', 'admin/settings/security']);
        if (setting('security_block_localhost') === '1') {
            $add('Localhost blocking (test switch)', 'warn', '"Allow blocking localhost" is on: turn it off after testing.', ['Settings', 'admin/settings/security']);
        }

        try {
            $db     = db_connect();
            $admins = $db->table('admins')->select('COUNT(*) AS total, SUM(CASE WHEN totp_enabled = 1 THEN 1 ELSE 0 END) AS tfa', false)->where('status', 'active')->where('deleted_at', null)->get()->getRowArray();
            $total  = (int) ($admins['total'] ?? 0);
            $tfa    = (int) ($admins['tfa'] ?? 0);
            $me     = $db->table('admins')->select('totp_enabled, password_changed_at')->where('id', $this->adminId())->get()->getRowArray();
            $add('Two-factor sign-in', $tfa === $total && $total > 0 ? 'ok' : (! empty($me['totp_enabled']) ? 'warn' : 'bad'), $tfa . ' of ' . $total . ' active admin user' . ($total === 1 ? '' : 's') . ' use two-factor sign-in.' . (empty($me['totp_enabled']) ? ' Your account does not: turn it on in My profile.' : ''), ['Two-factor sign-in', 'admin/profile/2fa']);
            $changed = $me['password_changed_at'] ?? null;
            $add('Your password', $changed ? 'ok' : 'warn', $changed ? 'Last changed ' . date('d M Y', strtotime($changed)) . '.' : 'Not changed since the account was created: consider a new, unique password.', ['My profile', 'admin/profile']);
        } catch (Throwable $e) {
            $add('Two-factor sign-in', 'warn', 'Run "php spark migrate" to enable two-factor sign-in.');
        }

        $mail = Mailer::isConfigured();
        $add('Alert emails (SMTP)', $mail && setting('notify_security_email') === '1' ? 'ok' : 'warn', $mail
            ? (setting('notify_security_email') === '1' ? 'Critical attacks and automatic blocks are emailed to ' . (implode(', ', SecurityLog::recipients()) ?: 'nobody yet') . '.' : 'SMTP works but security alert emails are switched off.')
            : 'SMTP is not configured: security alerts only appear here.', ['Email settings', 'admin/settings/smtp']);

        $key = (string) (config('Encryption')->key ?? '');
        $add('Encryption key', $key !== '' ? 'ok' : 'bad', $key !== '' ? 'Set: the SMTP password and two-factor secrets are stored encrypted.' : 'encryption.key is empty. Run "php spark key:generate".');

        $proxied = $this->request->getHeaderLine('CF-Connecting-IP') !== '' || $this->request->getHeaderLine('X-Forwarded-For') !== '';
        $add('Real visitor IP', $proxied && empty($app->proxyIPs) ? 'bad' : 'ok', $proxied && empty($app->proxyIPs)
            ? 'This request came through a proxy or CDN but Config\App::$proxyIPs is empty: every visitor shows the proxy\'s IP, so one block could block everyone.'
            : 'Your IP as seen by the site: ' . $this->request->getIPAddress() . '.');

        $check = cache('hwfr_sec_check');
        if (is_array($check)) {
            $bad = array_filter($check['results'], static fn ($r) => $r['status'] === 'bad');
            $add('Private files not web-accessible', $bad ? 'bad' : 'ok', ($bad ? 'Reachable: ' . implode(', ', array_column($bad, 'path')) . '. Point the document root at /public.' : '.env, .git, writable/ and app/ are not reachable from the web.') . ' Checked ' . date('d M, H:i', $check['at']) . '.');
        } else {
            $add('Private files not web-accessible', 'info', 'Not checked yet: click "Run check".');
        }

        $add('PHP and CodeIgniter', version_compare(PHP_VERSION, '8.2.0', '>=') ? 'ok' : 'warn', 'PHP ' . PHP_VERSION . ', CodeIgniter ' . CodeIgniter::CI_VERSION . '. Run "composer audit" after updates to check for advisories.');

        return $items;
    }

    // View helpers

    public static function sevBadge(?string $s): string
    {
        $s = isset(SecurityLog::SEVERITIES[$s]) ? $s : 'low';

        return '<span class="sev sev-' . $s . '">' . e(SecurityLog::SEVERITIES[$s]) . '</span>';
    }

    public static function actionLabel(?string $a): string
    {
        return '<span class="small act-' . e((string) $a) . '">' . e(SecurityLog::ACTIONS[$a] ?? (string) $a) . '</span>';
    }

    /** Where in the request the attack was found, in words. */
    public static function where(?string $loc): string
    {
        $loc   = (string) $loc;
        $fixed = [
            'uri' => 'the page address', 'query' => 'the URL query string', 'query key' => 'a URL parameter name', 'body' => 'the request body',
            'body key' => 'a form field name', 'header:User-Agent' => 'the browser identification (User-Agent)', 'header:Referer' => 'the Referer header',
            'header:X-Form-Token' => 'the form security token', 'cookie' => 'a cookie name', 'shield' => 'the security shield', 'body:upload' => 'an admin image upload',
            'body:website' => 'the hidden anti-bot field', 'body:email' => 'the admin sign-in form', 'body:code' => 'the two-factor code form', 'admin' => 'an admin action', 'profile' => 'the admin profile',
        ];
        if (isset($fixed[$loc])) {
            return $fixed[$loc];
        }
        if (str_starts_with($loc, 'query:')) {
            return 'the "' . substr($loc, 6) . '" URL parameter';
        }
        if (str_starts_with($loc, 'body:')) {
            return 'the "' . substr($loc, 5) . '" form field';
        }

        return $loc !== '' ? $loc : 'the request';
    }

    public static function explain(array $row): array
    {
        [$title, $text] = self::EXPLAIN[$row['category']] ?? self::EXPLAIN['other'];

        return [$title, sprintf($text, $row['category'] === 'probe' ? 'a page or file' : self::where($row['location'] ?? ''))];
    }

    private function back(string $path, string $type, string $msg)
    {
        return redirect()->to(site_url($path))->with($type, $msg);
    }

    /** Only allow redirects back into the Security Center. */
    private function backPath(string $default): string
    {
        $b = (string) $this->request->getPost('back');

        return preg_match('#^admin/security(?:/[a-z0-9/_-]*)?$#', $b) ? $b : $default;
    }
}
