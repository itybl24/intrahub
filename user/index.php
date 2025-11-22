<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();

// Nếu đã đăng nhập, chuyển hướng
if ($auth->isLoggedIn()) {
    redirect($auth->isAdmin() ? '/intrahub/admin/index.php' : '/intrahub/user/index.php');
}

$error = '';
$success = '';

// Xử lý form đăng nhập
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request';
    } else {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            $error = 'Vui lòng nhập đầy đủ thông tin';
        } else {
            $result = $auth->login($username, $password);
            
            if ($result['success']) {
                redirect($result['role'] === 'admin' ? '/intrahub/admin/index.php' : '/intrahub/user/index.php');
            } else {
                $error = $result['message'];
            }
        }
    }
}

// Xử lý quên mật khẩu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['forgot_password'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request';
    } else {
        $email = $_POST['email'] ?? '';
        
        if (empty($email) || !isValidEmail($email)) {
            $error = 'Vui lòng nhập email hợp lệ';
        } else {
            $token = $auth->generateResetToken($email);
            if ($token) {
                $resetLink = "http://" . $_SERVER['HTTP_HOST'] . "/intrahub/reset_password.php?token=" . $token;
                $success = "Link đặt lại mật khẩu: <a href='$resetLink' class='text-blue-600 underline'>$resetLink</a><br>(Trong môi trường thực tế, link sẽ được gửi qua email)";
            } else {
                $error = 'Email không tồn tại hoặc tài khoản đã bị khóa';
            }
        }
    }
}

$pageTitle = 'Đăng nhập - IntraHub';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="/intrahub/assets/css/tailwind.min.css">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <div class="text-center">
                <h1 class="text-4xl font-bold text-blue-600 mb-2">IntraHub</h1>
                <p class="text-gray-600">Hệ thống quản lý liên kết nội bộ</p>
            </div>
            
            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error']) && $_GET['error'] === 'session_expired'): ?>
                <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">
                    Phiên làm việc đã hết hạn. Vui lòng đăng nhập lại.
                </div>
            <?php endif; ?>
            
            <div class="bg-white rounded-lg shadow-md p-8">
                <div class="mb-6 border-b">
                    <button onclick="showTab('login')" id="loginTab" class="px-4 py-2 font-semibold text-blue-600 border-b-2 border-blue-600">
                        Đăng nhập
                    </button>
                    <button onclick="showTab('forgot')" id="forgotTab" class="px-4 py-2 font-semibold text-gray-600">
                        Quên mật khẩu
                    </button>
                </div>
                
                <!-- Login Form -->
                <form method="POST" id="loginForm" class="space-y-6">
                    <?php echo csrfField(); ?>
                    
                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                            Tên đăng nhập hoặc Email
                        </label>
                        <input type="text" id="username" name="username" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                            Mật khẩu
                        </label>
                        <input type="password" id="password" name="password" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <button type="submit" name="login"
                            class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        Đăng nhập
                    </button>
                </form>
                
                <!-- Forgot Password Form -->
                <form method="POST" id="forgotForm" class="space-y-6 hidden">
                    <?php echo csrfField(); ?>
                    
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                            Email
                        </label>
                        <input type="email" id="email" name="email" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <button type="submit" name="forgot_password"
                            class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        Gửi link đặt lại mật khẩu
                    </button>
                </form>
            </div>
            
            <div class="text-center text-sm text-gray-600">
                <p>Tài khoản mặc định: admin / Admin@123</p>
            </div>
        </div>
    </div>
    
    <script>
        function showTab(tab) {
            const loginTab = document.getElementById('loginTab');
            const forgotTab = document.getElementById('forgotTab');
            const loginForm = document.getElementById('loginForm');
            const forgotForm = document.getElementById('forgotForm');
            
            if (tab === 'login') {
                loginTab.className = 'px-4 py-2 font-semibold text-blue-600 border-b-2 border-blue-600';
                forgotTab.className = 'px-4 py-2 font-semibold text-gray-600';
                loginForm.classList.remove('hidden');
                forgotForm.classList.add('hidden');
            } else {
                loginTab.className = 'px-4 py-2 font-semibold text-gray-600';
                forgotTab.className = 'px-4 py-2 font-semibold text-blue-600 border-b-2 border-blue-600';
                loginForm.classList.add('hidden');
                forgotForm.classList.remove('hidden');
            }
        }
    </script>
</body>
</html>