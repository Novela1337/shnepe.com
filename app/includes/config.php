<?php
// Database configuration
// Change these to your actual database credentials
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'shnepe_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// Site configuration
define('SITE_NAME', 'shnepe');
define('SITE_URL', getenv('SITE_URL') ?: 'http://localhost');
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('AVATAR_DIR', __DIR__ . '/../assets/uploads/avatars/');
define('AVATAR_URL', 'assets/uploads/avatars/');
define('MAX_AVATAR_SIZE', 5 * 1024 * 1024); // 5MB

// Session configuration
session_start();

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Time zone
date_default_timezone_set('UTC');
?>
