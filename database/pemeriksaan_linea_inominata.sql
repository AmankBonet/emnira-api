-- Pilihan < 2/3 dan > 2/3 bagian pada Linea inominata (evaluasi panggul dalam, tab Pemeriksaan).
-- Jalankan setelah database/pemeriksaan_obstetri.sql dan SEBELUM kode versi ini dipakai,
-- karena form pemeriksaan langsung menyimpan pilihan baru ini.
-- Aman dijalankan ulang (MODIFY COLUMN idempoten); data lama tidak berubah.
--
-- Kunci enum harus sama dengan application/config/pemeriksaan_obstetri.php.

ALTER TABLE `t_kunjungan_pemeriksaan_obstetri`
    MODIFY COLUMN `pel_linea_inominata` enum(
        'kurang_setengah',
        'lebih_setengah',
        'kurang_dua_pertiga',
        'lebih_dua_pertiga'
    ) DEFAULT NULL;
