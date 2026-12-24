<?php

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

/**
 * Initial website settings. Only details the business supplied are filled in;
 * everything else starts empty and is set from Admin > Settings. Existing values are never overwritten.
 */
class SettingsSeeder extends Seeder
{
    public const WHATSAPP_MESSAGE = "Hello Hindustan Waste Food Recycling, I would like to request food waste collection.\n\nName:\nCompany:\nEstablishment type:\nLocation:\nApproximate daily quantity:\nType of food waste:\n\nPlease share the collection process and details.";

    public function run()
    {
        // [group, key, value, is_secret]
        $settings = [
            ['company', 'company_name', 'Hindustan Waste Food Recycling', 0],
            ['company', 'tagline', "We don't just collect food waste. We transform it into a better tomorrow.", 0],
            ['company', 'legal_name', '', 0],               // PENDING: registered entity name
            ['contact', 'phone', '+91 81000 71725', 0],
            ['contact', 'whatsapp_number', '918100071725', 0], // international format, digits only, for wa.me
            ['contact', 'whatsapp_message', self::WHATSAPP_MESSAGE, 0],
            ['contact', 'email', 'zns@gmail.com', 0],
            ['contact', 'lead_notify_email', 'zns@gmail.com', 0],
            ['contact', 'address', '', 0],                  // PENDING: full address
            ['contact', 'service_areas', 'West Bengal and across India', 0],
            ['social', 'facebook_url', '', 0],
            ['social', 'instagram_url', '', 0],
            ['social', 'linkedin_url', '', 0],
            ['social', 'youtube_url', '', 0],
            ['social', 'x_url', '', 0],
            ['smtp', 'smtp_host', '', 0],
            ['smtp', 'smtp_port', '587', 0],
            ['smtp', 'smtp_user', '', 0],
            ['smtp', 'smtp_pass', '', 1],
            ['smtp', 'smtp_crypto', 'tls', 0],
            ['smtp', 'mail_from_email', '', 0],
            ['smtp', 'mail_from_name', 'Hindustan Waste Food Recycling', 0],
            ['analytics', 'ga4_id', '', 0],
            ['analytics', 'gtm_id', '', 0],
            ['chat', 'chat_enabled', '1', 0],
            ['chat', 'chat_greeting', 'Hello! Tell us about your food waste and our team will reply here.', 0],
            ['home', 'home_stat_1_value', '', 0],               // PENDING: confirmed figures only
            ['home', 'home_stat_1_label', '', 0],
            ['home', 'home_stat_2_value', '', 0],               // PENDING: confirmed figures only
            ['home', 'home_stat_2_label', '', 0],
            ['home', 'home_stat_3_value', '', 0],               // PENDING: confirmed figures only
            ['home', 'home_stat_3_label', '', 0],
            ['home', 'home_stat_4_value', '', 0],               // PENDING: confirmed figures only
            ['home', 'home_stat_4_label', '', 0],
            ['security', 'waf_enabled', '1', 0],
            ['security', 'waf_mode', 'block', 0],              // block | monitor
            ['security', 'autoban_enabled', '1', 0],
            ['security', 'autoban_high_threshold', '3', 0],
            ['security', 'autoban_total_threshold', '15', 0],
            ['security', 'autoban_window_minutes', '10', 0],
            ['security', 'ban_hours', '24', 0],
            ['security', 'repeat_ban_hours', '168', 0],
            ['security', 'admin_ip_allowlist', '', 0],
            ['security', 'security_allowlist', '', 0],
            ['security', 'notify_security_email', '1', 0],
            ['security', 'security_alert_emails', '', 0],
            ['security', 'log_retention_days', '90', 0],
            ['security', 'security_block_localhost', '0', 0],
            ['site', 'maintenance_mode', '0', 0],
            ['site', 'default_og_image', 'assets/images/brand/logo-full.png', 0],
        ];

        $now = date('Y-m-d H:i:s');
        $t   = $this->db->table('website_settings');
        $added = 0;
        foreach ($settings as [$group, $key, $value, $secret]) {
            if ($t->where('key', $key)->countAllResults() === 0) {
                $t->insert(['group' => $group, 'key' => $key, 'value' => $value, 'is_secret' => $secret, 'created_at' => $now, 'updated_at' => $now]);
                $added++;
            }
        }
        CLI::write("Settings: {$added} added");
    }
}
