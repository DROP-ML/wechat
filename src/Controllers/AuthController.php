<?php
/**
 * Authentication Controller
 * Developed by: Isuru Sampath (sona.lk)
 */

require_once __DIR__ . '/../Models/User.php';

class AuthController {
    private $userModel;
    
    public function __construct() {
        $this->userModel = new User();
        session_start();
    }
    
    public function register($data) {
        try {
            // Validate input
            $errors = $this->validateRegistration($data);
            if (!empty($errors)) {
                return ['success' => false, 'errors' => $errors];
            }
            
            // Check if user already exists
            if ($this->userModel->findByUsername($data['username'])) {
                return ['success' => false, 'errors' => ['username' => 'Username already exists']];
            }
            
            if ($this->userModel->findByEmail($data['email'])) {
                return ['success' => false, 'errors' => ['email' => 'Email already exists']];
            }
            
            // Create user
            $userData = [
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'first_name' => $data['first_name'] ?? '',
                'last_name' => $data['last_name'] ?? '',
                'bio' => $data['bio'] ?? ''
            ];
            
            $user = $this->userModel->create($userData);
            
            if ($user) {
                $this->loginUser($user);
                return ['success' => true, 'user' => $user];
            }
            
            return ['success' => false, 'errors' => ['general' => 'Registration failed']];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Registration failed: ' . $e->getMessage()]];
        }
    }
    
    public function login($data) {
        try {
            // Validate input
            if (empty($data['username']) || empty($data['password'])) {
                return ['success' => false, 'errors' => ['general' => 'Username and password are required']];
            }
            
            // Authenticate user
            $user = $this->userModel->authenticate($data['username'], $data['password']);
            
            if ($user) {
                $this->loginUser($user);
                return ['success' => true, 'user' => $user];
            }
            
            return ['success' => false, 'errors' => ['general' => 'Invalid username or password']];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Login failed: ' . $e->getMessage()]];
        }
    }
    
    public function logout() {
        // Update user status to offline
        if (isset($_SESSION['user_id'])) {
            $this->userModel->setOnlineStatus($_SESSION['user_id'], 'offline');
        }
        
        // Clear session
        session_destroy();
        
        return ['success' => true];
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function getCurrentUser() {
        if ($this->isLoggedIn()) {
            return $this->userModel->findById($_SESSION['user_id']);
        }
        return null;
    }
    
    public function updateProfile($data) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'errors' => ['general' => 'Not authenticated']];
        }
        
        try {
            $userId = $_SESSION['user_id'];
            $updateData = [];
            
            // Only update provided fields
            if (isset($data['first_name'])) $updateData['first_name'] = $data['first_name'];
            if (isset($data['last_name'])) $updateData['last_name'] = $data['last_name'];
            if (isset($data['bio'])) $updateData['bio'] = $data['bio'];
            if (isset($data['password']) && !empty($data['password'])) {
                $updateData['password'] = $data['password'];
            }
            
            if (empty($updateData)) {
                return ['success' => false, 'errors' => ['general' => 'No data to update']];
            }
            
            $result = $this->userModel->updateProfile($userId, $updateData);
            
            if ($result) {
                $user = $this->userModel->findById($userId);
                return ['success' => true, 'user' => $user];
            }
            
            return ['success' => false, 'errors' => ['general' => 'Profile update failed']];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Profile update failed: ' . $e->getMessage()]];
        }
    }
    
    public function uploadAvatar($file) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'errors' => ['general' => 'Not authenticated']];
        }
        
        try {
            $userId = $_SESSION['user_id'];
            
            // Validate file
            $errors = $this->validateAvatar($file);
            if (!empty($errors)) {
                return ['success' => false, 'errors' => $errors];
            }
            
            // Create upload directory if it doesn't exist
            $uploadDir = __DIR__ . '/../../public/uploads/avatars/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'avatar_' . $userId . '_' . time() . '.' . $extension;
            $filepath = $uploadDir . $filename;
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                $avatarPath = '/uploads/avatars/' . $filename;
                
                $result = $this->userModel->updateAvatar($userId, $avatarPath);
                
                if ($result) {
                    $user = $this->userModel->findById($userId);
                    return ['success' => true, 'user' => $user];
                }
            }
            
            return ['success' => false, 'errors' => ['general' => 'Avatar upload failed']];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Avatar upload failed: ' . $e->getMessage()]];
        }
    }
    
    private function loginUser($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        
        // Set user as online
        $this->userModel->setOnlineStatus($user['id'], 'online');
    }
    
    private function validateRegistration($data) {
        $errors = [];
        
        if (empty($data['username'])) {
            $errors['username'] = 'Username is required';
        } elseif (strlen($data['username']) < 3) {
            $errors['username'] = 'Username must be at least 3 characters';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $data['username'])) {
            $errors['username'] = 'Username can only contain letters, numbers, and underscores';
        }
        
        if (empty($data['email'])) {
            $errors['email'] = 'Email is required';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email format';
        }
        
        if (empty($data['password'])) {
            $errors['password'] = 'Password is required';
        } elseif (strlen($data['password']) < 6) {
            $errors['password'] = 'Password must be at least 6 characters';
        }
        
        if (isset($data['confirm_password']) && $data['password'] !== $data['confirm_password']) {
            $errors['confirm_password'] = 'Passwords do not match';
        }
        
        return $errors;
    }
    
    private function validateAvatar($file) {
        $errors = [];
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors['avatar'] = 'File upload failed';
            return $errors;
        }
        
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!in_array($file['type'], $allowedTypes)) {
            $errors['avatar'] = 'Only JPG, PNG, and GIF files are allowed';
        }
        
        $maxSize = 5 * 1024 * 1024; // 5MB
        if ($file['size'] > $maxSize) {
            $errors['avatar'] = 'File size must be less than 5MB';
        }
        
        return $errors;
    }
}
