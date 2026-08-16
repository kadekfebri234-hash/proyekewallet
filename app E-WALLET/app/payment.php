<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$user = getCurrentUser();
$pdo = getDBConnection();
$errors = [];

$jenisList = [
    'pulsa'          => ['icon' => 'fa-mobile-screen',    'label' => 'Pulsa',          'sub' => 'Semua operator',        'nominal' => [10000, 20000, 25000, 50000, 100000, 150000]],
    'token_listrik'  => ['icon' => 'fa-bolt',              'label' => 'Token Listrik',  'sub' => 'PLN Prabayar',          'nominal' => [20000, 50000, 100000, 200000, 500000]],
    'internet'       => ['icon' => 'fa-wifi',              'label' => 'Internet',       'sub' => 'IndiHome, First Media, dll', 'nominal' => []],
    'bpjs'           => ['icon' => 'fa-notes-medical',     'label' => 'BPJS',           'sub' => 'Kesehatan / Ketenagakerjaan', 'nominal' => []],
    'air'            => ['icon' => 'fa-droplet',           'label' => 'PDAM / Air',     'sub' => 'Tagihan air bulanan',   'nominal' => []],
];

$jenisAktif = clean($_GET['jenis'] ?? $_POST['jenis'] ?? 'pulsa');
if (!isset($jenisList[$jenisAktif])) {
    $jenisAktif = 'pulsa';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCSRF();

    $jenisAktif    = clean($_POST['jenis'] ?? '');
    $nomorTujuan   = clean($_POST['nomor_tujuan'] ?? '');
    $nominal       = (int)str_replace('.', '', $_POST['nominal'] ?? '0');
    $password      = $_POST['password'] ?? '';

    if (!isset($jenisList[$jenisAktif])) {
        $errors[] = 'Jenis pembayaran tidak valid.';
    }
    if (empty($nomorTujuan) || strlen($nomorTujuan) < 5) {
        $errors[] = 'Nomor tujuan tidak valid.';
    }
    if ($nominal < 5000) {
        $errors[] = 'Nominal minimal Rp5.000.';
    }
    if (empty($password)) {
        $errors[] = 'Password wajib diisi untuk konfirmasi.';
    } elseif (!password_verify($password, $user['password'])) {
        $errors[] = 'Password salah.';
    }

    $biayaAdmin = 2500;
    $totalBayar = $nominal + $biayaAdmin;

    if (empty($errors) && (float)$user['saldo'] < $totalBayar) {
        $errors[] = 'Saldo tidak mencukupi (termasuk biaya admin Rp2.500).';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $kodeTransaksi = generateKodeTransaksi('PAY');

            $stmt = $pdo->prepare(
                "INSERT INTO payment (kode_transaksi, id_user, jenis, nomor_tujuan, nominal, biaya_admin, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'sukses')"
            );
            $stmt->execute([$kodeTransaksi, $user['id_user'], $jenisAktif, $nomorTujuan, $nominal, $biayaAdmin]);

            $stmt = $pdo->prepare("UPDATE wallet SET saldo = saldo - ? WHERE id_user = ?");
            $stmt->execute([$totalBayar, $user['id_user']]);

            $stmt = $pdo->prepare("SELECT saldo FROM wallet WHERE id_user = ?");
            $stmt->execute([$user['id_user']]);
            $saldoAkhir = $stmt->fetchColumn();

            $stmt = $pdo->prepare(
                "INSERT INTO transactions (id_user, kode_transaksi, jenis, nominal, saldo_akhir, keterangan, status)
                 VALUES (?, ?, 'payment', ?, ?, ?, 'sukses')"
            );
            $stmt->execute([$user['id_user'], $kodeTransaksi, $totalBayar, $saldoAkhir, $jenisList[$jenisAktif]['label'] . ' - ' . $nomorTujuan]);

            buatNotifikasi($user['id_user'], 'Pembayaran Berhasil', $jenisList[$jenisAktif]['label'] . ' ' . formatRupiah($nominal) . ' berhasil diproses', 'payment');

            $pdo->commit();

            setFlash('success', 'Pembayaran ' . $jenisList[$jenisAktif]['label'] . ' berhasil!');
            redirect('history.php');

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Terjadi kesalahan saat memproses pembayaran. Silakan coba lagi.';
        }
    }
}

$pageTitle = 'Bayar Tagihan';
$activeMenu = '';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex align-items-center gap-2 mb-3">
    <a href="dashboard.php" class="icon-btn" style="background:#fff; box-shadow:0 4px 12px rgba(103,90,254,0.1);">
        <i class="fa-solid fa-arrow-left"></i>
    </a>
    <h5 class="mb-0 fw-semibold" style="font-size:16px;">Bayar Tagihan</h5>
</div>

<div class="card-soft mb-3" style="background:var(--gradient); color:#fff;">
    <div style="font-size:12px; opacity:.9;">Saldo Anda saat ini</div>
    <div style="font-size:20px; font-weight:700;"><?= formatRupiah($user['saldo'] ?? 0) ?></div>
</div>

<!-- ==== TAB JENIS TAGIHAN ==== -->
<div class="d-flex gap-2 mb-3" style="overflow-x:auto;">
    <?php foreach ($jenisList as $key => $j): $isActive = $jenisAktif === $key; ?>
    <a href="payment.php?jenis=<?= $key ?>" class="text-decoration-none text-center"
       style="flex-shrink:0; width:78px;">
        <div class="mx-auto mb-1 d-flex align-items-center justify-content-center"
             style="width:50px; height:50px; border-radius:14px;
                    background:<?= $isActive ? 'var(--gradient)' : '#fff' ?>;
                    color:<?= $isActive ? '#fff' : 'var(--icon-orange)' ?>;
                    box-shadow:0 2px 8px rgba(103,90,254,0.08); font-size:18px;">
            <i class="fa-solid <?= $j['icon'] ?>"></i>
        </div>
        <span style="font-size:10.5px; color:<?= $isActive ? 'var(--primary)' : 'var(--text-muted)' ?>; font-weight:<?= $isActive ? '600' : '400' ?>;">
            <?= $j['label'] ?>
        </span>
    </a>
    <?php endforeach; ?>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger py-2 px-3" style="border-radius:12px; font-size:13.5px;">
    <?php foreach ($errors as $err): ?>
        <div><i class="fa-solid fa-circle-exclamation me-1"></i> <?= clean($err) ?></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card-soft">
<form method="POST" action="payment.php" id="paymentForm">
    <?= csrfField() ?>
    <input type="hidden" name="jenis" value="<?= clean($jenisAktif) ?>">

    <div class="d-flex align-items-center gap-2 mb-3">
        <div class="trx-icon icon-orange"><i class="fa-solid <?= $jenisList[$jenisAktif]['icon'] ?>"></i></div>
        <div>
            <div class="trx-title"><?= $jenisList[$jenisAktif]['label'] ?></div>
            <div class="trx-sub"><?= $jenisList[$jenisAktif]['sub'] ?></div>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label small fw-semibold">
            <?= $jenisAktif === 'pulsa' ? 'Nomor HP Tujuan' : ($jenisAktif === 'token_listrik' ? 'ID Pelanggan / Meter' : 'Nomor Pelanggan') ?>
        </label>
        <input type="text" name="nomor_tujuan" class="form-control"
               placeholder="Masukkan nomor tujuan" required minlength="5">
    </div>

    <?php if (!empty($jenisList[$jenisAktif]['nominal'])): ?>
    <div class="mb-3">
        <label class="form-label small fw-semibold">Pilih Nominal</label>
        <div class="row g-2">
            <?php foreach ($jenisList[$jenisAktif]['nominal'] as $opt): ?>
            <div class="col-4">
                <button type="button" class="btn nominal-btn w-100" data-value="<?= $opt ?>"
                        style="border:1.5px solid #EAE6F5; border-radius:12px; padding:9px 4px; font-size:12px; font-weight:600; color:var(--text-dark); background:#fff;">
                    <?= formatRupiah($opt) ?>
                </button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="mb-3">
        <label class="form-label small fw-semibold">Nominal</label>
        <div class="input-group">
            <span class="input-group-text" style="border-radius:12px 0 0 12px; border-color:#EAE6F5;">Rp</span>
            <input type="text" name="nominal" id="nominalInput" class="form-control" placeholder="0"
                   inputmode="numeric" oninput="formatRupiahInput(this)" required>
        </div>
        <div class="small mt-1" style="color:#8A82A0;">+ Biaya admin Rp2.500</div>
    </div>

    <div class="mb-4">
        <label class="form-label small fw-semibold">Password Konfirmasi</label>
        <input type="password" name="password" class="form-control" placeholder="Masukkan password Anda" required>
    </div>

    <button type="submit" class="btn btn-primary-grad">
        <i class="fa-solid fa-file-invoice-dollar me-1"></i> Bayar Sekarang
    </button>
</form>
</div>

<script>
document.querySelectorAll('.nominal-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.nominal-btn').forEach(b => {
            b.style.borderColor = '#EAE6F5'; b.style.background = '#fff'; b.style.color = 'var(--text-dark)';
        });
        this.style.borderColor = 'var(--primary)';
        this.style.background = 'var(--primary)';
        this.style.color = '#fff';
        document.getElementById('nominalInput').value = new Intl.NumberFormat('id-ID').format(this.dataset.value);
    });
});

document.getElementById('paymentForm').addEventListener('submit', function () {
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Memproses...';
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>