<?php
/**
 * MemSight — application configuration
 */
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('APP_NAME', 'MemSight');
define('APP_TAGLINE', 'Explainable Memory Malware Detection & Forensic Analysis');
define('APP_VERSION', '1.0.0');
define('BASE_PATH', dirname(__DIR__));
define('BASE_URL', '/MemSight');

define('UPLOAD_DIR', BASE_PATH . DIRECTORY_SEPARATOR . 'uploads');
define('REPORT_DIR', BASE_PATH . DIRECTORY_SEPARATOR . 'reports');
define('ML_DIR', BASE_PATH . DIRECTORY_SEPARATOR . 'ml');

// Python executable (full path preferred so Apache can find it on Windows)
define('PYTHON_BIN', 'python');

// Upload limits
define('MAX_UPLOAD_BYTES', 20 * 1024 * 1024); // 20 MB
define('ALLOWED_EXTENSIONS', ['csv']);

// Security
define('CSRF_TOKEN_KEY', 'memsight_csrf');

date_default_timezone_set('Asia/Riyadh');

require_once __DIR__ . '/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
