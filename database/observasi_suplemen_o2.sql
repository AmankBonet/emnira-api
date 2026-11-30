-- MEOWS revisi 2026-11: parameter baru "Suplemen Oksigen" (Ya = kuning skor 2, Tidak = normal).
-- Jalankan setelah database/observasi_meows.sql dan SEBELUM kode versi meows-2026.11-rev2
-- dipakai, karena form observasi langsung menyimpan kolom ini.
-- Aman dijalankan ulang (ADD COLUMN IF NOT EXISTS; butuh MariaDB 10.0.2+).
--
-- Observasi lama dibiarkan NULL: saat itu parameter ini belum dinilai, dan skornya tetap
-- dapat ditelusuri lewat kolom meows_versi_aturan.

ALTER TABLE `t_kunjungan_observasi`
    ADD COLUMN IF NOT EXISTS `suplemen_o2` enum('tidak','ya') DEFAULT NULL
        COMMENT 'Terapi oksigen saat observasi; tidak = udara ruangan'
        AFTER `spo2_persen`,
    MODIFY COLUMN `meows_parameter_terisi` tinyint unsigned DEFAULT NULL
        COMMENT 'Jumlah parameter MEOWS terisi (12 sejak meows-2026.11-rev2, sebelumnya 11)';
