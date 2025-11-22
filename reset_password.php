<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$error = '';
$success = '';
$validToken = false;
$user = null;

$token = $_GET['token'] ?? '';

if (!empty($token)) {
    $user = $auth->verifyResetToken($token);
    if ($user) {
        $validToken = true;
    } else {
        $error = 'Link đặt lại mật khẩu không hợp lệ hoặc đã hết hạn';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request';
    } else {
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (empty($password) || empty($confirmPassword)) {
            $error = 'Vui lòng nhập đầy đủ thông tin';
        } elseif ($password !== $confirmPassword) {
            $error = 'Mật khẩu xác nhận không khớp';
        } else {
            $passwordErrors = $auth->validatePassword($password);
            if (!empty($passwordErrors)) {
                $error = implode('<br>', $passwordErrors);
            } else {
                if ($auth->changePassword($user['id'], $password)) {
                    logActivity($user['id'], 'password_reset', 'Password reset successfully');
                    $success = 'Đặt lại mật khẩu thành công. Vui lòng đăng nhập.';
                    $validToken = false;
                } else {
                    $error = 'Có lỗi xảy ra. Vui lòng thử lại.';
                }
            }
        }
    }
}

$pageTitle = 'Đặt lại mật khẩu - IntraHub';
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
    <div class="min-h-screen flex items-center justify-center py-12 px-4">
        <div class="max-w-md w-full">
            <div class="text-center mb-8">
                <h1 class="text-4xl font-bold text-blue-600 mb-2">IntraHub</h1>
                <p class="text-gray-600">Đặt lại mật khẩu</p>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-8">
                <?php if ($error): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        <?php echo $success; ?>
                    </div>
                    <a href="/intrahub/index.php" class="block w-full text-center bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700">
                        Đăng nhập
                    </a>
                <?php elseif ($validToken): ?>
                    <form method="POST" class="space-y-6">
                        <?php echo csrfField(); ?>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Tài khoản: <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                            </label>
                        </div>
                        
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                                Mật khẩu mới
                            </label>
                            <input type="password" id="password" name="password" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">
                                Xác nhận mật khẩu
                            </label>
                            <input type="password" id="confirm_password" name="confirm_password" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div class="bg-gray-50 p-3 rounded text-xs text-gray-600">
                            <p class="font-semibold mb-1">Yêu cầu mật khẩu:</p>
                            <ul class="list-disc list-inside space-y-1">
                                <li>Tối thiểu <?php echo $auth->getSetting('password_min_length', 8); ?> ký tự</li>
                                <?php if ($auth->getSetting('password_require_uppercase', 1) == 1): ?>
                                    <li>Ít nhất 1 chữ hoa</li>
                                <?php endif; ?>
                                <?php if ($auth->getSetting('password_require_lowercase', 1) == 1): ?>
                                    <li>Ít nhất 1 chữ thường</li>
                                <?php endif; ?>
                                <?php if ($auth->getSetting('password_require_number', 1) == 1): ?>
                                    <li>Ít nhất 1 chữ số</li>
                                <?php endif; ?>
                                <?php if ($auth->getSetting('password_require_special', 1) == 1): ?>
                                    <li>Ít nhất 1 ký tự đặc biệt</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        
                        <button type="submit" class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700">
                            Đặt lại mật khẩu
                        </button>
                    </form>
                <?php else: ?>
                    <a href="/intrahub/index.php" class="block w-full text-center bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700">
                        Quay lại đăng nhập
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>