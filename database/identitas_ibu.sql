-- NIK dan penjamin biaya pasien ibu dan bayi pada form Identitas pasien.
-- Jalankan setelah database/user_sip_str.sql dan SEBELUM kode aplikasi dipasang.
-- Aman dijalankan ulang (ADD COLUMN IF NOT EXISTS; MariaDB 10.2+).
-- Data lama tetap NULL (belum diisi); petugas melengkapinya saat identitas diubah.

ALTER TABLE `t_kunjungan`
    ADD COLUMN IF NOT EXISTS `nik` char(16) DEFAULT NULL
        COMMENT 'NIK pasien (ibu atau bayi), 16 digit'
        AFTER `nama`,
    ADD COLUMN IF NOT EXISTS `penjamin` enum('umum','bpjs_pbi','bpjs_non_pbi','lainnya') DEFAULT NULL
        COMMENT 'Penjamin biaya: umum, BPJS PBI, BPJS Non-PBI, atau lainnya'
        AFTER `nik`,
    ADD COLUMN IF NOT EXISTS `penjamin_keterangan` varchar(100) DEFAULT NULL
        COMMENT 'Nama penjamin bila penjamin = lainnya'
        AFTER `penjamin`;

-- Menyamakan enum bila versi awal berkas ini (pilihan 'bpjs' tanpa PBI/Non-PBI) sudah
-- dijalankan. Gagal bila masih ada baris 'bpjs': tetapkan dulu PBI/Non-PBI baris tersebut.
ALTER TABLE `t_kunjungan`
    MODIFY COLUMN `penjamin` enum('umum','bpjs_pbi','bpjs_non_pbi','lainnya') DEFAULT NULL
        COMMENT 'Penjamin biaya: umum, BPJS PBI, BPJS Non-PBI, atau lainnya';

-- Pencarian daftar pasien juga mencocokkan NIK.
ALTER TABLE `t_kunjungan`
    ADD INDEX IF NOT EXISTS `idx_kunjungan_nik` (`nik`);
