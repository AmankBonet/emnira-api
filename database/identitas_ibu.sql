-- NIK dan penjamin biaya pasien ibu pada form Identitas pasien.
-- Jalankan setelah database/user_sip_str.sql dan SEBELUM kode aplikasi dipasang.
-- Aman dijalankan ulang (ADD COLUMN IF NOT EXISTS; MariaDB 10.2+).
-- Data lama tetap NULL (belum diisi); petugas melengkapinya saat identitas diubah.

ALTER TABLE `t_kunjungan`
    ADD COLUMN IF NOT EXISTS `nik` char(16) DEFAULT NULL
        COMMENT 'NIK pasien ibu, 16 digit'
        AFTER `nama`,
    ADD COLUMN IF NOT EXISTS `penjamin` enum('umum','bpjs','lainnya') DEFAULT NULL
        COMMENT 'Penjamin biaya: umum, BPJS Kesehatan, atau lainnya'
        AFTER `nik`,
    ADD COLUMN IF NOT EXISTS `penjamin_keterangan` varchar(100) DEFAULT NULL
        COMMENT 'Nama penjamin bila penjamin = lainnya'
        AFTER `penjamin`;

-- Pencarian daftar pasien juga mencocokkan NIK.
ALTER TABLE `t_kunjungan`
    ADD INDEX IF NOT EXISTS `idx_kunjungan_nik` (`nik`);
