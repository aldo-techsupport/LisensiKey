<?php
/**
 * Validasi Lisensi
 * POST /api/validate
 * 
 * Body: { "license_key": "XXX", "hardware_id": "XXX" }
 * 
 * Untuk pengecekan berkala dari aplikasi client
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

validateApiKey();

$input = json_decode(file_get_contents('php://input'), true);
$licenseKey = sanitize($input['license_key'] ?? '');
$hardwareId = sanitize($input['hardware_id'] ?? '');

if (empty($licenseKey) || empty($hardwareId)) {
    jsonResponse(['success' => false, 'message' => 'license_key dan hardware_id wajib diisi'], 400);
}

$db = getDB();

// Cari lisensi
$stmt = $db->prepare("SELECT l.*, p.name as product_name, p.version as product_version 
                      FROM licenses l 
                      JOIN products p ON l.product_id = p.id 
                      WHERE l.license_key = ?");
$stmt->execute([$licenseKey]);
$license = $stmt->fetch();

if (!$license) {
    jsonResponse(['success' => false, 'valid' => false, 'message' => 'License key tidak valid'], 404);
}

// Cek expired
$license = checkLicenseExpiry($license);

// Cek device terdaftar
$stmt = $db->prepare("SELECT * FROM device_activations WHERE license_id = ? AND hardware_id = ? AND is_active = 1");
$stmt->execute([$license['id'], $hardwareId]);
$device = $stmt->fetch();

if (!$device) {
    logActivity($license['id'], 'validate_failed', "Device not registered: {$hardwareId}");
    jsonResponse([
        'success' => false, 
        'valid' => false, 
        'message' => 'Device tidak terdaftar untuk lisensi ini'
    ], 403);
}

// Update last check
$stmt = $db->prepare("UPDATE licenses SET last_check = NOW() WHERE id = ?");
$stmt->execute([$license['id']]);

$stmt = $db->prepare("UPDATE device_activations SET last_seen = NOW() WHERE id = ?");
$stmt->execute([$device['id']]);

$isValid = ($license['status'] === 'active');

logActivity($license['id'], 'validate', $isValid ? 'Valid' : "Invalid - Status: {$license['status']}");

jsonResponse([
    'success' => true,
    'valid' => $isValid,
    'data' => [
        'license_key' => $license['license_key'],
        'product' => $license['product_name'],
        'product_version' => $license['product_version'],
        'customer' => $license['customer_name'],
        'license_type' => $license['license_type'],
        'status' => $license['status'],
        'expires_at' => $license['expires_at'],
        'remaining_days' => getRemainingDays($license['expires_at']),
    ]
]);
