<?php
require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn()) jsonResponse(false, 'Anda belum login.', [], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
requireValidCSRF();

$user = getCurrentUser();
$pdo  = getDBConnection();

$jenis        = clean($_POST['jenis'] ?? '');
$nomorTujuan  = clean($_POST['nomor_tujuan'] ?? '');
$nominal      = (int)str_replace('.', '', $_POST['nominal'] ?? '0');
$password     = $_POST['password'] ?? '';
$jenisValid   = ['pulsa', 'token_listrik', 'internet', 'bpjs', 'air'];

if (!in_array($jenis, $jenisValid, true)) jsonResponse(false, 'Jenis pembayaran tidak valid.', [], 422);
if (strlen($nomorTujuan) < 5) jsonResponse(false, 'Nomor tujuan tidak valid.', [], 422);
if ($nominal < 5000) jsonResponse(false, 'Nominal minimal Rp5.000.', [], 422);
if (!password_verify($password, $user['password'])) jsonResponse(false, 'Password salah.', [], 401);

$biayaAdmin = 2500;
$totalBayar = $nominal + $biayaAdmin;
if ((float)$user['saldo'] < $totalBayar) jsonResponse(false, 'Saldo tidak mencukupi.', [], 422);

try {
    $pdo->beginTransaction();
    $kodeTransaksi = generateKodeTransaksi('PAY');

    $pdo->prepare(
        "INSERT INTO payment (kode_transaksi, id_user, jenis, nomor_tujuan, nominal, biaya_admin, status) VALUES (?, ?, ?, ?, ?, ?, 'sukses')"
    )->execute([$kodeTransaksi, $user['id_user'], $jenis, $nomorTujuan, $nominal, $biayaAdmin]);

    $pdo->prepare("UPDATE wallet SET saldo = saldo - ? WHERE id_user = ?")->execute([$totalBayar, $user['id_user']]);

    $stmt = $pdo->prepare("SELECT saldo FROM wallet WHERE id_user = ?");
    $stmt->execute([$user['id_user']]);
    $saldoAkhir = $stmt->fetchColumn();

    $pdo->prepare(
        "INSERT INTO transactions (id_user, kode_transaksi, jenis, nominal, saldo_akhir, keterangan, status) VALUES (?, ?, 'payment', ?, ?, ?, 'sukses')"
    )->execute([$user['id_user'], $kodeTransaksi, $totalBayar, $saldoAkhir, ucwords(str_replace('_', ' ', $jenis)) . ' - ' . $nomorTujuan]);

    buatNotifikasi($user['id_user'], 'Pembayaran Berhasil', ucwords(str_replace('_', ' ', $jenis)) . ' berhasil diproses', 'payment');

    $pdo->commit();

    jsonResponse(true, 'Pembayaran berhasil.', [
        'kode_transaksi' => $kodeTransaksi,
        'saldo_baru'     => formatRupiah($saldoAkhir),
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    jsonResponse(false, 'Terjadi kesalahan saat memproses pembayaran.', [], 500);
}