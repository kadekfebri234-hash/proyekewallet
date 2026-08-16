<?php
require_once __DIR__ . '/config/config.php';

// Jika sudah login, langsung ke dashboard
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCSRF();

    $email    = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (empty($email) || empty($password)) {
        $errors[] = 'Email dan password wajib diisi.';
    }

    if (empty($errors)) {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {

            if ($user['status_akun'] !== 'aktif') {
                catatLoginHistory($user['id_user'], 'gagal');
                $errors[] = 'Akun Anda ' . $user['status_akun'] . '. Hubungi admin untuk info lebih lanjut.';
            } else {
                // Login berhasil - set session
                session_regenerate_id(true);
                $_SESSION['user_id']    = $user['id_user'];
                $_SESSION['user_nama']  = $user['nama'];
                $_SESSION['user_email'] = $user['email'];

                // Remember Me
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    $stmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id_user = ?");
                    $stmt->execute([$token, $user['id_user']]);
                    setcookie('remember_token', $token, time() + (86400 * 30), '/', '', false, true);
                }

                catatLoginHistory($user['id_user'], 'berhasil');
                setFlash('success', 'Selamat datang kembali, ' . $user['nama'] . '!');
                redirect('dashboard.php');
            }
        } else {
            catatLoginHistory($user['id_user'] ?? null, 'gagal');
            $errors[] = 'Email atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>

<div class="auth-wrapper">

    <div class="auth-logo">
        <div class="icon-circle-lg"><i class="fa-solid fa-wallet"></i></div>
        <div class="auth-title">Masuk ke <?= APP_NAME ?></div>
        <div class="auth-sub">Kelola keuanganmu dengan mudah dan aman</div>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger py-2 px-3" style="border-radius:12px; font-size:13.5px;">
        <?php foreach ($errors as $err): ?>
            <div><i class="fa-solid fa-circle-exclamation me-1"></i> <?= clean($err) ?></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="login.php" id="loginForm">
        <?= csrfField() ?>

        <div class="mb-3">
            <label class="form-label small fw-semibold">Email</label>
            <input type="email" name="email" class="form-control" placeholder="nama@email.com"
                   value="<?= isset($email) ? clean($email) : '' ?>" required autofocus>
        </div>

        <div class="mb-2">
            <label class="form-label small fw-semibold">Password</label>
            <div class="position-relative">
                <input type="password" name="password" id="passwordInput" class="form-control" placeholder="Masukkan password" required>
                <i class="fa-regular fa-eye position-absolute" id="togglePassword"
                   style="right:14px; top:12px; cursor:pointer; color:#8A82A0;"></i>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4 mt-2">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label small" for="remember">Ingat saya</label>
            </div>
            <a href="lupa_password.php" class="auth-link small">Lupa password?</a>
        </div>

        <button type="submit" class="btn btn-primary-grad mb-3">
            <i class="fa-solid fa-right-to-bracket me-1"></i> Masuk
        </button>

        <p class="text-center small" style="color:#8A82A0;">
            Belum punya akun? <a href="register.php" class="auth-link">Daftar sekarang</a>
        </p>
    </form>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('togglePassword').addEventListener('click', function () {
    const input = document.getElementById('passwordInput');
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    this.classList.toggle('fa-eye', !isPassword);
    this.classList.toggle('fa-eye-slash', isPassword);
});

document.getElementById('loginForm').addEventListener('submit', function () {
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Memproses...';
});
</script>
</body>
</html>