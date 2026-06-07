<?php

define('APP_NAME', 'License Manager');
define('APP_URL', 'https://lisensi.digitaltekno.cloud');

// Durasi lisensi dalam hari
define('LICENSE_DURATIONS', [
    'trial' => 7,        // 7 hari
    'monthly' => 30,     // 30 hari
    'quarterly' => 90,   // 90 hari
    'yearly' => 365,     // 365 hari
    'lifetime' => 36500, // ~100 tahun
]);

// Status lisensi
define('LICENSE_STATUS_ACTIVE', 'active');
define('LICENSE_STATUS_EXPIRED', 'expired');
define('LICENSE_STATUS_SUSPENDED', 'suspended');
define('LICENSE_STATUS_REVOKED', 'revoked');

// Timezone
date_default_timezone_set('Asia/Jakarta');

session_start();
