<?php
/**
 * Aktivasi Lisensi
 * POST /api/activate
 * 
 * Body: { "license_key": "XXX", "hardware_id": "XXX", "device_name": "PC-01", "customer_name": "John", "customer_email": "john@mail.com" }
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

validateApiKey();

$input = json_decode(file_get_contents('php://input'), true);
$licenseKey = sanitize($input['license_key'] ?? '');
$hardwareId = sanitize($input['hardware_id'] ?? '');
$deviceName = sanitize($input['device_name'] ?? 'Unknown Device');
$customerName = sanitize($input['customer_name'] ?? '');
$customerEmail = sanitize($input['customer_email'] ?? '');

if (empty($licenseKey) || empty($hardwareId)) {
    jsonResponse(['success' => false, 'message' => 'license_key dan hardware_id wajib diisi'], 400);
}

$db = getDB();

// Cari lisensi
$stmt = $db->prepare("SELECT l.*, p.name as product_name, p.slug as product_slug 
                      FROM licenses l 
                      JOIN products p ON l.product_id = p.id 
                      WHERE l.license_key = ?");
$stmt->execute([$licenseKey]);
$license = $stmt->fetch();

if (!$license) {
    logActivity(null, 'activate_failed', "License key not found: {$licenseKey}");
    jsonResponse(['success' => false, 'message' => 'License key tidak ditemukan'], 404);
}

// Cek status
$license = checkLicenseExpiry($license);

if ($license['status'] === 'expired') {
    logActivity($license['id'], 'activate_failed', 'License expired');
    jsonResponse([
        'success' => false, 
        'message' => 'Lisensi sudah expired',
        'expired_at' => $license['expires_at']
    ], 403);
}

if ($license['status'] === 'suspended') {
    logActivity($license['id'], 'activate_failed', 'License suspended');
    jsonResponse(['success' => false, 'message' => 'Lisensi di-suspend'], 403);
}

if ($license['status'] === 'revoked') {
    logActivity($license['id'], 'activate_failed', 'License revoked');
    jsonResponse(['success' => false, 'message' => 'Lisensi telah dicabut'], 403);
}

// Cek apakah device sudah terdaftar
$stmt = $db->prepare("SELECT * FROM device_activations WHERE license_id = ? AND hardware_id = ? AND is_active = 1");
$stmt->execute([$license['id'], $hardwareId]);
$existingDevice = $stmt->fetch();

if ($existingDevice) {
    // Update last seen
    $stmt = $db->prepare("UPDATE device_activations SET last_seen = NOW(), ip_address = ? WHERE id = ?");
    $stmt->execute([getClientIP(), $existingDevice['id']]);
    
    logActivity($license['id'], 'reactivate', "Device reactivated: {$hardwareId}");
    
    jsonResponse([
        'success' => true,
        'message' => 'Device sudah teraktivasi',
        'data' => [
            'license_key' => $license['license_key'],
            'product' => $license['product_name'],
            'license_type' => $license['license_type'],
            'status' => $license['status'],
            'expires_at' => $license['expires_at'],
            'remaining_days' => getRemainingDays($license['expires_at']),
        ]
    ]);
}

// Cek max devices
if ($license['activated_devices'] >= $license['max_devices']) {
    logActivity($license['id'], 'activate_failed', "Max devices reached ({$license['max_devices']})");
    jsonResponse([
        'success' => false, 
        'message' => "Batas maksimum device ({$license['max_devices']}) telah tercapai"
    ], 403);
}

// Aktivasi device baru
$stmt = $db->prepare("INSERT INTO device_activations (license_id, hardware_id, device_name, ip_address) VALUES (?, ?, ?, ?)");
$stmt->execute([$license['id'], $hardwareId, $deviceName, getClientIP()]);

// Update license info (isi customer jika belum ada)
// Jika ini aktivasi pertama, hitung expires_at dari sekarang
$updateFields = "activated_devices = activated_devices + 1, activated_at = COALESCE(activated_at, NOW()), hardware_id = ?, ip_address = ?, last_check = NOW()";
$updateParams = [$hardwareId, getClientIP()];

// Durasi baru dihitung saat pertama kali diaktivasi
if (empty($license['expires_at'])) {
    $expiresAt = calculateExpiryDate($license['license_type']);
    $updateFields .= ", expires_at = ?";
    $updateParams[] = $expiresAt;
}

if (empty($license['customer_name']) && !empty($customerName)) {
    $updateFields .= ", customer_name = ?";
    $updateParams[] = $customerName;
}
if (empty($license['customer_email']) && !empty($customerEmail)) {
    $updateFields .= ", customer_email = ?";
    $updateParams[] = $customerEmail;
}

$updateParams[] = $license['id'];
$stmt = $db->prepare("UPDATE licenses SET {$updateFields} WHERE id = ?");
$stmt->execute($updateParams);

logActivity($license['id'], 'activate', "New device activated: {$hardwareId} ({$deviceName})");

jsonResponse([
    'success' => true,
    'message' => 'Lisensi berhasil diaktivasi',
    'data' => [
        'license_key' => $license['license_key'],
        'product' => $license['product_name'],
        'license_type' => $license['license_type'],
        'status' => $license['status'],
        'expires_at' => $license['expires_at'],
        'remaining_days' => getRemainingDays($license['expires_at']),
        'activated_devices' => $license['activated_devices'] + 1,
        'max_devices' => $license['max_devices'],
    ]
]);
