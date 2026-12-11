-- Status aktif fasilitas kesehatan.
-- Faskes nonaktif tetap tersimpan (masih dipakai data kunjungan lama), tetapi tidak dapat
-- dipilih sebagai faskes tujuan rujukan maupun tujuan pengalihan.
-- Jalankan SEBELUM kode aplikasi dipasang. Aman dijalankan ulang (MariaDB 10.2+).

ALTER TABLE `m_faskes`
    ADD COLUMN IF NOT EXISTS `id_active` tinyint(4) NOT NULL DEFAULT 1
        COMMENT '1 = aktif, 0 = nonaktif';
