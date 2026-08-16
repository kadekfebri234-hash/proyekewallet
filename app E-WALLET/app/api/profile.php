<?php
require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn()) jsonResponse(false, 'Anda belum login.', [], 401);
$pdo  = getDBConnection();
$user = getCurrentUser();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    unset($user['password']); // jangan bocorkan hash password ke response
    jsonResponse(true, 'OK', ['user' => $user]);
}

if ($method === 'POST') {
    requireValidCSRF();

    $nama          = clean($_POST['nama'] ?? '');
    $email         = clean($_POST['email'] ?? '');
    $no_hp         = clean($_POST['no_hp'] ?? '');
    $alamat        = clean($_POST['alamat'] ?? '');
    $tanggal_lahir = clean($_POST['tanggal_lahir'] ?? '');

    if (strlen($nama) < 3) jsonResponse(false, 'Nama minimal 3 karakter.', [], 422);
    if (!isValidEmail($email)) jsonResponse(false, 'Format email tidak valid.', [], 422);
    if (!isValidPhone($no_hp)) jsonResponse(false, 'Nomor HP tidak valid.', [], 422);

    $stmt = $pdo->prepare("SELECT id_user FROM users WHERE (email = ? OR no_hp = ?) AND id_user != ?");
    $stmt->execute([$email, $no_hp, $user['id_user']]);
    if ($stmt->fetch()) jsonResponse(false, 'Email atau nomor HP sudah dipakai akun lain.', [], 409);

    $stmt = $pdo->prepare("UPDATE users SET nama=?, email=?, no_hp=?, alamat=?, tanggal_lahir=? WHERE id_user=?");
    $stmt->execute([$nama, $email, $no_hp, $alamat, $tanggal_lahir ?: null, $user['id_user']]);

    $_SESSION['user_nama'] = $nama;
    jsonResponse(true, 'Profil berhasil diperbarui.');
}

jsonResponse(false, 'Metode tidak diizinkan.', [], 405);