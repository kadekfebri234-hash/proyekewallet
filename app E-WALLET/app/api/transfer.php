<?php
require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn()) jsonResponse(false, 'Anda belum login.', [], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
requireValidCSRF();

$user = getCurrentUser();
$pdo  = getDBConnection();

$no_hp_penerima = clean($_POST['no_hp_penerima'] ?? '');
$nominal        = (int)str_replace('.', '', $_POST['nominal'] ?? '0');
$catatan        = clean($_POST['catatan'] ?? '');
$password       = $_POST['password'] ?? '';

if (!isValidPhone($no_hp_penerima)) jsonResponse(false, 'Nomor HP penerima tidak valid.', [], 422);
if ($no_hp_penerima === $user['no_hp']) jsonResponse(false, 'Tidak bisa transfer ke nomor sendiri.', [], 422);
if ($nominal < 10000) jsonResponse(false, 'Nominal transfer minimal Rp10.000.', [], 422);
if (!password_verify($password, $user['password'])) jsonResponse(false, 'Password salah.', [], 401);

$stmt = $pdo->prepare("SELECT * FROM users WHERE no_hp = ?");
$stmt->execute([$no_hp_penerima]);
$penerima = $stmt->fetch();

if (!$penerima) jsonResponse(false, 'Nomor HP penerima tidak terdaftar.', [], 404);
if ($penerima['status_akun'] !== 'aktif') jsonResponse(false, 'Akun penerima tidak aktif.', [], 403);
if ((float)$user['saldo'] < $nominal) jsonResponse(false, 'Saldo tidak mencukupi.', [], 422);

try {
    $pdo->beginTransaction();
    $kodeTransaksi = generateKodeTransaksi('TRF');

    $pdo->prepare("UPDATE wallet SET saldo = saldo - ? WHERE id_user = ?")->execute([$nominal, $user['id_user']]);
    $pdo->prepare("UPDATE wallet SET saldo = saldo + ? WHERE id_user = ?")->execute([$nominal, $penerima['id_user']]);

    $pdo->prepare(
        "INSERT INTO transfer (kode_transaksi, id_pengirim, id_penerima, nominal, catatan, status) VALUES (?, ?, ?, ?, ?, 'sukses')"
    )->execute([$kodeTransaksi, $user['id_user'], $penerima['id_user'], $nominal, $catatan]);

    $saldoPengirimAkhir = $pdo->prepare("SELECT saldo FROM wallet WHERE id_user = ?");
    $saldoPengirimAkhir->execute([$user['id_user']]);
    $saldoPengirimAkhir = $saldoPengirimAkhir->fetchColumn();

    $saldoPenerimaAkhir = $pdo->prepare("SELECT saldo FROM wallet WHERE id_user = ?");
    $saldoPenerimaAkhir->execute([$penerima['id_user']]);
    $saldoPenerimaAkhir = $saldoPenerimaAkhir->fetchColumn();

    $pdo->prepare(
        "INSERT INTO transactions (id_user, kode_transaksi, jenis, nominal, saldo_akhir, keterangan, status) VALUES (?, ?, 'transfer_keluar', ?, ?, ?, 'sukses')"
    )->execute([$user['id_user'], $kodeTransaksi, $nominal, $saldoPengirimAkhir, 'Transfer ke ' . $penerima['nama']]);

    $pdo->prepare(
        "INSERT INTO transactions (id_user, kode_transaksi, jenis, nominal, saldo_akhir, keterangan, status) VALUES (?, ?, 'transfer_masuk', ?, ?, ?, 'sukses')"
    )->execute([$penerima['id_user'], $kodeTransaksi, $nominal, $saldoPenerimaAkhir, 'Transfer dari ' . $user['nama']]);

    buatNotifikasi($user['id_user'], 'Transfer Berhasil', 'Anda berhasil transfer ' . formatRupiah($nominal) . ' ke ' . $penerima['nama'], 'transfer');
    buatNotifikasi($penerima['id_user'], 'Saldo Masuk', 'Anda menerima ' . formatRupiah($nominal) . ' dari ' . $user['nama'], 'transfer');

    $pdo->commit();

    jsonResponse(true, 'Transfer berhasil.', [
        'kode_transaksi' => $kodeTransaksi,
        'saldo_baru'     => formatRupiah($saldoPengirimAkhir),
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    jsonResponse(false, 'Terjadi kesalahan saat memproses transfer.', [], 500);
}