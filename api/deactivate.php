<?php
/**
 * Deaktivasi Device
 * POST /api/deactivate
 * 
 * Body: { "license_key": "XXX", "hardware_id": "XXX" }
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
$stmt = $db->prepare("SELECT * FROM licenses WHERE license_key = ?");
$stmt->execute([$licenseKey]);
$license = $stmt->fetch();

if (!$license) {
    jsonResponse(['success' => false, 'message' => 'License key tidak ditemukan'], 404);
}

// Cari device
$stmt = $db->prepare("SELECT * FROM device_activations WHERE license_id = ? AND hardware_id = ? AND is_active = 1");
$stmt->execute([$license['id'], $hardwareId]);
$device = $stmt->fetch();

if (!$device) {
    jsonResponse(['success' => false, 'message' => 'Device tidak ditemukan atau sudah nonaktif'], 404);
}

// Deactivate device
$stmt = $db->prepare("UPDATE device_activations SET is_active = 0 WHERE id = ?");
$stmt->execute([$device['id']]);

// Kurangi counter
$stmt = $db->prepare("UPDATE licenses SET activated_devices = GREATEST(0, activated_devices - 1) WHERE id = ?");
$stmt->execute([$license['id']]);

logActivity($license['id'], 'deactivate', "Device deactivated: {$hardwareId}");

jsonResponse([
    'success' => true,
    'message' => 'Device berhasil dinonaktifkan',
    'data' => [
        'license_key' => $license['license_key'],
        'hardware_id' => $hardwareId,
        'remaining_devices' => max(0, $license['activated_devices'] - 1),
        'max_devices' => $license['max_devices'],
    ]
]);
