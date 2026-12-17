<?php

namespace App\Controllers;

use App\Libraries\FormGuard;
use App\Services\ChatService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Visitor side of the live chat (JSON only). POSTs pass the global CSRF filter and the form guard;
 * the visitor's conversation token travels in the X-Chat-Token header. Routes are throttled.
 */
class Chat extends BaseController
{
    private ChatService $chat;

    public function __construct()
    {
        $this->chat = new ChatService();
    }

    public function start()
    {
        if (! self::enabled()) {
            return $this->json(['ok' => false, 'error' => 'Live chat is not available right now.'], 404);
        }
        $input = $this->request->getPost();
        if (($guard = FormGuard::check($this->request->getHeaderLine('X-Form-Token'))) !== null) {
            \App\Libraries\SecurityLog::record('honeypot', 'form-token-invalid', 'low', 1, (string) $guard, 'header:X-Form-Token');
            return $this->json(['ok' => false, 'error' => $guard], 400);
        }
        if (trim((string) ($input['website'] ?? '')) !== '') {
            \App\Libraries\SecurityLog::record('honeypot', 'honeypot-filled', 'medium', 3, 'Hidden form field filled in (bot)', 'body:website'); // honeypot
            return $this->json(['ok' => false, 'error' => 'Your message could not be sent. Please call or WhatsApp us instead.'], 400);
        }

        $result = $this->chat->start($input, [
            'source_page' => (string) ($input['source_page'] ?? ''),
            'ip_address'  => $this->request->getIPAddress(),
            'user_agent'  => (string) $this->request->getUserAgent(),
        ]);
        if (! $result['ok']) {
            $errors = $result['errors'];

            return isset($errors['_'])
                ? $this->json(['ok' => false, 'error' => $errors['_']], 500)
                : $this->json(['ok' => false, 'error' => 'Please check the highlighted fields.', 'fieldErrors' => $errors], 422);
        }

        return $this->json([
            'ok'       => true,
            'token'    => $result['token'],
            'messages' => array_map(static fn ($m) => ChatService::present($m), $this->chat->messagesAfter((int) $result['conversation']['id'])),
        ]);
    }

    public function send()
    {
        $conv = $this->conversation();
        if ($conv === null) {
            return $this->json(['ok' => false, 'error' => 'This chat has ended. Please start a new one.', 'reset' => true], 404);
        }
        $msg = $this->chat->addMessage((int) $conv['id'], 'visitor', (string) $this->request->getPost('body'));
        if ($msg === null) {
            return $this->json(['ok' => false, 'error' => 'Write a message (up to ' . ChatService::MAX_BODY . ' characters).'], 422);
        }

        return $this->json(['ok' => true, 'message' => ChatService::present($msg)]);
    }

    /** GET chat/messages?after=ID[&read=1]: new messages since ID; read=1 when the visitor has the chat open. */
    public function messages()
    {
        $conv = $this->conversation();
        if ($conv === null) {
            return $this->json(['ok' => false, 'reset' => true], 404);
        }
        $rows = $this->chat->messagesAfter((int) $conv['id'], max(0, (int) $this->request->getGet('after')));
        if ($this->request->getGet('read')) {
            $this->chat->markRead((int) $conv['id'], 'visitor');
            $conv['unread_visitor'] = 0;
        }

        return $this->json([
            'ok'       => true,
            'unread'   => (int) $conv['unread_visitor'],
            'status'   => $conv['status'],
            'messages' => array_map(static fn ($m) => ChatService::present($m), $rows),
        ]);
    }

    public static function enabled(): bool
    {
        return (string) setting('chat_enabled', '1') === '1';
    }

    private function conversation(): ?array
    {
        return self::enabled() ? $this->chat->findByToken($this->request->getHeaderLine('X-Chat-Token')) : null;
    }

    private function json(array $body, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setHeader('Cache-Control', 'no-store, private')->setJSON($body + ['csrf' => csrf_hash()]);
    }
}
