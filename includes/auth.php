<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

class Auth {
    private $db;
    private $settings;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->loadSettings();
        $this->checkSessionTimeout();
    }
    
    private function loadSettings() {
        $stmt = $this->db->query("SELECT setting_key, setting_value FROM settings");
        $this->settings = [];
        while ($row = $stmt->fetch()) {
            $this->settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    
    public function getSetting($key, $default = null) {
        return $this->settings[$key] ?? $default;
    }
    
    public function updateSetting($key, $value) {
        $stmt = $this->db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
        return $stmt->execute([$value, $key]);
    }
    
    private function checkSessionTimeout() {
        if (isset($_SESSION['user_id'])) {
            $timeout = (int)$this->getSetting('session_timeout_minutes', 60) * 60;
            $lastActivity = $_SESSION['last_activity'] ?? 0;
            
            if (time() - $lastActivity > $timeout) {
                $this->logout();
                header('Location: /intrahub/index.php?error=session_expired');
                exit();
            }
            
            $_SESSION['last_activity'] = time();
        }
    }
    
    public function login($username, $password) {
        $username = cleanInput($username);
        
        // Lấy thông tin user
        $stmt = $this->db->prepare("
            SELECT id, username, email, password, role, is_active, 
                   failed_login_attempts, locked_until 
                   failed_login_attempts, locked_until, password_changed_at
            FROM users 
            WHERE username = ? OR email = ?
        ");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if (!$user) {
            logActivity(null, 'login_failed', "Failed login attempt for: $username");
            return ['success' => false, 'message' => 'Tên đăng nhập hoặc mật khẩu không đúng'];
        }
        
        // Kiểm tra tài khoản bị khóa
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $remaining = ceil((strtotime($user['locked_until']) - time()) / 60);
            logActivity($user['id'], 'login_blocked', "Account locked, attempted login");
            return ['success' => false, 'message' => "Tài khoản bị khóa. Thử lại sau $remaining phút"];
        }
        
        // Kiểm tra tài khoản active
        if (!$user['is_active']) {
            logActivity($user['id'], 'login_failed', "Inactive account login attempt");
            return ['success' => false, 'message' => 'Tài khoản đã bị vô hiệu hóa'];
        }
        
        // Kiểm tra mật khẩu
        if (!password_verify($password, $user['password'])) {
            $this->handleFailedLogin($user['id']);
            logActivity($user['id'], 'login_failed', "Wrong password");
            return ['success' => false, 'message' => 'Tên đăng nhập hoặc mật khẩu không đúng'];
        }
        
        // Kiểm tra mật khẩu hết hạn
        $expiryDays = (int)$this->getSetting('password_expiry_days', 90);
        if ($expiryDays > 0) {
            $passwordAge = (time() - strtotime($user['password_changed_at'])) / 86400;
            if ($passwordAge > $expiryDays) {
                $_SESSION['temp_user_id'] = $user['id'];
                $_SESSION['require_password_change'] = true;
                return ['success' => false, 'message' => 'Mật khẩu đã hết hạn. Vui lòng đổi mật khẩu', 'require_change' => true];
            }
        }
        
        // Đăng nhập thành công
        $this->createSession($user);
        $this->resetFailedAttempts($user['id']);
        $this->updatePasswordChangedAt($user['id']);
        
        logActivity($user['id'], 'login_success', "User logged in");
        
        return ['success' => true, 'role' => $user['role']];
    }
    
    private function handleFailedLogin($userId) {
        $maxAttempts = (int)$this->getSetting('max_login_attempts', 5);
        $lockoutMinutes = (int)$this->getSetting('lockout_duration_minutes', 30);
        
        $stmt = $this->db->prepare("
            UPDATE users 
            SET failed_login_attempts = failed_login_attempts + 1 
            WHERE id = ?
        ");
        $stmt->execute([$userId]);
        
        $stmt = $this->db->prepare("SELECT failed_login_attempts FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $attempts = $stmt->fetchColumn();
        
        if ($attempts >= $maxAttempts) {
            $lockUntil = date('Y-m-d H:i:s', time() + ($lockoutMinutes * 60));
            $stmt = $this->db->prepare("
                UPDATE users 
                SET locked_until = ?, failed_login_attempts = 0 
                WHERE id = ?
            ");
            $stmt->execute([$lockUntil, $userId]);
        }
    }
    
    private function resetFailedAttempts($userId) {
        $stmt = $this->db->prepare("
            UPDATE users 
            SET failed_login_attempts = 0, 
                locked_until = NULL, 
                last_login = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$userId]);
    }
    
    private function updatePasswordChangedAt($userId) {
        $stmt = $this->db->prepare("
            UPDATE users
            SET password_changed_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$userId]);
    }

    private function createSession($user) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['last_activity'] = time();
        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
    }
    
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            logActivity($_SESSION['user_id'], 'logout', "User logged out");
        }
        
        $_SESSION = [];
        
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        
        session_destroy();
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function isAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }
    
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: /intrahub/index.php');
            exit();
        }
    }
    
    public function requireAdmin() {
        $this->requireLogin();
        if (!$this->isAdmin()) {
            header('Location: /intrahub/user/index.php');
            exit();
        }
    }
    
    public function validatePassword($password) {
        $errors = [];
        
        $minLength = (int)$this->getSetting('password_min_length', 8);
        if (strlen($password) < $minLength) {
            $errors[] = "Mật khẩu phải có ít nhất $minLength ký tự";
        }
        
        if ($this->getSetting('password_require_uppercase', 1) == 1) {
            if (!preg_match('/[A-Z]/', $password)) {
                $errors[] = "Mật khẩu phải chứa ít nhất 1 chữ hoa";
            }
        }
        
        if ($this->getSetting('password_require_lowercase', 1) == 1) {
            if (!preg_match('/[a-z]/', $password)) {
                $errors[] = "Mật khẩu phải chứa ít nhất 1 chữ thường";
            }
        }
        
        if ($this->getSetting('password_require_number', 1) == 1) {
            if (!preg_match('/[0-9]/', $password)) {
                $errors[] = "Mật khẩu phải chứa ít nhất 1 chữ số";
            }
        }
        
        if ($this->getSetting('password_require_special', 1) == 1) {
            if (!preg_match('/[^A-Za-z0-9]/', $password)) {
                $errors[] = "Mật khẩu phải chứa ít nhất 1 ký tự đặc biệt";
            }
        }
        
        return $errors;
    }
    
    public function changePassword($userId, $newPassword) {
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $this->db->prepare("
            UPDATE users 
            SET password = ?, 
                password_changed_at = NOW(),
                reset_token = NULL,
                reset_token_expires = NULL
            WHERE id = ?
        ");
        return $stmt->execute([$hashedPassword, $userId]);
    }
    
    public function generateResetToken($email) {
        $email = cleanInput($email);
        
        $stmt = $this->db->prepare("SELECT id, username FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return false;
        }
        
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 3600); // 1 giờ
        
        $stmt = $this->db->prepare("
            UPDATE users 
            SET reset_token = ?, reset_token_expires = ? 
            WHERE id = ?
        ");
        $stmt->execute([$token, $expires, $user['id']]);
        
        logActivity($user['id'], 'password_reset_requested', "Reset token generated");
        
        return $token;
    }
    
    public function verifyResetToken($token) {
        $stmt = $this->db->prepare("
            SELECT id, username, email 
            FROM users 
            WHERE reset_token = ? 
            AND reset_token_expires > NOW()
        ");
        $stmt->execute([$token]);
        return $stmt->fetch();
    }
}
?>