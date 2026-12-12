-- Penonaktifan kunjungan (identitas pasien beserta rekam medis dan rujukannya) oleh administrator.
-- Jalankan SEBELUM kode versi ini dipakai, karena daftar pasien langsung menyaring kolom id_active.
-- Aman dijalankan ulang (IF NOT EXISTS; butuh MariaDB 10.0.2+).
--
-- Rekam medis wajib disimpan, jadi kunjungan tidak dihapus permanen: kunjungan nonaktif
-- disembunyikan dari daftar, rujukan masuk, notifikasi, dan API, tetapi seluruh data turunannya
-- tetap utuh dan dapat dipulihkan administrator. Alasan dan pelaku dicatat untuk penelusuran.

ALTER TABLE `t_kunjungan`
    ADD COLUMN IF NOT EXISTS `id_active` tinyint(1) NOT NULL DEFAULT 1
        COMMENT '1 = aktif, 0 = dinonaktifkan administrator',
    ADD COLUMN IF NOT EXISTS `nonaktif_alasan` varchar(255) DEFAULT NULL
        COMMENT 'Alasan penonaktifan terakhir',
    ADD COLUMN IF NOT EXISTS `id_user_nonaktif` int(11) DEFAULT NULL
        COMMENT 'Administrator yang menonaktifkan',
    ADD COLUMN IF NOT EXISTS `waktu_nonaktif` datetime DEFAULT NULL,
    ADD INDEX IF NOT EXISTS `idx_kunjungan_active` (`id_active`);
