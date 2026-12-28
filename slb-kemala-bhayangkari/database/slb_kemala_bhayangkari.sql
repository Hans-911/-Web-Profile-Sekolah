-- ============================================================================
-- SLB Kemala Bhayangkari — database MySQL / MariaDB
-- ----------------------------------------------------------------------------
-- Cara impor (phpMyAdmin): buka tab "Impor", pilih file ini, klik "Kirim".
--   • File ini membuat database `slb_kemala_bhayangkari` sendiri.
--   • Hosting yang tidak mengizinkan CREATE DATABASE: buat database lewat panel
--     hosting, pilih database itu di phpMyAdmin, hapus dua baris
--     "CREATE DATABASE ..." dan "USE ..." di bawah, lalu impor.
--
-- PERHATIAN: file ini memakai DROP TABLE. Mengimpor ulang akan MENGHAPUS semua
-- data yang sudah diubah lewat portal admin dan mengembalikan isi website ke
-- data awal (sama dengan website asli). Jangan diimpor ulang di website yang
-- sudah dipakai kecuali memang ingin mengulang dari awal.
--
-- Data awal diambil apa adanya dari website statis asli (assets/js/defaults.js).
-- Visi, misi, telepon, dan email memang kosong pada website asli (tampil sebagai
-- teks pengganti) dan sengaja TIDAK diisi.
--
-- Tidak ada akun admin bawaan. Setelah impor, buat akun dari folder proyek:
--   php tools/ganti-password.php admin --buat
-- ============================================================================

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `slb_kemala_bhayangkari`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `slb_kemala_bhayangkari`;

DROP TABLE IF EXISTS `login_throttle`;
DROP TABLE IF EXISTS `admin_users`;
DROP TABLE IF EXISTS `pengaturan`;
DROP TABLE IF EXISTS `kegiatan`;
DROP TABLE IF EXISTS `layanan`;
DROP TABLE IF EXISTS `fasilitas`;
DROP TABLE IF EXISTS `galeri`;
DROP TABLE IF EXISTS `guru`;
DROP TABLE IF EXISTS `ekstrakurikuler`;

-- ----------------------------------------------------------------------------
-- Akun admin. Password disimpan sebagai hash bcrypt (password_hash PHP).
-- ----------------------------------------------------------------------------
CREATE TABLE `admin_users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(60)  NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          VARCHAR(20)  NOT NULL DEFAULT 'editor' COMMENT 'editor = boleh mengedit; lainnya = akses ditolak',
  `last_login_at` DATETIME     NULL DEFAULT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Pembatas percobaan login (5 kali salah -> dikunci 30 detik, per alamat IP).
-- ----------------------------------------------------------------------------
CREATE TABLE `login_throttle` (
  `ip`              VARCHAR(45)       NOT NULL,
  `gagal`           SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `terkunci_sampai` INT UNSIGNED      NOT NULL DEFAULT 0 COMMENT 'unix timestamp',
  `diperbarui`      INT UNSIGNED      NOT NULL DEFAULT 0 COMMENT 'unix timestamp',
  PRIMARY KEY (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Pengaturan profil sekolah & kontak: sambutan, visi, misi, alamat, telepon, email.
-- Setiap kunci punya dua baris: status 'draft' (sedang diedit di portal admin)
-- dan 'published' (yang tampil kepada pengunjung website).
-- ----------------------------------------------------------------------------
CREATE TABLE `pengaturan` (
  `kunci`       VARCHAR(40) NOT NULL,
  `status`      ENUM('draft','published') NOT NULL,
  `nilai`       TEXT        NOT NULL,
  `diubah_pada` DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`kunci`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ----------------------------------------------------------------------------
-- Kegiatan sekolah (Beranda). Kolom `status` = 'draft' / 'published' (lihat keterangan tabel pengaturan).
-- `foto` berisi alamat file relatif terhadap folder proyek (mis. uploads/xxx.jpg);
-- kosong = memakai ilustrasi bawaan website.
-- ----------------------------------------------------------------------------
CREATE TABLE `kegiatan` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `status`      ENUM('draft','published') NOT NULL DEFAULT 'draft',
  `urutan`      INT UNSIGNED NOT NULL DEFAULT 0,
  `judul`       VARCHAR(120) NOT NULL,
  `foto`        VARCHAR(255) NOT NULL DEFAULT '',
  `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diubah_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_kegiatan_status_urutan` (`status`, `urutan`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ----------------------------------------------------------------------------
-- Layanan pendidikan. Kolom `status` = 'draft' / 'published' (lihat keterangan tabel pengaturan).
-- `foto` berisi alamat file relatif terhadap folder proyek (mis. uploads/xxx.jpg);
-- kosong = memakai ilustrasi bawaan website.
-- ----------------------------------------------------------------------------
CREATE TABLE `layanan` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `status`      ENUM('draft','published') NOT NULL DEFAULT 'draft',
  `urutan`      INT UNSIGNED NOT NULL DEFAULT 0,
  `judul`       VARCHAR(120) NOT NULL,
  `deskripsi`   VARCHAR(400) NOT NULL DEFAULT '',
  `foto`        VARCHAR(255) NOT NULL DEFAULT '',
  `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diubah_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_layanan_status_urutan` (`status`, `urutan`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ----------------------------------------------------------------------------
-- Fasilitas sekolah. Kolom `status` = 'draft' / 'published' (lihat keterangan tabel pengaturan).
-- `foto` berisi alamat file relatif terhadap folder proyek (mis. uploads/xxx.jpg);
-- kosong = memakai ilustrasi bawaan website.
-- ----------------------------------------------------------------------------
CREATE TABLE `fasilitas` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `status`      ENUM('draft','published') NOT NULL DEFAULT 'draft',
  `urutan`      INT UNSIGNED NOT NULL DEFAULT 0,
  `judul`       VARCHAR(120) NOT NULL,
  `deskripsi`   VARCHAR(400) NOT NULL DEFAULT '',
  `foto`        VARCHAR(255) NOT NULL DEFAULT '',
  `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diubah_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_fasilitas_status_urutan` (`status`, `urutan`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Ekstrakurikuler sekolah. Kolom `status` = 'draft' / 'published'.
-- ----------------------------------------------------------------------------
CREATE TABLE `ekstrakurikuler` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `status`      ENUM('draft','published') NOT NULL DEFAULT 'draft',
  `urutan`      INT UNSIGNED NOT NULL DEFAULT 0,
  `judul`       VARCHAR(120) NOT NULL,
  `deskripsi`   VARCHAR(400) NOT NULL DEFAULT '',
  `foto`        VARCHAR(255) NOT NULL DEFAULT '',
  `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diubah_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ekstrakurikuler_status_urutan` (`status`, `urutan`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ----------------------------------------------------------------------------
-- Galeri foto. Kolom `status` = 'draft' / 'published' (lihat keterangan tabel pengaturan).
-- `foto` berisi alamat file relatif terhadap folder proyek (mis. uploads/xxx.jpg);
-- kosong = memakai ilustrasi bawaan website.
-- ----------------------------------------------------------------------------
CREATE TABLE `galeri` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `status`      ENUM('draft','published') NOT NULL DEFAULT 'draft',
  `urutan`      INT UNSIGNED NOT NULL DEFAULT 0,
  `judul`       VARCHAR(120) NOT NULL,
  `deskripsi`   VARCHAR(400) NOT NULL DEFAULT '',
  `foto`        VARCHAR(255) NOT NULL DEFAULT '',
  `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diubah_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_galeri_status_urutan` (`status`, `urutan`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Data guru. Jumlah pada kartu Beranda dihitung dari profil berstatus published.
-- ----------------------------------------------------------------------------
CREATE TABLE `guru` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `status`      ENUM('draft','published') NOT NULL DEFAULT 'draft',
  `urutan`      INT UNSIGNED NOT NULL DEFAULT 0,
  `judul`       VARCHAR(120) NOT NULL,
  `jabatan`     VARCHAR(40) NOT NULL DEFAULT '',
  `foto`        VARCHAR(255) NOT NULL DEFAULT '',
  `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diubah_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_guru_status_urutan` (`status`, `urutan`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- DATA AWAL (identik dengan website asli)
-- ============================================================================

-- Akun admin sengaja tidak diisi; buat dengan tools/ganti-password.php (lihat README.md).


-- Pengaturan: sambutan, visi, misi, alamat, telepon, email
INSERT INTO `pengaturan` (`kunci`, `status`, `nilai`) VALUES
  ('sambutan', 'draft', 'SLB Kemala Bhayangkari Lintau berupaya menghadirkan pendidikan yang menghargai kemampuan, kebutuhan, dan keunikan setiap anak. Melalui pembelajaran yang terarah dan dukungan lingkungan sekolah, peserta didik didorong untuk berkembang sesuai potensinya.'),
  ('visi', 'draft', ''),
  ('misi', 'draft', ''),
  ('alamat', 'draft', 'Lintau, Kabupaten Tanah Datar, Sumatera Barat.'),
  ('telepon', 'draft', ''),
  ('email', 'draft', ''),
  ('sambutan', 'published', 'SLB Kemala Bhayangkari Lintau berupaya menghadirkan pendidikan yang menghargai kemampuan, kebutuhan, dan keunikan setiap anak. Melalui pembelajaran yang terarah dan dukungan lingkungan sekolah, peserta didik didorong untuk berkembang sesuai potensinya.'),
  ('visi', 'published', ''),
  ('misi', 'published', ''),
  ('alamat', 'published', 'Lintau, Kabupaten Tanah Datar, Sumatera Barat.'),
  ('telepon', 'published', ''),
  ('email', 'published', ''),
  ('stat_murid_sd', 'draft', ''),
  ('stat_murid_smp', 'draft', ''),
  ('stat_murid_sma', 'draft', ''),
  ('stat_ekskul', 'draft', ''),
  ('stat_tampil', 'draft', '1'),
  ('stat_murid_sd', 'published', ''),
  ('stat_murid_smp', 'published', ''),
  ('stat_murid_sma', 'published', ''),
  ('stat_ekskul', 'published', ''),
  ('stat_tampil', 'published', '1');

-- Kegiatan sekolah (Beranda)
INSERT INTO `kegiatan` (`status`, `urutan`, `judul`, `foto`) VALUES
  ('draft', 1, 'Kegiatan pembelajaran', ''),
  ('draft', 2, 'Kreativitas siswa', ''),
  ('draft', 3, 'Aktivitas sekolah', ''),
  ('published', 1, 'Kegiatan pembelajaran', ''),
  ('published', 2, 'Kreativitas siswa', ''),
  ('published', 3, 'Aktivitas sekolah', '');

-- Layanan pendidikan
INSERT INTO `layanan` (`status`, `urutan`, `judul`, `deskripsi`, `foto`) VALUES
  ('draft', 1, 'Program Pembelajaran', 'Informasi program pembelajaran dan pendekatan yang digunakan.', ''),
  ('draft', 2, 'Pengembangan Keterampilan', 'Kegiatan untuk melatih keterampilan fungsional dan kemandirian.', ''),
  ('draft', 3, 'Pendampingan Peserta Didik', 'Dukungan pembelajaran sesuai kebutuhan dan kemampuan masing-masing.', ''),
  ('published', 1, 'Program Pembelajaran', 'Informasi program pembelajaran dan pendekatan yang digunakan.', ''),
  ('published', 2, 'Pengembangan Keterampilan', 'Kegiatan untuk melatih keterampilan fungsional dan kemandirian.', ''),
  ('published', 3, 'Pendampingan Peserta Didik', 'Dukungan pembelajaran sesuai kebutuhan dan kemampuan masing-masing.', '');

-- Fasilitas sekolah
INSERT INTO `fasilitas` (`status`, `urutan`, `judul`, `deskripsi`, `foto`) VALUES
  ('draft', 1, 'Ruang Kelas', 'Tempat berlangsungnya kegiatan belajar mengajar.', ''),
  ('draft', 2, 'Ruang Keterampilan', 'Sarana pengembangan keterampilan peserta didik.', ''),
  ('draft', 3, 'Area Aktivitas', 'Area pendukung kegiatan fisik dan kebersamaan.', ''),
  ('published', 1, 'Ruang Kelas', 'Tempat berlangsungnya kegiatan belajar mengajar.', ''),
  ('published', 2, 'Ruang Keterampilan', 'Sarana pengembangan keterampilan peserta didik.', ''),
  ('published', 3, 'Area Aktivitas', 'Area pendukung kegiatan fisik dan kebersamaan.', '');

-- Galeri foto
INSERT INTO `galeri` (`status`, `urutan`, `judul`, `foto`) VALUES
  ('draft', 1, 'Kegiatan belajar', ''),
  ('draft', 2, 'Kreativitas siswa', ''),
  ('draft', 3, 'Kegiatan bersama', ''),
  ('draft', 4, 'Praktik keterampilan', ''),
  ('draft', 5, 'Peringatan hari besar', ''),
  ('draft', 6, 'Prestasi / apresiasi', ''),
  ('published', 1, 'Kegiatan belajar', ''),
  ('published', 2, 'Kreativitas siswa', ''),
  ('published', 3, 'Kegiatan bersama', ''),
  ('published', 4, 'Praktik keterampilan', ''),
  ('published', 5, 'Peringatan hari besar', ''),
  ('published', 6, 'Prestasi / apresiasi', '');
