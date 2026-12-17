<?php

namespace App\Libraries;

/**
 * Rule engine of the website firewall (pure functions — no I/O, easy to test).
 *
 * Only HIGH-CONFIDENCE patterns: they must never match ordinary enquiry text
 * ("drop us a line", "select a plan from the list", "it's", URLs, prices…).
 * Every rule: [id, category, severity, regex, scope].
 *   scope: input = any user-controlled value (path, query params, form/JSON fields, selected headers)
 *          path  = the decoded request path only (recon probes)
 *          query = the raw query string only
 *          ua    = the User-Agent header only
 * Plain script clients (curl, python-requests…) are not flagged on their own (uptime monitors, link checkers).
 * Values are normalised before matching (null bytes removed, URL-decoded up to 2×,
 * lower-cased, SQL comments collapsed, whitespace collapsed).
 */
class Waf
{
    public const SEVERITY_SCORE = ['low' => 1, 'medium' => 5, 'high' => 10, 'critical' => 20];

    public const SEVERITY_RANK = ['low' => 1, 'medium' => 2, 'high' => 3, 'critical' => 4];

    public const RULES = [
        // ── SQL injection ────────────────────────────────────────────
        ['sqli-union-select', 'sqli', 'high', '/\bunion(?:\s+|\s*\(\s*)(?:all\s+|distinct\s+)?select\b/', 'input'],
        ['sqli-information-schema', 'sqli', 'high', '/\bselect\b.{1,200}?\bfrom\s+information_schema\b|\binformation_schema\s*\.\s*(?:tables|columns|schemata)\b/', 'input'],
        ['sqli-tautology', 'sqli', 'high', '/\'\s*(?:or|and|\|\|)\s*\'?\d+\'?\s*=\s*\'?\d|\'\s*or\s+\'[^\']{0,20}\'\s*=\s*\'|\b(?:or|and)\s+\d+\s*=\s*\d+\s*(?:--|#|\/\*)/', 'input'],
        ['sqli-time-delay', 'sqli', 'high', '/\b(?:sleep|pg_sleep)\s*\(\s*\d+(?:\.\d+)?\s*\)|\bbenchmark\s*\(\s*\d+\s*,|\bwaitfor\s+delay\s+\'/', 'input'],
        ['sqli-stacked-ddl', 'sqli', 'high', '/;\s*(?:drop|truncate|alter)\s+table\b/', 'input'],
        ['sqli-file-access', 'sqli', 'high', '/\bload_file\s*\(|\binto\s+(?:out|dump)file\b/', 'input'],
        ['sqli-version-comment', 'sqli', 'high', '/\/\*!\d+/', 'input'],
        ['sqli-system-vars', 'sqli', 'high', '/@@(?:version|datadir|hostname|basedir)\b/', 'input'],
        ['sqli-hex-blob', 'sqli', 'medium', '/\b0x[0-9a-f]{16,}\b/', 'input'],

        // ── Cross-site scripting ─────────────────────────────────────
        ['xss-script-tag', 'xss', 'high', '/<\s*\/?\s*script\b/', 'input'],
        ['xss-event-handler-tag', 'xss', 'high', '/<\s*[a-z][a-z0-9-]*\b[^>]*[\s"\'\/]on[a-z]{3,}\s*=/', 'input'],
        ['xss-js-uri', 'xss', 'high', '/(?:^|[=("\'<\[,])\s*(?:java|vb)script\s*:(?!\s)/', 'input'],
        ['xss-document-cookie', 'xss', 'high', '/\bdocument\s*\.\s*cookie\b/', 'input'],
        ['xss-alert-call', 'xss', 'high', '/\b(?:alert|prompt)\s*\(\s*(?:[\'"`\d]|document\b|window\b|\/)/', 'input'],
        ['xss-data-html', 'xss', 'high', '/\bdata\s*:\s*text\/html\b/', 'input'],
        ['xss-event-attribute', 'xss', 'medium', '/["\'\s\/]on(?:error|load|mouseover|focus|toggle|pointerover|animationstart)\s*=\s*["\'a-z(]/', 'input'],
        ['xss-iframe-tag', 'xss', 'medium', '/<\s*(?:iframe|object|embed|frameset)\b/', 'input'],

        // ── Path traversal / file inclusion ──────────────────────────
        ['traversal-deep', 'path_traversal', 'high', '/(?:\.\.[\/\\\\]){2,}/', 'input'],
        ['traversal-dotdot', 'path_traversal', 'medium', '/\.\.[\/\\\\]/', 'input'],
        ['lfi-system-file', 'lfi_rfi', 'high', '/\/etc\/(?:passwd|shadow|group|hosts)\b|\/proc\/self\/|\bboot\.ini\b|\bwin\.ini\b|\\\\windows\\\\system32\b|\/windows\/system32\b/', 'input'],
        ['lfi-stream-wrapper', 'lfi_rfi', 'high', '/\b(?:php|data|expect|file|zip|phar|glob)\s*:\/\//', 'input'],
        ['rfi-remote-include', 'lfi_rfi', 'high', '/=\s*(?:https?|ftp):\/\/[^&\s]+\.(?:txt|php)\?/', 'query'],
        ['rfi-remote-file', 'lfi_rfi', 'medium', '/=\s*(?:https?|ftp):\/\/[^&\s]+\.(?:txt|php)(?:&|$)/', 'query'],

        // ── Command / code injection ─────────────────────────────────
        ['cmd-log4shell', 'rce', 'critical', '/\$\{\s*(?:jndi|\$\{[^}]*\}j)\s*:/', 'input'],
        ['cmd-chain-recon', 'rce', 'high', '/[;|`]\s*(?:whoami|uname|id|ifconfig|ipconfig|hostname)\s*(?:$|[;|`#]|\s-)/', 'input'],
        ['cmd-chain-tool', 'rce', 'high', '/[;|`]\s*(?:wget|curl|nc|ncat|bash|sh|zsh|powershell|cmd(?:\.exe)?|cat|ping|nslookup|rm)\s+(?:-|https?:\/\/|\/|\$|\d{1,3}\.\d)/', 'input'],
        ['cmd-subshell', 'rce', 'high', '/\$\(\s*(?:whoami|id|uname|cat|curl|wget|sleep|echo|ls|bash|sh|nslookup|ping)\b|`\s*(?:whoami|id|uname|cat|curl|wget|ls|sleep|nslookup)\b[^`]*`|\$\{ifs\}/', 'input'],
        ['code-php-exec', 'rce', 'high', '/\b(?:shell_exec|passthru|proc_open|popen|pcntl_exec)\s*\(|\b(?:system|exec|eval|assert)\(\s*[\'"$]|\beval\s*\(\s*(?:base64_decode|gzinflate|gzuncompress|str_rot13|\$_)/', 'input'],
        ['code-base64-decode', 'rce', 'medium', '/\bbase64_decode\s*\(/', 'input'],
        ['php-object-injection', 'rce', 'high', '/(?:^|[;{(=\s])o:\d+:"[a-z_\\\\][a-z0-9_\\\\]*":\d+:\{/', 'input'],
        ['code-php-open-tag', 'rce', 'high', '/<\?php\b/', 'input'],

        // ── Recon probes (paths that do not exist on this site) ─────
        ['probe-secret-files', 'probe', 'high', '#/\.(?:env|git|svn|hg|htpasswd|htaccess|aws|ssh|docker|npmrc|bash_history|ds_store|idea|vscode)(?:/|$|\.|~)#i', 'path'],
        ['probe-phpunit-rce', 'probe', 'high', '#/vendor/phpunit\b|eval-stdin\.php#', 'path'],
        ['probe-wordpress', 'probe', 'high', '#^/(?:wp-login\.php|wp-admin|wp-content|wp-includes|wp-config|xmlrpc\.php|wp-json)(?:/|$|\.)#', 'path'],
        ['probe-db-admin', 'probe', 'high', '#^/(?:phpmyadmin|pma|myadmin|adminer|mysqladmin|dbadmin|sqladmin)(?:\.php)?(?:/|$)#', 'path'],
        ['probe-cgi-bin', 'probe', 'medium', '#^/cgi-bin(?:/|$)#', 'path'],
        ['probe-admin-scripts', 'probe', 'medium', '#^/(?:admin|config|configuration|setup|install|phpinfo|info|test|shell|cmd|c99|r57|wso|upload|uploader|alfa|xleet)\.php$|^/(?:shell|webshell)(?:\.\w+)?(?:/|$)#', 'path'],
        ['probe-server-endpoints', 'probe', 'medium', '#^/(?:server-status|server-info|actuator|boaform|solr|jenkins|manager/html|owa|ecp|autodiscover|telescope|_ignition|\.vscode|console|hnap1|goform)(?:/|$)#', 'path'],
        ['probe-backup-files', 'probe', 'medium', '#\.(?:bak|sql|old|swp|ini|log|backup|tar|tgz|gz|zip|rar|7z|conf|config|orig|save)$#', 'path'],
        ['probe-script-extension', 'probe', 'low', '#^(?!/index\.php$).*\.(?:php\d?|phtml|asp|aspx|jsp|cgi|pl)$#', 'path'],

        // ── Attack tools / bad bots (User-Agent) ─────────────────────
        ['scanner-attack-tool', 'scanner', 'high', '/\b(?:sqlmap|nikto|nmap|masscan|acunetix|wpscan|nessus|openvas|zgrab|dirbuster|gobuster|ffuf|nuclei|havij|jorgee|w3af|netsparker|arachni|whatweb|feroxbuster|wfuzz|zmeu|morfeus)\b/', 'ua'],
    ];

    /**
     * Normalise a value for matching.
     */
    public static function normalize(string $v, bool $plus = true): string
    {
        $v = str_replace("\0", '', $v);
        for ($i = 0; $i < 2; $i++) {
            if (! str_contains($v, '%') && ! ($plus && str_contains($v, '+'))) {
                break;
            }
            $d = $plus ? urldecode($v) : rawurldecode($v);
            if ($d === $v) {
                break;
            }
            $v = str_replace("\0", '', $d);
        }
        $v = strtolower($v);
        if (str_contains($v, '/*')) {
            $v = (string) preg_replace('#/\*(?!!)[^*]*\*+/#', ' ', $v); // union/**/select → union select
        }

        return trim((string) preg_replace('/\s+/', ' ', $v));
    }

    /**
     * Scan one value against the rules of the given scopes.
     * Returns the most severe match: [rule, category, severity, score, matched] or null.
     *
     * @param list<string> $scopes
     */
    public static function scan(string $value, array $scopes, bool $plus = true): ?array
    {
        if (strlen($value) < 3) {
            return null;
        }
        $norm = self::normalize($value, $plus);
        if ($norm === '' || strlen($norm) < 3) {
            return null;
        }

        $best = null;
        foreach (self::RULES as [$id, $cat, $sev, $re, $scope]) {
            if (! in_array($scope, $scopes, true)) {
                continue;
            }
            if ($best !== null && self::SEVERITY_RANK[$sev] <= self::SEVERITY_RANK[$best['severity']]) {
                continue;
            }
            if (preg_match($re, $norm, $m, PREG_OFFSET_CAPTURE) === 1) {
                $best = [
                    'rule'     => $id,
                    'category' => $cat,
                    'severity' => $sev,
                    'score'    => self::SEVERITY_SCORE[$sev],
                    'matched'  => self::snippet($norm, (int) $m[0][1], strlen($m[0][0])),
                ];
                if ($sev === 'critical') {
                    break;
                }
            }
        }

        return $best;
    }

    /** The matched text with a little context, max 500 bytes (valid UTF-8). */
    public static function snippet(string $norm, int $offset, int $len): string
    {
        $start = max(0, $offset - 60);
        $s     = substr($norm, $start, min(500, $len + 120));
        $s     = mb_convert_encoding($s, 'UTF-8', 'UTF-8'); // drop broken multibyte edges

        return ($start > 0 ? '…' : '') . mb_substr($s, 0, 495);
    }

    public static function moreSevere(?array $a, ?array $b): ?array
    {
        if ($a === null) {
            return $b;
        }
        if ($b === null) {
            return $a;
        }

        return self::SEVERITY_RANK[$b['severity']] > self::SEVERITY_RANK[$a['severity']] ? $b : $a;
    }
}
