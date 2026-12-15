<?php

namespace App\Controllers\Admin;

use App\Models\ChatConversationModel;
use App\Services\ChatService;

/** Live chat inbox: conversations, replies (AJAX with a plain-form fallback), status, assignment, convert to lead. */
class Chats extends AdminController
{
    private const PER_PAGE = 25;

    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $status = in_array($status, ['open', 'closed', 'all'], true) ? $status : 'open';
        $model  = (new ChatConversationModel())->select('chat_conversations.*, admins.name AS assigned_name')
            ->join('admins', 'admins.id = chat_conversations.assigned_to', 'left');
        if ($status !== 'all') {
            $model->where('chat_conversations.status', $status);
        }
        if (($q = mb_substr(trim((string) $this->request->getGet('q')), 0, 100)) !== '') {
            $model->groupStart()->like('visitor_name', $q)->orLike('visitor_mobile', $q)->groupEnd();
        }

        return $this->render('chats/index', [
            'status' => $status,
            'q'      => $q,
            'rows'   => $model->orderBy('chat_conversations.unread_admin > 0', 'DESC', false)->orderBy('last_message_at', 'DESC')->paginate(self::PER_PAGE),
            'pager'  => $model->pager,
        ], 'Live chat');
    }

    public function show(int $id)
    {
        $chat = new ChatService();
        $conv = $this->conversation($id);
        $chat->markRead($id, 'admin');

        return $this->render('chats/show', [
            'conv'     => $conv,
            'messages' => $chat->messagesAfter($id, 0, 500),
            'team'     => $this->teamMembers(),
        ], 'Chat with ' . $conv['visitor_name']);
    }

    /** GET JSON: messages after ?after=ID (polled by the open conversation page). */
    public function messages(int $id)
    {
        $chat = new ChatService();
        $conv = $this->conversation($id);
        $rows = $chat->messagesAfter($id, max(0, (int) $this->request->getGet('after')));
        if ($rows) {
            $chat->markRead($id, 'admin');
        }

        return $this->response->setHeader('Cache-Control', 'no-store, private')->setJSON([
            'ok' => true, 'status' => $conv['status'], 'messages' => array_map(static fn ($m) => ChatService::present($m, false), $rows),
        ]);
    }

    public function reply(int $id)
    {
        $this->conversation($id);
        $msg  = (new ChatService())->addMessage($id, 'admin', (string) $this->request->getPost('body'), $this->adminId());
        $ajax = $this->request->isAJAX();
        if ($msg === null) {
            $error = 'Write a reply (up to ' . ChatService::MAX_BODY . ' characters).';

            return $ajax ? $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => $error, 'csrf' => csrf_hash()]) : redirect()->back()->with('error', $error);
        }
        $msg['admin_name'] = session('admin_name');

        return $ajax
            ? $this->response->setJSON(['ok' => true, 'message' => ChatService::present($msg, false), 'csrf' => csrf_hash()])
            : redirect()->to(site_url('admin/chats/' . $id));
    }

    public function update(int $id)
    {
        $conv     = $this->conversation($id);
        $status   = (string) $this->request->getPost('status');
        $assigned = (string) $this->request->getPost('assigned_to');
        $team     = $this->teamMembers();
        if (! in_array($status, ['open', 'closed'], true) || ($assigned !== '' && ! isset($team[(int) $assigned]))) {
            return redirect()->back()->with('error', 'Choose a valid status and team member.');
        }
        (new ChatService())->update($id, ['status' => $status, 'assigned_to' => $assigned === '' ? null : (int) $assigned]);
        if ($status !== $conv['status']) {
            self::log('chat_status', 'Chat ' . $conv['status'] . ' → ' . $status, 'chat', $id);
        }

        return redirect()->to(site_url('admin/chats/' . $id))->with('success', 'Chat updated.');
    }

    public function lead(int $id)
    {
        $conv = $this->conversation($id);
        if ($conv['lead_id']) {
            return redirect()->to(site_url('admin/leads/' . $conv['lead_type'] . '/' . $conv['lead_id']));
        }
        $result = (new ChatService())->convertToLead($conv);
        if (! $result['ok']) {
            return redirect()->back()->with('errors', array_values($result['errors']));
        }
        self::log('chat_to_lead', 'Saved chat #' . $id . ' as enquiry ' . $result['reference'], 'chat', $id);

        return redirect()->to(site_url('admin/leads/contact/' . $result['id']))->with('success', 'Chat saved as enquiry ' . $result['reference'] . '.');
    }

    /** GET JSON for the menu badge. */
    public function unread()
    {
        return $this->response->setHeader('Cache-Control', 'no-store, private')->setJSON(['chats' => (new ChatService())->unreadForAdmins()]);
    }

    private function conversation(int $id): array
    {
        return (new ChatService())->find($id) ?? throw $this->notFound();
    }
}
