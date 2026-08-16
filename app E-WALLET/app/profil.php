<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$user = getCurrentUser();
$pdo = getDBConnection();

// Hitung statistik singkat
$stmt = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE id_user = ?");
$stmt->execute([$user['id_user']]);
$totalTransaksi = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT saldo_tabungan FROM saving WHERE id_user = ? LIMIT 1");
$stmt->execute([$user['id_user']]);
$saldoTabungan = $stmt->fetchColumn() ?: 0;

$pageTitle = 'Profil';
$activeMenu = 'akun';
require_once __DIR__ . '/includes/header.php';
?>

<h5 class="fw-semibold mb-3" style="font-size:16px;">Akun Saya</h5>

<!-- ==== KARTU PROFIL ==== -->
<div class="card-soft text-center py-4">
    <?php
    $fotoPath = !empty($user['foto']) && $user['foto'] !== 'default.png'
        ? BASE_URL . 'uploads/' . $user['foto']
        : null;
    $inisial = strtoupper(substr($user['nama'], 0, 1));
    ?>
    <?php if ($fotoPath): ?>
        <img src="<?= clean($fotoPath) ?>" alt="Foto Profil"
             style="width:80px; height:80px; border-radius:50%; object-fit:cover; margin:0 auto 12px; display:block; box-shadow:0 4px 14px rgba(103,90,254,0.15);">
    <?php else: ?>
        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center"
             style="width:80px; height:80px; border-radius:50%; background:var(--gradient); color:#fff; font-size:28px; font-weight:700;">
            <?= clean($inisial) ?>
        </div>
    <?php endif; ?>
    <div class="fw-bold" style="font-size:17px; color:var(--text-dark);"><?= clean($user['nama']) ?></div>
    <div class="small" style="color:#8A82A0;"><?= clean($user['email']) ?></div>
    <span class="badge mt-2" style="background:var(--icon-purple-bg); color:var(--icon-purple); padding:5px 14px; border-radius:20px; font-size:11px;">
        <i class="fa-solid fa-star"></i> <?= strtoupper(clean($user['level_akun'])) ?>
    </span>

    <div class="d-flex justify-content-around mt-4 pt-3" style="border-top:1px solid #F0EDF9;">
        <div>
            <div class="fw-bold" style="font-size:15px;"><?= formatRupiah($user['saldo'] ?? 0) ?></div>
            <div class="small" style="color:#8A82A0;">Saldo</div>
        </div>
        <div>
            <div class="fw-bold" style="font-size:15px;"><?= formatRupiah($saldoTabungan) ?></div>
            <div class="small" style="color:#8A82A0;">Tabungan</div>
        </div>
        <div>
            <div class="fw-bold" style="font-size:15px;"><?= (int)$totalTransaksi ?></div>
            <div class="small" style="color:#8A82A0;">Transaksi</div>
        </div>
    </div>
</div>

<!-- ==== DATA DIRI ==== -->
<div class="section-title mt-3"><span>Informasi Akun</span></div>
<div class="card-soft">
    <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #F0EDF9; font-size:13px;">
        <span style="color:#8A82A0;"><i class="fa-solid fa-hashtag me-1"></i> No. Akun</span>
        <span class="fw-semibold"><?= clean($user['nomor_akun']) ?></span>
    </div>
    <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #F0EDF9; font-size:13px;">
        <span style="color:#8A82A0;"><i class="fa-solid fa-phone me-1"></i> No. HP</span>
        <span class="fw-semibold"><?= clean($user['no_hp']) ?></span>
    </div>
    <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #F0EDF9; font-size:13px;">
        <span style="color:#8A82A0;"><i class="fa-solid fa-location-dot me-1"></i> Alamat</span>
        <span class="fw-semibold text-end" style="max-width:180px;"><?= clean($user['alamat'] ?? '-') ?: '-' ?></span>
    </div>
    <div class="d-flex justify-content-between py-2" style="font-size:13px;">
        <span style="color:#8A82A0;"><i class="fa-solid fa-cake-candles me-1"></i> Tanggal Lahir</span>
        <span class="fw-semibold"><?= $user['tanggal_lahir'] ? formatTanggal($user['tanggal_lahir'], false) : '-' ?></span>
    </div>
</div>

<!-- ==== MENU AKUN ==== -->
<div class="section-title mt-3"><span>Pengaturan</span></div>
<div class="card-soft" style="padding:8px 18px;">
    <a href="edit_profile.php" class="d-flex align-items-center justify-content-between text-decoration-none py-3" style="border-bottom:1px solid #F0EDF9; color:var(--text-dark);">
        <span><i class="fa-solid fa-user-pen me-2" style="color:var(--icon-blue); width:18px;"></i> Edit Profil</span>
        <i class="fa-solid fa-chevron-right" style="font-size:11px; color:#8A82A0;"></i>
    </a>
    <a href="ganti_password.php" class="d-flex align-items-center justify-content-between text-decoration-none py-3" style="border-bottom:1px solid #F0EDF9; color:var(--text-dark);">
        <span><i class="fa-solid fa-lock me-2" style="color:var(--icon-orange); width:18px;"></i> Ganti Password</span>
        <i class="fa-solid fa-chevron-right" style="font-size:11px; color:#8A82A0;"></i>
    </a>
    <a href="tabungan.php" class="d-flex align-items-center justify-content-between text-decoration-none py-3" style="border-bottom:1px solid #F0EDF9; color:var(--text-dark);">
        <span><i class="fa-solid fa-piggy-bank me-2" style="color:var(--icon-purple); width:18px;"></i> Tabungan</span>
        <i class="fa-solid fa-chevron-right" style="font-size:11px; color:#8A82A0;"></i>
    </a>
    <a href="notifikasi.php" class="d-flex align-items-center justify-content-between text-decoration-none py-3" style="border-bottom:1px solid #F0EDF9; color:var(--text-dark);">
        <span><i class="fa-solid fa-bell me-2" style="color:var(--icon-green); width:18px;"></i> Notifikasi</span>
        <i class="fa-solid fa-chevron-right" style="font-size:11px; color:#8A82A0;"></i>
    </a>
    <a href="pengaturan.php" class="d-flex align-items-center justify-content-between text-decoration-none py-3" style="color:var(--text-dark);">
        <span><i class="fa-solid fa-gear me-2" style="color:var(--text-muted); width:18px;"></i> Pengaturan Lain</span>
        <i class="fa-solid fa-chevron-right" style="font-size:11px; color:#8A82A0;"></i>
    </a>
</div>

<!-- ==== LOGOUT ==== -->
<button type="button" class="btn w-100 mt-3 mb-2" data-bs-toggle="modal" data-bs-target="#logoutModal"
        style="border:1.5px solid var(--danger); color:var(--danger); border-radius:12px; padding:12px; font-weight:600; background:#fff;">
    <i class="fa-solid fa-right-from-bracket me-1"></i> Keluar / Logout
</button>

<!-- Modal Konfirmasi Logout -->
<div class="modal fade" id="logoutModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:18px; border:none;">
            <div class="modal-body text-center p-4">
                <i class="fa-solid fa-circle-question" style="font-size:36px; color:var(--warning);"></i>
                <h6 class="fw-bold mt-3">Yakin ingin logout?</h6>
                <p class="small" style="color:#8A82A0;">Anda perlu login kembali untuk mengakses akun Anda.</p>
                <div class="d-flex gap-2 mt-3">
                    <button type="button" class="btn btn-outline-grad" data-bs-dismiss="modal">Batal</button>
                    <a href="logout.php" class="btn btn-primary-grad" style="background:var(--danger);">Ya, Logout</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>