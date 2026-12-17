<?php

namespace App\Controllers\Admin;

use App\Libraries\IpRange;
use App\Libraries\Mailer;
use App\Libraries\SecurityLog;
use App\Models\SettingModel;

/**
 * Website settings in tabs (same layout as the Kivotec admin): a tab list on the left and one card with
 * its own save button per tab. Secret values (SMTP password) are stored encrypted and never shown.
 */
class Settings extends AdminController
{
    /** tab => [label, icon, intro] */
    public const TABS = [
        'general'       => ['General', 'layout', 'Company name and tagline used across the website and in search results.'],
        'contact'       => ['Contact & social', 'chat', 'Phone, WhatsApp, email, address and social links. They feed the header, footer, contact page, WhatsApp button and the Social connect section.'],
        'seo'           => ['SEO & tracking', 'chart', 'Google Analytics and Tag Manager IDs, and the default image shown when a page is shared.'],
        'smtp'          => ['Email (SMTP)', 'mail', 'The mail server the website uses to send enquiry notifications and security alerts.'],
        'notifications' => ['Notifications', 'bell', 'Who receives new enquiries and security alerts.'],
        'chat'          => ['Live chat', 'chat', 'The chat window on the website.'],
        'security'      => ['Security', 'shield', 'The website firewall, automatic IP blocking and admin IP restrictions.'],
    ];

    /** key => [tab, label, validation rules, help] */
    public const FIELDS = [
        'company_name'            => ['general', 'Company name', 'required|max_length[190]', ''],
        'tagline'                 => ['general', 'Tagline', 'permit_empty|max_length[190]', ''],
        'legal_name'              => ['general', 'Registered legal name', 'permit_empty|max_length[190]', 'Used in structured data once provided.'],
        'phone'                   => ['contact', 'Phone (as displayed)', 'permit_empty|max_length[30]|regex_match[/^[+\d\s()-]*$/]', 'Example: +91 81000 71725'],
        'whatsapp_number'         => ['contact', 'WhatsApp number', 'permit_empty|regex_match[/^\d{10,15}$/]', 'Digits only with country code, e.g. 918100071725.'],
        'whatsapp_message'        => ['contact', 'WhatsApp prefilled message', 'permit_empty|max_length[500]', ''],
        'email'                   => ['contact', 'Public email', 'permit_empty|valid_email|max_length[190]', ''],
        'address'                 => ['contact', 'Full address', 'permit_empty|max_length[500]', 'Shown in the footer and contact page once filled in.'],
        'service_areas'           => ['contact', 'Service areas', 'permit_empty|max_length[190]', 'Only areas you actually serve, e.g. Kolkata.'],
        'facebook_url'            => ['contact', 'Facebook URL', 'permit_empty|valid_url_strict[https]|max_length[255]', ''],
        'instagram_url'           => ['contact', 'Instagram URL', 'permit_empty|valid_url_strict[https]|max_length[255]', ''],
        'linkedin_url'            => ['contact', 'LinkedIn URL', 'permit_empty|valid_url_strict[https]|max_length[255]', ''],
        'youtube_url'             => ['contact', 'YouTube URL', 'permit_empty|valid_url_strict[https]|max_length[255]', ''],
        'x_url'                   => ['contact', 'X (Twitter) URL', 'permit_empty|valid_url_strict[https]|max_length[255]', ''],
        'ga4_id'                  => ['seo', 'Google Analytics 4 ID', 'permit_empty|regex_match[/^G-[A-Z0-9]{4,20}$/]', 'Format G-XXXXXXXXXX'],
        'gtm_id'                  => ['seo', 'Google Tag Manager ID', 'permit_empty|regex_match[/^GTM-[A-Z0-9]{4,12}$/]', 'Format GTM-XXXXXXX'],
        'default_og_image'        => ['seo', 'Default share image', 'permit_empty|max_length[255]|regex_match[/^[a-z0-9\/._-]+\.(jpe?g|png|webp)$/i]', 'Path inside the website, e.g. uploads/media/photo.jpg (copy it from the Media library).'],
        'smtp_host'               => ['smtp', 'SMTP host', 'permit_empty|max_length[190]|regex_match[/^[a-z0-9.-]*$/i]', 'From your email provider, e.g. smtp.hostinger.com'],
        'smtp_port'               => ['smtp', 'SMTP port', 'permit_empty|in_list[25,465,587,2525]', '587 (TLS) or 465 (SSL)'],
        'smtp_crypto'             => ['smtp', 'Encryption', 'permit_empty|in_list[tls,ssl]', 'tls or ssl'],
        'smtp_user'               => ['smtp', 'SMTP username', 'permit_empty|max_length[190]', ''],
        'smtp_pass'               => ['smtp', 'SMTP password', 'permit_empty|max_length[255]', 'Stored encrypted. Leave empty to keep the current password.'],
        'mail_from_email'         => ['smtp', 'Send from email', 'permit_empty|valid_email|max_length[190]', 'Usually the same as the SMTP username.'],
        'mail_from_name'          => ['smtp', 'Send from name', 'permit_empty|max_length[120]', ''],
        'lead_notify_email'       => ['notifications', 'Send new enquiries to', 'permit_empty|valid_emails|max_length[500]', 'One or more addresses, separated by commas.'],
        'notify_security_email'   => ['notifications', 'Email security alerts', 'in_list[0,1]', 'Critical attacks and automatic IP blocks, at most one email per IP per hour.'],
        'security_alert_emails'   => ['notifications', 'Send security alerts to', 'permit_empty|valid_emails|max_length[500]', 'Leave empty to use the enquiry recipients.'],
        'chat_enabled'            => ['chat', 'Show live chat on the website', 'in_list[0,1]', ''],
        'chat_greeting'           => ['chat', 'Chat greeting', 'permit_empty|max_length[300]', 'First message visitors see in the chat window.'],
        'waf_enabled'             => ['security', 'Website firewall', 'in_list[0,1]', 'Checks every request for attacks (SQL injection, XSS, scanners, probes) and logs them in the Security Center.'],
        'waf_mode'                => ['security', 'Firewall mode', 'in_list[block,monitor]', 'Block refuses high-risk requests. Monitor only logs them (use it briefly if something legitimate is blocked).'],
        'autoban_enabled'         => ['security', 'Block repeat attackers automatically', 'in_list[0,1]', ''],
        'autoban_high_threshold'  => ['security', 'Block after this many high-risk attacks', 'required|is_natural_no_zero|less_than_equal_to[1000]', ''],
        'autoban_total_threshold' => ['security', 'Or after this many suspicious requests', 'required|is_natural_no_zero|less_than_equal_to[10000]', ''],
        'autoban_window_minutes'  => ['security', 'Within (minutes)', 'required|is_natural_no_zero|less_than_equal_to[1440]', ''],
        'ban_hours'               => ['security', 'Block length (hours)', 'required|is_natural|less_than_equal_to[87600]', '0 = permanent.'],
        'repeat_ban_hours'        => ['security', 'Repeat offender block length (hours)', 'required|is_natural|less_than_equal_to[87600]', '0 = permanent.'],
        'log_retention_days'      => ['security', 'Keep the attack log for (days)', 'required|is_natural_no_zero|less_than_equal_to[3650]', ''],
        'admin_ip_allowlist'      => ['security', 'Admin panel only from these IPs', 'permit_empty|max_length[2000]', 'One IP or IPv4 range per line. Empty = the admin panel is open to any IP (still password and 2FA protected). Your current IP must be in the list.'],
        'security_allowlist'      => ['security', 'Trusted IPs (never blocked)', 'permit_empty|max_length[2000]', 'One IP or IPv4 range per line, e.g. your office. Still logged, never blocked.'],
        'security_block_localhost' => ['security', 'Allow blocking localhost (testing only)', 'in_list[0,1]', 'Leave on No. Only for testing the firewall on your own computer.'],
    ];

    /** Yes/No settings shown as a select. */
    public const BOOLS = ['chat_enabled', 'notify_security_email', 'waf_enabled', 'autoban_enabled', 'security_block_localhost'];

    /** Settings shown as a choice list. */
    public const CHOICES = ['waf_mode' => ['block' => 'Block high-risk requests', 'monitor' => 'Monitor only (log, do not block)']];

    /** Settings shown as a multi-line text box. */
    public const LONG = ['whatsapp_message', 'address', 'chat_greeting', 'admin_ip_allowlist', 'security_allowlist'];

    public const SECRETS = ['smtp_pass'];

    public function index(string $tab = 'general')
    {
        if (! isset(self::TABS[$tab])) {
            throw $this->notFound();
        }

        return $this->render('settings/index', [
            'values' => array_column((new SettingModel())->findAll(), 'value', 'key'),
            'tab'    => $tab,
            'myIp'   => $this->request->getIPAddress(),
            'smtpOk' => Mailer::isConfigured(),
        ], 'Settings');
    }

    /** Saves one tab. Without a tab (old single form), saves every known field that was posted. */
    public function update(?string $tab = null)
    {
        if ($tab !== null && ! isset(self::TABS[$tab])) {
            throw $this->notFound();
        }
        $posted = $this->request->getPost();
        $fields = array_filter(self::FIELDS, static fn ($f, $key) => $tab !== null ? $f[0] === $tab : array_key_exists($key, $posted), ARRAY_FILTER_USE_BOTH);

        $input = [];
        foreach (array_keys($fields) as $key) {
            $input[$key] = trim((string) $this->request->getPost($key));
        }
        foreach (['ga4_id', 'gtm_id'] as $k) {
            if (isset($input[$k])) {
                $input[$k] = strtoupper($input[$k]);
            }
        }
        foreach (self::BOOLS as $k) {
            if (isset($input[$k])) {
                $input[$k] = $input[$k] === '1' ? '1' : '0';
            }
        }

        $validation = service('validation', null, false);
        $rules      = [];
        foreach ($fields as $key => [, $label, $rule]) {
            $rules[$key] = ['label' => $label, 'rules' => $rule];
        }
        if (! $validation->setRules($rules)->run($input)) {
            return $this->invalid($validation->getErrors());
        }
        if ($errors = $this->checkIpLists($input)) {
            return $this->invalid($errors);
        }

        $model   = new SettingModel();
        $changed = [];
        foreach ($fields as $key => [$group]) {
            $value  = $input[$key];
            $secret = in_array($key, self::SECRETS, true);
            if ($secret) {
                if ($value === '') {
                    continue; // keep the stored password
                }
                $value = base64_encode(service('encrypter')->encrypt($value));
            }
            $row = $model->where('key', $key)->first();
            if ($row === null) {
                $model->insert(['group' => $group, 'key' => $key, 'value' => $value, 'is_secret' => (int) $secret]);
                $changed[] = $key;
            } elseif ((string) $row['value'] !== $value) {
                $model->update($row['id'], ['value' => $value, 'is_secret' => (int) $secret]);
                $changed[] = $key;
            }
        }
        if (isset($fields['smtp_pass']) && $this->request->getPost('smtp_pass_clear')) {
            $model->where('key', 'smtp_pass')->set('value', '')->update();
            $changed[] = 'smtp_pass';
        }
        service('settings')->flush();
        SecurityLog::flushLists();
        if ($changed) {
            self::log('settings_update', 'Changed: ' . implode(', ', $changed), 'settings');
        }

        return redirect()->to(site_url('admin/settings' . ($tab !== null ? '/' . $tab : '')))->with('success', $changed ? 'Settings saved.' : 'No changes to save.');
    }

    /** Valid IP rules only, one per line; the admin allowlist must contain the current IP (no self-lockout). */
    private function checkIpLists(array &$input): array
    {
        $errors = [];
        foreach (['admin_ip_allowlist', 'security_allowlist'] as $key) {
            if (! isset($input[$key])) {
                continue;
            }
            $list = [];
            foreach (preg_split('/[\s,;]+/', $input[$key]) ?: [] as $rule) {
                if ($rule === '') {
                    continue;
                }
                if (! IpRange::isValidRule($rule)) {
                    $errors[$key] = self::FIELDS[$key][1] . ': "' . $rule . '" is not a valid IP address or IPv4 range (e.g. 203.0.113.0/24).';

                    continue 2;
                }
                $list[] = IpRange::canonicalRule($rule);
            }
            $input[$key] = implode("\n", array_values(array_unique($list)));
            if ($key === 'admin_ip_allowlist' && $list && ! IpRange::matchesAny($this->request->getIPAddress(), $list)) {
                $errors[$key] = 'Your current IP (' . $this->request->getIPAddress() . ') is not in the admin IP list: saving would lock you out. Add it first.';
            }
        }

        return $errors;
    }
}
