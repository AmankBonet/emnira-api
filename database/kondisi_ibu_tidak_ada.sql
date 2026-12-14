-- Pernyataan "Tidak ada" pada tab Kondisi medis ibu: penyakit penyerta dan alergi dinilai terpisah.
-- Jalankan setelah database/obstetri_kondisi_ibu.sql dan SEBELUM kode versi ini dipakai,
-- karena rekam medis dan lembar rujukan langsung membaca kolom-kolom ini.
-- Aman dijalankan ulang (IF NOT EXISTS; butuh MariaDB 10.0.2+).
--
-- 0 berarti belum dinyatakan, BUKAN berarti ada penyakit: adanya kondisi dibaca dari
-- t_kunjungan_kondisi_ibu. Data lama dibiarkan 0 sehingga tampil "Belum dikaji",
-- karena dulu daftar kosong tidak membedakan "tidak ada" dari "belum ditanyakan".

ALTER TABLE `t_kunjungan`
    ADD COLUMN IF NOT EXISTS `tanpa_penyakit_penyerta` tinyint(1) NOT NULL DEFAULT 0
        COMMENT '1 = sudah dikaji dan dinyatakan tidak ada penyakit penyerta',
    ADD COLUMN IF NOT EXISTS `tanpa_alergi` tinyint(1) NOT NULL DEFAULT 0
        COMMENT '1 = sudah dikaji dan dinyatakan tidak ada alergi obat / makanan';
