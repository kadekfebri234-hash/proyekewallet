<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$user = getCurrentUser();
$pdo = getDBConnection();
$errors = [];
$success = null;

// Cari nama penerima otomatis lewat AJAX-like (fallback: ditampilkan manual setelah submit)
$no_hp_penerima = $nama_penerima_preview = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCSRF();

    $no_hp_penerima = clean($_POST['no_hp_penerima'] ?? '');
    $nominal        = (int)str_replace('.', '', $_POST['nominal'] ?? '0');
    $catatan        = clean($_POST['catatan'] ?? '');
    $password       = $_POST['password'] ?? '';

    // ==== VALIDASI ====
    if (!isValidPhone($no_hp_penerima)) {
        $errors[] = 'Nomor HP penerima tidak valid.';
    }
    if ($no_hp_penerima === $user['no_hp']) {
        $errors[] = 'Tidak bisa transfer ke nomor sendiri.';
    }
    if ($nominal < 10000) {
        $errors[] = 'Nominal transfer minimal Rp10.000.';
    }
    if (empty($password)) {
        $errors[] = 'Password wajib diisi untuk konfirmasi.';
    } elseif (!password_verify($password, $user['password'])) {
        $errors[] = 'Password salah.';
    }

    $penerima = null;
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE no_hp = ?");
        $stmt->execute([$no_hp_penerima]);
        $penerima = $stmt->fetch();

        if (!$penerima) {
            $errors[] = 'Nomor HP penerima tidak terdaftar.';
        } elseif ($penerima['status_akun'] !== 'aktif') {
            $errors[] = 'Akun penerima tidak aktif.';
        }
    }

    $biayaAdmin = 0; // gratis biaya admin sesuai promo FREETRANSFER
    $totalPotong = $nominal + $biayaAdmin;

    if (empty($errors) && (float)$user['saldo'] < $totalPotong) {
        $errors[] = 'Saldo tidak mencukupi.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $kodeTransaksi = generateKodeTransaksi('TRF');

            // Kurangi saldo pengirim
            $stmt = $pdo->prepare("UPDATE wallet SET saldo = saldo - ? WHERE id_user = ?");
            $stmt->execute([$totalPotong, $user['id_user']]);

            // Tambah saldo penerima
            $stmt = $pdo->prepare("UPDATE wallet SET saldo = saldo + ? WHERE id_user = ?");
            $stmt->execute([$nominal, $penerima['id_user']]);

            // Simpan record transfer
            $stmt = $pdo->prepare(
                "INSERT INTO transfer (kode_transaksi, id_pengirim, id_penerima, nominal, biaya_admin, catatan, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'sukses')"
            );
            $stmt->execute([$kodeTransaksi, $user['id_user'], $penerima['id_user'], $nominal, $biayaAdmin, $catatan]);

            // Ambil saldo terbaru untuk log transactions
            $stmt = $pdo->prepare("SELECT saldo FROM wallet WHERE id_user = ?");
            $stmt->execute([$user['id_user']]);
            $saldoPengirimAkhir = $stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT saldo FROM wallet WHERE id_user = ?");
            $stmt->execute([$penerima['id_user']]);
            $saldoPenerimaAkhir = $stmt->fetchColumn();

            // Log ke tabel transactions (pengirim)
            $stmt = $pdo->prepare(
                "INSERT INTO transactions (id_user, kode_transaksi, jenis, nominal, saldo_akhir, keterangan, status)
                 VALUES (?, ?, 'transfer_keluar', ?, ?, ?, 'sukses')"
            );
            $stmt->execute([$user['id_user'], $kodeTransaksi, $nominal, $saldoPengirimAkhir, 'Transfer ke ' . $penerima['nama']]);

            // Log ke tabel transactions (penerima)
            $stmt = $pdo->prepare(
                "INSERT INTO transactions (id_user, kode_transaksi, jenis, nominal, saldo_akhir, keterangan, status)
                 VALUES (?, ?, 'transfer_masuk', ?, ?, ?, 'sukses')"
            );
            $stmt->execute([$penerima['id_user'], $kodeTransaksi, $nominal, $saldoPenerimaAkhir, 'Transfer dari ' . $user['nama']]);

            // Notifikasi kedua belah pihak
            buatNotifikasi($user['id_user'], 'Transfer Berhasil', 'Anda berhasil transfer ' . formatRupiah($nominal) . ' ke ' . $penerima['nama'], 'transfer');
            buatNotifikasi($penerima['id_user'], 'Saldo Masuk', 'Anda menerima ' . formatRupiah($nominal) . ' dari ' . $user['nama'], 'transfer');

            $pdo->commit();

            setFlash('success', 'Transfer ' . formatRupiah($nominal) . ' ke ' . $penerima['nama'] . ' berhasil!');
            redirect('history.php');

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Terjadi kesalahan saat memproses transfer. Silakan coba lagi.';
        }
    } else {
        $nama_penerima_preview = $penerima['nama'] ?? '';
    }
}

$pageTitle = 'Transfer';
$activeMenu = '';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex align-items-center gap-2 mb-3">
    <a href="dashboard.php" class="icon-btn" style="background:#fff; box-shadow:0 4px 12px rgba(103,90,254,0.1);">
        <i class="fa-solid fa-arrow-left"></i>
    </a>
    <h5 class="mb-0 fw-semibold" style="font-size:16px;">Transfer Saldo</h5>
</div>

<div class="card-soft mb-3" style="background:var(--gradient); color:#fff;">
    <div style="font-size:12px; opacity:.9;">Saldo Anda saat ini</div>
    <div style="font-size:20px; font-weight:700;"><?= formatRupiah($user['saldo'] ?? 0) ?></div>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger py-2 px-3" style="border-radius:12px; font-size:13.5px;">
    <?php foreach ($errors as $err): ?>
        <div><i class="fa-solid fa-circle-exclamation me-1"></i> <?= clean($err) ?></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card-soft">
<form method="POST" action="transfer.php" id="transferForm">
    <?= csrfField() ?>

    <div class="mb-3">
        <label class="form-label small fw-semibold">Nomor HP Penerima</label>
        <input type="text" name="no_hp_penerima" class="form-control" placeholder="08xxxxxxxxxx"
               value="<?= clean($no_hp_penerima) ?>" required pattern="08[0-9]{8,12}">
        <?php if ($nama_penerima_preview): ?>
            <div class="small mt-1" style="color:var(--success);"><i class="fa-solid fa-circle-check"></i> <?= clean($nama_penerima_preview) ?></div>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <label class="form-label small fw-semibold">Nominal Transfer</label>
        <div class="input-group">
            <span class="input-group-text" style="border-radius:12px 0 0 12px; border-color:#EAE6F5;">Rp</span>
            <input type="text" name="nominal" id="nominalInput" class="form-control" placeholder="0"
                   inputmode="numeric" oninput="formatRupiahInput(this)" required>
        </div>
        <div class="small mt-1" style="color:#8A82A0;">Minimal Rp10.000</div>
    </div>

    <div class="mb-3">
        <label class="form-label small fw-semibold">Catatan (opsional)</label>
        <input type="text" name="catatan" class="form-control" placeholder="Contoh: Bayar makan siang" maxlength="255">
    </div>

    <div class="mb-4">
        <label class="form-label small fw-semibold">Password Konfirmasi</label>
        <input type="password" name="password" class="form-control" placeholder="Masukkan password Anda" required>
    </div>

    <button type="submit" class="btn btn-primary-grad">
        <i class="fa-solid fa-paper-plane me-1"></i> Kirim Sekarang
    </button>
</form>
</div>

<script>
document.getElementById('transferForm').addEventListener('submit', function () {
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Memproses...';
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>