<?php
require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn()) jsonResponse(false, 'Anda belum login.', [], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
requireValidCSRF();

$user = getCurrentUser();
$pdo  = getDBConnection();

$nominal = (int)str_replace('.', '', $_POST['nominal'] ?? '0');
$metode  = clean($_POST['metode'] ?? '');
$metodeValid = ['bank', 'virtual_account', 'qris', 'e_banking'];

if ($nominal < 10000) jsonResponse(false, 'Nominal top up minimal Rp10.000.', [], 422);
if (!in_array($metode, $metodeValid, true)) jsonResponse(false, 'Metode pembayaran tidak valid.', [], 422);

try {
    $pdo->beginTransaction();
    $kodeTransaksi = generateKodeTransaksi('TOP');

    $pdo->prepare("INSERT INTO topup (kode_transaksi, id_user, nominal, metode, status) VALUES (?, ?, ?, ?, 'sukses')")
        ->execute([$kodeTransaksi, $user['id_user'], $nominal, $metode]);

    $pdo->prepare("UPDATE wallet SET saldo = saldo + ? WHERE id_user = ?")->execute([$nominal, $user['id_user']]);

    $stmt = $pdo->prepare("SELECT saldo FROM wallet WHERE id_user = ?");
    $stmt->execute([$user['id_user']]);
    $saldoAkhir = $stmt->fetchColumn();

    $pdo->prepare(
        "INSERT INTO transactions (id_user, kode_transaksi, jenis, nominal, saldo_akhir, keterangan, status) VALUES (?, ?, 'topup', ?, ?, ?, 'sukses')"
    )->execute([$user['id_user'], $kodeTransaksi, $nominal, $saldoAkhir, 'Top Up saldo']);

    buatNotifikasi($user['id_user'], 'Top Up Berhasil', 'Saldo Anda bertambah ' . formatRupiah($nominal), 'topup');

    $pdo->commit();

    jsonResponse(true, 'Top up berhasil.', [
        'kode_transaksi' => $kodeTransaksi,
        'saldo_baru'     => formatRupiah($saldoAkhir),
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    jsonResponse(false, 'Terjadi kesalahan saat memproses top up.', [], 500);
}