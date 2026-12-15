<?php

namespace App\Controllers\Admin;

use App\Libraries\LeadTypes;
use App\Models\EnquiryFollowupModel;

/** Lead KPIs across the three enquiry tables, recent enquiries and follow-up reminders. */
class Dashboard extends AdminController
{
    public function index()
    {
        $counts = ['total' => 0, 'new' => 0, 'contacted' => 0, 'qualified' => 0, 'converted' => 0, 'last30' => 0];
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

        return $this->render('dashboard', [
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
