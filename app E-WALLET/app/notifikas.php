<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$user = getCurrentUser();
$pdo = getDBConnection();

// Tandai semua sudah dibaca saat halaman dibuka
$pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id_user = ? AND is_read = 0")
    ->execute([$user['id_user']]);

$stmt = $pdo->prepare("SELECT * FROM notifications WHERE id_user = ? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([$user['id_user']]);
$notifikasi = $stmt->fetchAll();

$iconTipe = [
    'transfer' => ['icon' => 'fa-paper-plane', 'class' => 'icon-blue'],
    'topup'    => ['icon' => 'fa-circle-plus', 'class' => 'icon-green'],
    'payment'  => ['icon' => 'fa-file-invoice-dollar', 'class' => 'icon-orange'],
    'promo'    => ['icon' => 'fa-tag', 'class' => 'icon-purple'],
    'sistem'   => ['icon' => 'fa-bell', 'class' => 'icon-blue'],
];

$pageTitle = 'Notifikasi';
$activeMenu = '';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex align-items-center gap-2 mb-3">
    <a href="dashboard.php" class="icon-btn" style="background:#fff; box-shadow:0 4px 12px rgba(103,90,254,0.1);">
        <i class="fa-solid fa-arrow-left"></i>
    </a>
    <h5 class="mb-0 fw-semibold" style="font-size:16px;">Notifikasi</h5>
</div>

<div class="card-soft">
    <?php if (empty($notifikasi)): ?>
        <div class="text-center py-5" style="color:#8A82A0;">
            <i class="fa-regular fa-bell-slash" style="font-size:32px; display:block; margin-bottom:10px;"></i>
            Belum ada notifikasi.
        </div>
    <?php else: ?>
        <?php foreach ($notifikasi as $n):
            $iconInfo = $iconTipe[$n['tipe']] ?? $iconTipe['sistem'];
        ?>
        <div class="trx-item">
            <div class="trx-icon <?= $iconInfo['class'] ?>">
                <i class="fa-solid <?= $iconInfo['icon'] ?>"></i>
            </div>
            <div style="flex:1;">
                <div class="trx-title"><?= clean($n['judul']) ?></div>
                <div class="trx-sub"><?= clean($n['pesan']) ?></div>
                <div class="trx-sub mt-1" style="opacity:.7;"><?= formatTanggal($n['created_at']) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>