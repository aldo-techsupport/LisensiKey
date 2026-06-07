<?php
$pageTitle = 'Dashboard';
$currentPage = 'dashboard';
require_once __DIR__ . '/includes/header.php';
requireAuth();

$db = getDB();

// Stats
$totalLicenses = $db->query("SELECT COUNT(*) FROM licenses")->fetchColumn();
$activeLicenses = $db->query("SELECT COUNT(*) FROM licenses WHERE status = 'active'")->fetchColumn();
$expiredLicenses = $db->query("SELECT COUNT(*) FROM licenses WHERE status = 'expired'")->fetchColumn();
$totalProducts = $db->query("SELECT COUNT(*) FROM products")->fetchColumn();

// Lisensi yang akan expired dalam 7 hari
$expiringSoon = $db->query("SELECT l.*, p.name as product_name FROM licenses l JOIN products p ON l.product_id = p.id WHERE l.status = 'active' AND l.expires_at BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY) ORDER BY l.expires_at ASC LIMIT 5")->fetchAll();

// Recent activities
$recentLogs = $db->query("SELECT al.*, l.license_key FROM activity_logs al LEFT JOIN licenses l ON al.license_id = l.id ORDER BY al.created_at DESC LIMIT 10")->fetchAll();
?>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="stat-card bg-white rounded-xl border border-gray-200 p-5">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500">Total Lisensi</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= $totalLicenses ?></p>
            </div>
            <div class="w-10 h-10 bg-primary-50 rounded-lg flex items-center justify-center">
                <i class="fas fa-id-card text-primary-500"></i>
            </div>
        </div>
    </div>
    <div class="stat-card bg-white rounded-xl border border-gray-200 p-5">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500">Aktif</p>
                <p class="text-2xl font-bold text-success-600 mt-1"><?= $activeLicenses ?></p>
            </div>
            <div class="w-10 h-10 bg-success-50 rounded-lg flex items-center justify-center">
                <i class="fas fa-circle-check text-success-500"></i>
            </div>
        </div>
    </div>
    <div class="stat-card bg-white rounded-xl border border-gray-200 p-5">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500">Expired</p>
                <p class="text-2xl font-bold text-danger-600 mt-1"><?= $expiredLicenses ?></p>
            </div>
            <div class="w-10 h-10 bg-danger-50 rounded-lg flex items-center justify-center">
                <i class="fas fa-circle-xmark text-danger-500"></i>
            </div>
        </div>
    </div>
    <div class="stat-card bg-white rounded-xl border border-gray-200 p-5">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500">Produk</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= $totalProducts ?></p>
            </div>
            <div class="w-10 h-10 bg-warning-50 rounded-lg flex items-center justify-center">
                <i class="fas fa-box text-warning-500"></i>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Expiring Soon -->
    <div class="bg-white rounded-xl border border-gray-200">
        <div class="px-5 py-4 border-b border-gray-200">
            <h3 class="font-semibold text-gray-900"><i class="fas fa-triangle-exclamation text-warning-500 mr-2"></i>Akan Expired (7 Hari)</h3>
        </div>
        <div class="p-5">
            <?php if (empty($expiringSoon)): ?>
                <p class="text-sm text-gray-500 text-center py-4">Tidak ada lisensi yang akan expired</p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($expiringSoon as $lic): ?>
                        <div class="flex items-center justify-between p-3 bg-warning-50 rounded-lg">
                            <div>
                                <p class="text-sm font-medium text-gray-900"><?= $lic['license_key'] ?></p>
                                <p class="text-xs text-gray-500"><?= $lic['customer_name'] ?> - <?= $lic['product_name'] ?></p>
                            </div>
                            <span class="text-xs font-medium text-warning-600"><?= getRemainingDays($lic['expires_at']) ?> hari</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="bg-white rounded-xl border border-gray-200">
        <div class="px-5 py-4 border-b border-gray-200">
            <h3 class="font-semibold text-gray-900"><i class="fas fa-clock-rotate-left text-primary-500 mr-2"></i>Aktivitas Terbaru</h3>
        </div>
        <div class="p-5">
            <?php if (empty($recentLogs)): ?>
                <p class="text-sm text-gray-500 text-center py-4">Belum ada aktivitas</p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($recentLogs as $log): ?>
                        <div class="flex items-start gap-3">
                            <div class="w-2 h-2 bg-primary-400 rounded-full mt-2 flex-shrink-0"></div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm text-gray-900">
                                    <span class="font-medium"><?= $log['action'] ?></span>
                                    <?php if ($log['license_key']): ?>
                                        - <code class="text-xs bg-gray-100 px-1 rounded"><?= $log['license_key'] ?></code>
                                    <?php endif; ?>
                                </p>
                                <p class="text-xs text-gray-500"><?= formatDate($log['created_at']) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
