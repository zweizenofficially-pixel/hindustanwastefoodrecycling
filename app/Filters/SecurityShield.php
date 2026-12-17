<?php

namespace App\Filters;

use App\Libraries\IpRange;
use App\Libraries\SecurityLog;
use App\Libraries\Waf;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * SecurityShield — lightweight WAF / intrusion detection (runs before routing and before CSRF on every
 * request, including 404s — see Config\Filters::$required).
 *
 * Order: admin IP restriction → denylist / active block (403) → rule inspection → log / block (403) → auto-block.
 * Allowlisted IPs and signed-in admins are inspected and logged but never blocked.
 * High/critical matches are blocked (unless Settings > Security → mode = monitor); low/medium are only logged.
 * Clean path cost: one cached list read + settings (cached) + a few regexes; no database query.
 * Any internal error fails OPEN (request continues, error logged) so the site can never be taken down by it.
 *
 * Client IP comes from IncomingRequest::getIPAddress(), which only trusts X-Forwarded-For / CF-Connecting-IP
 * from proxies listed in Config\App::$proxyIPs.
 */
class SecurityShield implements FilterInterface
{
    private const MAX_BYTES = 65536;   // total bytes inspected per request
    private const MAX_DEPTH = 6;

    /** Plain HTTP libraries / CLI clients — noted in an event, never flagged on their own. */
    private const SCRIPT_UA = '/^(?:python-requests|python-urllib|curl\/|wget\/|go-http-client|aiohttp|libwww-perl|httrack|scrapy|java\/|okhttp)/';

    /** Body fields never inspected (secrets typed by the user). */
    private const SKIP_FIELDS = '/^(?:password|current_password|new_password|new_password_confirm|code|totp|recovery_code)$/i';

    private int $budget = self::MAX_BYTES;

    public function before(RequestInterface $request, $arguments = null)
    {
        if (! $request instanceof IncomingRequest) { // spark commands (CLIRequest) are never checked
            return null;
        }

        try {
            return $this->check($request);
        } catch (Throwable $e) {
            log_message('error', 'SecurityShield error (failing open): ' . $e->getMessage());

            return null;
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    private function check(IncomingRequest $request)
    {
        $ip    = (string) $request->getIPAddress();
        $route = trim((string) $request->getPath(), '/');   // relative to baseURL, e.g. "admin/login"
        $lists = SecurityLog::lists();

        // Internal "Run check" requests from the Security dashboard (signed, short-lived).
        if (self::isSelfCheck($request)) {
            return null;
        }

        // 1. Admin panel IP restriction (Settings > Security)
        $isAdmin = $route === 'admin' || str_starts_with($route, 'admin/');
        if ($isAdmin) {
            $adminIps = SecurityLog::settingList('admin_ip_allowlist');
            if ($adminIps && ! IpRange::matchesAny($ip, $adminIps)) {
                $id = $this->throttledLog($ip, 'admin-ip', static fn () => SecurityLog::record('other', 'admin-ip-restricted', 'medium', 2, 'Admin panel requested from an IP outside the admin IP restriction list', 'uri', ['action' => 'blocked', 'throttle' => 60]));

                return $this->deny($request, $route, $id, 'admin');
            }
        }

        if (setting('waf_enabled') !== '1') {
            return null;
        }

        // 2. Allowlisted (Settings > Security / allow rules) → never blocked, still inspected and logged
        $trusted = $lists['allow'] && IpRange::matchesAny($ip, $lists['allow']);

        // 3. Denylist / active block
        $denied = ! $trusted && $lists['deny'] && IpRange::matchesAny($ip, $lists['deny']);
        if (! $trusted && ($denied || SecurityLog::activeBan($ip, $lists) !== null)) {
            if (! $denied) {
                SecurityLog::countHit($ip);
            }
            $id = $this->throttledLog($ip, 'blocked', static fn () => SecurityLog::record('blocked', $denied ? 'deny-rule' : 'blocked-request', 'low', 0, $denied ? 'IP matches an admin deny rule' : 'Request from a blocked IP', 'shield', ['action' => 'blocked', 'throttle' => 0, 'no_autoban' => true, 'no_notify' => true]));

            return $this->deny($request, $route, $id, 'banned');
        }

        // 4. Inspection
        $hit = $this->inspect($request, $route, $isAdmin);
        if ($hit === null) {
            return null;
        }

        // Signed-in admins and allowlisted IPs: log only, never block.
        $exempt = $trusted || $this->adminSession($request);
        $block  = ! $exempt && setting('waf_mode') !== 'monitor' && in_array($hit['severity'], ['high', 'critical'], true);
        $ua     = $request->getHeaderLine('User-Agent');
        if ($ua !== '' && preg_match(self::SCRIPT_UA, strtolower($ua))) {
            $hit['matched'] .= ' [scripted client: ' . mb_substr($ua, 0, 40) . ']';
        }
        $id = SecurityLog::record($hit['category'], $hit['rule'], $hit['severity'], $hit['score'], $hit['matched'], $hit['location'], [
            'action' => $block ? 'blocked' : 'logged',
            'status' => $block ? 403 : null,
        ]);

        if (SecurityLog::$justBanned && ! $exempt && setting('waf_mode') !== 'monitor') {
            return $this->deny($request, $route, $id, 'banned');
        }

        return $block ? $this->deny($request, $route, $id, 'blocked') : null;
    }

    /** Returns the most severe rule match for this request, or null. */
    private function inspect(IncomingRequest $request, string $route, bool $isAdmin): ?array
    {
        $this->budget = self::MAX_BYTES;
        $best         = null;
        $consider     = static function (?array $hit, string $location) use (&$best): void {
            if ($hit !== null) {
                $hit['location'] = $location;
                $best            = Waf::moreSevere($best, $hit);
            }
        };

        // Path (decoded, lower-cased): recon probes + injection patterns
        $path = '/' . ltrim(rawurldecode(rawurldecode((string) $request->getPath())), '/');
        $consider(Waf::scan($this->take($path), ['path', 'input'], false), 'uri');

        // Raw query string (remote file inclusion) and each GET parameter
        $qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
        $adminExempt = $isAdmin && $this->adminSession($request);
        if ($qs !== '' && ! $adminExempt) {
            $consider(Waf::scan($this->take($qs), ['query']), 'query');
            $this->walk((array) $request->getGet(), 'query', $consider);
        }

        // Body: form / multipart fields, or JSON
        $method = strtolower($request->getMethod());
        if (! in_array($method, ['get', 'head', 'options'], true) && ! $adminExempt && ! $this->bodyExempt($route)) {
            $ctype = strtolower($request->getHeaderLine('Content-Type'));
            if (str_contains($ctype, 'json')) {
                $raw = (string) $request->getBody();
                if ($raw !== '') {
                    $json = json_decode(substr($raw, 0, self::MAX_BYTES), true);
                    if (is_array($json)) {
                        $this->walk($json, 'body', $consider);
                    } else {
                        $consider(Waf::scan($this->take($raw), ['input'], false), 'body');
                    }
                }
            } else {
                $this->walk((array) $request->getPost(), 'body', $consider);
            }
        }

        // Headers
        $ua = $request->getHeaderLine('User-Agent');
        if ($ua !== '') {
            $consider(Waf::scan($this->take($ua), ['ua', 'input'], false), 'header:User-Agent');
        }
        foreach (['Referer', 'X-Forwarded-For'] as $h) {
            $v = $request->getHeaderLine($h);
            if ($v !== '') {
                $consider(Waf::scan($this->take($v), ['input']), 'header:' . $h);
            }
        }
        $cookieNames = implode(' ', array_keys($_COOKIE));
        if ($cookieNames !== '') {
            $consider(Waf::scan($this->take($cookieNames), ['input'], false), 'cookie');
        }

        return $best;
    }

    /** Recursively scan string values (and unusual keys) of an input array. */
    private function walk(array $data, string $prefix, callable $consider, int $depth = 0, string $path = ''): void
    {
        if ($depth > self::MAX_DEPTH) {
            return;
        }
        foreach ($data as $k => $v) {
            if ($this->budget <= 0) {
                return;
            }
            $key  = (string) $k;
            $name = $path === '' ? $key : $path . '[' . $key . ']';
            if (preg_match(self::SKIP_FIELDS, $key)) {
                continue;
            }
            if ($key !== '' && preg_match('/[^\w\-\[\]. ]/', $key)) {
                $consider(Waf::scan($this->take($key), ['input'], false), $prefix . ' key');
            }
            if (is_array($v)) {
                $this->walk($v, $prefix, $consider, $depth + 1, $name);
            } elseif (is_string($v) && $v !== '') {
                $consider(Waf::scan($this->take($v), ['input'], false), $prefix . ':' . mb_substr($name, 0, 60));
            }
        }
    }

    private function take(string $v): string
    {
        $len = strlen($v);
        if ($len > $this->budget) {
            $v = substr($v, 0, max(0, $this->budget));
        }
        $this->budget -= $len;

        return $v;
    }

    /** Routes whose body must not be inspected (none yet; e.g. signature-verified webhooks). */
    private function bodyExempt(string $route): bool
    {
        return false;
    }

    /** Signed-in admin? Only touches the session when the session cookie is present. */
    private function adminSession(IncomingRequest $request): bool
    {
        $cookie = config('Session')->cookieName;
        if (! isset($_COOKIE[$cookie]) && empty($_SESSION['admin_id'])) { // $_SESSION is pre-filled only by feature tests
            return false;
        }

        try {
            return (bool) session('admin_id');
        } catch (Throwable $e) {
            return false;
        }
    }

    /** Log at most once per IP per minute for repetitive denials. */
    private function throttledLog(string $ip, string $kind, callable $log): int
    {
        $key = 'hwfr_sec_deny_' . $kind . '_' . md5($ip);
        $id  = cache($key);
        if (is_int($id)) {
            return $id;
        }
        $id = (int) $log();
        cache()->save($key, $id, 60);

        return $id;
    }

    private function deny(IncomingRequest $request, string $route, int $ref, string $why)
    {
        $response = service('response');
        $response->setStatusCode(403);
        $response->setHeader('Cache-Control', 'no-store, private');
        $response->setHeader('X-Robots-Tag', 'noindex, nofollow');

        $msg = [
            'blocked' => 'This request was blocked by the website firewall because it looked like an attack.',
            'banned'  => 'Access from your network has been temporarily blocked because of suspicious activity.',
            'admin'   => 'The admin panel is not available from your network.',
        ][$why];
        $refText = $ref > 0 ? 'SEC-' . $ref : '';

        $wantsJson = str_starts_with($route, 'api/') || $request->isAJAX() || str_contains(strtolower($request->getHeaderLine('Accept')), 'application/json');
        if ($wantsJson) {
            return $response->setJSON(['ok' => false, 'error' => $msg . ' If you believe this is a mistake, please contact us' . ($refText ? ' and quote reference ' . $refText : '') . '.', 'ref' => $refText]);
        }

        $email = (string) setting('email');
        $html  = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">'
            . '<title>Access denied</title><style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f3f7f1;color:#202b28;font:16px/1.6 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;padding:24px;box-sizing:border-box}'
            . 'main{max-width:30rem;border:1px solid rgba(0,0,0,.1);border-radius:20px;padding:32px;background:#fff}h1{color:#14532d;font-size:1.35rem;margin:0 0 .5rem}p{margin:.5rem 0}code{color:#b45309;font-family:ui-monospace,monospace}a{color:#14532d}</style></head><body><main>'
            . '<h1>Access denied</h1><p>' . esc($msg) . '</p>'
            . '<p>If you believe this is a mistake, please contact us' . ($email !== '' ? ' at <a href="mailto:' . esc($email, 'attr') . '">' . esc($email) . '</a>' : '') . ($refText ? ' and quote reference <code>' . esc($refText) . '</code>' : '') . '.</p>'
            . '</main></body></html>';

        return $response->setContentType('text/html')->setBody($html);
    }

    // ── Self-check token (dashboard "Run check") ─────────────────────

    public static function selfCheckToken(): string
    {
        $ts = (string) time();

        return $ts . '.' . hash_hmac('sha256', 'selfcheck|' . $ts, self::secret());
    }

    private static function isSelfCheck(IncomingRequest $request): bool
    {
        $t = $request->getHeaderLine('X-HWFR-Selfcheck');
        if ($t === '' || ! preg_match('/^(\d{9,11})\.([a-f0-9]{64})$/', $t, $m) || abs(time() - (int) $m[1]) > 30) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', 'selfcheck|' . $m[1], self::secret()), $m[2]);
    }

    private static function secret(): string
    {
        $key = (string) (config('Encryption')->key ?? '');

        return 'hwfr-firewall|' . ($key !== '' ? bin2hex($key) : (string) env('app.baseURL', 'hwfr'));
    }
}
