<?php

namespace App\Controllers;

use App\Libraries\FormGuard;
use App\Services\LeadService;

/**
 * POST enquiry/(collection|industrial|contact). Global CSRF filter + route throttle apply.
 * AJAX/JSON callers get JSON (200 ok, 400 stale page, 422 invalid, 500 not saved);
 * plain form posts are redirected back with a flash message (no-JS fallback).
 */
class Enquiries extends BaseController
{
    private string $formType = '';

    public function submit(string $type)
    {
        $this->formType = $type;
        $isJson = str_contains(strtolower($this->request->getHeaderLine('Content-Type')), 'json');
        $input  = $isJson ? json_decode((string) $this->request->getBody(), true) : $this->request->getPost();
        $input  = is_array($input) ? $input : [];

        $guard = FormGuard::check($this->request->getHeaderLine('X-Form-Token') ?: (string) ($input['form_token'] ?? ''));
        if ($guard !== null) {
            \App\Libraries\SecurityLog::record('honeypot', 'form-token-invalid', 'low', 1, (string) $guard, 'header:X-Form-Token');

            return $this->reply(['ok' => false, 'error' => $guard, 'refresh' => true], 400);
        }

        // Honeypot: the hidden "website" field is empty for people and filled by most bots. Nothing is saved.
        if (trim((string) ($input['website'] ?? '')) !== '') {
            \App\Libraries\SecurityLog::record('honeypot', 'honeypot-filled', 'medium', 3, 'Hidden form field filled in (bot)', 'body:website');
            log_message('info', 'Enquiry honeypot filled ({type}) from {ip}', ['type' => $type, 'ip' => $this->request->getIPAddress()]);

            return $this->reply(['ok' => false, 'error' => 'Your request could not be sent. Please call or WhatsApp us instead.'], 400);
        }

        $service = new LeadService();
        $result  = $service->create($type, $input, [
            'source_page'  => $input['source_page'] ?? (string) $this->request->getHeaderLine('Referer'),
            'utm_source'   => $input['utm_source'] ?? '',
            'utm_medium'   => $input['utm_medium'] ?? '',
            'utm_campaign' => $input['utm_campaign'] ?? '',
            'ip_address'   => $this->request->getIPAddress(),
            'user_agent'   => (string) $this->request->getUserAgent(),
        ]);

        if ($result['ok']) {
            if (! $result['duplicate']) {
                $service->notify($type, $result['id']); // the lead is already committed; email failures are recorded, not shown
            }

            return $this->reply([
                'ok'        => true,
                'reference' => $result['reference'],
                'duplicate' => $result['duplicate'],
                'message'   => $result['duplicate']
                    ? 'We already have this request (reference ' . $result['reference'] . '). Our team will contact you soon.'
                    : 'Thank you. Your request has been received. Your reference number is ' . $result['reference'] . '.',
            ]);
        }

        $errors = $result['errors'];
        if (isset($errors['_'])) {
            return $this->reply(['ok' => false, 'error' => $errors['_']], 500);
        }

        return $this->reply(['ok' => false, 'error' => 'Please check the highlighted fields.', 'fieldErrors' => $errors], 422);
    }

    private function reply(array $body, int $status = 200)
    {
        if ($this->request->isAJAX() || str_contains(strtolower($this->request->getHeaderLine('Accept')), 'json')) {
            return $this->response->setStatusCode($status)->setJSON($body + ['csrf' => csrf_hash()]);
        }

        // form_type tells the page which of its forms the flash message belongs to.
        $redirect = redirect()->back()->with($body['ok'] ? 'success' : 'error', $body['message'] ?? $body['error'])
            ->with('form_type', $this->formType);

        return $body['ok'] ? $redirect : $redirect->withInput()->with('fieldErrors', $body['fieldErrors'] ?? []);
    }
}
