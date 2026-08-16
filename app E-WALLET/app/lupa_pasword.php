<?php
require_once __DIR__ . '/config/config.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$pdo = getDBConnection();
$errors = [];

// Tentukan step aktif dari session
$step = $_SESSION['reset_step'] ?? 1;

// ==== STEP 1: Input email, kirim OTP (simulasi) ====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'step1') {
    requireValidCSRF();
    $email = clean($_POST['email'] ?? '');

    if (!isValidEmail($email)) {
        $errors[] = 'Format email tidak valid.';
    } else {
        $stmt = $pdo->prepare("SELECT id_user, nama FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $userFound = $stmt->fetch();

        if (!$userFound) {
            $errors[] = 'Email tidak terdaftar.';
        } else {
            $kodeOtp = generateOTP();
            $stmt = $pdo->prepare(
                "INSERT INTO otp (id_user, kode_otp, tujuan, expired_at) VALUES (?, ?, 'reset_password', DATE_ADD(NOW(), INTERVAL 5 MINUTE))"
            );
            $stmt->execute([$userFound['id_user'], $kodeOtp]);

            $_SESSION['reset_id_user'] = $userFound['id_user'];
            $_SESSION['reset_email']   = $email;
            $_SESSION['reset_step']    = 2;
            // Simulasi: OTP ditampilkan langsung di layar (bukan dikirim email/SMS asli)
            $_SESSION['reset_otp_simulasi'] = $kodeOtp;

            redirect('lupa_password.php');
        }
    }
}

// ==== STEP 2: Verifikasi OTP ====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'step2') {
    requireValidCSRF();
    $kodeInput = clean($_POST['kode_otp'] ?? '');

    if (empty($_SESSION['reset_id_user'])) {
        redirect('lupa_password.php');
    }

    $stmt = $pdo->prepare(
        "SELECT * FROM otp WHERE id_user = ? AND tujuan = 'reset_password' AND is_used = 0
         ORDER BY created_at DESC LIMIT 1"
    );
    $stmt->execute([$_SESSION['reset_id_user']]);
    $otpData = $stmt->fetch();

    if (!$otpData) {
        $errors[] = 'Kode OTP tidak ditemukan. Silakan ulangi dari awal.';
        $_SESSION['reset_step'] = 1;
    } elseif (strtotime($otpData['expired_at']) < time()) {
        $errors[] = 'Kode OTP sudah kedaluwarsa. Silakan minta kode baru.';
    } elseif ($otpData['kode_otp'] !== $kodeInput) {
        $errors[] = 'Kode OTP salah.';
    } else {
        $pdo->prepare("UPDATE otp SET is_used = 1 WHERE id_otp = ?")->execute([$otpData['id_otp']]);
        $_SESSION['reset_step'] = 3;
        redirect('lupa_password.php');
    }
}

// ==== STEP 3: Password baru ====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'step3') {
    requireValidCSRF();
    $passwordBaru   = $_POST['password_baru'] ?? '';
    $konfirmasiBaru = $_POST['konfirmasi_baru'] ?? '';

    if (empty($_SESSION['reset_id_user'])) {
        redirect('lupa_password.php');
    }

    if (strlen($passwordBaru) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    } elseif ($passwordBaru !== $konfirmasiBaru) {
        $errors[] = 'Konfirmasi password tidak sama.';
    } else {
        $hash = password_hash($passwordBaru, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?");
        $stmt->execute([$hash, $_SESSION['reset_id_user']]);

        buatNotifikasi($_SESSION['reset_id_user'], 'Password Direset', 'Password Anda berhasil direset via lupa password pada ' . date('d M Y H:i'), 'sistem');

        unset($_SESSION['reset_id_user'], $_SESSION['reset_email'], $_SESSION['reset_step'], $_SESSION['reset_otp_simulasi']);

        setFlash('success', 'Password berhasil direset. Silakan login dengan password baru.');
        redirect('login.php');
    }
}

$step = $_SESSION['reset_step'] ?? 1;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lupa Password - <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>

<div class="auth-wrapper">

    <div class="auth-logo">
        <div class="icon-circle-lg"><i class="fa-solid fa-key"></i></div>
        <div class="auth-title">Lupa Password</div>
        <div class="auth-sub">
            <?= $step === 1 ? 'Masukkan email terdaftar Anda' : ($step === 2 ? 'Masukkan kode OTP yang dikirim' : 'Buat password baru Anda') ?>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger py-2 px-3" style="border-radius:12px; font-size:13.5px;">
        <?php foreach ($errors as $err): ?>
            <div><i class="fa-solid fa-circle-exclamation me-1"></i> <?= clean($err) ?></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($step === 1): ?>
    <form method="POST" action="lupa_password.php">
        <?= csrfField() ?>
        <input type="hidden" name="form" value="step1">
        <div class="mb-4">
            <label class="form-label small fw-semibold">Email</label>
            <input type="email" name="email" class="form-control" placeholder="nama@email.com" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary-grad mb-3">
            <i class="fa-solid fa-paper-plane me-1"></i> Kirim Kode OTP
        </button>
    </form>

    <?php elseif ($step === 2): ?>
    <div class="alert alert-info py-2 px-3 mb-3" style="border-radius:12px; font-size:12.5px; background:#EAF1FF; border:none; color:#2B2A3D;">
        <i class="fa-solid fa-circle-info me-1"></i> <strong>Simulasi OTP</strong> (tanpa gateway SMS/email asli).
        Kode Anda: <strong style="letter-spacing:2px;"><?= clean($_SESSION['reset_otp_simulasi'] ?? '------') ?></strong>
        &mdash; berlaku 5 menit.
    </div>
    <form method="POST" action="lupa_password.php">
        <?= csrfField() ?>
        <input type="hidden" name="form" value="step2">
        <div class="mb-4">
            <label class="form-label small fw-semibold">Kode OTP</label>
            <input type="text" name="kode_otp" class="form-control text-center" maxlength="6"
                   style="letter-spacing:6px; font-size:20px; font-weight:700;" placeholder="------" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary-grad mb-3">
            <i class="fa-solid fa-circle-check me-1"></i> Verifikasi
        </button>
    </form>

    <?php else: ?>
    <form method="POST" action="lupa_password.php">
        <?= csrfField() ?>
        <input type="hidden" name="form" value="step3">
        <div class="mb-3">
            <label class="form-label small fw-semibold">Password Baru</label>
            <input type="password" name="password_baru" class="form-control" placeholder="Minimal 6 karakter" required minlength="6" autofocus>
        </div>
        <div class="mb-4">
            <label class="form-label small fw-semibold">Konfirmasi Password Baru</label>
            <input type="password" name="konfirmasi_baru" class="form-control" placeholder="Ulangi password baru" required minlength="6">
        </div>
        <button type="submit" class="btn btn-primary-grad mb-3">
            <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Password Baru
        </button>
    </form>
    <?php endif; ?>

    <p class="text-center small" style="color:#8A82A0;">
        Ingat password? <a href="login.php" class="auth-link">Masuk di sini</a>
    </p>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>