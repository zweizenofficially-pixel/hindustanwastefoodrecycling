<?php

namespace App\Services;

use App\Libraries\LeadTypes;
use App\Libraries\Mailer;
use App\Models\EnquiryModel;
use Config\Hwfr;

/**
 * Creates enquiries (collection, industrial, contact): validation, mobile normalisation,
 * duplicate guard and reference numbers. A lead counts as saved only when the
 * database transaction commits.
 */
class LeadService
{
    private const MESSAGES = [
        'mobile'   => ['regex_match' => 'Please enter a valid 10-digit Indian mobile number.'],
        'whatsapp' => ['regex_match' => 'Please enter a valid 10-digit WhatsApp number.'],
        'email'    => ['valid_email' => 'Please enter a valid email address.'],
    ];

    /** Form fields per enquiry type: field => validation rules. */
    private function rules(string $type): array
    {
        $c      = config(Hwfr::class);
        $in     = static fn (array $list) => 'in_list[' . implode(',', $list) . ']';
        $mobile = 'required|regex_match[/^[6-9]\d{9}$/]';
        $name   = 'required|min_length[2]|max_length[120]';

        return match ($type) {
            'collection' => [
                'name'                 => $name,
                'mobile'               => $mobile,
                'whatsapp'             => 'permit_empty|regex_match[/^[6-9]\d{9}$/]',
                'email'                => 'permit_empty|valid_email|max_length[190]',
                'organization'         => 'permit_empty|max_length[190]',
                'establishment_type'   => 'required|' . $in($c->establishmentTypes),
                'address'              => 'required|min_length[10]|max_length[1000]',
                'daily_quantity'       => 'required|' . $in($c->dailyQuantities),
                'waste_type'           => 'required|' . $in($c->wasteTypes),
                'collection_frequency' => 'permit_empty|' . $in($c->collectionFrequencies),
                'message'              => 'permit_empty|max_length[3000]',
            ],
            'industrial' => [
                'company_name'   => 'required|min_length[2]|max_length[190]',
                'contact_person' => $name,
                'mobile'         => $mobile,
                'email'          => 'required|valid_email|max_length[190]',
                'industry'       => 'required|' . $in($c->industries),
                'location'       => 'required|min_length[2]|max_length[190]',
                'daily_quantity' => 'required|' . $in($c->dailyQuantities),
                'waste_type'     => 'required|' . $in($c->wasteTypes),
                'requirements'   => 'permit_empty|max_length[3000]',
            ],
            'contact' => [
                'name'    => $name,
                'mobile'  => $mobile,
                'email'   => 'permit_empty|valid_email|max_length[190]',
                'subject' => 'permit_empty|max_length[190]',
                'message' => 'required|min_length[10]|max_length[3000]',
            ],
        };
    }

    /**
     * @param array $input raw form values
     * @param array $meta  source_page, utm_source, utm_medium, utm_campaign, ip_address, user_agent
     *
     * @return array{ok: bool, reference?: string, duplicate?: bool, errors?: array<string,string>, id?: int}
     */
    public function create(string $type, array $input, array $meta = []): array
    {
        $modelClass = config(Hwfr::class)->enquiryModels[$type] ?? null;
        if ($modelClass === null) {
            return ['ok' => false, 'errors' => ['type' => 'Unknown enquiry type.']];
        }

        $rules = $this->rules($type);
        $data  = [];
        foreach (array_keys($rules) as $field) {
            $value        = $input[$field] ?? '';
            $data[$field] = is_scalar($value) ? trim(preg_replace('/[ \t]+/u', ' ', (string) $value)) : '';
        }
        if (($data['collection_frequency'] ?? null) === '') {
            $data['collection_frequency'] = 'Not sure'; // optional on the form, NOT NULL in the table
        }
        foreach (['mobile', 'whatsapp'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = self::normaliseMobile($data[$field]);
            }
        }
        if (isset($data['email'])) {
            $data['email'] = strtolower($data['email']);
        }

        $validation = service('validation', null, false);
        $validation->setRules($rules, self::MESSAGES);
        if (! $validation->run($data)) {
            return ['ok' => false, 'errors' => $validation->getErrors()];
        }

        /** @var EnquiryModel $model */
        $model = model($modelClass, false);
        $hash  = hash('sha256', $type . '|' . json_encode($data));

        $existing = $model->select('id, reference_no')->where('submission_hash', $hash)
            ->where('created_at >=', date('Y-m-d H:i:s', time() - config(Hwfr::class)->duplicateWindow))
            ->first();
        if ($existing) {
            return ['ok' => true, 'duplicate' => true, 'reference' => $existing['reference_no'], 'id' => (int) $existing['id']];
        }

        $row = array_filter($data, static fn ($v) => $v !== '') + [
            'reference_no'    => 'TMP-' . bin2hex(random_bytes(8)),
            'status'          => 'new',
            'submission_hash' => $hash,
            'email_status'    => 'pending',
        ];
        foreach (['source_page' => 255, 'utm_source' => 100, 'utm_medium' => 100, 'utm_campaign' => 100, 'ip_address' => 45, 'user_agent' => 255] as $key => $max) {
            $value = trim((string) ($meta[$key] ?? ''));
            if ($value !== '') {
                $row[$key] = mb_substr($value, 0, $max);
            }
        }

        $db = $model->db;
        $db->transStart();
        $id        = (int) $model->insert($row, true);
        $reference = sprintf('%s-%s-%s-%05d', config(Hwfr::class)->referencePrefix, $model->referenceCode(), date('ym'), $id);
        if ($id > 0) {
            $model->update($id, ['reference_no' => $reference]);
        }
        $db->transComplete();

        if ($id === 0 || ! $db->transStatus()) {
            log_message('error', 'LeadService: could not save {type} enquiry: {error}', ['type' => $type, 'error' => json_encode($db->error())]);

            return ['ok' => false, 'errors' => ['_' => 'We could not save your request. Please try again, or contact us by phone or WhatsApp.']];
        }

        return ['ok' => true, 'duplicate' => false, 'reference' => $reference, 'id' => $id];
    }

    /**
     * Emails the team about a saved enquiry and records the outcome on the lead
     * (email_status sent|failed, email_error). Never throws: a failed email never loses the lead.
     */
    public function notify(string $type, int $id, ?Mailer $mailer = null): bool
    {
        $model = LeadTypes::model($type);
        $lead  = $model->find($id);
        if ($lead === null) {
            return false;
        }

        $rows = [];
        foreach (LeadTypes::FIELDS[$type] as $field => $label) {
            if (($lead[$field] ?? null) !== null && $lead[$field] !== '') {
                $rows[$label] = (string) $lead[$field];
            }
        }
        $rows['Page']     = (string) ($lead['source_page'] ?? '');
        $rows['Received'] = date('d M Y, H:i', strtotime((string) $lead['created_at']));
        $rows             = array_filter($rows, static fn ($v) => $v !== '');

        $mailer ??= new Mailer();
        $label    = LeadTypes::LABELS[$type];
        $name     = (string) ($lead[LeadTypes::NAME[$type]] ?? '');
        $sent     = $mailer->send(
            (string) (setting('lead_notify_email') ?: setting('email')),
            'New ' . strtolower($label) . ' enquiry ' . $lead['reference_no'] . ($name !== '' ? ' from ' . $name : ''),
            view('emails/lead', ['label' => $label, 'reference' => $lead['reference_no'], 'rows' => $rows, 'url' => site_url('admin/leads/' . $type . '/' . $id)]),
            $lead['email'] ?? null,
        );

        $model->update($id, ['email_status' => $sent ? 'sent' : 'failed', 'email_error' => $sent ? null : $mailer->lastError()]);
        if (! $sent) {
            log_message('error', 'Lead email not sent for {ref}: {error}', ['ref' => $lead['reference_no'], 'error' => $mailer->lastError()]);
        }

        return $sent;
    }

    /** '+91 98300-12345', '098300 12345' and '9830012345' all become '9830012345'. Anything else is returned as typed. */
    public static function normaliseMobile(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value);
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return strlen($digits) === 10 ? $digits : $value;
    }
}
