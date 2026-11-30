-- Tindak lanjut masukan Kesga (kelompok teknis):
--   1. Log audit akses dan perubahan data pasien.
--   2. Alur rujukan: penolakan/pengalihan beserta alasan, waktu berangkat, dokter pemberi arahan,
--      dan umpan balik rumah sakit ke faskes perujuk.
--   3. Usia kehamilan dapat dikoreksi dari USG bila HPHT tidak pasti.
-- Jalankan setelah database/rujukan_status.sql. Aman dijalankan ulang
-- (ADD COLUMN IF NOT EXISTS dan CREATE TABLE IF NOT EXISTS; MariaDB 10.2+).

-- -----------------------------------------------------------------------------
-- 1. Log audit: siapa membuka, mengubah, mengirim, atau mengunduh data pasien.
-- Hanya ditambah aplikasi (tidak pernah diubah/dihapus) agar dapat dipakai sebagai jejak audit.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `t_audit_log` (
    `id_log` bigint unsigned NOT NULL AUTO_INCREMENT,
    `waktu` datetime NOT NULL DEFAULT current_timestamp(),
    `id_user` int(11) DEFAULT NULL,
    `id_faskes` int(11) DEFAULT NULL COMMENT 'Faskes user saat aksi dilakukan',
    `aksi` varchar(40) NOT NULL COMMENT 'Contoh: lihat_rm, ubah_vital, kirim, unduh_pdf, login',
    `id_kunjungan` int(11) DEFAULT NULL,
    `keterangan` varchar(255) DEFAULT NULL,
    `ip_address` varchar(45) DEFAULT NULL,
    `user_agent` varchar(255) DEFAULT NULL,
    PRIMARY KEY (`id_log`),
    KEY `idx_audit_kunjungan_waktu` (`id_kunjungan`, `waktu`),
    KEY `idx_audit_user_waktu` (`id_user`, `waktu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------------------------
-- 2a. Riwayat penolakan / pengalihan oleh faskes tujuan.
-- Rujukan yang ditolak kembali ke status draf agar perujuk dapat memilih tujuan lain;
-- riwayatnya disimpan terpisah supaya alasan penolakan tidak hilang.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `t_kunjungan_penolakan` (
    `id_penolakan` int(11) NOT NULL AUTO_INCREMENT,
    `id_kunjungan` int(11) NOT NULL,
    `id_faskes` int(11) NOT NULL COMMENT 'Faskes tujuan yang menolak',
    `jenis` enum('ditolak','dialihkan') NOT NULL,
    `alasan` varchar(500) NOT NULL,
    `id_faskes_saran` int(11) DEFAULT NULL COMMENT 'Faskes yang disarankan bila dialihkan',
    `waktu` datetime NOT NULL,
    `id_user` int(11) DEFAULT NULL,
    `ditindaklanjuti` tinyint NOT NULL DEFAULT 0 COMMENT '1 = perujuk sudah mengirim ulang',
    PRIMARY KEY (`id_penolakan`),
    KEY `idx_penolakan_kunjungan` (`id_kunjungan`, `ditindaklanjuti`),
    CONSTRAINT `fk_penolakan_kunjungan` FOREIGN KEY (`id_kunjungan`)
        REFERENCES `t_kunjungan` (`id_kunjungan`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------------------------
-- 2b–3. Kolom tambahan pada kunjungan.
-- -----------------------------------------------------------------------------
ALTER TABLE `t_kunjungan`
    -- Dokter yang memberi arahan saat rujukan diterima (bisa berbeda dengan petugas penerima).
    ADD COLUMN IF NOT EXISTS `dokter_arahan` varchar(150) DEFAULT NULL
        AFTER `catatan_penerimaan`,

    -- Kesiapan RS saat menerima (1 = tersedia, 0 = tidak tersedia); kunci sama dengan
    -- $config['kesiapan_rs'] di application/config/rujukan_status.php.
    ADD COLUMN IF NOT EXISTS `siap_bed` tinyint DEFAULT NULL
        COMMENT 'Tempat tidur' AFTER `dokter_arahan`,
    ADD COLUMN IF NOT EXISTS `siap_ok` tinyint DEFAULT NULL
        COMMENT 'Ruang operasi' AFTER `siap_bed`,
    ADD COLUMN IF NOT EXISTS `siap_darah` tinyint DEFAULT NULL
        COMMENT 'Darah / bank darah' AFTER `siap_ok`,
    ADD COLUMN IF NOT EXISTS `siap_spesialis` tinyint DEFAULT NULL
        COMMENT 'Dokter spesialis' AFTER `siap_darah`,

    -- Waktu pasien berangkat dicatat perujuk; waktu tempuh dihitung dari sini sampai tiba.
    ADD COLUMN IF NOT EXISTS `waktu_berangkat` datetime DEFAULT NULL
        AFTER `siap_spesialis`,
    ADD COLUMN IF NOT EXISTS `id_user_berangkat` int(11) DEFAULT NULL
        AFTER `waktu_berangkat`,

    -- Umpan balik rumah sakit setelah pasien ditangani.
    ADD COLUMN IF NOT EXISTS `umpan_balik` text DEFAULT NULL
        COMMENT 'Diagnosis akhir, tindakan, kondisi, dan rencana tindak lanjut di FKTP'
        AFTER `id_user_kedatangan`,
    ADD COLUMN IF NOT EXISTS `waktu_umpan_balik` datetime DEFAULT NULL
        AFTER `umpan_balik`,
    ADD COLUMN IF NOT EXISTS `id_user_umpan_balik` int(11) DEFAULT NULL
        AFTER `waktu_umpan_balik`,

    -- Usia kehamilan: dasar perhitungan dan data USG untuk koreksi bila HPHT tidak pasti.
    ADD COLUMN IF NOT EXISTS `dasar_usia_kehamilan` enum('hpht','usg') NOT NULL DEFAULT 'hpht'
        AFTER `usia_kehamilan`,
    ADD COLUMN IF NOT EXISTS `tgl_usg` date DEFAULT NULL
        AFTER `dasar_usia_kehamilan`,
    ADD COLUMN IF NOT EXISTS `usg_minggu` tinyint unsigned DEFAULT NULL
        COMMENT 'Usia kehamilan menurut USG pada tgl_usg'
        AFTER `tgl_usg`,
    ADD COLUMN IF NOT EXISTS `usg_hari` tinyint unsigned DEFAULT NULL
        AFTER `usg_minggu`;
