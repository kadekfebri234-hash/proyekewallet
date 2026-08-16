<?php
/**
 * Auth Guard - Proteksi Halaman & Session
 */

// Cek apakah user sudah login (via session atau remember token)
function isLoggedIn(): bool
{
    if (isset($_SESSION['user_id'])) {
        return true;
    }

    // Cek remember me cookie
    if (isset($_COOKIE['remember_token'])) {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT id_user, nama, email, status_akun FROM users WHERE remember_token = ?");
        $stmt->execute([$_COOKIE['remember_token']]);
        $user = $stmt->fetch();

        if ($user && $user['status_akun'] === 'aktif') {
            $_SESSION['user_id'] = $user['id_user'];
            $_SESSION['user_nama'] = $user['nama'];
            $_SESSION['user_email'] = $user['email'];
            return true;
        }
    }

    return false;
}

// Wajib login, redirect ke login jika belum
function requireLogin(): void
{
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

// Wajib admin login
function requireAdminLogin(): void
{
    if (!isset($_SESSION['admin_id'])) {
        redirect('pages/admin/login.php');
    }
}

// Ambil data user yang sedang login
function getCurrentUser(): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    $pdo = getDBConnection();
    $stmt = $pdo->prepare(
        "SELECT u.*, w.saldo FROM users u
         LEFT JOIN wallet w ON w.id_user = u.id_user
         WHERE u.id_user = ?"
    );
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    return $user ?: null;
}