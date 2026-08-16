<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$user = getCurrentUser();
$pdo = getDBConnection();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCSRF();

    $passwordLama    = $_POST['password_lama'] ?? '';
    $passwordBaru    = $_POST['password_baru'] ?? '';
    $konfirmasiBaru  = $_POST['konfirmasi_baru'] ?? '';

    if (empty($passwordLama) || !password_verify($passwordLama, $user['password'])) {
        $errors[] = 'Password lama tidak sesuai.';
    }
    if (strlen($passwordBaru) < 6) {
        $errors[] = 'Password baru minimal 6 karakter.';
    }
    if ($passwordBaru !== $konfirmasiBaru) {
        $errors[] = 'Konfirmasi password baru tidak sama.';
    }
    if ($passwordLama === $passwordBaru) {
        $errors[] = 'Password baru tidak boleh sama dengan password lama.';
    }

    if (empty($errors)) {
        $hashBaru = password_hash($passwordBaru, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?");
        $stmt->execute([$hashBaru, $user['id_user']]);

        buatNotifikasi($user['id_user'], 'Password Diperbarui', 'Password akun Anda berhasil diubah pada ' . date('d M Y H:i'), 'sistem');

        setFlash('success', 'Password berhasil diubah. Silakan gunakan password baru saat login berikutnya.');
        redirect('profile.php');
    }
}

$pageTitle = 'Ganti Password';
$activeMenu = 'akun';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex align-items-center gap-2 mb-3">
    <a href="profile.php" class="icon-btn" style="background:#fff; box-shadow:0 4px 12px rgba(103,90,254,0.1);">
        <i class="fa-solid fa-arrow-left"></i>
    </a>
    <h5 class="mb-0 fw-semibold" style="font-size:16px;">Ganti Password</h5>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger py-2 px-3" style="border-radius:12px; font-size:13.5px;">
    <?php foreach ($errors as $err): ?>
        <div><i class="fa-solid fa-circle-exclamation me-1"></i> <?= clean($err) ?></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card-soft">
<form method="POST" action="ganti_password.php" id="gantiPasswordForm">
    <?= csrfField() ?>

    <div class="mb-3">
        <label class="form-label small fw-semibold">Password Lama</label>
        <input type="password" name="password_lama" class="form-control" placeholder="Masukkan password saat ini" required>
    </div>

    <div class="mb-3">
        <label class="form-label small fw-semibold">Password Baru</label>
        <input type="password" name="password_baru" class="form-control" placeholder="Minimal 6 karakter" required minlength="6">
    </div>

    <div class="mb-4">
        <label class="form-label small fw-semibold">Konfirmasi Password Baru</label>
        <input type="password" name="konfirmasi_baru" class="form-control" placeholder="Ulangi password baru" required minlength="6">
    </div>

    <button type="submit" class="btn btn-primary-grad">
        <i class="fa-solid fa-key me-1"></i> Simpan Password Baru
    </button>
</form>
</div>

<script>
document.getElementById('gantiPasswordForm').addEventListener('submit', function () {
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Memproses...';
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>