/**
 * app.js - Script umum dipakai di semua halaman
 */

document.addEventListener('DOMContentLoaded', function () {
    // Auto hide toast flash setelah 3.5 detik
    const flashToast = document.getElementById('flashToast');
    if (flashToast) {
        setTimeout(() => {
            flashToast.style.transition = 'opacity .4s ease, transform .4s ease';
            flashToast.style.opacity = '0';
            flashToast.style.transform = 'translate(-50%, -20px)';
            setTimeout(() => flashToast.remove(), 400);
        }, 3500);
    }

    // Toggle lihat/sembunyikan saldo
    const eyeToggle = document.getElementById('eyeToggle');
    const balanceAmount = document.getElementById('balanceAmount');
    if (eyeToggle && balanceAmount) {
        const realValue = balanceAmount.dataset.value;
        let hidden = false;
        eyeToggle.addEventListener('click', function () {
            hidden = !hidden;
            balanceAmount.textContent = hidden ? '•••••••' : realValue;
            eyeToggle.classList.toggle('fa-eye', hidden);
            eyeToggle.classList.toggle('fa-eye-slash', !hidden);
        });
    }

    // Ambil jumlah notifikasi belum dibaca (badge merah)
    fetchUnreadNotifCount();
});

// Tampilkan loading overlay global
function showLoading() {
    let overlay = document.getElementById('globalLoading');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'globalLoading';
        overlay.className = 'loading-overlay';
        overlay.innerHTML = '<div class="spinner-grad"></div><div>Memproses...</div>';
        document.body.appendChild(overlay);
    }
    overlay.classList.add('show');
}

function hideLoading() {
    const overlay = document.getElementById('globalLoading');
    if (overlay) overlay.classList.remove('show');
}

// Submit form dengan loading otomatis
function submitWithLoading(formEl) {
    formEl.addEventListener('submit', () => showLoading());
}

// Format angka ke rupiah di sisi client (untuk preview input nominal)
function formatRupiahInput(input) {
    let value = input.value.replace(/\D/g, '');
    input.value = value ? new Intl.NumberFormat('id-ID').format(value) : '';
}

// Cek jumlah notifikasi belum dibaca lewat API
function fetchUnreadNotifCount() {
    const badge = document.getElementById('notif-badge');
    if (!badge) return;

    fetch((window.BASE_URL || '') + 'api/notification.php?action=unread_count')
        .then(res => res.ok ? res.json() : null)
        .then(data => {
            if (data && data.success && data.data.count > 0) {
                badge.classList.remove('d-none');
            }
        })
        .catch(() => {});
}