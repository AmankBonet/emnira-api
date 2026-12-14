-- Daftar dokter per faskes untuk pilihan "Dokter pemberi arahan" saat rumah sakit menerima rujukan.
-- Jalankan SEBELUM kode versi ini dipakai, karena detail rujukan masuk langsung membaca tabel ini.
-- Aman dijalankan ulang (CREATE TABLE IF NOT EXISTS).
--
-- Nama dokter tetap disalin sebagai teks ke t_kunjungan.dokter_arahan, jadi rujukan lama
-- tidak berubah walau dokter diganti nama, dinonaktifkan, atau dihapus dari daftar.

CREATE TABLE IF NOT EXISTS `m_dokter` (
    `id_dokter` int(11) NOT NULL AUTO_INCREMENT,
    `id_faskes` int(11) NOT NULL COMMENT 'Faskes tempat dokter memberi arahan',
    -- Panjangnya sama dengan t_kunjungan.dokter_arahan agar selalu muat saat disalin.
    `nama` varchar(150) NOT NULL COMMENT 'Nama lengkap dengan gelar, contoh: dr. A, Sp.OG',
    `spesialisasi` varchar(100) DEFAULT NULL,
    `id_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = tampil sebagai pilihan',
    `created_at` datetime NOT NULL DEFAULT current_timestamp(),
    `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id_dokter`),
    -- Dokter yang praktik di beberapa faskes didaftarkan sekali di setiap faskes.
    UNIQUE KEY `uq_dokter_faskes_nama` (`id_faskes`, `nama`),
    CONSTRAINT `fk_dokter_faskes` FOREIGN KEY (`id_faskes`)
        REFERENCES `m_faskes` (`id_faskes`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
