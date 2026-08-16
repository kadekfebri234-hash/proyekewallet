<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$user = getCurrentUser();

// Data yang di-encode ke QR milik user (format sederhana: EWALLET|nomor_akun|nama)
$qrPayload = 'EWALLET|' . $user['nomor_akun'] . '|' . $user['nama'];
$qrImageUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=10&data=' . urlencode($qrPayload);

$pageTitle = 'Scan QR';
$activeMenu = '';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex align-items-center gap-2 mb-3">
    <a href="dashboard.php" class="icon-btn" style="background:#fff; box-shadow:0 4px 12px rgba(103,90,254,0.1);">
        <i class="fa-solid fa-arrow-left"></i>
    </a>
    <h5 class="mb-0 fw-semibold" style="font-size:16px;">QR Payment</h5>
</div>

<!-- ==== TAB SWITCH ==== -->
<ul class="nav nav-pills mb-3" style="background:#fff; border-radius:14px; padding:5px; box-shadow:0 2px 8px rgba(103,90,254,0.08);">
    <li class="nav-item flex-fill">
        <button class="nav-link active w-100" id="tab-scan-btn" data-bs-toggle="pill" data-bs-target="#tab-scan" type="button"
                style="border-radius:10px; font-size:13px; font-weight:600;">
            <i class="fa-solid fa-qrcode me-1"></i> Scan QR
        </button>
    </li>
    <li class="nav-item flex-fill">
        <button class="nav-link w-100" id="tab-mine-btn" data-bs-toggle="pill" data-bs-target="#tab-mine" type="button"
                style="border-radius:10px; font-size:13px; font-weight:600;">
            <i class="fa-solid fa-user me-1"></i> QR Saya
        </button>
    </li>
</ul>

<div class="tab-content">

    <!-- ==== TAB SCAN ==== -->
    <div class="tab-pane fade show active" id="tab-scan">
        <div class="card-soft text-center">
            <div id="qr-reader" style="width:100%; border-radius:14px; overflow:hidden;"></div>
            <div id="qr-reader-placeholder" class="py-5" style="color:#8A82A0;">
                <i class="fa-solid fa-camera" style="font-size:32px; display:block; margin-bottom:10px;"></i>
                <div class="small mb-3">Izinkan akses kamera untuk mulai scan QR pembayaran</div>
                <button type="button" class="btn btn-primary-grad" id="startScanBtn" style="width:auto; padding:10px 24px;">
                    <i class="fa-solid fa-camera me-1"></i> Mulai Scan
                </button>
            </div>
            <div id="scanResult" class="mt-3 d-none">
                <div class="alert alert-success py-2 px-3" style="border-radius:12px; font-size:13px;">
                    <i class="fa-solid fa-circle-check me-1"></i> QR terdeteksi! Mengarahkan ke halaman transfer...
                </div>
            </div>
        </div>

        <div class="card-soft mt-3">
            <div class="small fw-semibold mb-2">Atau masukkan nomor akun manual</div>
            <form action="transfer.php" method="GET" class="d-flex gap-2">
                <input type="text" name="no_hp_penerima" class="form-control" placeholder="Nomor HP penerima">
                <button type="submit" class="btn btn-primary-grad" style="width:auto; padding:0 18px;">
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </form>
        </div>
    </div>

    <!-- ==== TAB QR SAYA ==== -->
    <div class="tab-pane fade" id="tab-mine">
        <div class="card-soft text-center py-4">
            <img src="<?= clean($qrImageUrl) ?>" alt="QR Code Saya" style="width:220px; height:220px; border-radius:16px; margin:0 auto 16px;">
            <div class="fw-bold" style="font-size:15px;"><?= clean($user['nama']) ?></div>
            <div class="small" style="color:#8A82A0;">No. Akun: <?= clean($user['nomor_akun']) ?></div>
            <div class="small mt-2" style="color:#8A82A0;">Tunjukkan QR ini agar orang lain bisa kirim saldo ke Anda</div>
        </div>
        <button type="button" class="btn btn-outline-grad" onclick="window.print()">
            <i class="fa-solid fa-download me-1"></i> Simpan / Cetak QR
        </button>
    </div>

</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
document.getElementById('startScanBtn').addEventListener('click', function () {
    document.getElementById('qr-reader-placeholder').classList.add('d-none');

    const qrRegion = document.getElementById('qr-reader');
    const html5QrCode = new Html5Qrcode('qr-reader');

    html5QrCode.start(
        { facingMode: 'environment' },
        { fps: 10, qrbox: 220 },
        function onScanSuccess(decodedText) {
            html5QrCode.stop().then(() => {
                document.getElementById('scanResult').classList.remove('d-none');
                // Format payload: EWALLET|nomor_akun|nama
                const parts = decodedText.split('|');
                if (parts[0] === 'EWALLET' && parts[1]) {
                    setTimeout(() => {
                        window.location.href = 'transfer.php?no_hp_penerima=' + encodeURIComponent(parts[1]);
                    }, 1200);
                } else {
                    alert('QR tidak dikenali sebagai QR E-Wallet.');
                }
            });
        },
        function onScanFailure() { /* diamkan, terus mencoba scan */ }
    ).catch(function (err) {
        document.getElementById('qr-reader-placeholder').classList.remove('d-none');
        alert('Tidak bisa mengakses kamera. Pastikan izin kamera diaktifkan dan situs diakses via HTTPS atau localhost.');
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>