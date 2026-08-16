<?php
require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn()) jsonResponse(false, 'Anda belum login.', [], 401);

$pdo = getDBConnection();
$stmt = $pdo->prepare("UPDATE users SET remember_token = NULL WHERE id_user = ?");
$stmt->execute([$_SESSION['user_id']]);

if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/', '', false, true);
}

$_SESSION = [];
session_destroy();

jsonResponse(true, 'Logout berhasil.', ['redirect' => BASE_URL . 'login.php']);