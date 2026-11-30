-- MEOWS versi final Formulir Master Penilaian MEOWS FKTP (meows-fktp-2026.11).
-- Menambah tanda bahaya klinis pada observasi: kejang/penurunan kesadaran, perdarahan aktif,
-- sesak napas berat, tanda syok, dan impending eklampsia. Satu saja = red trigger.
-- Jalankan setelah database/observasi_meows.sql dan database/observasi_suplemen_o2.sql.
-- Aman dijalankan ulang (ADD COLUMN IF NOT EXISTS; MariaDB 10.0.2+).
--
-- Kunci SET harus sama dengan $config['meows']['tanda_bahaya'] di application/config/meows.php.
-- Ambang skor tidak disimpan di database; observasi lama tetap memakai skor dan versi aturan
-- yang tercatat (kolom meows_versi_aturan).

ALTER TABLE `t_kunjungan_observasi`
    ADD COLUMN IF NOT EXISTS `tanda_bahaya`
        set('kejang_kesadaran','perdarahan_aktif','sesak_berat','syok','impending_eklampsia') DEFAULT NULL
        COMMENT 'Tanda bahaya klinis; satu saja = red trigger'
        AFTER `nyeri_nrs`;
