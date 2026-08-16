<?php
/**
 * Header - dipakai di semua halaman internal (butuh login)
 * Variabel opsional: $pageTitle, $activeMenu
 */
$pageTitle = $pageTitle ?? 'E-Wallet';
$activeMenu = $activeMenu ?? '';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= clean($pageTitle) ?> - <?= APP_NAME ?></title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body class="<?= (($_SESSION['dark_mode'] ?? 0) ? 'dark-mode' : '') ?>">

<div class="app-wrapper">

    <!-- Top bar -->
    <?php $__u = getCurrentUser(); ?>
    <div class="top-bar">
        <div class="top-bar-left">
            <a href="<?= BASE_URL ?>pengaturan.php" class="avatar-btn">
                <i class="fa-solid fa-bars"></i>
            </a>
            <div>
                <div class="greeting-title">Halo, <?= $__u ? clean(explode(' ', $__u['nama'])[0]) : 'Pengguna' ?> <span>👋</span></div>
                <div class="greeting-sub">Selamat datang kembali!</div>
            </div>
        </div>
        <div class="top-bar-right">
            <a href="<?= BASE_URL ?>notifikasi.php" class="icon-btn">
                <i class="fa-regular fa-bell"></i>
                <span id="notif-badge" class="notif-badge d-none"></span>
            </a>
        </div>
    </div>

    <?php if ($flash): ?>
    <div class="toast-flash toast-<?= clean($flash['type']) ?>" id="flashToast">
        <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
        <span><?= clean($flash['message']) ?></span>
    </div>
    <?php endif; ?>

    <div class="page-content">