<?php
/**
 * Cek Status Lisensi
 * GET /api/check?license_key=XXX
 */

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

validateApiKey();

$licenseKey = sanitize($_GET['license_key'] ?? '');

if (empty($licenseKey)) {
    jsonResponse(['success' => false, 'message' => 'license_key wajib diisi'], 400);
}

$db = getDB();

$stmt = $db->prepare("SELECT l.*, p.name as product_name, p.version as product_version 
                      FROM licenses l 
                      JOIN products p ON l.product_id = p.id 
                      WHERE l.license_key = ?");
$stmt->execute([$licenseKey]);
$license = $stmt->fetch();

if (!$license) {
    jsonResponse(['success' => false, 'message' => 'License key tidak ditemukan'], 404);
}

$license = checkLicenseExpiry($license);

// Get active devices
$stmt = $db->prepare("SELECT hardware_id, device_name, last_seen FROM device_activations WHERE license_id = ? AND is_active = 1");
$stmt->execute([$license['id']]);
$devices = $stmt->fetchAll();

jsonResponse([
    'success' => true,
    'data' => [
        'license_key' => $license['license_key'],
        'product' => $license['product_name'],
        'product_version' => $license['product_version'],
        'customer_name' => $license['customer_name'],
        'customer_email' => $license['customer_email'],
        'license_type' => $license['license_type'],
        'status' => $license['status'],
        'max_devices' => $license['max_devices'],
        'activated_devices' => $license['activated_devices'],
        'activated_at' => $license['activated_at'],
        'expires_at' => $license['expires_at'],
        'remaining_days' => getRemainingDays($license['expires_at']),
        'last_check' => $license['last_check'],
        'devices' => $devices,
    ]
]);
