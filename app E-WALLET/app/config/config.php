<?php
/**
 * Konfigurasi Umum Aplikasi
 */

// Aktifkan error reporting saat development (matikan di production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Base URL - sesuaikan dengan folder project di htdocs
define('BASE_URL', 'http://localhost/ewallet/');
define('APP_NAME', 'E-Wallet');

// Session cookie lebih aman
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
// ini_set('session.cookie_secure', 1); // aktifkan jika sudah pakai HTTPS

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';