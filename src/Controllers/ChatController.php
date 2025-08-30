<?php
/**
 * Chat Controller
 * Developed by: Isuru Sampath (sona.lk)
 */

require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/../Models/Message.php';

class ChatController {
    private $userModel;
    private $messageModel;
    
    public function __construct() {
        $this->userModel = new User();
        $this->messageModel = new Message();
        session_start();
    }
    
    public function sendMessage($data) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'errors' => ['general' => 'Not authenticated']];
        }
        
        try {
            $senderId = $_SESSION['user_id'];
            
            // Validate input
            if (empty($data['message'])) {
                return ['success' => false, 'errors' => ['message' => 'Message is required']];
            }
            
            $messageData = [
                'sender_id' => $senderId,
                'message' => trim($data['message']),
                'message_type' => $data['message_type'] ?? 'text',
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            // Handle different message types
            if (isset($data['receiver_id'])) {
                $messageData['receiver_id'] = $data['receiver_id'];
            } elseif (isset($data['room_id'])) {
                $messageData['room_id'] = $data['room_id'];
            } else {
                return ['success' => false, 'errors' => ['general' => 'Receiver or room ID is required']];
            }
            
            // Handle file uploads
            if (isset($data['file']) && $data['file']['error'] === UPLOAD_ERR_OK) {
                $fileResult = $this->handleFileUpload($data['file']);
                if (!$fileResult['success']) {
                    return $fileResult;
                }
                $messageData = array_merge($messageData, $fileResult['data']);
            }
            
            // Create message
            $message = $this->messageModel->create($messageData);
            
            if ($message) {
                return ['success' => true, 'message' => $message];
            }
            
            return ['success' => false, 'errors' => ['general' => 'Failed to send message']];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Message send failed: ' . $e->getMessage()]];
        }
    }
    
    public function getChatHistory($data) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'errors' => ['general' => 'Not authenticated']];
        }
        
        try {
            $userId = $_SESSION['user_id'];
            $limit = $data['limit'] ?? 50;
            $offset = $data['offset'] ?? 0;
            
            if (isset($data['receiver_id'])) {
                $messages = $this->messageModel->getChatHistory($userId, $data['receiver_id'], $limit, $offset);
            } elseif (isset($data['room_id'])) {
                $messages = $this->messageModel->getRoomMessages($data['room_id'], $limit, $offset);
            } else {
                return ['success' => false, 'errors' => ['general' => 'Receiver or room ID is required']];
            }
            
            return ['success' => true, 'messages' => array_reverse($messages)];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Failed to get chat history: ' . $e->getMessage()]];
        }
    }
    
    public function getUnreadMessages($data = []) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'errors' => ['general' => 'Not authenticated']];
        }
        
        try {
            $userId = $_SESSION['user_id'];
            $senderId = $data['sender_id'] ?? null;
            $roomId = $data['room_id'] ?? null;
            
            if ($roomId) {
                $messages = $this->messageModel->getUnreadRoomMessages($userId, $roomId);
            } else {
                $messages = $this->messageModel->getUnreadMessages($userId, $senderId);
            }
            
            return ['success' => true, 'messages' => $messages];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Failed to get unread messages: ' . $e->getMessage()]];
        }
    }
    
    public function markAsRead($data) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'errors' => ['general' => 'Not authenticated']];
        }
        
        try {
            $userId = $_SESSION['user_id'];
            
            if (isset($data['message_id'])) {
                $result = $this->messageModel->markAsRead($data['message_id'], $userId);
            } elseif (isset($data['sender_id'])) {
                $result = $this->messageModel->markAllAsRead($userId, $data['sender_id']);
            } elseif (isset($data['room_id'])) {
                $result = $this->messageModel->markRoomAsRead($userId, $data['room_id']);
            } else {
                return ['success' => false, 'errors' => ['general' => 'Message ID, sender ID, or room ID is required']];
            }
            
            return ['success' => true];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Failed to mark as read: ' . $e->getMessage()]];
        }
    }
    
    public function searchMessages($data) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'errors' => ['general' => 'Not authenticated']];
        }
        
        try {
            $userId = $_SESSION['user_id'];
            $query = $data['query'] ?? '';
            $limit = $data['limit'] ?? 20;
            
            if (empty($query)) {
                return ['success' => false, 'errors' => ['query' => 'Search query is required']];
            }
            
            $messages = $this->messageModel->searchMessages($userId, $query, $limit);
            
            return ['success' => true, 'messages' => $messages];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Search failed: ' . $e->getMessage()]];
        }
    }
    
    public function getRecentChats($data = []) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'errors' => ['general' => 'Not authenticated']];
        }
        
        try {
            $userId = $_SESSION['user_id'];
            $limit = $data['limit'] ?? 10;
            
            $chats = $this->messageModel->getRecentChats($userId, $limit);
            
            return ['success' => true, 'chats' => $chats];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Failed to get recent chats: ' . $e->getMessage()]];
        }
    }
    
    public function getOnlineUsers($data = []) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'errors' => ['general' => 'Not authenticated']];
        }
        
        try {
            $userId = $_SESSION['user_id'];
            $users = $this->userModel->getOnlineUsers($userId);
            
            return ['success' => true, 'users' => $users];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Failed to get online users: ' . $e->getMessage()]];
        }
    }
    
    public function searchUsers($data) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'errors' => ['general' => 'Not authenticated']];
        }
        
        try {
            $userId = $_SESSION['user_id'];
            $query = $data['query'] ?? '';
            $limit = $data['limit'] ?? 20;
            
            if (empty($query)) {
                return ['success' => false, 'errors' => ['query' => 'Search query is required']];
            }
            
            $users = $this->userModel->searchUsers($query, $userId, $limit);
            
            return ['success' => true, 'users' => $users];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'User search failed: ' . $e->getMessage()]];
        }
    }
    
    public function getUserRooms($data = []) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'errors' => ['general' => 'Not authenticated']];
        }
        
        try {
            $userId = $_SESSION['user_id'];
            $rooms = $this->userModel->getUserRooms($userId);
            
            return ['success' => true, 'rooms' => $rooms];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Failed to get user rooms: ' . $e->getMessage()]];
        }
    }
    
    public function getUserFriends($data = []) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'errors' => ['general' => 'Not authenticated']];
        }
        
        try {
            $userId = $_SESSION['user_id'];
            $friends = $this->userModel->getUserFriends($userId);
            
            return ['success' => true, 'friends' => $friends];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Failed to get friends: ' . $e->getMessage()]];
        }
    }
    
    public function editMessage($data) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'errors' => ['general' => 'Not authenticated']];
        }
        
        try {
            $userId = $_SESSION['user_id'];
            $messageId = $data['message_id'] ?? null;
            $newMessage = $data['message'] ?? null;
            
            if (!$messageId || !$newMessage) {
                return ['success' => false, 'errors' => ['general' => 'Message ID and new message are required']];
            }
            
            $result = $this->messageModel->updateMessage($messageId, ['message' => $newMessage]);
            
            if ($result) {
                $message = $this->messageModel->findById($messageId);
                return ['success' => true, 'message' => $message];
            }
            
            return ['success' => false, 'errors' => ['general' => 'Failed to edit message']];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Message edit failed: ' . $e->getMessage()]];
        }
    }
    
    public function deleteMessage($data) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'errors' => ['general' => 'Not authenticated']];
        }
        
        try {
            $userId = $_SESSION['user_id'];
            $messageId = $data['message_id'] ?? null;
            
            if (!$messageId) {
                return ['success' => false, 'errors' => ['general' => 'Message ID is required']];
            }
            
            $result = $this->messageModel->deleteMessage($messageId, $userId);
            
            if ($result) {
                return ['success' => true];
            }
            
            return ['success' => false, 'errors' => ['general' => 'Failed to delete message']];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Message deletion failed: ' . $e->getMessage()]];
        }
    }
    
    private function handleFileUpload($file) {
        try {
            // Validate file
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'application/pdf', 'text/plain'];
            $maxSize = 10 * 1024 * 1024; // 10MB
            
            if (!in_array($file['type'], $allowedTypes)) {
                return ['success' => false, 'errors' => ['file' => 'File type not allowed']];
            }
            
            if ($file['size'] > $maxSize) {
                return ['success' => false, 'errors' => ['file' => 'File too large']];
            }
            
            // Create upload directory
            $uploadDir = __DIR__ . '/../../public/uploads/files/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'file_' . time() . '_' . uniqid() . '.' . $extension;
            $filepath = $uploadDir . $filename;
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                $fileUrl = '/uploads/files/' . $filename;
                $messageType = in_array($file['type'], ['image/jpeg', 'image/jpg', 'image/png', 'image/gif']) ? 'image' : 'file';
                
                return [
                    'success' => true,
                    'data' => [
                        'message_type' => $messageType,
                        'file_url' => $fileUrl,
                        'file_name' => $file['name'],
                        'file_size' => $file['size']
                    ]
                ];
            }
            
            return ['success' => false, 'errors' => ['file' => 'File upload failed']];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['file' => 'File upload failed: ' . $e->getMessage()]];
        }
    }
    
    private function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
}
