<?php
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}
requireValidCSRF();

$nama     = clean($_POST['nama'] ?? '');
$email    = clean($_POST['email'] ?? '');
$no_hp    = clean($_POST['no_hp'] ?? '');
$password = $_POST['password'] ?? '';

$errors = [];
if (strlen($nama) < 3) $errors[] = 'Nama minimal 3 karakter.';
if (!isValidEmail($email)) $errors[] = 'Format email tidak valid.';
if (!isValidPhone($no_hp)) $errors[] = 'Nomor HP tidak valid.';
if (strlen($password) < 6) $errors[] = 'Password minimal 6 karakter.';

if (!empty($errors)) {
    jsonResponse(false, implode(' ', $errors), [], 422);
}

$pdo = getDBConnection();
$stmt = $pdo->prepare("SELECT id_user FROM users WHERE email = ? OR no_hp = ?");
$stmt->execute([$email, $no_hp]);
if ($stmt->fetch()) {
    jsonResponse(false, 'Email atau nomor HP sudah terdaftar.', [], 409);
}

try {
    $pdo->beginTransaction();

    do {
        $nomorAkun = generateNomorAkun();
        $cek = $pdo->prepare("SELECT id_user FROM users WHERE nomor_akun = ?");
        $cek->execute([$nomorAkun]);
    } while ($cek->fetch());

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        "INSERT INTO users (nama, email, no_hp, password, nomor_akun, level_akun, status_akun)
         VALUES (?, ?, ?, ?, ?, 'basic', 'aktif')"
    );
    $stmt->execute([$nama, $email, $no_hp, $hashedPassword, $nomorAkun]);
    $idUser = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO wallet (id_user, saldo) VALUES (?, 0)")->execute([$idUser]);
    $pdo->prepare("INSERT INTO saving (id_user, nama_tabungan, saldo_tabungan) VALUES (?, 'Tabungan Utama', 0)")->execute([$idUser]);
    $pdo->prepare("INSERT INTO settings (id_user) VALUES (?)")->execute([$idUser]);

    buatNotifikasi($idUser, 'Selamat Datang!', 'Akun Anda berhasil dibuat. Nomor akun Anda: ' . $nomorAkun, 'sistem');

    $pdo->commit();

    jsonResponse(true, 'Pendaftaran berhasil.', ['redirect' => BASE_URL . 'login.php']);

} catch (Exception $e) {
    $pdo->rollBack();
    jsonResponse(false, 'Terjadi kesalahan saat mendaftar.', [], 500);
}