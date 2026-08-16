<?php
require_once __DIR__ . '/config/config.php';

// Hapus remember token dari database (kalau ada)
if (isset($_SESSION['user_id'])) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("UPDATE users SET remember_token = NULL WHERE id_user = ?");
    $stmt->execute([$_SESSION['user_id']]);
}

// Hapus cookie remember me
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/', '', false, true);
}

// Hancurkan semua session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'], $params['secure'], $params['httponly']
    );
}
session_destroy();

// Mulai session baru hanya untuk flash message
session_start();
setFlash('success', 'Anda berhasil logout. Sampai jumpa lagi!');

header('Location: ' . BASE_URL . 'login.php');
exit;