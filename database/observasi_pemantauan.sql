-- Pemantauan berkala ibu di tab Tanda vital & MEOWS: his ringkas dan catatan bebas per observasi.
-- Jalankan setelah database/observasi_meows.sql dan SEBELUM kode versi ini dipakai,
-- karena form observasi langsung menyimpan kolom-kolom ini.
-- Aman dijalankan ulang (IF NOT EXISTS; butuh MariaDB 10.2+).
--
-- His dicatat juga di sini (bukan hanya di tab Pemeriksaan) agar DJJ, his, dan tanda vital
-- tercatat pada jam yang sama saat pemantauan persalinan.
-- Kunci enum his_durasi harus sama dengan $config['observasi_pilihan'] di application/config/meows.php.
-- Observasi lama dibiarkan NULL karena saat itu his dan catatan belum dicatat di observasi.

ALTER TABLE `t_kunjungan_observasi`
    ADD COLUMN IF NOT EXISTS `his_per_10_menit` tinyint unsigned DEFAULT NULL
        COMMENT 'Jumlah kontraksi per 10 menit; 0 = tidak ada his'
        AFTER `djj_per_menit`,
    ADD COLUMN IF NOT EXISTS `his_durasi` enum('lt_20','20_40','gt_40') DEFAULT NULL
        COMMENT 'Lamanya kontraksi dalam detik'
        AFTER `his_per_10_menit`,
    ADD COLUMN IF NOT EXISTS `catatan` varchar(500) DEFAULT NULL
        COMMENT 'Pemeriksaan lain / kejadian / tindakan saat observasi (teks bebas)'
        AFTER `ketuban`,
    ADD CONSTRAINT IF NOT EXISTS `chk_observasi_his`
        CHECK (`his_per_10_menit` IS NULL OR `his_per_10_menit` BETWEEN 0 AND 10);
