-- Pilihan "Penegakan diagnosa" pada Indikasi VT di tab Pemeriksaan.
-- Jalankan setelah database/pemeriksaan_obstetri.sql dan SEBELUM kode versi ini dipakai,
-- karena form pemeriksaan langsung menyimpan pilihan baru ini.
-- Aman dijalankan ulang (MODIFY COLUMN idempoten); data lama tidak berubah.
--
-- Kunci enum harus sama dengan application/config/pemeriksaan_obstetri.php.

ALTER TABLE `t_kunjungan_pemeriksaan_obstetri`
    MODIFY COLUMN `vt_indikasi` enum(
        'kemajuan_persalinan',
        'ketuban_pecah',
        'masuk_vk',
        'penegakan_diagnosa'
    ) DEFAULT NULL;
