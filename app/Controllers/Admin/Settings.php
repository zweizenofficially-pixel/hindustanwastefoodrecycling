<?php

namespace App\Controllers\Admin;

use App\Models\SettingModel;

/** Website settings by group. Secret values (SMTP password) are stored encrypted and never shown. */
class Settings extends AdminController
{
    /** key => [group, label, validation rules, help] */
    public const FIELDS = [
        'company_name'      => ['company', 'Company name', 'required|max_length[190]', ''],
        'tagline'           => ['company', 'Tagline', 'permit_empty|max_length[190]', ''],
        'legal_name'        => ['company', 'Registered legal name', 'permit_empty|max_length[190]', 'Used in structured data once provided.'],
        'phone'             => ['contact', 'Phone (as displayed)', 'permit_empty|max_length[30]|regex_match[/^[+\d\s()-]*$/]', 'Example: +91 81000 71725'],
        'whatsapp_number'   => ['contact', 'WhatsApp number', 'permit_empty|regex_match[/^\d{10,15}$/]', 'Digits only with country code, e.g. 918100071725.'],
        'whatsapp_message'  => ['contact', 'WhatsApp prefilled message', 'permit_empty|max_length[500]', ''],
        'email'             => ['contact', 'Public email', 'permit_empty|valid_email|max_length[190]', ''],
        'lead_notify_email' => ['contact', 'Send new enquiries to', 'permit_empty|valid_emails|max_length[500]', 'One or more addresses, separated by commas.'],
        'address'           => ['contact', 'Full address', 'permit_empty|max_length[500]', 'Shown in the footer and contact page once filled in.'],
        'service_areas'     => ['contact', 'Service areas', 'permit_empty|max_length[190]', 'Only areas you actually serve, e.g. Kolkata.'],
        'facebook_url'      => ['social', 'Facebook URL', 'permit_empty|valid_url_strict[https]|max_length[255]', ''],
        'instagram_url'     => ['social', 'Instagram URL', 'permit_empty|valid_url_strict[https]|max_length[255]', ''],
        'linkedin_url'      => ['social', 'LinkedIn URL', 'permit_empty|valid_url_strict[https]|max_length[255]', ''],
        'youtube_url'       => ['social', 'YouTube URL', 'permit_empty|valid_url_strict[https]|max_length[255]', ''],
        'x_url'             => ['social', 'X (Twitter) URL', 'permit_empty|valid_url_strict[https]|max_length[255]', ''],
        'smtp_host'         => ['smtp', 'SMTP host', 'permit_empty|max_length[190]|regex_match[/^[a-z0-9.-]*$/i]', 'From your email provider, e.g. smtp.hostinger.com'],
        'smtp_port'         => ['smtp', 'SMTP port', 'permit_empty|in_list[25,465,587,2525]', '587 (TLS) or 465 (SSL)'],
        'smtp_crypto'       => ['smtp', 'Encryption', 'permit_empty|in_list[tls,ssl]', 'tls or ssl'],
        'smtp_user'         => ['smtp', 'SMTP username', 'permit_empty|max_length[190]', ''],
        'smtp_pass'         => ['smtp', 'SMTP password', 'permit_empty|max_length[255]', 'Stored encrypted. Leave empty to keep the current password.'],
        'mail_from_email'   => ['smtp', 'Send from email', 'permit_empty|valid_email|max_length[190]', 'Usually the same as the SMTP username.'],
        'mail_from_name'    => ['smtp', 'Send from name', 'permit_empty|max_length[120]', ''],
        'home_stat_1_value' => ['home', 'Figure 1: number', 'permit_empty|regex_match[/^\\d{1,9}(\\.\\d{1,2})?[+%]?$/]', 'Only confirmed facts. A number with an optional + or %, e.g. 500+. Leave empty to hide.'],
        'home_stat_1_label' => ['home', 'Figure 1: label', 'permit_empty|max_length[60]', 'Example: Kitchens served. Figures appear on the home page only when both fields are filled.'],
        'home_stat_2_value' => ['home', 'Figure 2: number', 'permit_empty|regex_match[/^\\d{1,9}(\\.\\d{1,2})?[+%]?$/]', ''],
        'home_stat_2_label' => ['home', 'Figure 2: label', 'permit_empty|max_length[60]', ''],
        'home_stat_3_value' => ['home', 'Figure 3: number', 'permit_empty|regex_match[/^\\d{1,9}(\\.\\d{1,2})?[+%]?$/]', ''],
        'home_stat_3_label' => ['home', 'Figure 3: label', 'permit_empty|max_length[60]', ''],
        'home_stat_4_value' => ['home', 'Figure 4: number', 'permit_empty|regex_match[/^\\d{1,9}(\\.\\d{1,2})?[+%]?$/]', ''],
        'home_stat_4_label' => ['home', 'Figure 4: label', 'permit_empty|max_length[60]', ''],
        'chat_enabled'      => ['chat', 'Show live chat on the website', 'in_list[0,1]', ''],
        'chat_greeting'     => ['chat', 'Chat greeting', 'permit_empty|max_length[300]', 'First message visitors see in the chat window.'],
        'ga4_id'            => ['analytics', 'Google Analytics 4 ID', 'permit_empty|regex_match[/^G-[A-Z0-9]{4,20}$/]', 'Format G-XXXXXXXXXX'],
        'gtm_id'            => ['analytics', 'Google Tag Manager ID', 'permit_empty|regex_match[/^GTM-[A-Z0-9]{4,12}$/]', 'Format GTM-XXXXXXX'],
    ];

    public const GROUPS = ['company' => 'Company', 'contact' => 'Contact and WhatsApp', 'social' => 'Social media', 'smtp' => 'Email (SMTP)', 'analytics' => 'Analytics', 'chat' => 'Live chat', 'home' => 'Home page figures'];

    /** Yes/No settings shown as a select. */
    public const BOOLS = ['chat_enabled'];

    public const SECRETS = ['smtp_pass'];

    public function index()
    {
        $values = array_column((new SettingModel())->findAll(), 'value', 'key');

        return $this->render('settings/index', ['values' => $values], 'Settings');
    }

    public function update()
    {
        $input = [];
        foreach (array_keys(self::FIELDS) as $key) {
            $input[$key] = trim((string) $this->request->getPost($key));
        }
        $input['ga4_id'] = strtoupper($input['ga4_id']);
        $input['gtm_id'] = strtoupper($input['gtm_id']);
        $input['chat_enabled'] = $input['chat_enabled'] === '0' ? '0' : '1';

        $validation = service('validation', null, false);
        $rules      = [];
        foreach (self::FIELDS as $key => [, $label, $rule]) {
            $rules[$key] = ['label' => $label, 'rules' => $rule];
        }
        if (! $validation->setRules($rules)->run($input)) {
            return $this->invalid($validation->getErrors());
        }

        $model = new SettingModel();
        $changed = [];
        foreach (self::FIELDS as $key => [$group]) {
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
        if ($this->request->getPost('smtp_pass_clear')) {
            $model->where('key', 'smtp_pass')->set('value', '')->update();
            $changed[] = 'smtp_pass';
        }
        service('settings')->flush();
        if ($changed) {
            self::log('settings_update', 'Changed: ' . implode(', ', $changed), 'settings');
        }

        return redirect()->to(site_url('admin/settings'))->with('success', $changed ? 'Settings saved.' : 'No changes to save.');
    }
}
