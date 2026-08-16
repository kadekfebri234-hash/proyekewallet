<?php
require_once __DIR__ . '/config/config.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$errors = [];
$nama = $email = $no_hp = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCSRF();

    $nama     = clean($_POST['nama'] ?? '');
    $email    = clean($_POST['email'] ?? '');
    $no_hp    = clean($_POST['no_hp'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    // ==== VALIDASI ====
    if (empty($nama) || strlen($nama) < 3) {
        $errors[] = 'Nama minimal 3 karakter.';
    }
    if (!isValidEmail($email)) {
        $errors[] = 'Format email tidak valid.';
    }
    if (!isValidPhone($no_hp)) {
        $errors[] = 'Nomor HP tidak valid. Gunakan format 08xxxxxxxxxx.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }
    if ($password !== $konfirmasi_password) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }

    $pdo = getDBConnection();

    if (empty($errors)) {
        // Cek email atau no HP sudah dipakai
        $stmt = $pdo->prepare("SELECT id_user FROM users WHERE email = ? OR no_hp = ?");
        $stmt->execute([$email, $no_hp]);
        if ($stmt->fetch()) {
            $errors[] = 'Email atau nomor HP sudah terdaftar.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Generate nomor akun unik
            do {
                $nomorAkun = generateNomorAkun();
                $cek = $pdo->prepare("SELECT id_user FROM users WHERE nomor_akun = ?");
                $cek->execute([$nomorAkun]);
            } while ($cek->fetch());

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                "INSERT INTO users (nama, email, no_hp, password, nomor_akun, level_akun, status_akun)
                 VALUES (?, ?, ?, ?, ?, 'basic', 'aktif')"
            );
            $stmt->execute([$nama, $email, $no_hp, $hashedPassword, $nomorAkun]);
            $idUser = (int)$pdo->lastInsertId();

            // Buat wallet dengan saldo awal 0
            $stmt = $pdo->prepare("INSERT INTO wallet (id_user, saldo) VALUES (?, 0)");
            $stmt->execute([$idUser]);

            // Buat tabungan default
            $stmt = $pdo->prepare("INSERT INTO saving (id_user, nama_tabungan, saldo_tabungan) VALUES (?, 'Tabungan Utama', 0)");
            $stmt->execute([$idUser]);

            // Buat settings default
            $stmt = $pdo->prepare("INSERT INTO settings (id_user) VALUES (?)");
            $stmt->execute([$idUser]);

            // Notifikasi selamat datang
            buatNotifikasi($idUser, 'Selamat Datang!', 'Akun Anda berhasil dibuat. Nomor akun Anda: ' . $nomorAkun, 'sistem');

            $pdo->commit();

            setFlash('success', 'Pendaftaran berhasil! Silakan login dengan akun Anda.');
            redirect('login.php');

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Terjadi kesalahan saat mendaftar. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar Akun - <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>

<div class="auth-wrapper">

    <div class="auth-logo">
        <div class="icon-circle-lg"><i class="fa-solid fa-user-plus"></i></div>
        <div class="auth-title">Buat Akun Baru</div>
        <div class="auth-sub">Daftar sekarang dan nikmati kemudahan transaksi</div>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger py-2 px-3" style="border-radius:12px; font-size:13.5px;">
        <?php foreach ($errors as $err): ?>
            <div><i class="fa-solid fa-circle-exclamation me-1"></i> <?= clean($err) ?></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="register.php" id="registerForm">
        <?= csrfField() ?>

        <div class="mb-3">
            <label class="form-label small fw-semibold">Nama Lengkap</label>
            <input type="text" name="nama" class="form-control" placeholder="Nama sesuai KTP"
                   value="<?= clean($nama) ?>" required minlength="3">
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold">Email</label>
            <input type="email" name="email" class="form-control" placeholder="nama@email.com"
                   value="<?= clean($email) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold">Nomor HP</label>
            <input type="text" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx"
                   value="<?= clean($no_hp) ?>" required pattern="08[0-9]{8,12}">
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold">Password</label>
            <div class="position-relative">
                <input type="password" name="password" id="passwordInput" class="form-control" placeholder="Minimal 6 karakter" required minlength="6">
                <i class="fa-regular fa-eye position-absolute togglePw" style="right:14px; top:12px; cursor:pointer; color:#8A82A0;"></i>
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label small fw-semibold">Konfirmasi Password</label>
            <div class="position-relative">
                <input type="password" name="konfirmasi_password" id="confirmInput" class="form-control" placeholder="Ulangi password" required minlength="6">
                <i class="fa-regular fa-eye position-absolute togglePw" data-target="confirmInput" style="right:14px; top:12px; cursor:pointer; color:#8A82A0;"></i>
            </div>
        </div>

        <button type="submit" class="btn btn-primary-grad mb-3">
            <i class="fa-solid fa-user-plus me-1"></i> Daftar Sekarang
        </button>

        <p class="text-center small" style="color:#8A82A0;">
            Sudah punya akun? <a href="login.php" class="auth-link">Masuk di sini</a>
        </p>
    </form>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.togglePw').forEach(function (icon) {
    icon.addEventListener('click', function () {
        const targetId = this.dataset.target || 'passwordInput';
        const input = document.getElementById(targetId);
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        this.classList.toggle('fa-eye', !isPassword);
        this.classList.toggle('fa-eye-slash', isPassword);
    });
});

document.getElementById('registerForm').addEventListener('submit', function (e) {
    const pw = document.getElementById('passwordInput').value;
    const confirm = document.getElementById('confirmInput').value;
    if (pw !== confirm) {
        e.preventDefault();
        alert('Konfirmasi password tidak sama!');
        return;
    }
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Memproses...';
});
</script>
</body>
</html>