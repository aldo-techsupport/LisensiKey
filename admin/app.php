<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/functions.php';
requireAuth();

$db = getDB();
$productId = intval($_GET['id'] ?? 0);

// Get product
$stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: ' . APP_URL . '/admin/index.php');
    exit;
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    
    if ($action === 'generate') {
        $licenseType = sanitize($_POST['license_type']);
        $maxDevices = max(1, intval($_POST['max_devices']));
        $quantity = max(1, min(500, intval($_POST['quantity'] ?? 1)));
        $notes = sanitize($_POST['notes'] ?? '');
        
        for ($i = 0; $i < $quantity; $i++) {
            $licenseKey = generateLicenseKey();
            $stmt = $db->prepare("INSERT INTO licenses (license_key, product_id, customer_name, customer_email, license_type, max_devices, expires_at, notes, created_by) VALUES (?, ?, '', '', ?, ?, NULL, ?, ?)");
            $stmt->execute([$licenseKey, $productId, $licenseType, $maxDevices, $notes, $_SESSION['admin_id']]);
            logActivity($db->lastInsertId(), 'create', "Generated for {$product['name']}");
        }
        
        header("Location: " . APP_URL . "/admin/app.php?id={$productId}&generated={$quantity}");
        exit;
    }
    
    if ($action === 'suspend' || $action === 'activate' || $action === 'revoke' || $action === 'delete') {
        $licId = intval($_POST['license_id']);
        if ($action === 'delete') {
            $db->prepare("DELETE FROM licenses WHERE id = ? AND product_id = ?")->execute([$licId, $productId]);
        } else {
            $statusMap = ['suspend' => 'suspended', 'activate' => 'active', 'revoke' => 'revoked'];
            $db->prepare("UPDATE licenses SET status = ? WHERE id = ? AND product_id = ?")->execute([$statusMap[$action], $licId, $productId]);
        }
        header("Location: " . APP_URL . "/admin/app.php?id={$productId}");
        exit;
    }
}

// Filters
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$where = "WHERE l.product_id = ?";
$params = [$productId];

if ($status) {
    $where .= " AND l.status = ?";
    $params[] = $status;
}
if ($search) {
    $where .= " AND (l.license_key LIKE ? OR l.customer_name LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$stmt = $db->prepare("SELECT COUNT(*) FROM licenses l $where");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$totalPages = ceil($total / $perPage);

$stmt = $db->prepare("SELECT l.* FROM licenses l $where ORDER BY l.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$licenses = $stmt->fetchAll();

// Stats
$stmtStats = $db->prepare("SELECT status, COUNT(*) as cnt FROM licenses WHERE product_id = ? GROUP BY status");
$stmtStats->execute([$productId]);
$stats = [];
while ($row = $stmtStats->fetch()) {
    $stats[$row['status']] = $row['cnt'];
}
$totalLic = array_sum($stats);

$pageTitle = $product['name'];
$currentPage = 'app-' . $product['id'];
$headerAction = '<button onclick="document.getElementById(\'generateModal\').classList.remove(\'hidden\')" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition-colors"><i class="fas fa-plus mr-1"></i> Generate Keys</button>';
require_once __DIR__ . '/includes/header.php';

$generated = intval($_GET['generated'] ?? 0);
?>

<?php if ($generated): ?>
<div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4 text-sm" data-dismiss>
    <i class="fas fa-circle-check mr-2"></i>Berhasil generate <?= $generated ?> license key baru!
</div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-5">
    <div class="bg-white rounded-lg border border-gray-200 p-4 text-center">
        <p class="text-2xl font-bold text-gray-900"><?= $totalLic ?></p>
        <p class="text-xs text-gray-500">Total</p>
    </div>
    <div class="bg-white rounded-lg border border-gray-200 p-4 text-center">
        <p class="text-2xl font-bold text-green-600"><?= $stats['active'] ?? 0 ?></p>
        <p class="text-xs text-gray-500">Active</p>
    </div>
    <div class="bg-white rounded-lg border border-gray-200 p-4 text-center">
        <p class="text-2xl font-bold text-red-600"><?= $stats['expired'] ?? 0 ?></p>
        <p class="text-xs text-gray-500">Expired</p>
    </div>
    <div class="bg-white rounded-lg border border-gray-200 p-4 text-center">
        <p class="text-2xl font-bold text-yellow-600"><?= $stats['suspended'] ?? 0 ?></p>
        <p class="text-xs text-gray-500">Suspended</p>
    </div>
    <div class="bg-white rounded-lg border border-gray-200 p-4 text-center">
        <p class="text-2xl font-bold text-gray-600"><?= $stats['revoked'] ?? 0 ?></p>
        <p class="text-xs text-gray-500">Revoked</p>
    </div>
</div>

<!-- Filter -->
<div class="bg-white rounded-xl border border-gray-200 p-4 mb-4">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <input type="hidden" name="id" value="<?= $productId ?>">
        <div class="flex-1 min-w-[180px]">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari key atau customer..." 
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 outline-none">
        </div>
        <div>
            <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 outline-none">
                <option value="">Semua Status</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="expired" <?= $status === 'expired' ? 'selected' : '' ?>>Expired</option>
                <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                <option value="revoked" <?= $status === 'revoked' ? 'selected' : '' ?>>Revoked</option>
            </select>
        </div>
        <button type="submit" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium">
            <i class="fas fa-search mr-1"></i> Filter
        </button>
        <?php if ($search || $status): ?>
            <a href="<?= APP_URL ?>/admin/app.php?id=<?= $productId ?>" class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700">Reset</a>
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
                    <th class="px-4 py-3 text-left font-medium text-gray-500">Tipe</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500">Status</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500">Expires</th>
                    <th class="px-4 py-3 text-center font-medium text-gray-500">Devices</th>
                    <th class="px-4 py-3 text-center font-medium text-gray-500">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($licenses)): ?>
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">Belum ada lisensi. Klik "Generate Keys" untuk membuat.</td></tr>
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
                                <p class="font-medium text-gray-900 text-xs"><?= $lic['customer_name'] ?></p>
                            <?php else: ?>
                                <span class="text-xs text-gray-400 italic">— belum aktif —</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-primary-50 text-primary-700"><?= ucfirst($lic['license_type']) ?></span>
                        </td>
                        <td class="px-4 py-3">
                            <?php
                            $sc = ['active' => 'bg-green-100 text-green-700', 'expired' => 'bg-red-100 text-red-700', 'suspended' => 'bg-yellow-100 text-yellow-700', 'revoked' => 'bg-gray-100 text-gray-700'];
                            ?>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium <?= $sc[$lic['status']] ?? '' ?>"><?= ucfirst($lic['status']) ?></span>
                        </td>
                        <td class="px-4 py-3">
                            <?php if ($lic['expires_at']): ?>
                                <p class="text-xs text-gray-700"><?= formatDate($lic['expires_at']) ?></p>
                                <p class="text-xs <?= $remaining < 0 ? 'text-red-500' : ($remaining <= 7 ? 'text-yellow-600' : 'text-gray-400') ?>"><?= $remaining < 0 ? abs($remaining) . 'd ago' : $remaining . 'd left' ?></p>
                            <?php else: ?>
                                <span class="text-xs text-blue-500 font-medium">Belum aktif</span>
                                <p class="text-xs text-gray-400"><?= ucfirst($lic['license_type']) ?></p>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-center text-xs">
                            <?= $lic['activated_devices'] ?>/<?= $lic['max_devices'] ?>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-center gap-1">
                                <a href="<?= APP_URL ?>/admin/license-detail.php?id=<?= $lic['id'] ?>" class="p-1.5 text-gray-400 hover:text-primary-600" title="Detail"><i class="fas fa-eye"></i></a>
                                <?php if ($lic['status'] === 'active'): ?>
                                <form method="POST" class="inline"><input type="hidden" name="csrf_token" value="<?= csrfToken() ?>"><input type="hidden" name="action" value="suspend"><input type="hidden" name="license_id" value="<?= $lic['id'] ?>">
                                    <button class="p-1.5 text-gray-400 hover:text-yellow-600" title="Suspend"><i class="fas fa-pause"></i></button>
                                </form>
                                <?php elseif ($lic['status'] === 'suspended'): ?>
                                <form method="POST" class="inline"><input type="hidden" name="csrf_token" value="<?= csrfToken() ?>"><input type="hidden" name="action" value="activate"><input type="hidden" name="license_id" value="<?= $lic['id'] ?>">
                                    <button class="p-1.5 text-gray-400 hover:text-green-600" title="Aktifkan"><i class="fas fa-play"></i></button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" class="inline" onsubmit="return confirm('Hapus key ini?')"><input type="hidden" name="csrf_token" value="<?= csrfToken() ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="license_id" value="<?= $lic['id'] ?>">
                                    <button class="p-1.5 text-gray-400 hover:text-red-600" title="Hapus"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="px-4 py-3 border-t border-gray-200 flex items-center justify-between">
        <p class="text-sm text-gray-500"><?= $offset + 1 ?>-<?= min($offset + $perPage, $total) ?> dari <?= $total ?></p>
        <div class="flex gap-1">
            <?php for ($i = 1; $i <= min($totalPages, 10); $i++): ?>
                <a href="?id=<?= $productId ?>&page=<?= $i ?>&status=<?= $status ?>&search=<?= urlencode($search) ?>" 
                   class="px-3 py-1 rounded text-sm <?= $i === $page ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Generate Modal -->
<div id="generateModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl w-full max-w-md shadow-xl">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="font-semibold text-gray-900">Generate Keys — <?= htmlspecialchars($product['name']) ?></h3>
            <button onclick="document.getElementById('generateModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="p-6 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="generate">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Durasi Lisensi</label>
                <select name="license_type" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 outline-none">
                    <option value="trial">Trial (7 hari)</option>
                    <option value="monthly" selected>Monthly (30 hari)</option>
                    <option value="quarterly">Quarterly (90 hari)</option>
                    <option value="yearly">Yearly (365 hari)</option>
                    <option value="lifetime">Lifetime</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Max Devices</label>
                    <input type="number" name="max_devices" value="1" min="1" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah Key</label>
                    <input type="number" name="quantity" value="1" min="1" max="500" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 outline-none">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Catatan (opsional)</label>
                <input type="text" name="notes" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 outline-none" placeholder="Batch untuk...">
            </div>
            <div class="flex gap-3 pt-2">
                <button type="submit" class="flex-1 bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 rounded-lg text-sm transition-colors">
                    <i class="fas fa-key mr-1"></i> Generate
                </button>
                <button type="button" onclick="document.getElementById('generateModal').classList.add('hidden')" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium">Batal</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
