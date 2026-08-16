<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$user = getCurrentUser();
if (!$user) {
    // Data user tidak ditemukan (mungkin dihapus admin), paksa logout
    session_destroy();
    redirect('login.php');
}

$pdo = getDBConnection();

// Ambil 5 transaksi terakhir untuk ditampilkan di dashboard
$stmt = $pdo->prepare(
    "SELECT * FROM transactions WHERE id_user = ? ORDER BY created_at DESC LIMIT 5"
);
$stmt->execute([$user['id_user']]);
$transaksiTerakhir = $stmt->fetchAll();

// Ambil promo aktif untuk ditampilkan
$stmt = $pdo->prepare(
    "SELECT * FROM promo WHERE status = 'aktif' AND (tanggal_berakhir IS NULL OR tanggal_berakhir >= CURDATE())
     ORDER BY created_at DESC LIMIT 3"
);
$stmt->execute();
$promoAktif = $stmt->fetchAll();

$pageTitle = 'Dashboard';
$activeMenu = 'beranda';
require_once __DIR__ . '/includes/header.php';
?>

<!-- ===================== CARD SALDO ===================== -->
<div class="balance-card">
    <i class="fa-solid fa-wallet balance-card-illustration"></i>
    <div class="label">Total Saldo
        <i class="fa-regular fa-eye eye-toggle" id="eyeToggle"></i>
    </div>
    <div class="amount" id="balanceAmount" data-value="<?= formatRupiah($user['saldo'] ?? 0) ?>">
        <?= formatRupiah($user['saldo'] ?? 0) ?>
    </div>
    <span class="account-badge"><i class="fa-solid fa-shield-halved"></i> Saldo aman</span>

    <div class="balance-card-actions">
        <a href="topup.php">
            <span class="action-icon"><i class="fa-solid fa-plus"></i></span> Top Up
        </a>
        <a href="transfer.php">
            <span class="action-icon"><i class="fa-solid fa-paper-plane"></i></span> Kirim
        </a>
    </div>
</div>

<!-- ===================== MENU CEPAT ===================== -->
<div class="section-title mt-3">
    <span>Aksi Cepat</span>
    <a href="#">Lihat semua <i class="fa-solid fa-chevron-right" style="font-size:10px;"></i></a>
</div>
<div class="card-soft">
<div class="quick-menu" style="margin: 4px 0 0;">
    <a href="transfer.php" class="quick-menu-item">
        <div class="icon-circle icon-blue"><i class="fa-solid fa-arrow-up-right"></i></div>
        <span>Transfer</span>
    </a>
    <a href="qr_scanner.php" class="quick-menu-item">
        <div class="icon-circle icon-purple"><i class="fa-solid fa-qrcode"></i></div>
        <span>Scan QR</span>
    </a>
    <a href="payment.php" class="quick-menu-item">
        <div class="icon-circle icon-orange"><i class="fa-solid fa-comment-dollar"></i></div>
        <span>Bayar</span>
    </a>
    <a href="topup.php" class="quick-menu-item">
        <div class="icon-circle icon-green"><i class="fa-solid fa-phone"></i></div>
        <span>Top Up</span>
    </a>
</div>
</div>

<!-- ===================== PROMO ===================== -->
<?php if (!empty($promoAktif)): ?>
<div class="section-title">
    <span>Promo untuk kamu</span>
    <a href="promo.php">Lihat semua</a>
</div>
<div class="d-flex gap-2 mb-1" style="overflow-x:auto; padding-bottom:4px;">
    <?php foreach ($promoAktif as $promo): ?>
    <div class="card-soft" style="min-width:220px; flex-shrink:0;">
        <div class="d-flex align-items-center gap-2 mb-2">
            <div class="trx-icon in" style="width:36px;height:36px;font-size:14px;">
                <i class="fa-solid fa-tag"></i>
            </div>
            <div>
                <div class="trx-title"><?= clean($promo['judul']) ?></div>
                <div class="trx-sub"><?= clean(ucfirst($promo['tipe'])) ?></div>
            </div>
        </div>
        <div class="trx-sub" style="line-height:1.4;"><?= clean(mb_strimwidth($promo['deskripsi'] ?? '', 0, 70, '...')) ?></div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ===================== RIWAYAT TERAKHIR ===================== -->
<div class="section-title mt-3">
    <span>Transaksi Terakhir</span>
    <a href="history.php">Lihat semua</a>
</div>
<div class="card-soft">
    <?php if (empty($transaksiTerakhir)): ?>
        <div class="text-center py-4" style="color:#8A82A0; font-size:13px;">
            <i class="fa-regular fa-face-smile" style="font-size:28px; display:block; margin-bottom:8px;"></i>
            Belum ada transaksi. Yuk mulai transfer atau top up!
        </div>
    <?php else: ?>
        <?php foreach ($transaksiTerakhir as $trx):
            $isMasuk = in_array($trx['jenis'], ['transfer_masuk', 'topup', 'tabungan_keluar']);
            $labelJenis = [
                'transfer_keluar'  => 'Transfer Keluar',
                'transfer_masuk'   => 'Transfer Masuk',
                'topup'            => 'Top Up Saldo',
                'payment'          => 'Pembayaran',
                'tabungan_masuk'   => 'Setor Tabungan',
                'tabungan_keluar'  => 'Tarik Tabungan',
            ][$trx['jenis']] ?? $trx['jenis'];
        ?>
        <div class="trx-item">
            <div class="trx-icon <?= $isMasuk ? 'in' : 'out' ?>">
                <i class="fa-solid <?= $isMasuk ? 'fa-arrow-down' : 'fa-arrow-up' ?>"></i>
            </div>
            <div>
                <div class="trx-title"><?= clean($labelJenis) ?></div>
                <div class="trx-sub"><?= formatTanggal($trx['created_at']) ?></div>
            </div>
            <div class="trx-amount <?= $isMasuk ? 'in' : 'out' ?>">
                <?= $isMasuk ? '+' : '-' ?><?= formatRupiah($trx['nominal']) ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>