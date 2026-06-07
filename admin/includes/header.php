<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/functions.php';

// Get products for sidebar
$sidebarProducts = getDB()->query("SELECT id, name, slug FROM products WHERE is_active = 1 ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Dashboard' ?> - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: { 50:'#eff6ff',100:'#dbeafe',200:'#bfdbfe',300:'#93c5fd',400:'#60a5fa',500:'#3b82f6',600:'#2563eb',700:'#1d4ed8',800:'#1e40af',900:'#1e3a8a' },
                        danger: { 50:'#fef2f2',500:'#ef4444',600:'#dc2626',700:'#b91c1c' },
                        warning: { 50:'#fffbeb',500:'#f59e0b',600:'#d97706' },
                        success: { 50:'#f0fdf4',500:'#22c55e',600:'#16a34a' },
                    }
                }
            }
        }
    </script>
    <style>
        .sidebar-link.active { background-color: rgba(59,130,246,0.1); color: #2563eb; border-right: 3px solid #2563eb; }
        .stat-card { transition: all 0.2s; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1); }
    </style>
</head>
<body class="h-full bg-gray-50">
<div class="flex h-full">
    <!-- Sidebar -->
    <aside class="w-64 bg-white border-r border-gray-200 flex flex-col fixed h-full z-30">
        <div class="p-4 border-b border-gray-200">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-primary-600 rounded-lg flex items-center justify-center">
                    <i class="fas fa-key text-white text-sm"></i>
                </div>
                <span class="font-bold text-gray-900"><?= APP_NAME ?></span>
            </div>
        </div>
        <nav class="flex-1 p-3 space-y-1 overflow-y-auto">
            <a href="<?= APP_URL ?>/admin/index.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-700 hover:bg-gray-100 <?= ($currentPage ?? '') === 'dashboard' ? 'active' : '' ?>">
                <i class="fas fa-chart-pie w-5 text-center"></i> Dashboard
            </a>
            
            <!-- Aplikasi / Produk -->
            <div class="pt-3 pb-1">
                <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">Aplikasi</p>
            </div>
            <?php foreach ($sidebarProducts as $sp): ?>
            <a href="<?= APP_URL ?>/admin/app.php?id=<?= $sp['id'] ?>" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-700 hover:bg-gray-100 <?= ($currentPage ?? '') === 'app-' . $sp['id'] ? 'active' : '' ?>">
                <i class="fas fa-cube w-5 text-center text-primary-400"></i> <?= htmlspecialchars($sp['name']) ?>
            </a>
            <?php endforeach; ?>
            <a href="<?= APP_URL ?>/admin/products.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs text-gray-400 hover:text-primary-600 hover:bg-gray-50">
                <i class="fas fa-plus w-5 text-center"></i> Tambah Aplikasi
            </a>

            <hr class="my-3 border-gray-200">
            <a href="<?= APP_URL ?>/admin/logs.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-700 hover:bg-gray-100 <?= ($currentPage ?? '') === 'logs' ? 'active' : '' ?>">
                <i class="fas fa-clock-rotate-left w-5 text-center"></i> Log Aktivitas
            </a>
            <a href="<?= APP_URL ?>/admin/settings.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-700 hover:bg-gray-100 <?= ($currentPage ?? '') === 'settings' ? 'active' : '' ?>">
                <i class="fas fa-cog w-5 text-center"></i> Pengaturan
            </a>
        </nav>
        <div class="p-3 border-t border-gray-200">
            <div class="flex items-center gap-3 px-3 py-2">
                <div class="w-8 h-8 bg-primary-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-user text-primary-600 text-xs"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900 truncate"><?= $_SESSION['admin_name'] ?? 'Admin' ?></p>
                    <p class="text-xs text-gray-500 truncate"><?= $_SESSION['admin_role'] ?? 'admin' ?></p>
                </div>
                <a href="<?= APP_URL ?>/admin/logout.php" class="text-gray-400 hover:text-danger-500" title="Logout">
                    <i class="fas fa-right-from-bracket"></i>
                </a>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 ml-64 min-h-screen">
        <header class="bg-white border-b border-gray-200 px-6 py-4 sticky top-0 z-20">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold text-gray-900"><?= $pageTitle ?? 'Dashboard' ?></h1>
                <div class="flex items-center gap-3">
                    <?php if (isset($headerAction)): ?>
                        <?= $headerAction ?>
                    <?php endif; ?>
                </div>
            </div>
        </header>
        <div class="p-6">
