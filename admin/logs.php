<?php
$pageTitle = 'Log Aktivitas';
$currentPage = 'logs';
require_once __DIR__ . '/includes/header.php';
requireAuth();

$db = getDB();

$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;
$action = $_GET['action_filter'] ?? '';

$where = "WHERE 1=1";
$params = [];
if ($action) {
    $where .= " AND al.action = ?";
    $params[] = $action;
}

$total = $db->prepare("SELECT COUNT(*) FROM activity_logs al $where");
$total->execute($params);
$totalCount = $total->fetchColumn();
$totalPages = ceil($totalCount / $perPage);

$stmt = $db->prepare("SELECT al.*, l.license_key FROM activity_logs al LEFT JOIN licenses l ON al.license_id = l.id $where ORDER BY al.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$logs = $stmt->fetchAll();

$actions = $db->query("SELECT DISTINCT action FROM activity_logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);
?>

<!-- Filter -->
<div class="bg-white rounded-xl border border-gray-200 p-4 mb-4">
    <form method="GET" class="flex gap-3 items-end">
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Filter Aksi</label>
            <select name="action_filter" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 outline-none">
                <option value="">Semua</option>
                <?php foreach ($actions as $act): ?>
                    <option value="<?= $act ?>" <?= $action === $act ? 'selected' : '' ?>><?= $act ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium">Filter</button>
    </form>
</div>

<!-- Log Table -->
<div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
                <th class="px-4 py-3 text-left font-medium text-gray-500">Waktu</th>
                <th class="px-4 py-3 text-left font-medium text-gray-500">Aksi</th>
                <th class="px-4 py-3 text-left font-medium text-gray-500">License</th>
                <th class="px-4 py-3 text-left font-medium text-gray-500">Deskripsi</th>
                <th class="px-4 py-3 text-left font-medium text-gray-500">IP</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            <?php if (empty($logs)): ?>
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Tidak ada log</td></tr>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 text-gray-500 whitespace-nowrap"><?= formatDate($log['created_at']) ?></td>
                    <td class="px-4 py-3">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-primary-50 text-primary-700"><?= $log['action'] ?></span>
                    </td>
                    <td class="px-4 py-3">
                        <?php if ($log['license_key']): ?>
                            <code class="text-xs bg-gray-100 px-1.5 py-0.5 rounded font-mono"><?= $log['license_key'] ?></code>
                        <?php else: ?>
                            <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-gray-700 max-w-xs truncate"><?= $log['description'] ?: '-' ?></td>
                    <td class="px-4 py-3 text-gray-500 text-xs"><?= $log['ip_address'] ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($totalPages > 1): ?>
    <div class="px-4 py-3 border-t border-gray-200 flex items-center justify-between">
        <p class="text-sm text-gray-500"><?= $totalCount ?> total log</p>
        <div class="flex gap-1">
            <?php for ($i = 1; $i <= min($totalPages, 10); $i++): ?>
                <a href="?page=<?= $i ?>&action_filter=<?= urlencode($action) ?>" 
                   class="px-3 py-1 rounded text-sm <?= $i === $page ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
