<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/functions.php';
requireAuth();

$db = getDB();

// Handle actions (sebelum output HTML)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $name = sanitize($_POST['name']);
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
        $description = sanitize($_POST['description'] ?? '');
        $version = sanitize($_POST['version'] ?? '1.0.0');
        
        if (!empty($name)) {
            $stmt = $db->prepare("INSERT INTO products (name, slug, description, version) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $slug, $description, $version]);
            $newId = $db->lastInsertId();
            header("Location: " . APP_URL . "/admin/app.php?id={$newId}");
            exit;
        }
    } elseif ($action === 'update') {
        $id = intval($_POST['id']);
        $name = sanitize($_POST['name']);
        $description = sanitize($_POST['description'] ?? '');
        $version = sanitize($_POST['version'] ?? '1.0.0');
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        
        $stmt = $db->prepare("UPDATE products SET name = ?, description = ?, version = ?, is_active = ? WHERE id = ?");
        $stmt->execute([$name, $description, $version, $isActive, $id]);
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        $db->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
    }
    
    header("Location: " . APP_URL . "/admin/products.php");
    exit;
}

$pageTitle = 'Kelola Aplikasi';
$currentPage = 'products';
require_once __DIR__ . '/includes/header.php';

$products = $db->query("SELECT p.*, (SELECT COUNT(*) FROM licenses WHERE product_id = p.id) as license_count FROM products p ORDER BY p.name")->fetchAll();
?>

<!-- Create Form -->
<div class="bg-white rounded-xl border border-gray-200 p-5 mb-6">
    <h3 class="font-semibold text-gray-900 mb-4">Tambah Produk Baru</h3>
    <form method="POST" class="flex flex-wrap gap-3 items-end">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="action" value="create">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-xs font-medium text-gray-500 mb-1">Nama Produk</label>
            <input type="text" name="name" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 outline-none" placeholder="Nama Aplikasi">
        </div>
        <div class="w-32">
            <label class="block text-xs font-medium text-gray-500 mb-1">Versi</label>
            <input type="text" name="version" value="1.0.0" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 outline-none">
        </div>
        <div class="flex-1 min-w-[200px]">
            <label class="block text-xs font-medium text-gray-500 mb-1">Deskripsi</label>
            <input type="text" name="description" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 outline-none" placeholder="Opsional">
        </div>
        <button type="submit" class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg text-sm font-medium transition-colors">
            <i class="fas fa-plus mr-1"></i> Tambah
        </button>
    </form>
</div>

<!-- Products Table -->
<div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
                <th class="px-4 py-3 text-left font-medium text-gray-500">Produk</th>
                <th class="px-4 py-3 text-left font-medium text-gray-500">Slug</th>
                <th class="px-4 py-3 text-left font-medium text-gray-500">Versi</th>
                <th class="px-4 py-3 text-center font-medium text-gray-500">Lisensi</th>
                <th class="px-4 py-3 text-center font-medium text-gray-500">Status</th>
                <th class="px-4 py-3 text-center font-medium text-gray-500">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            <?php foreach ($products as $prod): ?>
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3">
                    <p class="font-medium text-gray-900"><?= $prod['name'] ?></p>
                    <p class="text-xs text-gray-500"><?= $prod['description'] ?: '-' ?></p>
                </td>
                <td class="px-4 py-3"><code class="text-xs bg-gray-100 px-2 py-0.5 rounded"><?= $prod['slug'] ?></code></td>
                <td class="px-4 py-3 text-gray-700"><?= $prod['version'] ?></td>
                <td class="px-4 py-3 text-center"><?= $prod['license_count'] ?></td>
                <td class="px-4 py-3 text-center">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium <?= $prod['is_active'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' ?>">
                        <?= $prod['is_active'] ? 'Active' : 'Inactive' ?>
                    </span>
                </td>
                <td class="px-4 py-3 text-center">
                    <form method="POST" class="inline" onsubmit="return confirm('Yakin hapus produk ini?')">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $prod['id'] ?>">
                        <button type="submit" class="p-1.5 text-gray-400 hover:text-red-600 rounded" title="Hapus">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
