<?php
/**
 * Message Model
 * Developed by: Isuru Sampath (sona.lk)
 */

require_once __DIR__ . '/../../config/database.php';

class Message {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function create($data) {
        $messageId = $this->db->insert('messages', $data);
        return $this->findById($messageId);
    }
    
    public function findById($id) {
        return $this->db->fetch(
            "SELECT m.*, u.username, u.avatar, u.first_name, u.last_name
             FROM messages m
             INNER JOIN users u ON m.sender_id = u.id
             WHERE m.id = ? AND m.is_deleted = 0",
            [$id]
        );
    }
    
    public function getChatHistory($userId1, $userId2, $limit = 50, $offset = 0) {
        return $this->db->fetchAll(
            "SELECT m.*, u.username, u.avatar, u.first_name, u.last_name
             FROM messages m
             INNER JOIN users u ON m.sender_id = u.id
             WHERE m.is_deleted = 0
             AND ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
             ORDER BY m.created_at DESC
             LIMIT ? OFFSET ?",
            [$userId1, $userId2, $userId2, $userId1, $limit, $offset]
        );
    }
    
    public function getRoomMessages($roomId, $limit = 50, $offset = 0) {
        return $this->db->fetchAll(
            "SELECT m.*, u.username, u.avatar, u.first_name, u.last_name
             FROM messages m
             INNER JOIN users u ON m.sender_id = u.id
             WHERE m.room_id = ? AND m.is_deleted = 0
             ORDER BY m.created_at DESC
             LIMIT ? OFFSET ?",
            [$roomId, $limit, $offset]
        );
    }
    
    public function getUnreadMessages($userId, $senderId = null) {
        $sql = "SELECT m.*, u.username, u.avatar, u.first_name, u.last_name
                FROM messages m
                INNER JOIN users u ON m.sender_id = u.id
                WHERE m.receiver_id = ? AND m.is_deleted = 0
                AND m.id NOT IN (SELECT message_id FROM message_reads WHERE user_id = ?)";
        $params = [$userId, $userId];
        
        if ($senderId) {
            $sql .= " AND m.sender_id = ?";
            $params[] = $senderId;
        }
        
        $sql .= " ORDER BY m.created_at ASC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getUnreadRoomMessages($userId, $roomId) {
        return $this->db->fetchAll(
            "SELECT m.*, u.username, u.avatar, u.first_name, u.last_name
             FROM messages m
             INNER JOIN users u ON m.sender_id = u.id
             WHERE m.room_id = ? AND m.sender_id != ? AND m.is_deleted = 0
             AND m.id NOT IN (SELECT message_id FROM message_reads WHERE user_id = ?)
             ORDER BY m.created_at ASC",
            [$roomId, $userId, $userId]
        );
    }
    
    public function markAsRead($messageId, $userId) {
        // Check if already read
        $existing = $this->db->fetch(
            "SELECT id FROM message_reads WHERE message_id = ? AND user_id = ?",
            [$messageId, $userId]
        );
        
        if (!$existing) {
            return $this->db->insert('message_reads', [
                'message_id' => $messageId,
                'user_id' => $userId,
                'read_at' => date('Y-m-d H:i:s')
            ]);
        }
        
        return true;
    }
    
    public function markAllAsRead($userId, $senderId = null) {
        $sql = "INSERT INTO message_reads (message_id, user_id, read_at)
                SELECT m.id, ?, NOW()
                FROM messages m
                WHERE m.receiver_id = ? AND m.is_deleted = 0
                AND m.id NOT IN (SELECT message_id FROM message_reads WHERE user_id = ?)";
        $params = [$userId, $userId, $userId];
        
        if ($senderId) {
            $sql .= " AND m.sender_id = ?";
            $params[] = $senderId;
        }
        
        return $this->db->query($sql, $params);
    }
    
    public function markRoomAsRead($userId, $roomId) {
        $sql = "INSERT INTO message_reads (message_id, user_id, read_at)
                SELECT m.id, ?, NOW()
                FROM messages m
                WHERE m.room_id = ? AND m.sender_id != ? AND m.is_deleted = 0
                AND m.id NOT IN (SELECT message_id FROM message_reads WHERE user_id = ?)";
        
        return $this->db->query($sql, [$userId, $roomId, $userId, $userId]);
    }
    
    public function updateMessage($messageId, $data) {
        $data['is_edited'] = 1;
        $data['edited_at'] = date('Y-m-d H:i:s');
        
        return $this->db->update(
            'messages',
            $data,
            'id = ?',
            [$messageId]
        );
    }
    
    public function deleteMessage($messageId, $userId) {
        // Check if user owns the message
        $message = $this->db->fetch(
            "SELECT sender_id FROM messages WHERE id = ?",
            [$messageId]
        );
        
        if ($message && $message['sender_id'] == $userId) {
            return $this->db->update(
                'messages',
                ['is_deleted' => 1, 'deleted_at' => date('Y-m-d H:i:s')],
                'id = ?',
                [$messageId]
            );
        }
        
        return false;
    }
    
    public function getMessageStats($userId) {
        return $this->db->fetch(
            "SELECT 
                COUNT(*) as total_messages,
                COUNT(CASE WHEN sender_id = ? THEN 1 END) as sent_messages,
                COUNT(CASE WHEN receiver_id = ? THEN 1 END) as received_messages,
                COUNT(CASE WHEN room_id IS NOT NULL THEN 1 END) as group_messages,
                COUNT(CASE WHEN message_type = 'image' THEN 1 END) as image_messages,
                COUNT(CASE WHEN message_type = 'file' THEN 1 END) as file_messages
             FROM messages 
             WHERE (sender_id = ? OR receiver_id = ?) AND is_deleted = 0",
            [$userId, $userId, $userId, $userId]
        );
    }
    
    public function searchMessages($userId, $query, $limit = 20) {
        return $this->db->fetchAll(
            "SELECT m.*, u.username, u.avatar, u.first_name, u.last_name
             FROM messages m
             INNER JOIN users u ON m.sender_id = u.id
             WHERE m.is_deleted = 0
             AND m.message LIKE ?
             AND (m.sender_id = ? OR m.receiver_id = ? OR m.room_id IN 
                (SELECT room_id FROM room_members WHERE user_id = ?))
             ORDER BY m.created_at DESC
             LIMIT ?",
            ["%$query%", $userId, $userId, $userId, $limit]
        );
    }
    
    public function getRecentChats($userId, $limit = 10) {
        return $this->db->fetchAll(
            "SELECT 
                CASE 
                    WHEN m.receiver_id = ? THEN m.sender_id
                    ELSE m.receiver_id
                END as chat_user_id,
                u.username, u.avatar, u.first_name, u.last_name, u.is_online,
                m.message, m.created_at, m.message_type,
                (SELECT COUNT(*) FROM messages 
                 WHERE ((sender_id = ? AND receiver_id = chat_user_id) 
                    OR (sender_id = chat_user_id AND receiver_id = ?))
                 AND is_deleted = 0
                 AND id NOT IN (SELECT message_id FROM message_reads WHERE user_id = ?)) as unread_count
             FROM messages m
             INNER JOIN users u ON (CASE 
                WHEN m.receiver_id = ? THEN m.sender_id
                ELSE m.receiver_id
             END) = u.id
             WHERE (m.sender_id = ? OR m.receiver_id = ?)
             AND m.room_id IS NULL
             AND m.is_deleted = 0
             AND m.id = (
                SELECT MAX(id) FROM messages 
                WHERE ((sender_id = ? AND receiver_id = chat_user_id) 
                   OR (sender_id = chat_user_id AND receiver_id = ?))
                AND is_deleted = 0
             )
             ORDER BY m.created_at DESC
             LIMIT ?",
            [$userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId, $limit]
        );
    }
    
    public function getTypingUsers($roomId = null, $receiverId = null) {
        // This would typically be handled by WebSocket connections
        // For now, return empty array as this is managed in real-time
        return [];
    }
}
