-- Tab "Triase ESI": triase ESI maternal di IGD Puskesmas (prototipe EMNIRA v7.0).
-- Satu baris = satu kali triase; triase ulang boleh dicatat bila kondisi berubah.
-- Jalankan setelah database/observasi_meows.sql. Aman dijalankan ulang (CREATE TABLE IF NOT EXISTS).
--
-- Kriteria disimpan sebagai daftar kode dipisah koma (bukan SET) agar kriteria dapat
-- disesuaikan di application/config/triase.php setelah validasi klinis tanpa mengubah tabel.
-- Level usulan sistem dan level yang ditetapkan petugas disimpan terpisah untuk audit mutu.

CREATE TABLE IF NOT EXISTS `t_kunjungan_triase` (
    `id_triase` int(11) NOT NULL AUTO_INCREMENT,
    `id_kunjungan` int(11) NOT NULL,
    `waktu_triase` datetime NOT NULL,
    `id_user_petugas` int(11) DEFAULT NULL,

    `kriteria_a` varchar(255) DEFAULT NULL COMMENT 'Titik A: intervensi penyelamatan nyawa',
    `kriteria_b` varchar(255) DEFAULT NULL COMMENT 'Titik B: situasi risiko tinggi',
    `kriteria_c` varchar(255) DEFAULT NULL COMMENT 'Titik C: kebutuhan sumber daya',
    `zona_bahaya` varchar(255) DEFAULT NULL COMMENT 'Titik D: tanda vital zona bahaya saat triase',
    `naik_d` tinyint NOT NULL DEFAULT 0 COMMENT '1 = petugas menaikkan kandidat ESI 3 ke ESI 2',

    `level_usulan` tinyint unsigned NOT NULL COMMENT 'Level hasil algoritma',
    `level_akhir` tinyint unsigned NOT NULL COMMENT 'Level yang ditetapkan petugas',
    `alasan_ubah` varchar(500) DEFAULT NULL COMMENT 'Wajib bila level_akhir berbeda dari usulan',
    `rasional` varchar(500) DEFAULT NULL,
    `versi_aturan` varchar(40) NOT NULL,

    `created_at` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id_triase`),
    KEY `idx_triase_kunjungan_waktu` (`id_kunjungan`, `waktu_triase`),
    CONSTRAINT `fk_triase_kunjungan` FOREIGN KEY (`id_kunjungan`)
        REFERENCES `t_kunjungan` (`id_kunjungan`) ON DELETE CASCADE,
    CONSTRAINT `chk_triase_level` CHECK (
        `level_usulan` BETWEEN 1 AND 5 AND `level_akhir` BETWEEN 1 AND 5
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
