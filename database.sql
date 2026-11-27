-- =====================================================================
--  e-FINANCE - EXPENSE TRACKER
--  Skrip pembuatan database: db_keuangan
--  Dibuat dari skema di readme.txt (bagian 4).
--
--  CARA PAKAI
--  ---------------------------------------------------------------------
--  A. Lewat phpMyAdmin
--     1. Buka http://localhost/phpmyadmin
--     2. Tab "Import" -> pilih file database.sql -> Go
--
--  B. Lewat terminal (XAMPP)
--     C:\xampp\mysql\bin\mysql.exe -u root < database.sql
--
--  C. Lewat Command Prompt Windows (jalankan dari folder project)
--     C:\xampp\mysql\bin\mysql.exe -u root -e "source database.sql"
--
--  SIFAT SKRIP: aman dijalankan berulang kali.
--  - Tabel dibuat dengan CREATE TABLE IF NOT EXISTS  -> tabel lama tidak
--    disentuh, data lama tidak hilang.
--  - Akun & kategori default memakai INSERT IGNORE   -> tidak dobel.
--
--  INGIN MULAI DARI NOL (menghapus seluruh data lama)?
--  Jalankan dulu satu baris ini, baru import file ini:
--     DROP DATABASE IF EXISTS db_keuangan;
--  Perintah DROP sengaja TIDAK dimasukkan ke file ini supaya import
--  tidak pernah menghapus data yang sudah ada tanpa sengaja.
--
--  AKUN DEFAULT (password disimpan sebagai hash bcrypt password_hash)
--     Role  | Username | Password | Email
--     Admin | admin    | admin    | admin123@gmail.com
--     Klien | klien    | klien    | klien123@gmail.com
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `db_keuangan`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `db_keuangan`;

-- ---------------------------------------------------------------------
-- 1. TABEL users
--    Menyimpan akun admin & klien, termasuk target anggaran dan status
--    blokir yang dipakai fungsi wajib_akun_aktif() di config/session.php.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id`              INT(11)        NOT NULL AUTO_INCREMENT,
    `nama`            VARCHAR(100)   NOT NULL,
    `email`           VARCHAR(100)   NOT NULL,
    `username`        VARCHAR(50)    NOT NULL,
    `password`        VARCHAR(255)   NOT NULL,
    `role`            ENUM('admin','klien') NOT NULL DEFAULT 'klien',
    `created_at`      TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `target_anggaran` DECIMAL(15,2)  NOT NULL DEFAULT 0.00,
    `status`          ENUM('aktif','diblokir') NOT NULL DEFAULT 'aktif',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_users_email` (`email`),
    UNIQUE KEY `uniq_users_username` (`username`),
    KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. TABEL kategori
--    Master kategori, dipakai sebagai isi dropdown form transaksi.
--    Disimpan sebagai teks pada tabel transaksi (bukan foreign key),
--    sesuai catatan di readme.txt.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kategori` (
    `id`            INT(11)      NOT NULL AUTO_INCREMENT,
    `nama_kategori` VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_kategori_nama` (`nama_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. TABEL transaksi
--    user_id = pemilik transaksi. Sengaja hanya diberi INDEX (bukan
--    FOREIGN KEY) agar perilaku hapus user tetap sama seperti aplikasi
--    sekarang, yang menghapus baris users tanpa menyentuh transaksi.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `transaksi` (
    `id`         INT(11)       NOT NULL AUTO_INCREMENT,
    `user_id`    INT(11)       NOT NULL,
    `judul`      VARCHAR(150)  NOT NULL,
    `jenis`      ENUM('pemasukan','pengeluaran') NOT NULL DEFAULT 'pengeluaran',
    `kategori`   VARCHAR(50)   NOT NULL,
    `nominal`    DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `tanggal`    DATE          NOT NULL,
    `created_at` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_transaksi_user` (`user_id`),
    KEY `idx_transaksi_tanggal` (`tanggal`),
    KEY `idx_transaksi_jenis` (`jenis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. TABEL pesan_bantuan
--    Kotak masuk pesan/banding klien dan balasan admin.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pesan_bantuan` (
    `id`           INT(11)      NOT NULL AUTO_INCREMENT,
    `email_klien`  VARCHAR(150) NOT NULL,
    `nama_klien`   VARCHAR(150) NOT NULL,
    `pesan`        TEXT         NOT NULL,
    `balasan`      TEXT         DEFAULT NULL,
    `status_baca`  ENUM('belum_dibaca','sudah_dibaca') NOT NULL DEFAULT 'belum_dibaca',
    `status_pesan` ENUM('menunggu','dibalas') NOT NULL DEFAULT 'menunggu',
    `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pesan_email` (`email_klien`),
    KEY `idx_pesan_status` (`status_pesan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 5. DATA AWAL: akun default
--    Hash di bawah adalah hasil password_hash() bcrypt yang sudah diuji
--    dengan password_verify():
--       admin -> "admin"
--       klien -> "klien"
--    Ganti password lewat aplikasi/database memakai password_hash().
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `users`
    (`id`, `nama`, `email`, `username`, `password`, `role`, `target_anggaran`, `status`)
VALUES
    (1, 'Administrator', 'admin123@gmail.com', 'admin',
     '$2y$10$mgvdmxiDBsBJcx.JSBZJEutk9Ede.no5/Gju2eeY7MiQkCunAZ3.u',
     'admin', 0.00, 'aktif'),
    (2, 'Klien Contoh', 'klien123@gmail.com', 'klien',
     '$2y$10$Oup4QhKyWHbcd6A4oZvDXuQ542dsgFiHrRf13i/7FayraSMv.dnzi',
     'klien', 0.00, 'aktif');

-- ---------------------------------------------------------------------
-- 6. DATA AWAL: master kategori
--    Tanpa kategori, dropdown pada form "Catat Transaksi Baru" kosong
--    dan transaksi tidak bisa disimpan (kolom kategori required).
--    Daftar ini mengikuti kategori yang sudah punya warna tetap pada
--    grafik doughnut di index.php.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `kategori` (`nama_kategori`) VALUES
    ('Makanan & Minuman'),
    ('Transportasi'),
    ('Tagihan'),
    ('Gaji / Bonus'),
    ('Uang Saku'),
    ('Belanja'),
    ('Kesehatan'),
    ('Pendidikan'),
    ('Hiburan'),
    ('Investasi'),
    ('Tabungan'),
    ('Lainnya');
-- 'Lainnya' dipakai index.php sebagai keranjang kategori yang tidak
-- terdaftar di master, jadi harus tetap ada di tabel kategori.

-- ---------------------------------------------------------------------
-- 7. PEMERIKSAAN (opsional, hanya menampilkan hasil)
-- ---------------------------------------------------------------------
SELECT 'database' AS bagian, DATABASE() AS nilai
UNION ALL SELECT 'jumlah users', CAST(COUNT(*) AS CHAR) FROM `users`
UNION ALL SELECT 'jumlah kategori', CAST(COUNT(*) AS CHAR) FROM `kategori`
UNION ALL SELECT 'jumlah transaksi', CAST(COUNT(*) AS CHAR) FROM `transaksi`
UNION ALL SELECT 'jumlah pesan_bantuan', CAST(COUNT(*) AS CHAR) FROM `pesan_bantuan`;
