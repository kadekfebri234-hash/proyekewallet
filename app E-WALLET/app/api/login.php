<?php
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}
requireValidCSRF();

$email    = clean($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    jsonResponse(false, 'Email dan password wajib diisi.', [], 422);
}

$pdo = getDBConnection();
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    catatLoginHistory($user['id_user'] ?? null, 'gagal');
    jsonResponse(false, 'Email atau password salah.', [], 401);
}

if ($user['status_akun'] !== 'aktif') {
    catatLoginHistory($user['id_user'], 'gagal');
    jsonResponse(false, 'Akun Anda ' . $user['status_akun'] . '.', [], 403);
}

session_regenerate_id(true);
$_SESSION['user_id']    = $user['id_user'];
$_SESSION['user_nama']  = $user['nama'];
$_SESSION['user_email'] = $user['email'];

catatLoginHistory($user['id_user'], 'berhasil');

jsonResponse(true, 'Login berhasil.', [
    'redirect' => BASE_URL . 'dashboard.php',
    'nama'     => $user['nama'],
]);