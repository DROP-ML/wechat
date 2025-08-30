<?php
/**
 * Main Application Entry Point
 * Developed by: Isuru Sampath (sona.lk)
 */

require_once __DIR__ . '/../src/Controllers/AuthController.php';
require_once __DIR__ . '/../src/Controllers/ChatController.php';

// Start session
session_start();

// Set headers for CORS and JSON responses
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Get request path
$requestUri = $_SERVER['REQUEST_URI'];
$path = parse_url($requestUri, PHP_URL_PATH);
$path = trim($path, '/');

// Remove 'public' from path if present
if (strpos($path, 'public/') === 0) {
    $path = substr($path, 7);
}

// Route the request
try {
    if ($path === '' || $path === 'index.php') {
        // Serve the main chat application
        serveChatApp();
    } elseif (strpos($path, 'api/') === 0) {
        // Handle API requests
        handleApiRequest($path);
    } else {
        // Serve static files
        serveStaticFile($path);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal server error',
        'message' => $e->getMessage()
    ]);
}

function serveChatApp() {
    // Check if user is logged in
    $authController = new AuthController();
    
    if (!$authController->isLoggedIn()) {
        // Redirect to login page
        header('Location: /login.html');
        exit();
    }
    
    // Serve the main chat application
    $html = file_get_contents(__DIR__ . '/chat.html');
    if ($html === false) {
        http_response_code(404);
        echo json_encode(['error' => 'Chat application not found']);
        return;
    }
    
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
}

function handleApiRequest($path) {
    $apiPath = substr($path, 4); // Remove 'api/' prefix
    $method = $_SERVER['REQUEST_METHOD'];
    
    // Parse request body
    $input = json_decode(file_get_contents('php://input'), true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $input = $_POST;
    }
    
    // Merge GET parameters
    $input = array_merge($input ?? [], $_GET);
    
    switch ($apiPath) {
        case 'auth/login':
            if ($method === 'POST') {
                $authController = new AuthController();
                $result = $authController->login($input);
                echo json_encode($result);
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
            break;
            
        case 'auth/register':
            if ($method === 'POST') {
                $authController = new AuthController();
                $result = $authController->register($input);
                echo json_encode($result);
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
            break;
            
        case 'auth/logout':
            if ($method === 'POST') {
                $authController = new AuthController();
                $result = $authController->logout();
                echo json_encode($result);
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
            break;
            
        case 'auth/profile':
            $authController = new AuthController();
            if ($method === 'GET') {
                $user = $authController->getCurrentUser();
                echo json_encode(['success' => true, 'user' => $user]);
            } elseif ($method === 'PUT') {
                $result = $authController->updateProfile($input);
                echo json_encode($result);
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
            break;
            
        case 'auth/avatar':
            if ($method === 'POST' && isset($_FILES['avatar'])) {
                $authController = new AuthController();
                $result = $authController->uploadAvatar($_FILES['avatar']);
                echo json_encode($result);
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed or no file uploaded']);
            }
            break;
            
        case 'chat/send':
            if ($method === 'POST') {
                $chatController = new ChatController();
                $result = $chatController->sendMessage($input);
                echo json_encode($result);
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
            break;
            
        case 'chat/history':
            if ($method === 'GET') {
                $chatController = new ChatController();
                $result = $chatController->getChatHistory($input);
                echo json_encode($result);
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
            break;
            
        case 'chat/unread':
            if ($method === 'GET') {
                $chatController = new ChatController();
                $result = $chatController->getUnreadMessages($input);
                echo json_encode($result);
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
            break;
            
        case 'chat/mark-read':
            if ($method === 'POST') {
                $chatController = new ChatController();
                $result = $chatController->markAsRead($input);
                echo json_encode($result);
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
            break;
            
        case 'chat/search':
            if ($method === 'GET') {
                $chatController = new ChatController();
                $result = $chatController->searchMessages($input);
                echo json_encode($result);
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
            break;
            
        case 'chat/recent':
            if ($method === 'GET') {
                $chatController = new ChatController();
                $result = $chatController->getRecentChats($input);
                echo json_encode($result);
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
            break;
            
        case 'users/online':
            if ($method === 'GET') {
                $chatController = new ChatController();
                $result = $chatController->getOnlineUsers($input);
                echo json_encode($result);
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
            break;
            
        case 'users/search':
            if ($method === 'GET') {
                $chatController = new ChatController();
                $result = $chatController->searchUsers($input);
                echo json_encode($result);
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
            break;
            
        case 'rooms/user':
            if ($method === 'GET') {
                $chatController = new ChatController();
                $result = $chatController->getUserRooms($input);
                echo json_encode($result);
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
            break;
            
        case 'friends/user':
            if ($method === 'GET') {
                $chatController = new ChatController();
                $result = $chatController->getUserFriends($input);
                echo json_encode($result);
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
            break;
            
        case 'message/edit':
            if ($method === 'PUT') {
                $chatController = new ChatController();
                $result = $chatController->editMessage($input);
                echo json_encode($result);
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
            break;
            
        case 'message/delete':
            if ($method === 'DELETE') {
                $chatController = new ChatController();
                $result = $chatController->deleteMessage($input);
                echo json_encode($result);
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['error' => 'API endpoint not found']);
            break;
    }
}

function serveStaticFile($path) {
    $filePath = __DIR__ . '/' . $path;
    
    // Security check - prevent directory traversal
    $realPath = realpath($filePath);
    $publicDir = realpath(__DIR__);
    
    if ($realPath === false || strpos($realPath, $publicDir) !== 0) {
        http_response_code(404);
        echo json_encode(['error' => 'File not found']);
        return;
    }
    
    if (!file_exists($filePath) || !is_file($filePath)) {
        http_response_code(404);
        echo json_encode(['error' => 'File not found']);
        return;
    }
    
    // Determine content type
    $extension = pathinfo($filePath, PATHINFO_EXTENSION);
    $contentTypes = [
        'html' => 'text/html',
        'css' => 'text/css',
        'js' => 'application/javascript',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
        'pdf' => 'application/pdf',
        'txt' => 'text/plain'
    ];
    
    $contentType = $contentTypes[$extension] ?? 'application/octet-stream';
    header("Content-Type: $contentType");
    
    // Serve the file
    readfile($filePath);
}
