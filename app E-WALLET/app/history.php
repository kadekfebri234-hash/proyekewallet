<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$user = getCurrentUser();
$pdo = getDBConnection();

// ==== FILTER ====
$filter = $_GET['filter'] ?? 'semua';
$cari   = clean($_GET['cari'] ?? '');

$where = "WHERE id_user = ?";
$params = [$user['id_user']];

if ($filter === 'hari') {
    $where .= " AND DATE(created_at) = CURDATE()";
} elseif ($filter === 'minggu') {
    $where .= " AND YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)";
} elseif ($filter === 'bulan') {
    $where .= " AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())";
}

if (!empty($cari)) {
    $where .= " AND (keterangan LIKE ? OR kode_transaksi LIKE ?)";
    $params[] = '%' . $cari . '%';
    $params[] = '%' . $cari . '%';
}

$stmt = $pdo->prepare("SELECT * FROM transactions $where ORDER BY created_at DESC LIMIT 100");
$stmt->execute($params);
$transaksi = $stmt->fetchAll();

// Kelompokkan per tanggal untuk tampilan
$grouped = [];
foreach ($transaksi as $trx) {
    $tanggalKey = date('Y-m-d', strtotime($trx['created_at']));
    $grouped[$tanggalKey][] = $trx;
}

$labelJenis = [
    'transfer_keluar'  => 'Transfer Keluar',
    'transfer_masuk'   => 'Transfer Masuk',
    'topup'            => 'Top Up Saldo',
    'payment'          => 'Pembayaran',
    'tabungan_masuk'   => 'Setor Tabungan',
    'tabungan_keluar'  => 'Tarik Tabungan',
];

$pageTitle = 'Riwayat Transaksi';
$activeMenu = 'riwayat';
require_once __DIR__ . '/includes/header.php';
?>

<h5 class="fw-semibold mb-3" style="font-size:16px;">Riwayat Transaksi</h5>

<!-- ==== PENCARIAN ==== -->
<form method="GET" action="history.php" class="mb-3">
    <input type="hidden" name="filter" value="<?= clean($filter) ?>">
    <div class="input-group">
        <span class="input-group-text" style="background:#fff; border-radius:12px 0 0 12px; border-color:#EAE6F5;">
            <i class="fa-solid fa-magnifying-glass" style="color:#8A82A0;"></i>
        </span>
        <input type="text" name="cari" class="form-control" placeholder="Cari transaksi atau kode..."
               value="<?= clean($cari) ?>" style="border-radius:0 12px 12px 0;">
    </div>
</form>

<!-- ==== FILTER TAB ==== -->
<div class="d-flex gap-2 mb-3" style="overflow-x:auto;">
    <?php
    $filters = ['semua' => 'Semua', 'hari' => 'Hari ini', 'minggu' => 'Minggu', 'bulan' => 'Bulan'];
    foreach ($filters as $key => $label):
        $isActive = $filter === $key;
    ?>
    <a href="history.php?filter=<?= $key ?><?= $cari ? '&cari=' . urlencode($cari) : '' ?>"
       class="text-decoration-none"
       style="flex-shrink:0; padding:8px 16px; border-radius:20px; font-size:12.5px; font-weight:600;
              background:<?= $isActive ? 'var(--gradient)' : '#fff' ?>;
              color:<?= $isActive ? '#fff' : 'var(--text-muted)' ?>;
              box-shadow:0 2px 8px rgba(103,90,254,0.08);">
        <?= $label ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- ==== LIST TRANSAKSI ==== -->
<?php if (empty($grouped)): ?>
    <div class="card-soft text-center py-5" style="color:#8A82A0;">
        <i class="fa-regular fa-folder-open" style="font-size:32px; display:block; margin-bottom:10px;"></i>
        <?= !empty($cari) ? 'Tidak ada transaksi yang cocok dengan pencarian.' : 'Belum ada transaksi pada periode ini.' ?>
    </div>
<?php else: ?>
    <?php foreach ($grouped as $tanggalKey => $items): ?>
    <div class="mb-2" style="font-size:12px; font-weight:600; color:#8A82A0; margin-top:10px;">
        <?= formatTanggal($tanggalKey, false) ?>
    </div>
    <div class="card-soft">
        <?php foreach ($items as $trx):
            $isMasuk = in_array($trx['jenis'], ['transfer_masuk', 'topup', 'tabungan_keluar']);
            $iconClass = [
                'transfer_keluar'  => 'icon-blue fa-arrow-up',
                'transfer_masuk'   => 'icon-blue fa-arrow-down',
                'topup'            => 'icon-green fa-circle-plus',
                'payment'          => 'icon-orange fa-file-invoice',
                'tabungan_masuk'   => 'icon-purple fa-piggy-bank',
                'tabungan_keluar'  => 'icon-purple fa-piggy-bank',
            ][$trx['jenis']] ?? 'in fa-circle';
            [$iconColorClass, $iconName] = [substr($iconClass, 0, strpos($iconClass, ' ')), substr($iconClass, strpos($iconClass, ' ') + 1)];
        ?>
        <a href="detail_transaksi.php?id=<?= $trx['id_transaction'] ?>" class="text-decoration-none">
            <div class="trx-item">
                <div class="trx-icon <?= $iconColorClass ?>">
                    <i class="fa-solid <?= $iconName ?>"></i>
                </div>
                <div>
                    <div class="trx-title"><?= clean($labelJenis[$trx['jenis']] ?? $trx['jenis']) ?></div>
                    <div class="trx-sub"><?= date('H:i', strtotime($trx['created_at'])) ?> WIB · <?= clean($trx['kode_transaksi']) ?></div>
                </div>
                <div class="trx-amount <?= $isMasuk ? 'in' : 'out' ?>">
                    <?= $isMasuk ? '+' : '-' ?><?= formatRupiah($trx['nominal']) ?>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>