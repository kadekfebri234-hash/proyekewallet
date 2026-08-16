<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$user = getCurrentUser();
$pdo = getDBConnection();
$errors = [];

$nominalOptions = [10000, 20000, 50000, 100000, 200000, 500000, 1000000];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCSRF();

    $nominal = (int)str_replace('.', '', $_POST['nominal'] ?? '0');
    $metode  = clean($_POST['metode'] ?? '');

    $metodeValid = ['bank', 'virtual_account', 'qris', 'e_banking'];

    if ($nominal < 10000) {
        $errors[] = 'Nominal top up minimal Rp10.000.';
    }
    if ($nominal > 10000000) {
        $errors[] = 'Nominal top up maksimal Rp10.000.000 per transaksi.';
    }
    if (!in_array($metode, $metodeValid, true)) {
        $errors[] = 'Metode pembayaran tidak valid.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $kodeTransaksi = generateKodeTransaksi('TOP');

            // Simpan record topup (simulasi: langsung sukses, tidak ada gateway asli)
            $stmt = $pdo->prepare(
                "INSERT INTO topup (kode_transaksi, id_user, nominal, metode, status) VALUES (?, ?, ?, ?, 'sukses')"
            );
            $stmt->execute([$kodeTransaksi, $user['id_user'], $nominal, $metode]);

            // Tambah saldo
            $stmt = $pdo->prepare("UPDATE wallet SET saldo = saldo + ? WHERE id_user = ?");
            $stmt->execute([$nominal, $user['id_user']]);

            // Ambil saldo terbaru
            $stmt = $pdo->prepare("SELECT saldo FROM wallet WHERE id_user = ?");
            $stmt->execute([$user['id_user']]);
            $saldoAkhir = $stmt->fetchColumn();

            // Log ke transactions
            $labelMetode = [
                'bank' => 'Transfer Bank', 'virtual_account' => 'Virtual Account',
                'qris' => 'QRIS', 'e_banking' => 'E-Banking',
            ][$metode];

            $stmt = $pdo->prepare(
                "INSERT INTO transactions (id_user, kode_transaksi, jenis, nominal, saldo_akhir, keterangan, status)
                 VALUES (?, ?, 'topup', ?, ?, ?, 'sukses')"
            );
            $stmt->execute([$user['id_user'], $kodeTransaksi, $nominal, $saldoAkhir, 'Top Up via ' . $labelMetode]);

            buatNotifikasi($user['id_user'], 'Top Up Berhasil', 'Saldo Anda bertambah ' . formatRupiah($nominal) . ' via ' . $labelMetode, 'topup');

            $pdo->commit();

            setFlash('success', 'Top up ' . formatRupiah($nominal) . ' berhasil! Saldo Anda sudah bertambah.');
            redirect('dashboard.php');

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Terjadi kesalahan saat memproses top up. Silakan coba lagi.';
        }
    }
}

$pageTitle = 'Top Up';
$activeMenu = '';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex align-items-center gap-2 mb-3">
    <a href="dashboard.php" class="icon-btn" style="background:#fff; box-shadow:0 4px 12px rgba(103,90,254,0.1);">
        <i class="fa-solid fa-arrow-left"></i>
    </a>
    <h5 class="mb-0 fw-semibold" style="font-size:16px;">Top Up Saldo</h5>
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

<form method="POST" action="topup.php" id="topupForm">
    <?= csrfField() ?>

    <div class="section-title"><span>Pilih Nominal</span></div>
    <div class="card-soft">
        <div class="row g-2">
            <?php foreach ($nominalOptions as $opt): ?>
            <div class="col-4">
                <button type="button" class="btn nominal-btn w-100" data-value="<?= $opt ?>"
                        style="border:1.5px solid #EAE6F5; border-radius:12px; padding:10px 4px; font-size:12.5px; font-weight:600; color:var(--text-dark); background:#fff;">
                    <?= formatRupiah($opt) ?>
                </button>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="mt-3">
            <label class="form-label small fw-semibold">Atau Masukkan Nominal Lain</label>
            <div class="input-group">
                <span class="input-group-text" style="border-radius:12px 0 0 12px; border-color:#EAE6F5;">Rp</span>
                <input type="text" name="nominal" id="nominalInput" class="form-control" placeholder="0"
                       inputmode="numeric" oninput="formatRupiahInput(this)" required>
            </div>
        </div>
    </div>

    <div class="section-title mt-3"><span>Metode Pembayaran</span></div>
    <div class="card-soft">
        <?php
        $metodeList = [
            'bank'            => ['icon' => 'fa-building-columns', 'label' => 'Transfer Bank', 'sub' => 'BCA, Mandiri, BNI, BRI'],
            'virtual_account' => ['icon' => 'fa-credit-card', 'label' => 'Virtual Account', 'sub' => 'Bayar via ATM/Mobile Banking'],
            'qris'            => ['icon' => 'fa-qrcode', 'label' => 'QRIS', 'sub' => 'Scan dari e-wallet lain'],
            'e_banking'       => ['icon' => 'fa-laptop', 'label' => 'E-Banking', 'sub' => 'Internet banking'],
        ];
        $first = true;
        foreach ($metodeList as $key => $m):
        ?>
        <label class="d-flex align-items-center gap-3 py-2" style="cursor:pointer; <?= !$first ? 'border-top:1px solid #F0EDF9;' : '' ?>">
            <input type="radio" name="metode" value="<?= $key ?>" class="form-check-input" <?= $first ? 'checked' : '' ?> required>
            <div class="trx-icon icon-blue" style="width:38px;height:38px;font-size:14px;">
                <i class="fa-solid <?= $m['icon'] ?>"></i>
            </div>
            <div>
                <div class="trx-title"><?= $m['label'] ?></div>
                <div class="trx-sub"><?= $m['sub'] ?></div>
            </div>
        </label>
        <?php $first = false; endforeach; ?>
    </div>

    <button type="submit" class="btn btn-primary-grad mt-3">
        <i class="fa-solid fa-circle-plus me-1"></i> Top Up Sekarang
    </button>
</form>

<script>
document.querySelectorAll('.nominal-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.nominal-btn').forEach(b => {
            b.style.borderColor = '#EAE6F5';
            b.style.background = '#fff';
            b.style.color = 'var(--text-dark)';
        });
        this.style.borderColor = 'var(--primary)';
        this.style.background = 'var(--primary)';
        this.style.color = '#fff';

        const input = document.getElementById('nominalInput');
        input.value = new Intl.NumberFormat('id-ID').format(this.dataset.value);
    });
});

document.getElementById('topupForm').addEventListener('submit', function () {
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Memproses...';
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>