<?php

namespace App\Services;

use App\Libraries\Mailer;
use App\Models\ChatConversationModel;
use App\Models\ChatMessageModel;

/**
 * Website live chat. A visitor starts a conversation with name + mobile and gets a random token
 * (only its sha256 is stored); every later request proves ownership with that token.
 * Delivery is by AJAX polling, which works on shared hosting without websockets.
 */
class ChatService
{
    public const MAX_BODY = 1000;

    private ChatConversationModel $conversations;
    private ChatMessageModel $messages;

    public function __construct()
    {
        $this->conversations = new ChatConversationModel();
        $this->messages      = new ChatMessageModel();
    }

    /** @return array{ok: bool, token?: string, conversation?: array, errors?: array<string,string>} */
    public function start(array $input, array $meta = []): array
    {
        $data = [
            'name'    => trim(preg_replace('/\s+/u', ' ', (string) ($input['name'] ?? ''))),
            'mobile'  => LeadService::normaliseMobile(trim((string) ($input['mobile'] ?? ''))),
            'message' => trim((string) ($input['message'] ?? '')),
        ];
        $validation = service('validation', null, false);
        $validation->setRules([
            'name'    => ['label' => 'Name', 'rules' => 'required|min_length[2]|max_length[120]'],
            'mobile'  => ['label' => 'Mobile', 'rules' => 'required|regex_match[/^[6-9]\d{9}$/]', 'errors' => ['regex_match' => 'Please enter a valid 10-digit Indian mobile number.']],
            'message' => ['label' => 'Message', 'rules' => 'required|max_length[' . self::MAX_BODY . ']'],
        ]);
        if (! $validation->run($data)) {
            return ['ok' => false, 'errors' => $validation->getErrors()];
        }

        $token = bin2hex(random_bytes(24));
        $row   = ['token_hash' => hash('sha256', $token), 'visitor_name' => $data['name'], 'visitor_mobile' => $data['mobile'], 'status' => 'open'];
        foreach (['source_page' => 190, 'ip_address' => 45, 'user_agent' => 255] as $key => $max) {
            $value = trim((string) ($meta[$key] ?? ''));
            if ($value !== '') {
                $row[$key] = mb_substr($value, 0, $max);
            }
        }

        $db = $this->conversations->db;
        $db->transStart();
        $id = (int) $this->conversations->insert($row, true);
        if ($id > 0) {
            $this->addMessage($id, 'visitor', $data['message']);
        }
        $db->transComplete();
        if ($id === 0 || ! $db->transStatus()) {
            log_message('error', 'ChatService: could not start a conversation: {error}', ['error' => json_encode($db->error())]);

            return ['ok' => false, 'errors' => ['_' => 'The chat could not be started. Please try again, or call or WhatsApp us.']];
        }
        $this->notifyTeam($id, $data);

        return ['ok' => true, 'token' => $token, 'conversation' => $this->conversations->find($id)];
    }

    public function findByToken(string $token): ?array
    {
        return preg_match('/^[a-f0-9]{48}$/', $token) ? $this->conversations->where('token_hash', hash('sha256', $token))->first() : null;
    }

    public function find(int $id): ?array
    {
        return $this->conversations->find($id);
    }

    /** Saves a message and bumps the other side's unread count. A visitor message reopens a closed chat. */
    public function addMessage(int $conversationId, string $sender, string $body, ?int $adminId = null): ?array
    {
        $body = trim(str_replace("\r\n", "\n", $body));
        if ($body === '' || mb_strlen($body) > self::MAX_BODY || ! in_array($sender, ['visitor', 'admin'], true)) {
            return null;
        }
        $id = (int) $this->messages->insert(['conversation_id' => $conversationId, 'sender' => $sender, 'admin_id' => $adminId, 'body' => $body], true);
        if ($id === 0) {
            return null;
        }
        $now     = date('Y-m-d H:i:s');
        $builder = $this->conversations->builder()->where('id', $conversationId)->set('last_message_at', $now)->set('updated_at', $now);
        if ($sender === 'visitor') {
            $builder->set('unread_admin', 'unread_admin + 1', false)->set('status', 'open');
        } else {
            $builder->set('unread_visitor', 'unread_visitor + 1', false);
        }
        $builder->update();

        return $this->messages->find($id);
    }

    /** Messages after $afterId, oldest first, with team member names for admin messages. */
    public function messagesAfter(int $conversationId, int $afterId = 0, int $limit = 200): array
    {
        return $this->messages->select('chat_messages.*, admins.name AS admin_name')
            ->join('admins', 'admins.id = chat_messages.admin_id', 'left')
            ->where('conversation_id', $conversationId)->where('chat_messages.id >', $afterId)
            ->orderBy('chat_messages.id')->findAll($limit);
    }

    public function markRead(int $conversationId, string $reader): void
    {
        $this->conversations->builder()->where('id', $conversationId)->set($reader === 'admin' ? 'unread_admin' : 'unread_visitor', 0)->update();
    }

    public function update(int $conversationId, array $data): bool
    {
        return $this->conversations->update($conversationId, $data);
    }

    public function unreadForAdmins(): int
    {
        return (int) ($this->conversations->selectSum('unread_admin', 'n')->first()['n'] ?? 0);
    }

    /** JSON shape for the widget and the admin inbox. The browser inserts it as text (textContent), never HTML. */
    public static function present(array $m, bool $forVisitor = true): array
    {
        return [
            'id'     => (int) $m['id'],
            'sender' => $m['sender'],
            'name'   => $m['sender'] === 'admin' ? ($forVisitor ? 'Team' : ($m['admin_name'] ?? 'Team')) : null,
            'body'   => $m['body'],
            'time'   => date('d M, H:i', strtotime((string) $m['created_at'])),
        ];
    }

    /**
     * Saves the chat as a General contact enquiry in the lead CRM (transcript as its message)
     * and links it to the conversation. Returns the LeadService result.
     */
    public function convertToLead(array $conversation): array
    {
        $lines = ['Started a live chat on the website.', ''];
        foreach ($this->messagesAfter((int) $conversation['id'], 0, 500) as $m) {
            $lines[] = ($m['sender'] === 'admin' ? 'Team' : 'Visitor') . ' (' . date('d M H:i', strtotime((string) $m['created_at'])) . '): ' . $m['body'];
        }
        $transcript = implode("\n", $lines);
        if (mb_strlen($transcript) > 3000) {
            $transcript = mb_substr($transcript, 0, 2985) . "\n[truncated]";
        }

        $result = (new LeadService())->create('contact', [
            'name' => $conversation['visitor_name'], 'mobile' => $conversation['visitor_mobile'], 'subject' => 'Live chat #' . $conversation['id'], 'message' => $transcript,
        ], ['source_page' => $conversation['source_page'] ?? '', 'ip_address' => $conversation['ip_address'] ?? '', 'user_agent' => $conversation['user_agent'] ?? '']);

        if ($result['ok']) {
            $this->conversations->update((int) $conversation['id'], ['lead_type' => 'contact', 'lead_id' => $result['id']]);
        }

        return $result;
    }

    /** Best effort: a missing SMTP setup never stops the chat. */
    private function notifyTeam(int $id, array $data): void
    {
        $to = (string) (setting('lead_notify_email') ?: setting('email'));
        if ($to === '') {
            return;
        }
        $url  = site_url('admin/chats/' . $id);
        $html = '<p>New live chat on the website.</p><p><strong>' . esc($data['name']) . '</strong> (' . esc($data['mobile']) . ')</p>'
            . '<blockquote>' . nl2br(esc($data['message'])) . '</blockquote><p><a href="' . esc($url, 'attr') . '">Reply in the admin inbox</a></p>';
        $mailer = new Mailer();
        if (! $mailer->send($to, 'New live chat from ' . $data['name'], $html)) {
            log_message('notice', 'Live chat email not sent for #{id}: {error}', ['id' => $id, 'error' => $mailer->lastError()]);
        }
    }
}
