<?php

namespace App\Controllers\Admin;

use App\Libraries\LeadTypes;
use App\Libraries\Mailer;
use App\Models\EnquiryFollowupModel;

/** Greeting, setup warnings, lead KPIs across the three enquiry tables, quick actions, recent enquiries and follow-up reminders. */
class Dashboard extends AdminController
{
    public function index()
    {
        $counts = ['total' => 0, 'new' => 0, 'contacted' => 0, 'qualified' => 0, 'converted' => 0, 'last30' => 0, 'today' => 0, 'week' => 0];
        $byType = [];
        $recent = [];
        $since  = date('Y-m-d H:i:s', strtotime('-30 days'));

        foreach (array_keys(LeadTypes::LABELS) as $type) {
            $model = LeadTypes::model($type);
            $rows  = $model->select('status, COUNT(*) AS n')->groupBy('status')->findAll();
            foreach ($rows as $r) {
                $counts['total'] += (int) $r['n'];
                if (isset($counts[$r['status']])) {
                    $counts[$r['status']] += (int) $r['n'];
                }
            }
            $byType[$type]     = array_sum(array_column($rows, 'n'));
            $counts['last30'] += LeadTypes::model($type)->where('created_at >=', $since)->countAllResults();
            $counts['today']  += LeadTypes::model($type)->where('created_at >=', date('Y-m-d 00:00:00'))->countAllResults();
            $counts['week']   += LeadTypes::model($type)->where('created_at >=', date('Y-m-d H:i:s', strtotime('-7 days')))->countAllResults();

            foreach (LeadTypes::model($type)->select('id, reference_no, status, created_at, ' . LeadTypes::NAME[$type] . ' AS display_name, mobile')
                ->orderBy('created_at', 'DESC')->findAll(8) as $row) {
                $recent[] = $row + ['type' => $type];
            }
        }
        usort($recent, static fn ($a, $b) => strcmp($b['created_at'], $a['created_at']));

        $followups = (new EnquiryFollowupModel())
            ->select('enquiry_followups.*, admins.name AS admin_name')
            ->join('admins', 'admins.id = enquiry_followups.admin_id', 'left')
            ->where('enquiry_followups.status', 'pending')
            ->where('enquiry_followups.due_at <=', date('Y-m-d 23:59:59', strtotime('+7 days')))
            ->orderBy('enquiry_followups.due_at')->findAll(15);

        // Setup gaps the owner should fix; each links to the screen that fixes it.
        $warnings = [];
        if ($this->can('settings.manage')) {
            if (! Mailer::isConfigured()) {
                $warnings[] = ['Email (SMTP) is not configured, so enquiry notification emails are not being sent.', 'Configure email', 'admin/settings#smtp'];
            }
            if (! setting('whatsapp_number') || ! setting('phone')) {
                $warnings[] = ['Phone or WhatsApp number is missing, so call and WhatsApp buttons are hidden on the website.', 'Add contact details', 'admin/settings#contact'];
            }
            if (! setting('ga4_id') && ! setting('gtm_id')) {
                $warnings[] = ['Google Analytics / Tag Manager is not set, so visits and leads are not being measured.', 'Add tracking IDs', 'admin/settings#analytics'];
            }
            if (! setting('address')) {
                $warnings[] = ['The business address is empty, so it is left out of the footer, contact page and search listings.', 'Add address', 'admin/settings#contact'];
            }
        }

        $actions = array_values(array_filter([
            ['admin/leads?status=new', 'New enquiries', 'leads.view', 'mail'],
            ['admin/chats', 'Live chat', 'chat.manage', 'chat'],
            ['admin/pages', 'Edit pages', 'cms.edit', 'layout'],
            ['admin/posts/new', 'Write a blog post', 'blog.edit', 'book'],
            ['admin/media', 'Upload images', 'media.manage', 'image'],
            ['admin/theme', 'Fonts & colours', 'settings.manage', 'palette'],
            ['admin/settings', 'Settings', 'settings.manage', 'gear'],
        ], fn ($a) => $this->can($a[2])));

        $db = db_connect();

        return $this->render('dashboard', [
            'warnings'  => $warnings,
            'actions'   => $actions,
            'totals'    => [
                'Pages'      => $db->table('website_pages')->where('deleted_at', null)->countAllResults(),
                'Blog posts' => $db->table('blog_posts')->where('deleted_at', null)->countAllResults(),
                'Images'     => $db->table('media_library')->where('deleted_at', null)->countAllResults(),
            ],
            'counts'    => $counts,
            'byType'    => $byType,
            'clicks'    => array_column(db_connect()->table('click_events')->select('type, COUNT(*) AS n')
                ->where('created_at >=', date('Y-m-d H:i:s', strtotime('-30 days')))->groupBy('type')->get()->getResultArray(), 'n', 'type'),
            'recent'    => array_slice($recent, 0, 10),
            'followups' => $followups,
            'canLeads'  => $this->can('leads.view'),
        ], 'Dashboard');
    }
}
