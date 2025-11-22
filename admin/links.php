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
        
        // Thêm nhóm link
        if ($action === 'create_group') {
            $name = cleanInput($_POST['name']);
            $description = cleanInput($_POST['description']);
            $displayOrder = (int)($_POST['display_order'] ?? 0);
            
            if (empty($name)) {
                setFlashMessage('error', 'Vui lòng nhập tên nhóm');
            } else {
                $stmt = $db->prepare("INSERT INTO link_groups (name, description, display_order) VALUES (?, ?, ?)");
                $stmt->execute([$name, $description, $displayOrder]);
                logActivity($_SESSION['user_id'], 'group_created', "Created group: $name");
                setFlashMessage('success', 'Tạo nhóm thành công');
            }
        }
        
        // Cập nhật nhóm
        if ($action === 'update_group') {
            $groupId = (int)$_POST['group_id'];
            $name = cleanInput($_POST['name']);
            $description = cleanInput($_POST['description']);
            $displayOrder = (int)($_POST['display_order'] ?? 0);
            
            $stmt = $db->prepare("UPDATE link_groups SET name = ?, description = ?, display_order = ? WHERE id = ?");
            $stmt->execute([$name, $description, $displayOrder, $groupId]);
            logActivity($_SESSION['user_id'], 'group_updated', "Updated group ID: $groupId");
            setFlashMessage('success', 'Cập nhật nhóm thành công');
        }
        
        // Xóa nhóm
        if ($action === 'delete_group') {
            $groupId = (int)$_POST['group_id'];
            $stmt = $db->prepare("DELETE FROM link_groups WHERE id = ?");
            $stmt->execute([$groupId]);
            logActivity($_SESSION['user_id'], 'group_deleted', "Deleted group ID: $groupId");
            setFlashMessage('success', 'Xóa nhóm thành công');
        }
        
        // Thêm link
        if ($action === 'create_link') {
            $groupId = (int)$_POST['group_id'];
            $name = cleanInput($_POST['name']);
            $url = cleanInput($_POST['url']);
            $description = cleanInput($_POST['description']);
            $icon = cleanInput($_POST['icon']);
            $displayOrder = (int)($_POST['display_order'] ?? 0);
            $isActive = isset($_POST['is_active']) ? 1 : 0;
            
            if (empty($name) || empty($url)) {
                setFlashMessage('error', 'Vui lòng nhập đầy đủ thông tin');
            } elseif (!isValidUrl($url)) {
                setFlashMessage('error', 'URL không hợp lệ');
            } else {
                $stmt = $db->prepare("INSERT INTO links (group_id, name, url, description, icon, display_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$groupId, $name, $url, $description, $icon, $displayOrder, $isActive]);
                logActivity($_SESSION['user_id'], 'link_created', "Created link: $name");
                setFlashMessage('success', 'Tạo link thành công');
            }
        }
        
        // Cập nhật link
        if ($action === 'update_link') {
            $linkId = (int)$_POST['link_id'];
            $groupId = (int)$_POST['group_id'];
            $name = cleanInput($_POST['name']);
            $url = cleanInput($_POST['url']);
            $description = cleanInput($_POST['description']);
            $icon = cleanInput($_POST['icon']);
            $displayOrder = (int)($_POST['display_order'] ?? 0);
            $isActive = isset($_POST['is_active']) ? 1 : 0;
            
            if (!isValidUrl($url)) {
                setFlashMessage('error', 'URL không hợp lệ');
            } else {
                $stmt = $db->prepare("UPDATE links SET group_id = ?, name = ?, url = ?, description = ?, icon = ?, display_order = ?, is_active = ? WHERE id = ?");
                $stmt->execute([$groupId, $name, $url, $description, $icon, $displayOrder, $isActive, $linkId]);
                logActivity($_SESSION['user_id'], 'link_updated', "Updated link ID: $linkId");
                setFlashMessage('success', 'Cập nhật link thành công');
            }
        }
        
        // Xóa link
        if ($action === 'delete_link') {
            $linkId = (int)$_POST['link_id'];
            $stmt = $db->prepare("DELETE FROM links WHERE id = ?");
            $stmt->execute([$linkId]);
            logActivity($_SESSION['user_id'], 'link_deleted', "Deleted link ID: $linkId");
            setFlashMessage('success', 'Xóa link thành công');
        }
        
        redirect('/intrahub/admin/links.php');
    }
}

// Lấy danh sách nhóm và links
$groups = $db->query("
    SELECT g.*, COUNT(l.id) as link_count 
    FROM link_groups g 
    LEFT JOIN links l ON g.id = l.group_id 
    GROUP BY g.id 
    ORDER BY g.display_order, g.name
")->fetchAll();

$links = $db->query("
    SELECT l.*, g.name as group_name 
    FROM links l 
    JOIN link_groups g ON l.group_id = g.id 
    ORDER BY l.group_id, l.display_order, l.name
")->fetchAll();

$pageTitle = 'Quản lý Links - IntraHub';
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
                <a href="/intrahub/admin/users.php" class="sidebar-link flex items-center px-4 py-2 rounded-md">
                    <span class="ml-3">Quản lý User</span>
                </a>
                <a href="/intrahub/admin/links.php" class="sidebar-link active flex items-center px-4 py-2 rounded-md">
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
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-4">Quản lý Links</h1>
            
            <div class="flex space-x-4">
                <button onclick="openModal('createGroupModal')" class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-700">
                    + Thêm Nhóm
                </button>
                <button onclick="openModal('createLinkModal')" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                    + Thêm Link
                </button>
            </div>
        </div>
        
        <?php displayFlashMessage(); ?>
        
        <!-- Tabs -->
        <div class="mb-6 border-b">
            <button onclick="showTab('groups')" id="groupsTab" class="px-6 py-3 font-semibold text-purple-600 border-b-2 border-purple-600">
                Nhóm Links (<?php echo count($groups); ?>)
            </button>
            <button onclick="showTab('links')" id="linksTab" class="px-6 py-3 font-semibold text-gray-600">
                Tất cả Links (<?php echo count($links); ?>)
            </button>
        </div>
        
        <!-- Groups Tab -->
        <div id="groupsContent" class="space-y-4">
            <?php foreach ($groups as $group): ?>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex justify-between items-start">
                    <div class="flex-1">
                        <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($group['name']); ?></h3>
                        <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($group['description']); ?></p>
                        <div class="mt-2 flex items-center space-x-4 text-sm text-gray-500">
                            <span>Thứ tự: <?php echo $group['display_order']; ?></span>
                            <span>Số links: <?php echo $group['link_count']; ?></span>
                        </div>
                    </div>
                    <div class="flex space-x-2">
                        <button onclick="editGroup(<?php echo htmlspecialchars(json_encode($group)); ?>)" 
                                class="text-blue-600 hover:text-blue-800 px-3 py-1 border rounded">Sửa</button>
                        <button onclick="deleteGroup(<?php echo $group['id']; ?>, '<?php echo htmlspecialchars($group['name']); ?>')" 
                                class="text-red-600 hover:text-red-800 px-3 py-1 border rounded">Xóa</button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($groups)): ?>
                <div class="bg-white rounded-lg shadow p-12 text-center">
                    <p class="text-gray-500">Chưa có nhóm nào. Hãy tạo nhóm đầu tiên!</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Links Tab -->
        <div id="linksContent" class="hidden">
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tên Link</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">URL</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nhóm</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Trạng thái</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($links as $link): ?>
                        <tr>
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-gray-100 rounded flex items-center justify-center mr-3">
                                        <span class="text-xs text-gray-500"><?php echo strtoupper(substr($link['name'], 0, 2)); ?></span>
                                    </div>
                                    <div>
                                        <div class="font-medium text-gray-900"><?php echo htmlspecialchars($link['name']); ?></div>
                                        <div class="text-sm text-gray-500"><?php echo htmlspecialchars($link['description']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-blue-600">
                                <a href="<?php echo htmlspecialchars($link['url']); ?>" target="_blank" class="hover:underline">
                                    <?php echo htmlspecialchars(substr($link['url'], 0, 50)); ?>...
                                </a>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <span class="px-2 py-1 rounded-full bg-purple-100 text-purple-800">
                                    <?php echo htmlspecialchars($link['group_name']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <?php if ($link['is_active']): ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Active</span>
                                <?php else: ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-sm space-x-2">
                                <button onclick='editLink(<?php echo json_encode($link); ?>)' 
                                        class="text-blue-600 hover:text-blue-800">Sửa</button>
                                <button onclick="deleteLink(<?php echo $link['id']; ?>, '<?php echo htmlspecialchars($link['name']); ?>')" 
                                        class="text-red-600 hover:text-red-800">Xóa</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if (empty($links)): ?>
                    <div class="p-12 text-center">
                        <p class="text-gray-500">Chưa có link nào. Hãy tạo link đầu tiên!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Thêm Nhóm -->
<div id="createGroupModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
        <h2 class="text-2xl font-bold mb-4">Thêm Nhóm Link</h2>
        <form method="POST" class="space-y-4">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="create_group">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Tên nhóm</label>
                <input type="text" name="name" required class="w-full px-3 py-2 border rounded-md">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Mô tả</label>
                <textarea name="description" rows="3" class="w-full px-3 py-2 border rounded-md"></textarea>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Thứ tự hiển thị</label>
                <input type="number" name="display_order" value="0" class="w-full px-3 py-2 border rounded-md">
            </div>
            
            <div class="flex justify-end space-x-2 mt-6">
                <button type="button" onclick="closeModal('createGroupModal')" class="px-4 py-2 border rounded-md hover:bg-gray-50">Hủy</button>
                <button type="submit" class="px-4 py-2 bg-purple-600 text-white rounded-md hover:bg-purple-700">Tạo</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Sửa Nhóm -->
<div id="editGroupModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
        <h2 class="text-2xl font-bold mb-4">Sửa Nhóm Link</h2>
        <form method="POST" class="space-y-4">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="update_group">
            <input type="hidden" name="group_id" id="edit_group_id">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Tên nhóm</label>
                <input type="text" name="name" id="edit_group_name" required class="w-full px-3 py-2 border rounded-md">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Mô tả</label>
                <textarea name="description" id="edit_group_description" rows="3" class="w-full px-3 py-2 border rounded-md"></textarea>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Thứ tự hiển thị</label>
                <input type="number" name="display_order" id="edit_group_order" class="w-full px-3 py-2 border rounded-md">
            </div>
            
            <div class="flex justify-end space-x-2 mt-6">
                <button type="button" onclick="closeModal('editGroupModal')" class="px-4 py-2 border rounded-md hover:bg-gray-50">Hủy</button>
                <button type="submit" class="px-4 py-2 bg-purple-600 text-white rounded-md hover:bg-purple-700">Cập nhật</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Thêm Link -->
<div id="createLinkModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4 max-h-screen overflow-y-auto">
        <h2 class="text-2xl font-bold mb-4">Thêm Link</h2>
        <form method="POST" class="space-y-4">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="create_link">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Nhóm</label>
                <select name="group_id" required class="w-full px-3 py-2 border rounded-md">
                    <option value="">-- Chọn nhóm --</option>
                    <?php foreach ($groups as $group): ?>
                        <option value="<?php echo $group['id']; ?>"><?php echo htmlspecialchars($group['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Tên link</label>
                <input type="text" name="name" required class="w-full px-3 py-2 border rounded-md">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">URL</label>
                <input type="url" name="url" required placeholder="https://example.com" class="w-full px-3 py-2 border rounded-md">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Mô tả</label>
                <textarea name="description" rows="2" class="w-full px-3 py-2 border rounded-md"></textarea>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Icon</label>
                <input type="text" name="icon" value="link.svg" class="w-full px-3 py-2 border rounded-md">
                <p class="text-xs text-gray-500 mt-1">Tên file icon trong thư mục /assets/icon/</p>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Thứ tự hiển thị</label>
                <input type="number" name="display_order" value="0" class="w-full px-3 py-2 border rounded-md">
            </div>
            
            <div>
                <label class="flex items-center">
                    <input type="checkbox" name="is_active" checked class="mr-2">
                    <span class="text-sm text-gray-700">Kích hoạt link</span>
                </label>
            </div>
            
            <div class="flex justify-end space-x-2 mt-6">
                <button type="button" onclick="closeModal('createLinkModal')" class="px-4 py-2 border rounded-md hover:bg-gray-50">Hủy</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Tạo</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Sửa Link -->
<div id="editLinkModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4 max-h-screen overflow-y-auto">
        <h2 class="text-2xl font-bold mb-4">Sửa Link</h2>
        <form method="POST" class="space-y-4">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="update_link">
            <input type="hidden" name="link_id" id="edit_link_id">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Nhóm</label>
                <select name="group_id" id="edit_link_group" required class="w-full px-3 py-2 border rounded-md">
                    <?php foreach ($groups as $group): ?>
                        <option value="<?php echo $group['id']; ?>"><?php echo htmlspecialchars($group['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Tên link</label>
                <input type="text" name="name" id="edit_link_name" required class="w-full px-3 py-2 border rounded-md">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">URL</label>
                <input type="url" name="url" id="edit_link_url" required class="w-full px-3 py-2 border rounded-md">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Mô tả</label>
                <textarea name="description" id="edit_link_description" rows="2" class="w-full px-3 py-2 border rounded-md"></textarea>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Icon</label>
                <input type="text" name="icon" id="edit_link_icon" class="w-full px-3 py-2 border rounded-md">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Thứ tự hiển thị</label>
                <input type="number" name="display_order" id="edit_link_order" class="w-full px-3 py-2 border rounded-md">
            </div>
            
            <div>
                <label class="flex items-center">
                    <input type="checkbox" name="is_active" id="edit_link_active" class="mr-2">
                    <span class="text-sm text-gray-700">Kích hoạt link</span>
                </label>
            </div>
            
            <div class="flex justify-end space-x-2 mt-6">
                <button type="button" onclick="closeModal('editLinkModal')" class="px-4 py-2 border rounded-md hover:bg-gray-50">Hủy</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Cập nhật</button>
            </div>
        </form>
    </div>
</div>

<script>
function showTab(tab) {
    const groupsTab = document.getElementById('groupsTab');
    const linksTab = document.getElementById('linksTab');
    const groupsContent = document.getElementById('groupsContent');
    const linksContent = document.getElementById('linksContent');
    
    if (tab === 'groups') {
        groupsTab.className = 'px-6 py-3 font-semibold text-purple-600 border-b-2 border-purple-600';
        linksTab.className = 'px-6 py-3 font-semibold text-gray-600';
        groupsContent.classList.remove('hidden');
        linksContent.classList.add('hidden');
    } else {
        groupsTab.className = 'px-6 py-3 font-semibold text-gray-600';
        linksTab.className = 'px-6 py-3 font-semibold text-blue-600 border-b-2 border-blue-600';
        groupsContent.classList.add('hidden');
        linksContent.classList.remove('hidden');
    }
}

function openModal(modalId) {
    document.getElementById(modalId).classList.remove('hidden');
    document.getElementById(modalId).classList.add('flex');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.add('hidden');
    document.getElementById(modalId).classList.remove('flex');
}

function editGroup(group) {
    document.getElementById('edit_group_id').value = group.id;
    document.getElementById('edit_group_name').value = group.name;
    document.getElementById('edit_group_description').value = group.description || '';
    document.getElementById('edit_group_order').value = group.display_order;
    openModal('editGroupModal');
}

function deleteGroup(groupId, groupName) {
    if (confirm(`Bạn có chắc muốn xóa nhóm "${groupName}"? Tất cả links trong nhóm cũng sẽ bị xóa.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="delete_group">
            <input type="hidden" name="group_id" value="${groupId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function editLink(link) {
    document.getElementById('edit_link_id').value = link.id;
    document.getElementById('edit_link_group').value = link.group_id;
    document.getElementById('edit_link_name').value = link.name;
    document.getElementById('edit_link_url').value = link.url;
    document.getElementById('edit_link_description').value = link.description || '';
    document.getElementById('edit_link_icon').value = link.icon;
    document.getElementById('edit_link_order').value = link.display_order;
    document.getElementById('edit_link_active').checked = link.is_active == 1;
    openModal('editLinkModal');
}

function deleteLink(linkId, linkName) {
    if (confirm(`Bạn có chắc muốn xóa link "${linkName}"?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="delete_link">
            <input type="hidden" name="link_id" value="${linkId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php include '../includes/footer.php'; ?>