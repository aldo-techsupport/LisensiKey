<?php
$currentPage = 'licenses';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/functions.php';
requireAuth();

$db = getDB();
$id = intval($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT l.*, p.name as product_name, p.version as product_version FROM licenses l JOIN products p ON l.product_id = p.id WHERE l.id = ?");
$stmt->execute([$id]);
$license = $stmt->fetch();

if (!$license) {
    header('Location: ' . APP_URL . '/admin/licenses.php');
    exit;
}

$license = checkLicenseExpiry($license);
$pageTitle = 'Detail Lisensi';

// Get devices
$stmt = $db->prepare("SELECT * FROM device_activations WHERE license_id = ? ORDER BY activated_at DESC");
$stmt->execute([$id]);
$devices = $stmt->fetchAll();

// Get logs
$stmt = $db->prepare("SELECT * FROM activity_logs WHERE license_id = ? ORDER BY created_at DESC LIMIT 20");
$stmt->execute([$id]);
$logs = $stmt->fetchAll();

// Handle renew
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'renew') {
    verifyCsrf();
    $newExpiry = calculateExpiryDate($license['license_type'], $license['expires_at']);
    $db->prepare("UPDATE licenses SET expires_at = ?, status = 'active' WHERE id = ?")->execute([$newExpiry, $id]);
    logActivity($id, 'renew', "License renewed until {$newExpiry}");
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit;
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-4">
    <a href="<?= APP_URL ?>/admin/licenses.php" class="text-sm text-gray-500 hover:text-primary-600">
        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar Lisensi
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Main Info -->
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-xl border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-semibold text-gray-900">Informasi Lisensi</h3>
                <?php
                $statusColors = ['active' => 'bg-green-100 text-green-700', 'expired' => 'bg-red-100 text-red-700', 'suspended' => 'bg-yellow-100 text-yellow-700', 'revoked' => 'bg-gray-100 text-gray-700'];
                ?>
                <span class="px-3 py-1 rounded-full text-xs font-medium <?= $statusColors[$license['status']] ?>"><?= ucfirst($license['status']) ?></span>
            </div>
            
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-gray-500">License Key</p>
                    <p class="font-mono font-medium text-gray-900 mt-0.5"><?= $license['license_key'] ?></p>
                </div>
                <div>
                    <p class="text-gray-500">Produk</p>
                    <p class="font-medium text-gray-900 mt-0.5"><?= $license['product_name'] ?> v<?= $license['product_version'] ?></p>
                </div>
                <div>
                    <p class="text-gray-500">Customer</p>
                    <p class="font-medium text-gray-900 mt-0.5"><?= $license['customer_name'] ?></p>
                    <p class="text-xs text-gray-500"><?= $license['customer_email'] ?></p>
                </div>
                <div>
                    <p class="text-gray-500">Tipe Lisensi</p>
                    <p class="font-medium text-gray-900 mt-0.5"><?= ucfirst($license['license_type']) ?></p>
                </div>
                <div>
                    <p class="text-gray-500">Dibuat</p>
                    <p class="font-medium text-gray-900 mt-0.5"><?= formatDate($license['created_at']) ?></p>
                </div>
                <div>
                    <p class="text-gray-500">Expired</p>
                    <p class="font-medium text-gray-900 mt-0.5"><?= formatDate($license['expires_at']) ?></p>
                    <?php $remaining = getRemainingDays($license['expires_at']); ?>
                    <p class="text-xs <?= $remaining < 0 ? 'text-red-500' : ($remaining <= 7 ? 'text-yellow-600' : 'text-green-600') ?>">
                        <?= $remaining < 0 ? 'Expired ' . abs($remaining) . ' hari lalu' : $remaining . ' hari lagi' ?>
                    </p>
                </div>
                <div>
                    <p class="text-gray-500">Last Check</p>
                    <p class="font-medium text-gray-900 mt-0.5"><?= formatDate($license['last_check']) ?></p>
                </div>
                <div>
                    <p class="text-gray-500">Devices</p>
                    <p class="font-medium text-gray-900 mt-0.5"><?= $license['activated_devices'] ?> / <?= $license['max_devices'] ?></p>
                </div>
            </div>

            <?php if ($license['notes']): ?>
            <div class="mt-4 p-3 bg-gray-50 rounded-lg">
                <p class="text-xs text-gray-500 mb-1">Catatan:</p>
                <p class="text-sm text-gray-700"><?= nl2br($license['notes']) ?></p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Devices -->
        <div class="bg-white rounded-xl border border-gray-200">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="font-semibold text-gray-900">Device Terdaftar (<?= count($devices) ?>)</h3>
            </div>
            <div class="p-6">
                <?php if (empty($devices)): ?>
                    <p class="text-sm text-gray-500 text-center py-4">Belum ada device terdaftar</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($devices as $dev): ?>
                        <div class="flex items-center justify-between p-3 rounded-lg <?= $dev['is_active'] ? 'bg-green-50' : 'bg-gray-50' ?>">
                            <div>
                                <p class="text-sm font-medium text-gray-900">
                                    <i class="fas fa-<?= $dev['is_active'] ? 'laptop text-green-600' : 'laptop text-gray-400' ?> mr-2"></i>
                                    <?= $dev['device_name'] ?: 'Unknown' ?>
                                </p>
                                <p class="text-xs text-gray-500 ml-7">HW: <?= $dev['hardware_id'] ?> | IP: <?= $dev['ip_address'] ?></p>
                            </div>
                            <div class="text-right">
                                <span class="text-xs <?= $dev['is_active'] ? 'text-green-600' : 'text-gray-500' ?>"><?= $dev['is_active'] ? 'Active' : 'Inactive' ?></span>
                                <p class="text-xs text-gray-500">Last: <?= formatDate($dev['last_seen']) ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sidebar Actions -->
    <div class="space-y-6">
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <h3 class="font-semibold text-gray-900 mb-4">Aksi</h3>
            <div class="space-y-2">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="renew">
                    <button type="submit" class="w-full text-left px-3 py-2 rounded-lg text-sm hover:bg-green-50 text-green-700 transition-colors">
                        <i class="fas fa-rotate-right mr-2"></i> Perpanjang Lisensi
                    </button>
                </form>
                <form method="POST" action="<?= APP_URL ?>/admin/licenses.php">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= $license['id'] ?>">
                    <input type="hidden" name="action" value="suspend">
                    <button type="submit" class="w-full text-left px-3 py-2 rounded-lg text-sm hover:bg-yellow-50 text-yellow-700 transition-colors">
                        <i class="fas fa-pause mr-2"></i> Suspend Lisensi
                    </button>
                </form>
                <form method="POST" action="<?= APP_URL ?>/admin/licenses.php" onsubmit="return confirm('Yakin revoke lisensi ini? Aksi ini tidak bisa dibatalkan.')">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= $license['id'] ?>">
                    <input type="hidden" name="action" value="revoke">
                    <button type="submit" class="w-full text-left px-3 py-2 rounded-lg text-sm hover:bg-red-50 text-red-700 transition-colors">
                        <i class="fas fa-ban mr-2"></i> Revoke Lisensi
                    </button>
                </form>
            </div>
        </div>

        <!-- Activity Log -->
        <div class="bg-white rounded-xl border border-gray-200">
            <div class="px-5 py-4 border-b border-gray-200">
                <h3 class="font-semibold text-gray-900 text-sm">Log Aktivitas</h3>
            </div>
            <div class="p-4 max-h-96 overflow-y-auto">
                <?php if (empty($logs)): ?>
                    <p class="text-xs text-gray-500 text-center py-3">Belum ada log</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($logs as $log): ?>
                        <div class="flex gap-2">
                            <div class="w-1.5 h-1.5 bg-primary-400 rounded-full mt-1.5 flex-shrink-0"></div>
                            <div>
                                <p class="text-xs font-medium text-gray-700"><?= $log['action'] ?></p>
                                <p class="text-xs text-gray-500"><?= $log['description'] ?></p>
                                <p class="text-xs text-gray-400 mt-0.5"><?= formatDate($log['created_at']) ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
