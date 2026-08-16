<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$user = getCurrentUser();
$pdo = getDBConnection();
$errors = [];

$stmt = $pdo->prepare("SELECT * FROM saving WHERE id_user = ? LIMIT 1");
$stmt->execute([$user['id_user']]);
$tabungan = $stmt->fetch();

if (!$tabungan) {
    // fallback kalau belum ada (akun lama sebelum kolom saving ditambahkan)
    $stmt = $pdo->prepare("INSERT INTO saving (id_user, nama_tabungan, saldo_tabungan) VALUES (?, 'Tabungan Utama', 0)");
    $stmt->execute([$user['id_user']]);
    $tabungan = ['id_saving' => $pdo->lastInsertId(), 'saldo_tabungan' => 0, 'nama_tabungan' => 'Tabungan Utama'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCSRF();

    $aksi    = clean($_POST['aksi'] ?? '');
    $nominal = (int)str_replace('.', '', $_POST['nominal'] ?? '0');

    if (!in_array($aksi, ['setor', 'tarik'], true)) {
        $errors[] = 'Aksi tidak valid.';
    }
    if ($nominal < 10000) {
        $errors[] = 'Nominal minimal Rp10.000.';
    }

    if (empty($errors) && $aksi === 'setor' && (float)$user['saldo'] < $nominal) {
        $errors[] = 'Saldo utama tidak mencukupi.';
    }
    if (empty($errors) && $aksi === 'tarik' && (float)$tabungan['saldo_tabungan'] < $nominal) {
        $errors[] = 'Saldo tabungan tidak mencukupi.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            if ($aksi === 'setor') {
                // Kurangi saldo utama, tambah saldo tabungan
                $pdo->prepare("UPDATE wallet SET saldo = saldo - ? WHERE id_user = ?")->execute([$nominal, $user['id_user']]);
                $pdo->prepare("UPDATE saving SET saldo_tabungan = saldo_tabungan + ? WHERE id_saving = ?")->execute([$nominal, $tabungan['id_saving']]);
                $jenisLog = 'tabungan_masuk';
                $ket = 'Setor ke Tabungan';
            } else {
                // Kurangi saldo tabungan, tambah saldo utama
                $pdo->prepare("UPDATE saving SET saldo_tabungan = saldo_tabungan - ? WHERE id_saving = ?")->execute([$nominal, $tabungan['id_saving']]);
                $pdo->prepare("UPDATE wallet SET saldo = saldo + ? WHERE id_user = ?")->execute([$nominal, $user['id_user']]);
                $jenisLog = 'tabungan_keluar';
                $ket = 'Tarik dari Tabungan';
            }

            $pdo->prepare("INSERT INTO saving_history (id_saving, jenis, nominal) VALUES (?, ?, ?)")
                ->execute([$tabungan['id_saving'], $aksi, $nominal]);

            $stmt = $pdo->prepare("SELECT saldo FROM wallet WHERE id_user = ?");
            $stmt->execute([$user['id_user']]);
            $saldoAkhir = $stmt->fetchColumn();

            $kodeTransaksi = generateKodeTransaksi('SAV');
            $pdo->prepare(
                "INSERT INTO transactions (id_user, kode_transaksi, jenis, nominal, saldo_akhir, keterangan, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'sukses')"
            )->execute([$user['id_user'], $kodeTransaksi, $jenisLog, $nominal, $saldoAkhir, $ket]);

            buatNotifikasi($user['id_user'], ucfirst($aksi) . ' Tabungan Berhasil', $ket . ' sebesar ' . formatRupiah($nominal), 'sistem');

            $pdo->commit();

            setFlash('success', ucfirst($aksi) . ' tabungan ' . formatRupiah($nominal) . ' berhasil!');
            redirect('tabungan.php');

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Terjadi kesalahan. Silakan coba lagi.';
        }
    }
}

// Riwayat tabungan
$stmt = $pdo->prepare("SELECT * FROM saving_history WHERE id_saving = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$tabungan['id_saving']]);
$riwayatTabungan = $stmt->fetchAll();

$pageTitle = 'Tabungan';
$activeMenu = 'tabungan';
require_once __DIR__ . '/includes/header.php';
?>

<h5 class="fw-semibold mb-3" style="font-size:16px;">Tabungan</h5>

<div class="card-soft" style="background:var(--gradient); color:#fff;">
    <div style="font-size:12px; opacity:.9;"><i class="fa-solid fa-piggy-bank"></i> <?= clean($tabungan['nama_tabungan']) ?></div>
    <div style="font-size:24px; font-weight:700; margin:6px 0 2px;"><?= formatRupiah($tabungan['saldo_tabungan']) ?></div>
    <div style="font-size:11.5px; opacity:.85;">Saldo utama: <?= formatRupiah($user['saldo'] ?? 0) ?></div>
</div>

<div class="row g-2 mt-1">
    <div class="col-6">
        <button type="button" class="btn w-100" data-bs-toggle="modal" data-bs-target="#setorModal"
                style="border-radius:12px; padding:12px; font-weight:600; background:var(--icon-green-bg); color:var(--icon-green); border:none;">
            <i class="fa-solid fa-arrow-down me-1"></i> Setor
        </button>
    </div>
    <div class="col-6">
        <button type="button" class="btn w-100" data-bs-toggle="modal" data-bs-target="#tarikModal"
                style="border-radius:12px; padding:12px; font-weight:600; background:var(--icon-blue-bg); color:var(--icon-blue); border:none;">
            <i class="fa-solid fa-arrow-up me-1"></i> Tarik
        </button>
    </div>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger py-2 px-3 mt-3" style="border-radius:12px; font-size:13.5px;">
    <?php foreach ($errors as $err): ?>
        <div><i class="fa-solid fa-circle-exclamation me-1"></i> <?= clean($err) ?></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ==== RIWAYAT TABUNGAN ==== -->
<div class="section-title mt-3"><span>Riwayat Tabungan</span></div>
<div class="card-soft">
    <?php if (empty($riwayatTabungan)): ?>
        <div class="text-center py-4" style="color:#8A82A0; font-size:13px;">Belum ada riwayat tabungan.</div>
    <?php else: ?>
        <?php foreach ($riwayatTabungan as $h): $isSetor = $h['jenis'] === 'setor'; ?>
        <div class="trx-item">
            <div class="trx-icon <?= $isSetor ? 'icon-green' : 'icon-blue' ?>">
                <i class="fa-solid <?= $isSetor ? 'fa-arrow-down' : 'fa-arrow-up' ?>"></i>
            </div>
            <div>
                <div class="trx-title"><?= $isSetor ? 'Setor Tabungan' : 'Tarik Tabungan' ?></div>
                <div class="trx-sub"><?= formatTanggal($h['created_at']) ?></div>
            </div>
            <div class="trx-amount <?= $isSetor ? 'in' : 'out' ?>">
                <?= $isSetor ? '+' : '-' ?><?= formatRupiah($h['nominal']) ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Modal Setor -->
<div class="modal fade" id="setorModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:18px; border:none;">
            <div class="modal-body p-4">
                <h6 class="fw-bold mb-3">Setor ke Tabungan</h6>
                <form method="POST" action="tabungan.php">
                    <?= csrfField() ?>
                    <input type="hidden" name="aksi" value="setor">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nominal</label>
                        <div class="input-group">
                            <span class="input-group-text" style="border-radius:12px 0 0 12px; border-color:#EAE6F5;">Rp</span>
                            <input type="text" name="nominal" class="form-control" placeholder="0" inputmode="numeric" oninput="formatRupiahInput(this)" required>
                        </div>
                        <div class="small mt-1" style="color:#8A82A0;">Dari saldo utama: <?= formatRupiah($user['saldo'] ?? 0) ?></div>
                    </div>
                    <button type="submit" class="btn btn-primary-grad">Setor Sekarang</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tarik -->
<div class="modal fade" id="tarikModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:18px; border:none;">
            <div class="modal-body p-4">
                <h6 class="fw-bold mb-3">Tarik dari Tabungan</h6>
                <form method="POST" action="tabungan.php">
                    <?= csrfField() ?>
                    <input type="hidden" name="aksi" value="tarik">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nominal</label>
                        <div class="input-group">
                            <span class="input-group-text" style="border-radius:12px 0 0 12px; border-color:#EAE6F5;">Rp</span>
                            <input type="text" name="nominal" class="form-control" placeholder="0" inputmode="numeric" oninput="formatRupiahInput(this)" required>
                        </div>
                        <div class="small mt-1" style="color:#8A82A0;">Saldo tabungan: <?= formatRupiah($tabungan['saldo_tabungan']) ?></div>
                    </div>
                    <button type="submit" class="btn btn-primary-grad">Tarik Sekarang</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>