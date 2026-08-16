-- =====================================================
-- E-WALLET DATABASE
-- Database untuk aplikasi E-Wallet (ala DANA/OVO/GoPay)
-- Engine: MySQL / MariaDB (XAMPP)
-- =====================================================

CREATE DATABASE IF NOT EXISTS ewallet_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE ewallet_db;

-- =====================================================
-- TABLE: users
-- =====================================================
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    no_hp VARCHAR(20) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    foto VARCHAR(255) DEFAULT 'default.png',
    alamat TEXT DEFAULT NULL,
    tanggal_lahir DATE DEFAULT NULL,
    nomor_akun VARCHAR(20) NOT NULL UNIQUE,
    level_akun ENUM('basic','premium','vip') DEFAULT 'basic',
    status_akun ENUM('aktif','nonaktif','diblokir') DEFAULT 'aktif',
    remember_token VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- TABLE: wallet (saldo user)
-- =====================================================
CREATE TABLE wallet (
    id_wallet INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    saldo DECIMAL(15,2) NOT NULL DEFAULT 0,
    pin VARCHAR(255) DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- TABLE: transfer
-- =====================================================
CREATE TABLE transfer (
    id_transfer INT AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi VARCHAR(30) NOT NULL UNIQUE,
    id_pengirim INT NOT NULL,
    id_penerima INT NOT NULL,
    nominal DECIMAL(15,2) NOT NULL,
    biaya_admin DECIMAL(15,2) DEFAULT 0,
    catatan VARCHAR(255) DEFAULT NULL,
    status ENUM('pending','sukses','gagal') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pengirim) REFERENCES users(id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_penerima) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- TABLE: topup
-- =====================================================
CREATE TABLE topup (
    id_topup INT AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi VARCHAR(30) NOT NULL UNIQUE,
    id_user INT NOT NULL,
    nominal DECIMAL(15,2) NOT NULL,
    metode ENUM('bank','virtual_account','qris','e_banking') NOT NULL,
    status ENUM('pending','sukses','gagal') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- TABLE: payment (pembayaran / bayar tagihan)
-- =====================================================
CREATE TABLE payment (
    id_payment INT AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi VARCHAR(30) NOT NULL UNIQUE,
    id_user INT NOT NULL,
    jenis ENUM('pulsa','token_listrik','internet','bpjs','air') NOT NULL,
    nomor_tujuan VARCHAR(50) NOT NULL,
    nominal DECIMAL(15,2) NOT NULL,
    biaya_admin DECIMAL(15,2) DEFAULT 0,
    status ENUM('pending','sukses','gagal') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- TABLE: transactions (log gabungan semua transaksi untuk riwayat)
-- =====================================================
CREATE TABLE transactions (
    id_transaction INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    kode_transaksi VARCHAR(30) NOT NULL,
    jenis ENUM('transfer_keluar','transfer_masuk','topup','payment','tabungan_masuk','tabungan_keluar') NOT NULL,
    nominal DECIMAL(15,2) NOT NULL,
    saldo_akhir DECIMAL(15,2) NOT NULL,
    keterangan VARCHAR(255) DEFAULT NULL,
    status ENUM('pending','sukses','gagal') DEFAULT 'sukses',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- TABLE: saving (tabungan)
-- =====================================================
CREATE TABLE saving (
    id_saving INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    nama_tabungan VARCHAR(100) NOT NULL DEFAULT 'Tabungan Utama',
    saldo_tabungan DECIMAL(15,2) NOT NULL DEFAULT 0,
    target_saldo DECIMAL(15,2) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE saving_history (
    id_history INT AUTO_INCREMENT PRIMARY KEY,
    id_saving INT NOT NULL,
    jenis ENUM('setor','tarik') NOT NULL,
    nominal DECIMAL(15,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_saving) REFERENCES saving(id_saving) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- TABLE: notifications
-- =====================================================
CREATE TABLE notifications (
    id_notif INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    judul VARCHAR(150) NOT NULL,
    pesan VARCHAR(255) NOT NULL,
    tipe ENUM('transfer','topup','payment','promo','sistem') NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- TABLE: promo
-- =====================================================
CREATE TABLE promo (
    id_promo INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(150) NOT NULL,
    deskripsi TEXT,
    gambar VARCHAR(255) DEFAULT NULL,
    tipe ENUM('diskon','cashback','voucher') NOT NULL,
    kode_promo VARCHAR(30) DEFAULT NULL,
    nilai_potongan DECIMAL(15,2) DEFAULT 0,
    tanggal_mulai DATE DEFAULT NULL,
    tanggal_berakhir DATE DEFAULT NULL,
    status ENUM('aktif','nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- TABLE: admin
-- =====================================================
CREATE TABLE admin (
    id_admin INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    level ENUM('super_admin','admin') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- TABLE: login_history
-- =====================================================
CREATE TABLE login_history (
    id_history INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT DEFAULT NULL,
    ip_address VARCHAR(50) DEFAULT NULL,
    device VARCHAR(255) DEFAULT NULL,
    status ENUM('berhasil','gagal') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================
-- TABLE: otp
-- =====================================================
CREATE TABLE otp (
    id_otp INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    kode_otp VARCHAR(10) NOT NULL,
    tujuan ENUM('login','register','reset_password','transaksi') NOT NULL,
    is_used TINYINT(1) DEFAULT 0,
    expired_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- TABLE: settings
-- =====================================================
CREATE TABLE settings (
    id_setting INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    dark_mode TINYINT(1) DEFAULT 0,
    notifikasi_email TINYINT(1) DEFAULT 1,
    notifikasi_transaksi TINYINT(1) DEFAULT 1,
    bahasa VARCHAR(10) DEFAULT 'id',
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- SEED DATA (Data Awal / Dummy)
-- =====================================================

-- Admin default -> username: admin | password: admin123
INSERT INTO admin (nama, username, password, level) VALUES
('Super Admin', 'admin', '$2b$10$/goZ0.al03hg2Ak3Gp8KYu7h0wCBS.ODmF3ZB4gLinXnZJCxNqg/i', 'super_admin');

-- User contoh -> email: budi@mail.com | password: password123
INSERT INTO users (nama, email, no_hp, password, nomor_akun, level_akun, status_akun) VALUES
('Budi Santoso', 'budi@mail.com', '081234567890', '$2b$10$YQmXSl8f6gBciD3ytQgAk.8ANH1z/jDfJBPd4LAb8PpVGQjzvP74a', '8001234567', 'basic', 'aktif'),
('Siti Aminah', 'siti@mail.com', '081298765432', '$2b$10$YQmXSl8f6gBciD3ytQgAk.8ANH1z/jDfJBPd4LAb8PpVGQjzvP74a', '8009876543', 'premium', 'aktif');

INSERT INTO wallet (id_user, saldo) VALUES
(1, 500000.00),
(2, 1250000.00);

INSERT INTO saving (id_user, nama_tabungan, saldo_tabungan) VALUES
(1, 'Tabungan Utama', 0),
(2, 'Tabungan Utama', 100000.00);

INSERT INTO settings (id_user) VALUES (1), (2);

INSERT INTO promo (judul, deskripsi, tipe, kode_promo, nilai_potongan, tanggal_mulai, tanggal_berakhir, status) VALUES
('Cashback Top Up 20%', 'Dapatkan cashback 20% untuk top up minimal Rp50.000', 'cashback', 'TOPUP20', 20000, '2026-07-01', '2026-08-31', 'aktif'),
('Diskon Bayar Listrik', 'Diskon Rp5.000 untuk pembayaran token listrik', 'diskon', 'LISTRIK5K', 5000, '2026-07-01', '2026-08-31', 'aktif'),
('Voucher Transfer Gratis Biaya', 'Gratis biaya admin untuk transfer hari ini', 'voucher', 'FREETRANSFER', 2500, '2026-07-01', '2026-12-31', 'aktif');