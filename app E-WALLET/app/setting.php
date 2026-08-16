<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$user = getCurrentUser();
$pdo = getDBConnection();

$stmt = $pdo->prepare("SELECT * FROM settings WHERE id_user = ? LIMIT 1");
$stmt->execute([$user['id_user']]);
$settings = $stmt->fetch();

if (!$settings) {
    $pdo->prepare("INSERT INTO settings (id_user) VALUES (?)")->execute([$user['id_user']]);
    $stmt->execute([$user['id_user']]);
    $settings = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCSRF();

    $darkMode        = isset($_POST['dark_mode']) ? 1 : 0;
    $notifEmail      = isset($_POST['notifikasi_email']) ? 1 : 0;
    $notifTransaksi  = isset($_POST['notifikasi_transaksi']) ? 1 : 0;

    $stmt = $pdo->prepare(
        "UPDATE settings SET dark_mode=?, notifikasi_email=?, notifikasi_transaksi=? WHERE id_user=?"
    );
    $stmt->execute([$darkMode, $notifEmail, $notifTransaksi, $user['id_user']]);

    $_SESSION['dark_mode'] = $darkMode;

    setFlash('success', 'Pengaturan berhasil disimpan.');
    redirect('pengaturan.php');
}

$_SESSION['dark_mode'] = (int)$settings['dark_mode'];

$pageTitle = 'Pengaturan';
$activeMenu = 'akun';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex align-items-center gap-2 mb-3">
    <a href="profile.php" class="icon-btn" style="background:#fff; box-shadow:0 4px 12px rgba(103,90,254,0.1);">
        <i class="fa-solid fa-arrow-left"></i>
    </a>
    <h5 class="mb-0 fw-semibold" style="font-size:16px;">Pengaturan</h5>
</div>

<form method="POST" action="pengaturan.php" id="settingsForm">
    <?= csrfField() ?>

    <div class="section-title"><span>Tampilan</span></div>
    <div class="card-soft">
        <div class="d-flex justify-content-between align-items-center py-1">
            <div>
                <div class="fw-semibold" style="font-size:13.5px;"><i class="fa-solid fa-moon me-2" style="color:var(--icon-purple);"></i> Dark Mode</div>
                <div class="small" style="color:#8A82A0;">Tampilan gelap untuk kenyamanan mata</div>
            </div>
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="dark_mode" role="switch"
                       style="width:42px; height:22px;" <?= $settings['dark_mode'] ? 'checked' : '' ?> onchange="this.form.submit()">
            </div>
        </div>
    </div>

    <div class="section-title mt-3"><span>Notifikasi</span></div>
    <div class="card-soft">
        <div class="d-flex justify-content-between align-items-center py-2" style="border-bottom:1px solid #F0EDF9;">
            <div>
                <div class="fw-semibold" style="font-size:13.5px;"><i class="fa-solid fa-envelope me-2" style="color:var(--icon-blue);"></i> Notifikasi Email</div>
                <div class="small" style="color:#8A82A0;">Kirim ringkasan transaksi via email</div>
            </div>
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="notifikasi_email" role="switch"
                       style="width:42px; height:22px;" <?= $settings['notifikasi_email'] ? 'checked' : '' ?> onchange="this.form.submit()">
            </div>
        </div>
        <div class="d-flex justify-content-between align-items-center py-2">
            <div>
                <div class="fw-semibold" style="font-size:13.5px;"><i class="fa-solid fa-bell me-2" style="color:var(--icon-orange);"></i> Notifikasi Transaksi</div>
                <div class="small" style="color:#8A82A0;">Pemberitahuan setiap ada transaksi</div>
            </div>
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="notifikasi_transaksi" role="switch"
                       style="width:42px; height:22px;" <?= $settings['notifikasi_transaksi'] ? 'checked' : '' ?> onchange="this.form.submit()">
            </div>
        </div>
    </div>

    <div class="section-title mt-3"><span>Lainnya</span></div>
    <div class="card-soft" style="padding:8px 18px;">
        <a href="ganti_password.php" class="d-flex align-items-center justify-content-between text-decoration-none py-3" style="border-bottom:1px solid #F0EDF9; color:var(--text-dark);">
            <span><i class="fa-solid fa-lock me-2" style="color:var(--icon-orange); width:18px;"></i> Ganti Password</span>
            <i class="fa-solid fa-chevron-right" style="font-size:11px; color:#8A82A0;"></i>
        </a>
        <a href="#" class="d-flex align-items-center justify-content-between text-decoration-none py-3" style="color:var(--text-dark);">
            <span><i class="fa-solid fa-circle-info me-2" style="color:var(--text-muted); width:18px;"></i> Tentang Aplikasi</span>
            <span class="small" style="color:#8A82A0;">v1.0.0</span>
        </a>
    </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>