<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$user = getCurrentUser();
$pdo = getDBConnection();

$stmt = $pdo->prepare(
    "SELECT * FROM promo WHERE status = 'aktif' AND (tanggal_berakhir IS NULL OR tanggal_berakhir >= CURDATE())
     ORDER BY created_at DESC"
);
$stmt->execute();
$promoList = $stmt->fetchAll();

$tipeIcon = [
    'diskon'   => ['icon' => 'fa-percent', 'class' => 'icon-orange'],
    'cashback' => ['icon' => 'fa-coins', 'class' => 'icon-green'],
    'voucher'  => ['icon' => 'fa-ticket', 'class' => 'icon-purple'],
];

$pageTitle = 'Promo';
$activeMenu = 'promo';
require_once __DIR__ . '/includes/header.php';
?>

<h5 class="fw-semibold mb-3" style="font-size:16px;">Promo & Voucher</h5>

<?php if (empty($promoList)): ?>
    <div class="card-soft text-center py-5" style="color:#8A82A0;">
        <i class="fa-regular fa-face-frown" style="font-size:32px; display:block; margin-bottom:10px;"></i>
        Belum ada promo aktif saat ini.
    </div>
<?php else: ?>
    <?php foreach ($promoList as $promo): $t = $tipeIcon[$promo['tipe']] ?? $tipeIcon['voucher']; ?>
    <div class="card-soft">
        <div class="d-flex align-items-start gap-3">
            <div class="trx-icon <?= $t['class'] ?>" style="width:48px;height:48px;font-size:18px;">
                <i class="fa-solid <?= $t['icon'] ?>"></i>
            </div>
            <div style="flex:1;">
                <div class="fw-semibold" style="font-size:14px;"><?= clean($promo['judul']) ?></div>
                <div class="small mt-1" style="color:#8A82A0; line-height:1.5;"><?= clean($promo['deskripsi']) ?></div>
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <?php if (!empty($promo['kode_promo'])): ?>
                    <span class="badge" style="background:var(--icon-purple-bg); color:var(--icon-purple); padding:5px 12px; border-radius:8px; font-size:11px; letter-spacing:.5px;">
                        <?= clean($promo['kode_promo']) ?>
                    </span>
                    <?php else: ?><span></span><?php endif; ?>
                    <?php if ($promo['tanggal_berakhir']): ?>
                    <span class="small" style="color:#8A82A0; font-size:10.5px;">
                        Berlaku s/d <?= formatTanggal($promo['tanggal_berakhir'], false) ?>
                    </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>