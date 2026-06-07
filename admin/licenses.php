<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/functions.php';
requireAuth();

$db = getDB();

// Handle actions (sebelum output HTML)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verifyCsrf();
    $id = intval($_POST['id']);
    
    switch ($_POST['action']) {
        case 'suspend':
            $db->prepare("UPDATE licenses SET status = 'suspended' WHERE id = ?")->execute([$id]);
            break;
        case 'activate':
            $db->prepare("UPDATE licenses SET status = 'active' WHERE id = ?")->execute([$id]);
            break;
        case 'revoke':
            $db->prepare("UPDATE licenses SET status = 'revoked' WHERE id = ?")->execute([$id]);
            break;
        case 'delete':
            $db->prepare("DELETE FROM licenses WHERE id = ?")->execute([$id]);
            break;
    }
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit;
}

$pageTitle = 'Manajemen Lisensi';
$currentPage = 'licenses';
$headerAction = '<a href="' . APP_URL . '/admin/license-create.php" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition-colors"><i class="fas fa-plus mr-1"></i> Buat Lisensi</a>';
require_once __DIR__ . '/includes/header.php';

$db = getDB();

// Filter
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$where = "WHERE 1=1";
$params = [];

if ($status) {
    $where .= " AND l.status = ?";
    $params[] = $status;
}
if ($search) {
    $where .= " AND (l.license_key LIKE ? OR l.customer_name LIKE ? OR l.customer_email LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

// Count
$stmt = $db->prepare("SELECT COUNT(*) FROM licenses l $where");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$totalPages = ceil($total / $perPage);

// Fetch
$stmt = $db->prepare("SELECT l.*, p.name as product_name FROM licenses l JOIN products p ON l.product_id = p.id $where ORDER BY l.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$licenses = $stmt->fetchAll();

?>

<!-- Filters -->
<div class="bg-white rounded-xl border border-gray-200 p-4 mb-4">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-xs font-medium text-gray-500 mb-1">Cari</label>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari key, nama, email..." 
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
            <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 outline-none">
                <option value="">Semua</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="expired" <?= $status === 'expired' ? 'selected' : '' ?>>Expired</option>
                <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                <option value="revoked" <?= $status === 'revoked' ? 'selected' : '' ?>>Revoked</option>
            </select>
        </div>
        <button type="submit" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
            <i class="fas fa-search mr-1"></i> Filter
        </button>
        <?php if ($search || $status): ?>
            <a href="<?= APP_URL ?>/admin/licenses.php" class="px-4 py-2 text-gray-500 hover:text-gray-700 text-sm">Reset</a>
        <?php endif; ?>
    </form>
</div>

<!-- Table -->
<div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-500">License Key</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500">Customer</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500">Produk</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500">Tipe</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500">Status</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500">Expires</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500">Devices</th>
                    <th class="px-4 py-3 text-center font-medium text-gray-500">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($licenses)): ?>
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">Tidak ada data lisensi</td></tr>
                <?php else: ?>
                    <?php foreach ($licenses as $lic): 
                        $lic = checkLicenseExpiry($lic);
                        $remaining = getRemainingDays($lic['expires_at']);
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <code class="text-xs bg-gray-100 px-2 py-1 rounded font-mono"><?= $lic['license_key'] ?></code>
                        </td>
                        <td class="px-4 py-3">
                            <?php if ($lic['customer_name']): ?>
                                <p class="font-medium text-gray-900"><?= $lic['customer_name'] ?></p>
                                <p class="text-xs text-gray-500"><?= $lic['customer_email'] ?></p>
                            <?php else: ?>
                                <span class="text-xs text-gray-400 italic">Belum diaktifkan</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-gray-700"><?= $lic['product_name'] ?></td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-primary-50 text-primary-700"><?= ucfirst($lic['license_type']) ?></span>
                        </td>
                        <td class="px-4 py-3">
                            <?php
                            $statusColors = ['active' => 'bg-green-100 text-green-700', 'expired' => 'bg-red-100 text-red-700', 'suspended' => 'bg-yellow-100 text-yellow-700', 'revoked' => 'bg-gray-100 text-gray-700'];
                            ?>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium <?= $statusColors[$lic['status']] ?? '' ?>"><?= ucfirst($lic['status']) ?></span>
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-gray-700"><?= formatDate($lic['expires_at']) ?></p>
                            <p class="text-xs <?= $remaining < 0 ? 'text-red-500' : ($remaining <= 7 ? 'text-yellow-600' : 'text-gray-500') ?>"><?= $remaining < 0 ? 'Expired ' . abs($remaining) . ' hari lalu' : $remaining . ' hari lagi' ?></p>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="text-gray-700"><?= $lic['activated_devices'] ?>/<?= $lic['max_devices'] ?></span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-center gap-1">
                                <a href="<?= APP_URL ?>/admin/license-detail.php?id=<?= $lic['id'] ?>" class="p-1.5 text-gray-400 hover:text-primary-600 rounded" title="Detail">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <?php if ($lic['status'] === 'active'): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                    <input type="hidden" name="id" value="<?= $lic['id'] ?>">
                                    <input type="hidden" name="action" value="suspend">
                                    <button type="submit" class="p-1.5 text-gray-400 hover:text-yellow-600 rounded" title="Suspend">
                                        <i class="fas fa-pause"></i>
                                    </button>
                                </form>
                                <?php elseif ($lic['status'] === 'suspended'): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                    <input type="hidden" name="id" value="<?= $lic['id'] ?>">
                                    <input type="hidden" name="action" value="activate">
                                    <button type="submit" class="p-1.5 text-gray-400 hover:text-green-600 rounded" title="Aktifkan">
                                        <i class="fas fa-play"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" class="inline" onsubmit="return confirm('Yakin hapus lisensi ini?')">
                                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                    <input type="hidden" name="id" value="<?= $lic['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="p-1.5 text-gray-400 hover:text-red-600 rounded" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="px-4 py-3 border-t border-gray-200 flex items-center justify-between">
        <p class="text-sm text-gray-500">Menampilkan <?= $offset + 1 ?>-<?= min($offset + $perPage, $total) ?> dari <?= $total ?></p>
        <div class="flex gap-1">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?= $i ?>&status=<?= $status ?>&search=<?= urlencode($search) ?>" 
                   class="px-3 py-1 rounded text-sm <?= $i === $page ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
