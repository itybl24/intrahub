<?php
// CSRF Token
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrfField() {
    $token = generateCSRFToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

// Input Sanitization
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Logging
function logActivity($userId, $action, $details = '') {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            INSERT INTO logs (user_id, action, details, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $userId,
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    } catch (Exception $e) {
        error_log("Logging error: " . $e->getMessage());
    }
}

// URL Validation
function isValidUrl($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

// Email Validation
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Format Date
function formatDate($date) {
    return date('d/m/Y H:i', strtotime($date));
}

// Get User By ID
function getUserById($id) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// Redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Success/Error Messages
function setFlashMessage($type, $message) {
    $_SESSION['flash_message'] = ['type' => $type, 'message' => $message];
}

function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

function displayFlashMessage() {
    $message = getFlashMessage();
    if ($message) {
        $bgColor = $message['type'] === 'success' ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700';
        echo '<div class="' . $bgColor . ' border px-4 py-3 rounded relative mb-4" role="alert">';
        echo '<span class="block sm:inline">' . htmlspecialchars($message['message']) . '</span>';
        echo '</div>';
    }
}

// Icon Helper
function getIcon($name, $class = 'w-5 h-5') {
    $iconPath = __DIR__ . '/../assets/icon/' . $name;
    if (file_exists($iconPath)) {
        $svg = file_get_contents($iconPath);
        // Add class to SVG
        $svg = preg_replace('/<svg/', '<svg class="' . $class . '"', $svg, 1);
        return $svg;
    }
    return '<div class="' . $class . ' bg-gray-300 rounded"></div>';
}

// Pagination
function paginate($totalItems, $perPage = 20, $currentPage = 1) {
    $totalPages = ceil($totalItems / $perPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;
    
    return [
        'total_pages' => $totalPages,
        'current_page' => $currentPage,
        'offset' => $offset,
        'per_page' => $perPage,
        'total_items' => $totalItems
    ];
}

function paginationLinks($pagination, $url) {
    if ($pagination['total_pages'] <= 1) return '';
    
    $html = '<div class="flex justify-center items-center space-x-2 mt-6">';
    
    // Previous
    if ($pagination['current_page'] > 1) {
        $html .= '<a href="' . $url . '?page=' . ($pagination['current_page'] - 1) . '" class="px-3 py-2 bg-white border rounded hover:bg-gray-50">Trước</a>';
    }
    
    // Pages
    $start = max(1, $pagination['current_page'] - 2);
    $end = min($pagination['total_pages'], $pagination['current_page'] + 2);
    
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $pagination['current_page'] ? 'bg-blue-600 text-white' : 'bg-white hover:bg-gray-50';
        $html .= '<a href="' . $url . '?page=' . $i . '" class="px-3 py-2 border rounded ' . $active . '">' . $i . '</a>';
    }
    
    // Next
    if ($pagination['current_page'] < $pagination['total_pages']) {
        $html .= '<a href="' . $url . '?page=' . ($pagination['current_page'] + 1) . '" class="px-3 py-2 bg-white border rounded hover:bg-gray-50">Sau</a>';
    }
    
    $html .= '</div>';
    return $html;
}
?>