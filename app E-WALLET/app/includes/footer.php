</div><!-- /.page-content -->

    <!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <a href="<?= BASE_URL ?>dashboard.php" class="nav-item <?= $activeMenu === 'beranda' ? 'active' : '' ?>">
            <i class="fa-solid fa-house"></i>
            <span>Beranda</span>
        </a>
        <a href="<?= BASE_URL ?>history.php" class="nav-item <?= $activeMenu === 'riwayat' ? 'active' : '' ?>">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <span>Riwayat</span>
        </a>
        <a href="<?= BASE_URL ?>tabungan.php" class="nav-item <?= $activeMenu === 'tabungan' ? 'active' : '' ?>">
            <i class="fa-solid fa-piggy-bank"></i>
            <span>Tabungan</span>
        </a>
        <a href="<?= BASE_URL ?>promo.php" class="nav-item <?= $activeMenu === 'promo' ? 'active' : '' ?>">
            <i class="fa-solid fa-tags"></i>
            <span>Promo</span>
        </a>
        <a href="<?= BASE_URL ?>profile.php" class="nav-item <?= $activeMenu === 'akun' ? 'active' : '' ?>">
            <i class="fa-solid fa-user"></i>
            <span>Akun</span>
        </a>
    </nav>
</div><!-- /.app-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/app.js"></script>
</body>
</html>