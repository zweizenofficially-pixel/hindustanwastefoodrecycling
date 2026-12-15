<?php

namespace App\Models;

use CodeIgniter\Model;

class ChatConversationModel extends Model
{
    protected $table         = 'chat_conversations';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'token_hash', 'visitor_name', 'visitor_mobile', 'status', 'assigned_to', 'unread_admin', 'unread_visitor',
        'last_message_at', 'lead_type', 'lead_id', 'source_page', 'ip_address', 'user_agent',
    ];
}
