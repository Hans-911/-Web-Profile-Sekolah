CREATE TABLE IF NOT EXISTS `ekstrakurikuler` (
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
