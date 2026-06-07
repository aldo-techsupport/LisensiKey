<?php
/**
 * License API Router
 * 
 * Endpoints:
 * POST /api/activate   - Aktivasi lisensi
 * POST /api/validate   - Validasi lisensi
 * POST /api/deactivate - Nonaktifkan lisensi dari device
 * GET  /api/check      - Cek status lisensi
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/functions.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Api-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Parse request
$requestUri = $_SERVER['REQUEST_URI'];
$basePath = '/api';
$path = parse_url($requestUri, PHP_URL_PATH);

// Remove base path prefix if needed
$path = preg_replace('#^.*/api#', '/api', $path);

// Remove trailing slash
$path = rtrim($path, '/');

// Route
switch ($path) {
    case '/api/activate':
        require __DIR__ . '/activate.php';
        break;
    case '/api/validate':
        require __DIR__ . '/validate.php';
        break;
    case '/api/deactivate':
        require __DIR__ . '/deactivate.php';
        break;
    case '/api/check':
        require __DIR__ . '/check.php';
        break;
    default:
        jsonResponse([
            'success' => false,
            'message' => 'Endpoint not found',
            'available_endpoints' => [
                'POST /api/activate' => 'Aktivasi lisensi',
                'POST /api/validate' => 'Validasi lisensi aktif',
                'POST /api/deactivate' => 'Nonaktifkan device',
                'GET /api/check?license_key=XXX' => 'Cek status lisensi',
            ]
        ], 404);
}
