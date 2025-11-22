<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

// Xử lý actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid request');
    } else {
        $action = $_POST['action'] ?? '';
        
        // Thêm user mới
        if ($action === 'create' && isset($_POST['username'])) {
            $username = cleanInput($_POST['username']);
            $email = cleanInput($_POST['email']);
            $password = $_POST['password'];
            $role = cleanInput($_POST['role']);
            
            $errors = $auth->validatePassword($password);
            if (!empty($errors)) {
                setFlashMessage('error', implode(', ', $errors));
            } elseif (empty($username) || empty($email)) {
                setFlashMessage('error', 'Vui lòng nhập đầy đủ thông tin');
            } else {
                $stmt = $db->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
                try {
                    $stmt->execute([
                        $username,
                        $email,
                        password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                        $role
                    ]);
                    logActivity($_SESSION['user_id'], 'user_created', "Created user: $username");
                    setFlashMessage('success', 'Tạo user thành công');
                } catch (PDOException $e) {
                    setFlashMessage('error', 'Username hoặc email đã tồn tại');
                }
            }
        }
        
        // Cập nhật user
        if ($action === 'update' && isset($_POST['user_id'])) {
            $userId = (int)$_POST['user_id'];
            $email = cleanInput($_POST['email']);
            $role = cleanInput($_POST['role']);
            $isActive = isset($_POST['is_active']) ? 1 : 0;
            
            $stmt = $db->prepare("UPDATE users SET email = ?, role = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$email, $role, $isActive, $userId]);
            
            logActivity($_SESSION['user_id'], 'user_updated', "Updated user ID: $userId");
            setFlashMessage('success', 'Cập nhật user thành công');
        }
        
        // Reset mật khẩu
        if ($action === 'reset_password' && isset($_POST['user_id'])) {
            $userId = (int)$_POST['user_id'];
            $newPassword = $_POST['new_password'];
            
            $errors = $auth->validatePassword($newPassword);
            if (!empty($errors)) {
                setFlashMessage('error', implode(', ', $errors));
            } else {
                $auth->changePassword($userId, $newPassword);
                logActivity($_SESSION['user_id'], 'password_reset_admin', "Reset password for user ID: $userId");
                setFlashMessage('success', 'Reset mật khẩu thành công');
            }
        }
        
        // Xóa user
        if ($action === 'delete' && isset($_POST['user_id'])) {
            $userId = (int)$_POST['user_id'];
            if ($userId !== $_SESSION['user_id']) {
                $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                logActivity($_SESSION['user_id'], 'user_deleted', "Deleted user ID: $userId");
                setFlashMessage('success', 'Xóa user thành công');
            } else {
                setFlashMessage('error', 'Không thể xóa chính mình');
            }
        }
        
        // Cập nhật phân quyền
        if ($action === 'update_permissions' && isset($_POST['user_id'])) {
            $userId = (int)$_POST['user_id'];
            $groupIds = $_POST['group_ids'] ?? [];
            
            // Xóa quyền cũ
            $stmt = $db->prepare("DELETE FROM user_permissions WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            // Thêm quyền mới
            if (!empty($groupIds)) {
                $stmt = $db->prepare("INSERT INTO user_permissions (user_id, group_id) VALUES (?, ?)");
                foreach ($groupIds as $groupId) {
                    $stmt->execute([$userId, (int)$groupId]);
                }
            }
            
            logActivity($_SESSION['user_id'], 'permissions_updated', "Updated permissions for user ID: $userId");
            setFlashMessage('success', 'Cập nhật phân quyền thành công');
        }
        
        redirect('/intrahub/admin/users.php');
    }
}

// Lấy danh sách users
$users = $db->query("
    SELECT u.*, 
           COUNT(DISTINCT up.group_id) as permissions_count,
           MAX(l.created_at) as last_activity
    FROM users u
    LEFT JOIN user_permissions up ON u.id = up.user_id
    LEFT JOIN logs l ON u.id = l.user_id
    GROUP BY u.id
    ORDER BY u.created_at DESC
")->fetchAll();

// Lấy danh sách nhóm cho phân quyền
$groups = $db->query("SELECT id, name FROM link_groups ORDER BY name")->fetchAll();

$pageTitle = 'Quản lý Users - IntraHub';
include '../includes/header.php';
?>

<div class="flex min-h-screen">
    <!-- Sidebar -->
    <div class="w-64 bg-white shadow-lg">
        <div class="p-4">
            <h2 class="text-lg font-bold text-gray-800 mb-4">Quản trị viên</h2>
            <nav class="space-y-1">
                <a href="/intrahub/admin/index.php" class="sidebar-link flex items-center px-4 py-2 rounded-md">
                    <span class="ml-3">Dashboard</span>
                </a>
                <a href="/intrahub/admin/users.php" class="sidebar-link active flex items-center px-4 py-2 rounded-md">
                    <span class="ml-3">Quản lý User</span>
                </a>
                <a href="/intrahub/admin/links.php" class="sidebar-link flex items-center px-4 py-2 rounded-md">
                    <span class="ml-3">Quản lý Link</span>
                </a>
                <a href="/intrahub/admin/settings.php" class="sidebar-link flex items-center px-4 py-2 rounded-md">
                    <span class="ml-3">Cài đặt</span>
                </a>
            </nav>
        </div>
    </div>

    <!-- Main Content -->
    <div class="flex-1 p-8">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold text-gray-800">Quản lý Users</h1>
            <button onclick="openModal('createModal')" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                + Thêm User
            </button>
        </div>
        
        <?php displayFlashMessage(); ?>
        
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Username</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Role</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Trạng thái</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Quyền</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="font-medium text-gray-900"><?php echo htmlspecialchars($user['username']); ?></div>
                            <div class="text-sm text-gray-500">Tạo: <?php echo formatDate($user['created_at']); ?></div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <?php echo htmlspecialchars($user['email']); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php if ($user['role'] === 'admin'): ?>
                                <span class="px-2 py-1 text-xs rounded-full bg-purple-100 text-purple-800">Admin</span>
                            <?php else: ?>
                                <span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-800">User</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php if ($user['is_active']): ?>
                                <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Active</span>
                            <?php else: ?>
                                <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <span class="text-blue-600"><?php echo $user['permissions_count']; ?> nhóm</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm space-x-2">
                            <button onclick="editUser(<?php echo htmlspecialchars(json_encode($user)); ?>)" 
                                    class="text-blue-600 hover:text-blue-800">Sửa</button>
                            <button onclick="managePermissions(<?php echo $user['id']; ?>)" 
                                    class="text-green-600 hover:text-green-800">Phân quyền</button>
                            <button onclick="resetPassword(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')" 
                                    class="text-orange-600 hover:text-orange-800">Reset PW</button>
                            <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                            <button onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')" 
                                    class="text-red-600 hover:text-red-800">Xóa</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Thêm User -->
<div id="createModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
        <h2 class="text-2xl font-bold mb-4">Thêm User Mới</h2>
        <form method="POST" class="space-y-4">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="create">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                <input type="text" name="username" required class="w-full px-3 py-2 border rounded-md">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                <input type="email" name="email" required class="w-full px-3 py-2 border rounded-md">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Mật khẩu</label>
                <input type="password" name="password" required class="w-full px-3 py-2 border rounded-md">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                <select name="role" class="w-full px-3 py-2 border rounded-md">
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            
            <div class="flex justify-end space-x-2 mt-6">
                <button type="button" onclick="closeModal('createModal')" class="px-4 py-2 border rounded-md hover:bg-gray-50">Hủy</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Tạo</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Sửa User -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
        <h2 class="text-2xl font-bold mb-4">Sửa User</h2>
        <form method="POST" class="space-y-4">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="user_id" id="edit_user_id">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                <input type="text" id="edit_username" readonly class="w-full px-3 py-2 border rounded-md bg-gray-100">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                <input type="email" name="email" id="edit_email" required class="w-full px-3 py-2 border rounded-md">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                <select name="role" id="edit_role" class="w-full px-3 py-2 border rounded-md">
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            
            <div>
                <label class="flex items-center">
                    <input type="checkbox" name="is_active" id="edit_is_active" class="mr-2">
                    <span class="text-sm text-gray-700">Kích hoạt tài khoản</span>
                </label>
            </div>
            
            <div class="flex justify-end space-x-2 mt-6">
                <button type="button" onclick="closeModal('editModal')" class="px-4 py-2 border rounded-md hover:bg-gray-50">Hủy</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Cập nhật</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Phân quyền -->
<div id="permissionsModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4 max-h-screen overflow-y-auto">
        <h2 class="text-2xl font-bold mb-4">Phân quyền User</h2>
        <form method="POST" class="space-y-4">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="update_permissions">
            <input type="hidden" name="user_id" id="perm_user_id">
            
            <div class="space-y-2">
                <?php foreach ($groups as $group): ?>
                <label class="flex items-center p-2 hover:bg-gray-50 rounded">
                    <input type="checkbox" name="group_ids[]" value="<?php echo $group['id']; ?>" class="mr-3 perm-checkbox">
                    <span><?php echo htmlspecialchars($group['name']); ?></span>
                </label>
                <?php endforeach; ?>
            </div>
            
            <div class="flex justify-end space-x-2 mt-6">
                <button type="button" onclick="closeModal('permissionsModal')" class="px-4 py-2 border rounded-md hover:bg-gray-50">Hủy</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Lưu</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Reset Password -->
<div id="resetPasswordModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
        <h2 class="text-2xl font-bold mb-4">Reset Mật khẩu</h2>
        <p class="text-gray-600 mb-4">User: <strong id="reset_username"></strong></p>
        <form method="POST" class="space-y-4">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="user_id" id="reset_user_id">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Mật khẩu mới</label>
                <input type="password" name="new_password" required class="w-full px-3 py-2 border rounded-md">
            </div>
            
            <div class="flex justify-end space-x-2 mt-6">
                <button type="button" onclick="closeModal('resetPasswordModal')" class="px-4 py-2 border rounded-md hover:bg-gray-50">Hủy</button>
                <button type="submit" class="px-4 py-2 bg-orange-600 text-white rounded-md hover:bg-orange-700">Reset</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(modalId) {
    document.getElementById(modalId).classList.remove('hidden');
    document.getElementById(modalId).classList.add('flex');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.add('hidden');
    document.getElementById(modalId).classList.remove('flex');
}

function editUser(user) {
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_username').value = user.username;
    document.getElementById('edit_email').value = user.email;
    document.getElementById('edit_role').value = user.role;
    document.getElementById('edit_is_active').checked = user.is_active == 1;
    openModal('editModal');
}

function managePermissions(userId) {
    document.getElementById('perm_user_id').value = userId;
    
    // Clear all checkboxes
    document.querySelectorAll('.perm-checkbox').forEach(cb => cb.checked = false);
    
    // Load current permissions
    fetch(`/intrahub/admin/get_permissions.php?user_id=${userId}`)
        .then(r => r.json())
        .then(data => {
            data.forEach(groupId => {
                const checkbox = document.querySelector(`.perm-checkbox[value="${groupId}"]`);
                if (checkbox) checkbox.checked = true;
            });
        });
    
    openModal('permissionsModal');
}

function resetPassword(userId, username) {
    document.getElementById('reset_user_id').value = userId;
    document.getElementById('reset_username').textContent = username;
    openModal('resetPasswordModal');
}

function deleteUser(userId, username) {
    if (confirm(`Bạn có chắc muốn xóa user "${username}"?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="user_id" value="${userId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php include '../includes/footer.php'; ?>