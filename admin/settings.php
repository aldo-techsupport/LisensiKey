<?php
$pageTitle = 'Pengaturan';
$currentPage = 'settings';
require_once __DIR__ . '/includes/header.php';
requireAuth();

$db = getDB();

$success = '';
$error = '';
$newKey = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    
    if ($action === 'generate_api_key') {
        $keyName = sanitize($_POST['key_name'] ?? 'API Key');
        if (empty($keyName)) $keyName = 'API Key';
        $apiKey = generateApiKey();
        $stmt = $db->prepare("INSERT INTO api_keys (api_key, name, created_by) VALUES (?, ?, ?)");
        $stmt->execute([$apiKey, $keyName, $_SESSION['admin_id']]);
        $newKey = $apiKey;
        $success = 'API Key baru berhasil dibuat!';
    }
    
    if ($action === 'delete_api_key') {
        $keyId = intval($_POST['key_id']);
        $db->prepare("DELETE FROM api_keys WHERE id = ?")->execute([$keyId]);
        $success = 'API Key berhasil dihapus';
    }
    
    if ($action === 'toggle_api_key') {
        $keyId = intval($_POST['key_id']);
        $db->prepare("UPDATE api_keys SET is_active = NOT is_active WHERE id = ?")->execute([$keyId]);
        $success = 'Status API Key berhasil diubah';
    }
    
    if ($action === 'update_profile') {
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $stmt = $db->prepare("UPDATE admins SET name = ?, email = ? WHERE id = ?");
        $stmt->execute([$name, $email, $_SESSION['admin_id']]);
        $_SESSION['admin_name'] = $name;
        $success = 'Profil berhasil diperbarui';
    }
    
    if ($action === 'change_password') {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        $stmt = $db->prepare("SELECT password FROM admins WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $adminData = $stmt->fetch();
        
        if (!password_verify($current, $adminData['password'])) {
            $error = 'Password saat ini salah';
        } elseif ($new !== $confirm) {
            $error = 'Password baru tidak cocok';
        } elseif (strlen($new) < 6) {
            $error = 'Password minimal 6 karakter';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $db->prepare("UPDATE admins SET password = ? WHERE id = ?")->execute([$hash, $_SESSION['admin_id']]);
            $success = 'Password berhasil diubah';
        }
    }
}

$stmt = $db->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

// Get all API keys
$apiKeys = $db->query("SELECT * FROM api_keys ORDER BY created_at DESC")->fetchAll();
?>

<?php if ($success): ?>
<div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4 text-sm" data-dismiss>
    <i class="fas fa-circle-check mr-2"></i><?= $success ?>
</div>
<?php endif; ?>
<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4 text-sm" data-dismiss>
    <i class="fas fa-circle-exclamation mr-2"></i><?= $error ?>
</div>
<?php endif; ?>

<?php if ($newKey): ?>
<div class="bg-yellow-50 border border-yellow-200 text-yellow-800 px-4 py-3 rounded-lg mb-4 text-sm">
    <i class="fas fa-triangle-exclamation mr-2"></i><strong>Simpan API Key ini sekarang!</strong> Key tidak akan ditampilkan lagi setelah halaman ini ditutup.
    <div class="mt-2 p-3 bg-white rounded border border-yellow-300 font-mono text-xs break-all select-all cursor-pointer" onclick="navigator.clipboard.writeText(this.textContent).then(()=>alert('Copied!'))"><?= $newKey ?></div>
</div>
<?php endif; ?>

<div class="max-w-2xl space-y-6">
    <!-- API Keys Management -->
    <div class="bg-white rounded-xl border border-gray-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-semibold text-gray-900"><i class="fas fa-key mr-2 text-primary-500"></i>API Keys</h3>
        </div>
        
        <!-- Generate new key -->
        <form method="POST" class="flex gap-3 mb-5">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="generate_api_key">
            <input type="text" name="key_name" placeholder="Nama key (mis: Mobile App)" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 outline-none">
            <button type="submit" class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg text-sm font-medium whitespace-nowrap transition-colors">
                <i class="fas fa-plus mr-1"></i> Generate Key
            </button>
        </form>

        <!-- Existing keys -->
        <div class="space-y-3">
            <?php if (empty($apiKeys)): ?>
                <p class="text-sm text-gray-500 text-center py-4">Belum ada API Key</p>
            <?php else: ?>
                <?php foreach ($apiKeys as $key): ?>
                <div class="flex items-center justify-between p-3 rounded-lg border <?= $key['is_active'] ? 'border-green-200 bg-green-50' : 'border-gray-200 bg-gray-50' ?>">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($key['name']) ?></p>
                            <span class="px-1.5 py-0.5 rounded text-xs font-medium <?= $key['is_active'] ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600' ?>">
                                <?= $key['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </div>
                        <p class="text-xs font-mono text-gray-500 mt-1 truncate"><?= substr($key['api_key'], 0, 16) ?>...<?= substr($key['api_key'], -8) ?></p>
                        <p class="text-xs text-gray-400 mt-0.5">
                            Dibuat: <?= formatDate($key['created_at']) ?>
                            <?php if ($key['last_used']): ?> | Terakhir dipakai: <?= formatDate($key['last_used']) ?><?php endif; ?>
                        </p>
                    </div>
                    <div class="flex items-center gap-1 ml-3">
                        <form method="POST" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="action" value="toggle_api_key">
                            <input type="hidden" name="key_id" value="<?= $key['id'] ?>">
                            <button type="submit" class="p-1.5 rounded text-gray-400 hover:text-yellow-600" title="<?= $key['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                <i class="fas fa-<?= $key['is_active'] ? 'pause' : 'play' ?>"></i>
                            </button>
                        </form>
                        <form method="POST" class="inline" onsubmit="return confirm('Yakin hapus API Key ini?')">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="action" value="delete_api_key">
                            <input type="hidden" name="key_id" value="<?= $key['id'] ?>">
                            <button type="submit" class="p-1.5 rounded text-gray-400 hover:text-red-600" title="Hapus">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div class="mt-4 p-3 bg-blue-50 rounded-lg text-xs text-blue-700">
            <i class="fas fa-info-circle mr-1"></i> Gunakan API Key di header <code>X-Api-Key</code> untuk mengakses API. Base URL: <code><?= APP_URL ?>/api</code>
        </div>
    </div>

    <!-- Profile -->
    <div class="bg-white rounded-xl border border-gray-200 p-6">
        <h3 class="font-semibold text-gray-900 mb-4"><i class="fas fa-user mr-2 text-primary-500"></i>Profil Admin</h3>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="update_profile">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Nama</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($admin['name']) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($admin['email']) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 outline-none">
                </div>
            </div>
            <button type="submit" class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg text-sm font-medium">Simpan</button>
        </form>
    </div>

    <!-- Change Password -->
    <div class="bg-white rounded-xl border border-gray-200 p-6">
        <h3 class="font-semibold text-gray-900 mb-4"><i class="fas fa-lock mr-2 text-primary-500"></i>Ubah Password</h3>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="change_password">
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Password Saat Ini</label>
                <input type="password" name="current_password" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 outline-none">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Password Baru</label>
                    <input type="password" name="new_password" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Konfirmasi Password</label>
                    <input type="password" name="confirm_password" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 outline-none">
                </div>
            </div>
            <button type="submit" class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg text-sm font-medium">Ubah Password</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
