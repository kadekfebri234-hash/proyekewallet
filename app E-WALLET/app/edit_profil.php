<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$user = getCurrentUser();
$pdo = getDBConnection();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCSRF();

    $nama          = clean($_POST['nama'] ?? '');
    $email         = clean($_POST['email'] ?? '');
    $no_hp         = clean($_POST['no_hp'] ?? '');
    $alamat        = clean($_POST['alamat'] ?? '');
    $tanggal_lahir = clean($_POST['tanggal_lahir'] ?? '');

    if (empty($nama) || strlen($nama) < 3) {
        $errors[] = 'Nama minimal 3 karakter.';
    }
    if (!isValidEmail($email)) {
        $errors[] = 'Format email tidak valid.';
    }
    if (!isValidPhone($no_hp)) {
        $errors[] = 'Nomor HP tidak valid.';
    }

    // Cek email/HP dipakai user lain
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id_user FROM users WHERE (email = ? OR no_hp = ?) AND id_user != ?");
        $stmt->execute([$email, $no_hp, $user['id_user']]);
        if ($stmt->fetch()) {
            $errors[] = 'Email atau nomor HP sudah dipakai akun lain.';
        }
    }

    // ==== UPLOAD FOTO (opsional) ====
    $namaFotoBaru = null;
    if (!empty($_FILES['foto']['name'])) {
        $file = $_FILES['foto'];
        $extAllowed = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $maxSize = 2 * 1024 * 1024; // 2MB

        if (!in_array($ext, $extAllowed, true)) {
            $errors[] = 'Format foto harus JPG, JPEG, PNG, atau WEBP.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'Ukuran foto maksimal 2MB.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Gagal mengunggah foto. Silakan coba lagi.';
        } else {
            $namaFotoBaru = 'user_' . $user['id_user'] . '_' . time() . '.' . $ext;
            $targetPath = __DIR__ . '/uploads/' . $namaFotoBaru;
            if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
                $errors[] = 'Gagal menyimpan foto ke server.';
                $namaFotoBaru = null;
            }
        }
    }

    if (empty($errors)) {
        if ($namaFotoBaru) {
            $stmt = $pdo->prepare(
                "UPDATE users SET nama=?, email=?, no_hp=?, alamat=?, tanggal_lahir=?, foto=? WHERE id_user=?"
            );
            $stmt->execute([$nama, $email, $no_hp, $alamat, $tanggal_lahir ?: null, $namaFotoBaru, $user['id_user']]);
        } else {
            $stmt = $pdo->prepare(
                "UPDATE users SET nama=?, email=?, no_hp=?, alamat=?, tanggal_lahir=? WHERE id_user=?"
            );
            $stmt->execute([$nama, $email, $no_hp, $alamat, $tanggal_lahir ?: null, $user['id_user']]);
        }

        $_SESSION['user_nama'] = $nama;
        setFlash('success', 'Profil berhasil diperbarui.');
        redirect('profile.php');
    }
}

$pageTitle = 'Edit Profil';
$activeMenu = 'akun';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex align-items-center gap-2 mb-3">
    <a href="profile.php" class="icon-btn" style="background:#fff; box-shadow:0 4px 12px rgba(103,90,254,0.1);">
        <i class="fa-solid fa-arrow-left"></i>
    </a>
    <h5 class="mb-0 fw-semibold" style="font-size:16px;">Edit Profil</h5>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger py-2 px-3" style="border-radius:12px; font-size:13.5px;">
    <?php foreach ($errors as $err): ?>
        <div><i class="fa-solid fa-circle-exclamation me-1"></i> <?= clean($err) ?></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card-soft">
<form method="POST" action="edit_profile.php" enctype="multipart/form-data" id="editProfileForm">
    <?= csrfField() ?>

    <div class="text-center mb-4">
        <?php
        $fotoPath = !empty($user['foto']) && $user['foto'] !== 'default.png' ? BASE_URL . 'uploads/' . $user['foto'] : null;
        $inisial = strtoupper(substr($user['nama'], 0, 1));
        ?>
        <div class="position-relative d-inline-block">
            <?php if ($fotoPath): ?>
                <img src="<?= clean($fotoPath) ?>" id="previewFoto" alt="Foto Profil"
                     style="width:88px; height:88px; border-radius:50%; object-fit:cover; box-shadow:0 4px 14px rgba(103,90,254,0.15);">
            <?php else: ?>
                <div id="previewFotoWrap" class="d-flex align-items-center justify-content-center"
                     style="width:88px; height:88px; border-radius:50%; background:var(--gradient); color:#fff; font-size:30px; font-weight:700;">
                    <?= clean($inisial) ?>
                </div>
                <img src="" id="previewFoto" alt="Foto Profil" class="d-none"
                     style="width:88px; height:88px; border-radius:50%; object-fit:cover; box-shadow:0 4px 14px rgba(103,90,254,0.15);">
            <?php endif; ?>
            <label for="fotoInput" style="position:absolute; bottom:0; right:0; width:30px; height:30px; border-radius:50%; background:var(--primary); color:#fff; display:flex; align-items:center; justify-content:center; cursor:pointer; border:2px solid #fff;">
                <i class="fa-solid fa-camera" style="font-size:12px;"></i>
            </label>
            <input type="file" name="foto" id="fotoInput" accept="image/jpeg,image/png,image/webp" class="d-none">
        </div>
        <div class="small mt-2" style="color:#8A82A0;">JPG/PNG/WEBP, maksimal 2MB</div>
    </div>

    <div class="mb-3">
        <label class="form-label small fw-semibold">Nama Lengkap</label>
        <input type="text" name="nama" class="form-control" value="<?= clean($user['nama']) ?>" required minlength="3">
    </div>

    <div class="mb-3">
        <label class="form-label small fw-semibold">Email</label>
        <input type="email" name="email" class="form-control" value="<?= clean($user['email']) ?>" required>
    </div>

    <div class="mb-3">
        <label class="form-label small fw-semibold">Nomor HP</label>
        <input type="text" name="no_hp" class="form-control" value="<?= clean($user['no_hp']) ?>" required pattern="08[0-9]{8,12}">
    </div>

    <div class="mb-3">
        <label class="form-label small fw-semibold">Alamat</label>
        <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat lengkap"><?= clean($user['alamat'] ?? '') ?></textarea>
    </div>

    <div class="mb-4">
        <label class="form-label small fw-semibold">Tanggal Lahir</label>
        <input type="date" name="tanggal_lahir" class="form-control" value="<?= clean($user['tanggal_lahir'] ?? '') ?>">
    </div>

    <button type="submit" class="btn btn-primary-grad">
        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Perubahan
    </button>
</form>
</div>

<script>
document.getElementById('fotoInput').addEventListener('change', function () {
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
            const img = document.getElementById('previewFoto');
            img.src = e.target.result;
            img.classList.remove('d-none');
            const wrap = document.getElementById('previewFotoWrap');
            if (wrap) wrap.classList.add('d-none');
        };
        reader.readAsDataURL(this.files[0]);
    }
});

document.getElementById('editProfileForm').addEventListener('submit', function () {
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...';
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>