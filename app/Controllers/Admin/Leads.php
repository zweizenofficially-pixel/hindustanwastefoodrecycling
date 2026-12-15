<?php

namespace App\Controllers\Admin;

use App\Libraries\LeadTypes;
use App\Models\ActivityLogModel;
use App\Models\EnquiryFollowupModel;
use App\Models\EnquiryModel;
use App\Models\EnquiryNoteModel;

/** Lead CRM: list with filters, detail, status, assignment, notes, follow-ups, CSV export, soft delete. */
class Leads extends AdminController
{
    private const PER_PAGE = 25;

    public function index()
    {
        [$type, $filters, $model] = $this->filtered();

        return $this->render('leads/index', [
            'type'    => $type,
            'filters' => $filters,
            'rows'    => $model->orderBy($model->table . '.created_at', 'DESC')->paginate(self::PER_PAGE),
            'pager'   => $model->pager,
            'team'    => $this->teamMembers(),
            'canExport' => $this->can('leads.export'),
        ], 'Enquiries');
    }

    public function export()
    {
        [$type, , $model] = $this->filtered();
        $fields = LeadTypes::FIELDS[$type];
        $team   = $this->teamMembers();

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Bengali/Hindi names correctly
        fputcsv($out, array_merge(['Reference', 'Received'], array_values($fields), ['Status', 'Assigned to', 'Source page', 'UTM source', 'UTM medium', 'UTM campaign']));
        foreach ($model->orderBy($model->table . '.created_at', 'DESC')->findAll() as $r) {
            $line = [$r['reference_no'], $r['created_at']];
            foreach (array_keys($fields) as $f) {
                $line[] = $r[$f];
            }
            array_push($line, $r['status'], $team[$r['assigned_to']] ?? '', $r['source_page'], $r['utm_source'], $r['utm_medium'], $r['utm_campaign']);
            fputcsv($out, array_map([self::class, 'csvSafe'], $line));
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);
        self::log('leads_export', 'Exported ' . LeadTypes::LABELS[$type] . ' enquiries', 'enquiry');

        return $this->response->setContentType('text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $type . '-enquiries-' . date('Y-m-d') . '.csv"')
            ->setHeader('Cache-Control', 'no-store, private')
            ->setBody($csv);
    }

    public function show(string $type, int $id)
    {
        $lead = $this->lead($type, $id);

        return $this->render('leads/show', [
            'type'      => $type,
            'lead'      => $lead,
            'team'      => $this->teamMembers(),
            'notes'     => (new EnquiryNoteModel())->select('enquiry_notes.*, admins.name AS admin_name')->join('admins', 'admins.id = enquiry_notes.admin_id', 'left')
                ->where(['enquiry_type' => $type, 'enquiry_id' => $id])->orderBy('enquiry_notes.created_at', 'DESC')->findAll(),
            'followups' => (new EnquiryFollowupModel())->select('enquiry_followups.*, admins.name AS admin_name')->join('admins', 'admins.id = enquiry_followups.admin_id', 'left')
                ->where(['enquiry_type' => $type, 'enquiry_id' => $id])->orderBy('enquiry_followups.due_at')->findAll(),
            'history'   => (new ActivityLogModel())->select('activity_logs.*, admins.name AS admin_name')->join('admins', 'admins.id = activity_logs.admin_id', 'left')
                ->where(['subject_type' => 'enquiry_' . $type, 'subject_id' => $id])->orderBy('activity_logs.id', 'DESC')->findAll(30),
            'canUpdate' => $this->can('leads.update'),
            'canDelete' => $this->can('leads.delete'),
        ], $lead['reference_no']);
    }

    public function update(string $type, int $id)
    {
        $lead     = $this->lead($type, $id);
        $status   = (string) $this->request->getPost('status');
        $assigned = (string) $this->request->getPost('assigned_to');
        $team     = $this->teamMembers();

        if (! in_array($status, EnquiryModel::STATUSES, true) || ($assigned !== '' && ! isset($team[(int) $assigned]))) {
            return redirect()->back()->with('error', 'Choose a valid status and team member.');
        }
        $assignedId = $assigned === '' ? null : (int) $assigned;
        LeadTypes::model($type)->update($id, ['status' => $status, 'assigned_to' => $assignedId]);

        if ($status !== $lead['status']) {
            self::log('lead_status', 'Status ' . $lead['status'] . ' → ' . $status, 'enquiry_' . $type, $id);
        }
        if ($assignedId !== ($lead['assigned_to'] === null ? null : (int) $lead['assigned_to'])) {
            self::log('lead_assign', 'Assigned to ' . ($assignedId ? $team[$assignedId] : 'nobody'), 'enquiry_' . $type, $id);
        }

        return redirect()->to(site_url("admin/leads/{$type}/{$id}"))->with('success', 'Enquiry updated.');
    }

    public function note(string $type, int $id)
    {
        $this->lead($type, $id);
        $model = new EnquiryNoteModel();
        if (! $model->insert(['enquiry_type' => $type, 'enquiry_id' => $id, 'admin_id' => $this->adminId(), 'note' => trim((string) $this->request->getPost('note'))])) {
            return redirect()->back()->with('error', 'Write a note first (up to 5000 characters).');
        }
        self::log('lead_note', 'Added a note', 'enquiry_' . $type, $id);

        return redirect()->to(site_url("admin/leads/{$type}/{$id}"))->with('success', 'Note added.');
    }

    public function followup(string $type, int $id)
    {
        $this->lead($type, $id);
        $due = str_replace('T', ' ', (string) $this->request->getPost('due_at'));
        $ts  = strtotime($due);
        if ($ts === false) {
            return redirect()->back()->withInput()->with('error', 'Choose a date and time for the follow-up.');
        }
        (new EnquiryFollowupModel())->insert([
            'enquiry_type' => $type, 'enquiry_id' => $id, 'admin_id' => $this->adminId(),
            'due_at' => date('Y-m-d H:i:s', $ts), 'note' => mb_substr(trim((string) $this->request->getPost('note')), 0, 500) ?: null, 'status' => 'pending',
        ]);
        self::log('lead_followup', 'Follow-up set for ' . date('d M Y H:i', $ts), 'enquiry_' . $type, $id);

        return redirect()->to(site_url("admin/leads/{$type}/{$id}"))->with('success', 'Follow-up scheduled.');
    }

    public function followupStatus(int $followupId)
    {
        $model    = new EnquiryFollowupModel();
        $followup = $model->find($followupId);
        $status   = (string) $this->request->getPost('status');
        if (! $followup || ! in_array($status, ['done', 'cancelled'], true)) {
            throw $this->notFound();
        }
        $model->update($followupId, ['status' => $status, 'completed_at' => date('Y-m-d H:i:s')]);
        self::log('lead_followup_' . $status, 'Follow-up marked ' . $status, 'enquiry_' . $followup['enquiry_type'], (int) $followup['enquiry_id']);

        return redirect()->back()->with('success', 'Follow-up marked ' . $status . '.');
    }

    public function delete(string $type, int $id)
    {
        $lead = $this->lead($type, $id);
        LeadTypes::model($type)->delete($id);
        self::log('lead_delete', 'Deleted ' . $lead['reference_no'], 'enquiry_' . $type, $id);

        return redirect()->to(site_url('admin/leads?type=' . $type))->with('success', 'Enquiry ' . $lead['reference_no'] . ' deleted.');
    }

    private function lead(string $type, int $id): array
    {
        $lead = LeadTypes::valid($type) ? LeadTypes::model($type)->find($id) : null;
        if (! $lead) {
            throw $this->notFound();
        }

        return $lead;
    }

    /** @return array{0: string, 1: array, 2: EnquiryModel} type, filters and a model with the filters applied */
    private function filtered(): array
    {
        $type = (string) $this->request->getGet('type');
        $type = LeadTypes::valid($type) ? $type : 'collection';
        $f    = [
            'status'   => (string) $this->request->getGet('status'),
            'assigned' => (string) $this->request->getGet('assigned'),
            'q'        => trim((string) $this->request->getGet('q')),
            'from'     => (string) $this->request->getGet('from'),
            'to'       => (string) $this->request->getGet('to'),
        ];
        $model = LeadTypes::model($type);
        $t     = $model->table;

        if (in_array($f['status'], EnquiryModel::STATUSES, true)) {
            $model->where("{$t}.status", $f['status']);
        } else {
            $f['status'] = '';
        }
        if ($f['assigned'] === 'me') {
            $model->where("{$t}.assigned_to", $this->adminId());
        } elseif ($f['assigned'] === 'none') {
            $model->where("{$t}.assigned_to", null);
        } elseif (ctype_digit($f['assigned'])) {
            $model->where("{$t}.assigned_to", (int) $f['assigned']);
        } else {
            $f['assigned'] = '';
        }
        if ($f['q'] !== '') {
            $q = mb_substr($f['q'], 0, 100);
            $model->groupStart()->like("{$t}.reference_no", $q)->orLike("{$t}." . LeadTypes::NAME[$type], $q)
                ->orLike("{$t}.mobile", $q)->orLike("{$t}.email", $q)->orLike("{$t}." . LeadTypes::ORG[$type], $q)->groupEnd();
        }
        foreach (['from' => ['>=', '00:00:00'], 'to' => ['<=', '23:59:59']] as $key => [$op, $time]) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$key])) {
                $model->where("{$t}.created_at {$op}", $f[$key] . ' ' . $time);
            } else {
                $f[$key] = '';
            }
        }

        return [$type, $f, $model];
    }

    /** Stops spreadsheet formula injection: cells starting with = + - @ are prefixed with a quote. */
    public static function csvSafe($value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
