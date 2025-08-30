<?php
/**
 * User Model
 * Developed by: Isuru Sampath (sona.lk)
 */

require_once __DIR__ . '/../../config/database.php';

class User {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function create($data) {
        $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        unset($data['password']);
        
        $userId = $this->db->insert('users', $data);
        return $this->findById($userId);
    }
    
    public function findById($id) {
        return $this->db->fetch(
            "SELECT id, username, email, avatar, first_name, last_name, bio, last_seen, is_online, status, created_at 
             FROM users WHERE id = ? AND is_deleted = 0",
            [$id]
        );
    }
    
    public function findByUsername($username) {
        return $this->db->fetch(
            "SELECT * FROM users WHERE username = ? AND is_deleted = 0",
            [$username]
        );
    }
    
    public function findByEmail($email) {
        return $this->db->fetch(
            "SELECT * FROM users WHERE email = ? AND is_deleted = 0",
            [$email]
        );
    }
    
    public function authenticate($username, $password) {
        $user = $this->findByUsername($username);
        if (!$user) {
            $user = $this->findByEmail($username);
        }
        
        if ($user && password_verify($password, $user['password_hash'])) {
            $this->updateLastSeen($user['id']);
            return $user;
        }
        
        return false;
    }
    
    public function updateLastSeen($userId) {
        return $this->db->update(
            'users',
            ['last_seen' => date('Y-m-d H:i:s')],
            'id = ?',
            [$userId]
        );
    }
    
    public function setOnlineStatus($userId, $status = 'online') {
        return $this->db->update(
            'users',
            [
                'is_online' => ($status === 'online' ? 1 : 0),
                'status' => $status,
                'last_seen' => date('Y-m-d H:i:s')
            ],
            'id = ?',
            [$userId]
        );
    }
    
    public function updateProfile($userId, $data) {
        if (isset($data['password']) && !empty($data['password'])) {
            $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
            unset($data['password']);
        }
        
        return $this->db->update(
            'users',
            $data,
            'id = ?',
            [$userId]
        );
    }
    
    public function updateAvatar($userId, $avatarPath) {
        return $this->db->update(
            'users',
            ['avatar' => $avatarPath],
            'id = ?',
            [$userId]
        );
    }
    
    public function getAllUsers($excludeUserId = null, $search = null, $limit = 50, $offset = 0) {
        $sql = "SELECT id, username, email, avatar, first_name, last_name, bio, last_seen, is_online, status 
                FROM users WHERE is_deleted = 0";
        $params = [];
        
        if ($excludeUserId) {
            $sql .= " AND id != ?";
            $params[] = $excludeUserId;
        }
        
        if ($search) {
            $sql .= " AND (username LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)";
            $searchTerm = "%$search%";
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        
        $sql .= " ORDER BY is_online DESC, last_seen DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getOnlineUsers($excludeUserId = null) {
        $sql = "SELECT id, username, avatar, first_name, last_name, status 
                FROM users WHERE is_online = 1 AND is_deleted = 0";
        $params = [];
        
        if ($excludeUserId) {
            $sql .= " AND id != ?";
            $params[] = $excludeUserId;
        }
        
        $sql .= " ORDER BY last_seen DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getUserStats($userId) {
        $stats = $this->db->fetch(
            "SELECT 
                (SELECT COUNT(*) FROM messages WHERE sender_id = ?) as messages_sent,
                (SELECT COUNT(*) FROM messages WHERE receiver_id = ?) as messages_received,
                (SELECT COUNT(*) FROM room_members WHERE user_id = ?) as rooms_joined,
                (SELECT COUNT(*) FROM user_relationships WHERE user_id = ? AND status = 'accepted') as friends_count",
            [$userId, $userId, $userId, $userId]
        );
        
        return $stats;
    }
    
    public function searchUsers($query, $excludeUserId = null, $limit = 20) {
        $sql = "SELECT id, username, avatar, first_name, last_name, is_online, status 
                FROM users 
                WHERE is_deleted = 0 
                AND (username LIKE ? OR first_name LIKE ? OR last_name LIKE ?)";
        $params = ["%$query%", "%$query%", "%$query%"];
        
        if ($excludeUserId) {
            $sql .= " AND id != ?";
            $params[] = $excludeUserId;
        }
        
        $sql .= " ORDER BY is_online DESC, username ASC LIMIT ?";
        $params[] = $limit;
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function deleteUser($userId) {
        return $this->db->update(
            'users',
            ['is_deleted' => 1, 'deleted_at' => date('Y-m-d H:i:s')],
            'id = ?',
            [$userId]
        );
    }
    
    public function getUserRooms($userId) {
        return $this->db->fetchAll(
            "SELECT cr.*, rm.role, rm.last_read_at, rm.is_muted
             FROM chat_rooms cr
             INNER JOIN room_members rm ON cr.id = rm.room_id
             WHERE rm.user_id = ? AND cr.is_active = 1
             ORDER BY cr.updated_at DESC",
            [$userId]
        );
    }
    
    public function getUserFriends($userId) {
        return $this->db->fetchAll(
            "SELECT u.id, u.username, u.avatar, u.first_name, u.last_name, u.is_online, u.status, ur.status as relationship_status
             FROM users u
             INNER JOIN user_relationships ur ON (ur.user_id = ? AND ur.related_user_id = u.id) 
                OR (ur.related_user_id = ? AND ur.user_id = u.id)
             WHERE ur.status = 'accepted' AND u.is_deleted = 0
             ORDER BY u.is_online DESC, u.last_seen DESC",
            [$userId, $userId]
        );
    }
}
