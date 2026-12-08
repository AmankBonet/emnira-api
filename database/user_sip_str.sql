-- Nomor SIP dan STR pada master pengguna, serta SIP petugas pendamping saat pasien berangkat.
-- Jalankan setelah database/neonatal_monitoring.sql dan SEBELUM kode aplikasi dipasang.
-- Aman dijalankan ulang (ADD COLUMN IF NOT EXISTS; MariaDB 10.2+).

ALTER TABLE `m_user`
    ADD COLUMN IF NOT EXISTS `no_sip` varchar(100) DEFAULT NULL
        COMMENT 'Nomor Surat Izin Praktik',
    ADD COLUMN IF NOT EXISTS `no_str` varchar(50) DEFAULT NULL
        COMMENT 'Nomor Surat Tanda Registrasi';

-- Nomor disalin ke kunjungan agar dokumen lama tidak berubah saat SIP/STR diperbarui.
-- Nomor STR memakai kolom pendamping_petugas_nip yang sudah ada (NIP / No. STR).
ALTER TABLE `t_kunjungan`
    ADD COLUMN IF NOT EXISTS `pendamping_petugas_sip` varchar(100) DEFAULT NULL
        COMMENT 'No. SIP petugas pendamping'
        AFTER `pendamping_petugas_nip`;
