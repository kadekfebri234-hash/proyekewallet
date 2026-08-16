<?php
/**
 * Kumpulan Fungsi Helper
 */

// Bersihkan input dari XSS
function clean(string $data): string
{
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Format Rupiah
function formatRupiah($angka): string
{
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}

// Format tanggal Indonesia
function formatTanggal(string $tanggal, bool $withTime = true): string
{
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $ts = strtotime($tanggal);
    $hasil = date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    if ($withTime) {
        $hasil .= ', ' . date('H:i', $ts);
    }
    return $hasil;
}

// Generate kode transaksi unik
function generateKodeTransaksi(string $prefix = 'TRX'): string
{
    return $prefix . date('YmdHis') . rand(100, 999);
}

// Generate nomor akun unik (10 digit)
function generateNomorAkun(): string
{
    return '80' . str_pad((string)rand(0, 99999999), 8, '0', STR_PAD_LEFT);
}

// Generate OTP 6 digit
function generateOTP(): string
{
    return (string)rand(100000, 999999);
}

// Redirect helper
function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

// Flash message (pakai session, tampil sekali lalu hilang)
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// JSON response helper (untuk endpoint API)
function jsonResponse(bool $success, string $message, array $data = [], int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ]);
    exit;
}

// Validasi nomor HP Indonesia
function isValidPhone(string $phone): bool
{
    return (bool)preg_match('/^08[0-9]{8,12}$/', $phone);
}

// Validasi email
function isValidEmail(string $email): bool
{
    return (bool)filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Catat riwayat login
function catatLoginHistory(?int $idUser, string $status): void
{
    $pdo = getDBConnection();
    $stmt = $pdo->prepare(
        "INSERT INTO login_history (id_user, ip_address, device, status) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([
        $idUser,
        $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        $status,
    ]);
}

// Buat notifikasi untuk user
function buatNotifikasi(int $idUser, string $judul, string $pesan, string $tipe): void
{
    $pdo = getDBConnection();
    $stmt = $pdo->prepare(
        "INSERT INTO notifications (id_user, judul, pesan, tipe) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$idUser, $judul, $pesan, $tipe]);
}