<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$user = getCurrentUser();
$pdo = getDBConnection();

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM transactions WHERE id_transaction = ? AND id_user = ?");
$stmt->execute([$id, $user['id_user']]);
$trx = $stmt->fetch();

if (!$trx) {
    setFlash('error', 'Transaksi tidak ditemukan.');
    redirect('history.php');
}

// Ambil detail tambahan sesuai jenis transaksi
$detail = null;
if (in_array($trx['jenis'], ['transfer_keluar', 'transfer_masuk'])) {
    $stmt = $pdo->prepare(
        "SELECT t.*, up.nama AS nama_pengirim, up.no_hp AS hp_pengirim,
                ur.nama AS nama_penerima, ur.no_hp AS hp_penerima
         FROM transfer t
         JOIN users up ON up.id_user = t.id_pengirim
         JOIN users ur ON ur.id_user = t.id_penerima
         WHERE t.kode_transaksi = ?"
    );
    $stmt->execute([$trx['kode_transaksi']]);
    $detail = $stmt->fetch();
} elseif ($trx['jenis'] === 'topup') {
    $stmt = $pdo->prepare("SELECT * FROM topup WHERE kode_transaksi = ?");
    $stmt->execute([$trx['kode_transaksi']]);
    $detail = $stmt->fetch();
} elseif ($trx['jenis'] === 'payment') {
    $stmt = $pdo->prepare("SELECT * FROM payment WHERE kode_transaksi = ?");
    $stmt->execute([$trx['kode_transaksi']]);
    $detail = $stmt->fetch();
}

$isMasuk = in_array($trx['jenis'], ['transfer_masuk', 'topup', 'tabungan_keluar']);

$labelJenis = [
    'transfer_keluar'  => 'Transfer Keluar',
    'transfer_masuk'   => 'Transfer Masuk',
    'topup'            => 'Top Up Saldo',
    'payment'          => 'Pembayaran',
    'tabungan_masuk'   => 'Setor Tabungan',
    'tabungan_keluar'  => 'Tarik Tabungan',
][$trx['jenis']] ?? $trx['jenis'];

$pageTitle = 'Detail Transaksi';
$activeMenu = 'riwayat';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex align-items-center gap-2 mb-3">
    <a href="history.php" class="icon-btn" style="background:#fff; box-shadow:0 4px 12px rgba(103,90,254,0.1);">
        <i class="fa-solid fa-arrow-left"></i>
    </a>
    <h5 class="mb-0 fw-semibold" style="font-size:16px;">Detail Transaksi</h5>
</div>

<!-- ==== STATUS CARD ==== -->
<div class="card-soft text-center py-4">
    <div class="mx-auto mb-3 d-flex align-items-center justify-content-center"
         style="width:64px; height:64px; border-radius:50%; background:<?= $isMasuk ? '#E8F9EE' : '#FDEBEB' ?>; color:<?= $isMasuk ? 'var(--success)' : 'var(--danger)' ?>; font-size:26px;">
        <i class="fa-solid <?= $trx['status'] === 'sukses' ? 'fa-check' : ($trx['status'] === 'pending' ? 'fa-clock' : 'fa-xmark') ?>"></i>
    </div>
    <div class="fw-semibold" style="font-size:14px; color:#8A82A0;"><?= clean($labelJenis) ?></div>
    <div class="fw-bold mt-1" style="font-size:26px; color:<?= $isMasuk ? 'var(--success)' : 'var(--danger)' ?>;">
        <?= $isMasuk ? '+' : '-' ?><?= formatRupiah($trx['nominal']) ?>
    </div>
    <span class="badge mt-2" style="background:<?= $trx['status'] === 'sukses' ? '#E8F9EE' : '#FFF3E0' ?>; color:<?= $trx['status'] === 'sukses' ? 'var(--success)' : 'var(--warning)' ?>; padding:6px 14px; border-radius:20px; font-size:11.5px;">
        <?= ucfirst($trx['status']) ?>
    </span>
</div>

<!-- ==== DETAIL INFO ==== -->
<div class="card-soft mt-3">
    <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #F0EDF9; font-size:13px;">
        <span style="color:#8A82A0;">Kode Transaksi</span>
        <span class="fw-semibold"><?= clean($trx['kode_transaksi']) ?></span>
    </div>
    <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #F0EDF9; font-size:13px;">
        <span style="color:#8A82A0;">Tanggal</span>
        <span class="fw-semibold"><?= formatTanggal($trx['created_at']) ?></span>
    </div>

    <?php if ($trx['jenis'] === 'transfer_keluar' && $detail): ?>
        <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #F0EDF9; font-size:13px;">
            <span style="color:#8A82A0;">Penerima</span>
            <span class="fw-semibold"><?= clean($detail['nama_penerima']) ?> (<?= clean($detail['hp_penerima']) ?>)</span>
        </div>
        <?php if (!empty($detail['catatan'])): ?>
        <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #F0EDF9; font-size:13px;">
            <span style="color:#8A82A0;">Catatan</span>
            <span class="fw-semibold"><?= clean($detail['catatan']) ?></span>
        </div>
        <?php endif; ?>
    <?php elseif ($trx['jenis'] === 'transfer_masuk' && $detail): ?>
        <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #F0EDF9; font-size:13px;">
            <span style="color:#8A82A0;">Pengirim</span>
            <span class="fw-semibold"><?= clean($detail['nama_pengirim']) ?> (<?= clean($detail['hp_pengirim']) ?>)</span>
        </div>
    <?php elseif ($trx['jenis'] === 'topup' && $detail): ?>
        <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #F0EDF9; font-size:13px;">
            <span style="color:#8A82A0;">Metode</span>
            <span class="fw-semibold"><?= clean(ucwords(str_replace('_', ' ', $detail['metode']))) ?></span>
        </div>
    <?php elseif ($trx['jenis'] === 'payment' && $detail): ?>
        <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #F0EDF9; font-size:13px;">
            <span style="color:#8A82A0;">Jenis</span>
            <span class="fw-semibold"><?= clean(ucwords(str_replace('_', ' ', $detail['jenis']))) ?></span>
        </div>
        <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #F0EDF9; font-size:13px;">
            <span style="color:#8A82A0;">Nomor Tujuan</span>
            <span class="fw-semibold"><?= clean($detail['nomor_tujuan']) ?></span>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between py-2" style="font-size:13px;">
        <span style="color:#8A82A0;">Saldo Akhir</span>
        <span class="fw-semibold"><?= formatRupiah($trx['saldo_akhir']) ?></span>
    </div>
</div>

<button onclick="window.print()" class="btn btn-outline-grad mt-3">
    <i class="fa-solid fa-print me-1"></i> Cetak / Simpan sebagai PDF
</button>

<?php require_once __DIR__ . '/includes/footer.php'; ?>