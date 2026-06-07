<?php

/**
 * Generate license key
 */
function generateLicenseKey($prefix = 'LIC') {
    $segments = [];
    for ($i = 0; $i < 4; $i++) {
        $segments[] = strtoupper(bin2hex(random_bytes(2)));
    }
    return $prefix . '-' . implode('-', $segments);
}

/**
 * JSON response
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Validate API key from header (checks database)
 */
function validateApiKey() {
    $headers = getallheaders();
    $apiKey = $headers['X-Api-Key'] ?? $headers['x-api-key'] ?? $_GET['api_key'] ?? '';
    
    if (empty($apiKey)) {
        jsonResponse(['success' => false, 'message' => 'API key required'], 401);
    }
    
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM api_keys WHERE api_key = ? AND is_active = 1");
    $stmt->execute([$apiKey]);
    $key = $stmt->fetch();
    
    if (!$key) {
        jsonResponse(['success' => false, 'message' => 'Invalid API key'], 401);
    }
    
    // Update last used
    $db->prepare("UPDATE api_keys SET last_used = NOW() WHERE id = ?")->execute([$key['id']]);
}

/**
 * Generate random API key
 */
function generateApiKey() {
    return bin2hex(random_bytes(32));
}

/**
 * Get client IP
 */
function getClientIP() {
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Log activity
 */
function logActivity($licenseId, $action, $description = '') {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO activity_logs (license_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([
        $licenseId,
        $action,
        $description,
        getClientIP(),
        $_SERVER['HTTP_USER_AGENT'] ?? ''
    ]);
}

/**
 * Check if license is expired and update status
 */
function checkLicenseExpiry($license) {
    if ($license['status'] === 'active' && !empty($license['expires_at']) && strtotime($license['expires_at']) < time()) {
        $db = getDB();
        $stmt = $db->prepare("UPDATE licenses SET status = 'expired' WHERE id = ?");
        $stmt->execute([$license['id']]);
        $license['status'] = 'expired';
    }
    return $license;
}

/**
 * Calculate expiry date based on license type
 */
function calculateExpiryDate($type, $startDate = null) {
    $start = $startDate ? new DateTime($startDate) : new DateTime();
    $days = LICENSE_DURATIONS[$type] ?? 30;
    $start->modify("+{$days} days");
    return $start->format('Y-m-d H:i:s');
}

/**
 * Sanitize input
 */
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

/**
 * Check admin authentication
 */
function requireAuth() {
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ' . APP_URL . '/admin/login.php');
        exit;
    }
}

/**
 * Format date to Indonesian
 */
function formatDate($date) {
    if (!$date) return '-';
    return date('d M Y H:i', strtotime($date));
}

/**
 * Get remaining days
 */
function getRemainingDays($expiresAt) {
    if (empty($expiresAt)) return null; // Belum diaktifkan
    $now = new DateTime();
    $expiry = new DateTime($expiresAt);
    $diff = $now->diff($expiry);
    
    if ($now > $expiry) {
        return -$diff->days;
    }
    return $diff->days;
}

/**
 * Generate CSRF token
 */
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCsrf() {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        die('CSRF token mismatch');
    }
}
