<?php
/**
 * WebSocket Chat Server
 * Developed by: Isuru Sampath (sona.lk)
 */

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../config/websocket.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/../Models/Message.php';

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;
use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;

class ChatServer implements MessageComponentInterface {
    protected $clients;
    protected $users;
    protected $rooms;
    protected $userModel;
    protected $messageModel;
    protected $config;
    
    public function __construct() {
        $this->clients = new \SplObjectStorage;
        $this->users = [];
        $this->rooms = [];
        $this->userModel = new User();
        $this->messageModel = new Message();
        $this->config = WebSocketConfig::getInstance();
    }
    
    public function onOpen(ConnectionInterface $conn) {
        // Store the new connection
        $this->clients->attach($conn);
        
        echo "New connection! ({$conn->resourceId})\n";
        
        // Send welcome message
        $conn->send(json_encode([
            'type' => 'connection',
            'message' => 'Connected to chat server',
            'timestamp' => date('Y-m-d H:i:s')
        ]));
    }
    
    public function onMessage(ConnectionInterface $from, $msg) {
        $data = json_decode($msg, true);
        
        if (!$data || !isset($data['type'])) {
            return;
        }
        
        switch ($data['type']) {
            case 'auth':
                $this->handleAuth($from, $data);
                break;
            case 'message':
                $this->handleMessage($from, $data);
                break;
            case 'typing':
                $this->handleTyping($from, $data);
                break;
            case 'join_room':
                $this->handleJoinRoom($from, $data);
                break;
            case 'leave_room':
                $this->handleLeaveRoom($from, $data);
                break;
            case 'user_status':
                $this->handleUserStatus($from, $data);
                break;
            case 'read_receipt':
                $this->handleReadReceipt($from, $data);
                break;
            case 'ping':
                $this->handlePing($from);
                break;
            default:
                echo "Unknown message type: {$data['type']}\n";
        }
    }
    
    public function onClose(ConnectionInterface $conn) {
        // Remove user from online status
        if (isset($this->users[$conn->resourceId])) {
            $userId = $this->users[$conn->resourceId]['user_id'];
            $this->userModel->setOnlineStatus($userId, 'offline');
            
            // Notify other users
            $this->broadcastUserStatus($userId, 'offline');
            
            // Remove from rooms
            foreach ($this->rooms as $roomId => $members) {
                if (isset($members[$conn->resourceId])) {
                    unset($this->rooms[$roomId][$conn->resourceId]);
                }
            }
            
            unset($this->users[$conn->resourceId]);
        }
        
        // Detach the connection
        $this->clients->detach($conn);
        
        echo "Connection {$conn->resourceId} has disconnected\n";
    }
    
    public function onError(ConnectionInterface $conn, \Exception $e) {
        echo "An error has occurred: {$e->getMessage()}\n";
        
        $conn->close();
    }
    
    private function handleAuth($conn, $data) {
        if (!isset($data['user_id']) || !isset($data['token'])) {
            $conn->send(json_encode([
                'type' => 'auth_error',
                'message' => 'Invalid authentication data'
            ]));
            return;
        }
        
        // In a real application, you would validate the token here
        // For now, we'll just store the user info
        $userId = $data['user_id'];
        $user = $this->userModel->findById($userId);
        
        if ($user) {
            $this->users[$conn->resourceId] = [
                'user_id' => $userId,
                'username' => $user['username'],
                'connection' => $conn
            ];
            
            // Set user as online
            $this->userModel->setOnlineStatus($userId, 'online');
            
            // Send authentication success
            $conn->send(json_encode([
                'type' => 'auth_success',
                'user' => $user,
                'message' => 'Authentication successful'
            ]));
            
            // Broadcast user online status
            $this->broadcastUserStatus($userId, 'online');
            
            echo "User {$user['username']} authenticated\n";
        } else {
            $conn->send(json_encode([
                'type' => 'auth_error',
                'message' => 'User not found'
            ]));
        }
    }
    
    private function handleMessage($conn, $data) {
        if (!isset($this->users[$conn->resourceId])) {
            return;
        }
        
        $senderId = $this->users[$conn->resourceId]['user_id'];
        $message = $data['message'] ?? '';
        $receiverId = $data['receiver_id'] ?? null;
        $roomId = $data['room_id'] ?? null;
        $messageType = $data['message_type'] ?? 'text';
        
        if (empty($message)) {
            return;
        }
        
        // Save message to database
        $messageData = [
            'sender_id' => $senderId,
            'message' => $message,
            'message_type' => $messageType,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        if ($receiverId) {
            $messageData['receiver_id'] = $receiverId;
        } elseif ($roomId) {
            $messageData['room_id'] = $roomId;
        }
        
        $savedMessage = $this->messageModel->create($messageData);
        
        if (!$savedMessage) {
            return;
        }
        
        // Prepare message for broadcasting
        $messagePayload = [
            'type' => 'message',
            'message' => $savedMessage,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        // Send to specific user or room
        if ($receiverId) {
            $this->sendToUser($receiverId, $messagePayload);
        } elseif ($roomId) {
            $this->sendToRoom($roomId, $messagePayload);
        }
        
        // Send confirmation to sender
        $conn->send(json_encode([
            'type' => 'message_sent',
            'message_id' => $savedMessage['id'],
            'timestamp' => date('Y-m-d H:i:s')
        ]));
    }
    
    private function handleTyping($conn, $data) {
        if (!isset($this->users[$conn->resourceId])) {
            return;
        }
        
        $senderId = $this->users[$conn->resourceId]['user_id'];
        $receiverId = $data['receiver_id'] ?? null;
        $roomId = $data['room_id'] ?? null;
        $isTyping = $data['is_typing'] ?? false;
        
        $typingPayload = [
            'type' => 'typing',
            'user_id' => $senderId,
            'username' => $this->users[$conn->resourceId]['username'],
            'is_typing' => $isTyping,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        if ($receiverId) {
            $this->sendToUser($receiverId, $typingPayload);
        } elseif ($roomId) {
            $this->sendToRoom($roomId, $typingPayload);
        }
    }
    
    private function handleJoinRoom($conn, $data) {
        if (!isset($this->users[$conn->resourceId])) {
            return;
        }
        
        $roomId = $data['room_id'] ?? null;
        if (!$roomId) {
            return;
        }
        
        if (!isset($this->rooms[$roomId])) {
            $this->rooms[$roomId] = [];
        }
        
        $this->rooms[$roomId][$conn->resourceId] = $this->users[$conn->resourceId];
        
        // Notify room members
        $joinPayload = [
            'type' => 'user_joined_room',
            'user_id' => $this->users[$conn->resourceId]['user_id'],
            'username' => $this->users[$conn->resourceId]['username'],
            'room_id' => $roomId,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $this->sendToRoom($roomId, $joinPayload);
        
        echo "User {$this->users[$conn->resourceId]['username']} joined room {$roomId}\n";
    }
    
    private function handleLeaveRoom($conn, $data) {
        if (!isset($this->users[$conn->resourceId])) {
            return;
        }
        
        $roomId = $data['room_id'] ?? null;
        if (!$roomId || !isset($this->rooms[$roomId])) {
            return;
        }
        
        unset($this->rooms[$roomId][$conn->resourceId]);
        
        // Notify room members
        $leavePayload = [
            'type' => 'user_left_room',
            'user_id' => $this->users[$conn->resourceId]['user_id'],
            'username' => $this->users[$conn->resourceId]['username'],
            'room_id' => $roomId,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $this->sendToRoom($roomId, $leavePayload);
        
        echo "User {$this->users[$conn->resourceId]['username']} left room {$roomId}\n";
    }
    
    private function handleUserStatus($conn, $data) {
        if (!isset($this->users[$conn->resourceId])) {
            return;
        }
        
        $userId = $this->users[$conn->resourceId]['user_id'];
        $status = $data['status'] ?? 'online';
        
        $this->userModel->setOnlineStatus($userId, $status);
        $this->broadcastUserStatus($userId, $status);
    }
    
    private function handleReadReceipt($conn, $data) {
        if (!isset($this->users[$conn->resourceId])) {
            return;
        }
        
        $userId = $this->users[$conn->resourceId]['user_id'];
        $messageId = $data['message_id'] ?? null;
        
        if ($messageId) {
            $this->messageModel->markAsRead($messageId, $userId);
            
            // Send read receipt to message sender
            $message = $this->messageModel->findById($messageId);
            if ($message && $message['sender_id'] != $userId) {
                $receiptPayload = [
                    'type' => 'read_receipt',
                    'message_id' => $messageId,
                    'read_by' => $userId,
                    'timestamp' => date('Y-m-d H:i:s')
                ];
                
                $this->sendToUser($message['sender_id'], $receiptPayload);
            }
        }
    }
    
    private function handlePing($conn) {
        $conn->send(json_encode([
            'type' => 'pong',
            'timestamp' => date('Y-m-d H:i:s')
        ]));
    }
    
    private function sendToUser($userId, $payload) {
        foreach ($this->users as $connId => $user) {
            if ($user['user_id'] == $userId) {
                $user['connection']->send(json_encode($payload));
                break;
            }
        }
    }
    
    private function sendToRoom($roomId, $payload) {
        if (!isset($this->rooms[$roomId])) {
            return;
        }
        
        foreach ($this->rooms[$roomId] as $connId => $user) {
            $user['connection']->send(json_encode($payload));
        }
    }
    
    private function broadcastUserStatus($userId, $status) {
        $statusPayload = [
            'type' => 'user_status',
            'user_id' => $userId,
            'status' => $status,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        foreach ($this->clients as $client) {
            $client->send(json_encode($statusPayload));
        }
    }
    
    public function getOnlineUsers() {
        $onlineUsers = [];
        foreach ($this->users as $user) {
            $onlineUsers[] = $user;
        }
        return $onlineUsers;
    }
    
    public function getRoomMembers($roomId) {
        if (!isset($this->rooms[$roomId])) {
            return [];
        }
        
        $members = [];
        foreach ($this->rooms[$roomId] as $user) {
            $members[] = $user;
        }
        return $members;
    }
}
