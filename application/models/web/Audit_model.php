<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Jejak audit: siapa membuka, mengubah, mengirim, atau mengunduh data pasien.
 */
class Audit_model extends CI_Model
{
    // Label aksi untuk tampilan riwayat akses.
    const LABEL_AKSI = [
        'login' => 'Masuk aplikasi',
        'login_gagal' => 'Gagal masuk',
        'logout' => 'Keluar aplikasi',
        'tambah_pasien' => 'Menambah pasien',
        'ubah_pasien' => 'Mengubah identitas',
        // Label lama tetap dipertahankan agar log penghapusan sebelum fitur nonaktif masih terbaca.
        'hapus_pasien' => 'Menghapus pasien',
        'nonaktif_pasien' => 'Menonaktifkan pasien',
        'pulihkan_pasien' => 'Memulihkan pasien',
        'lihat_rm' => 'Membuka rekam medis',
        'lihat_rujukan' => 'Membuka ringkasan rujukan',
        'lihat_pdf' => 'Membuka PDF',
        'unduh_pdf' => 'Mengunduh PDF',
        'ubah_gpa' => 'Mengubah status obstetri',
        'ubah_riwayat' => 'Mengubah riwayat kehamilan',
        'ubah_kondisi' => 'Mengubah kondisi medis ibu',
        'tambah_observasi' => 'Menambah observasi',
        'hapus_observasi' => 'Menghapus observasi',
        'tambah_triase' => 'Mencatat triase ESI',
        'hapus_triase' => 'Menghapus triase ESI',
        'tambah_pemeriksaan' => 'Menambah pemeriksaan his/Leopold/VT',
        'hapus_pemeriksaan' => 'Menghapus pemeriksaan his/Leopold/VT',
        'tambah_lab' => 'Menambah hasil laboratorium',
        'tambah_monitoring_bayi' => 'Menambah pemantauan bayi (Downes)',
        'hapus_monitoring_bayi' => 'Menghapus pemantauan bayi',
        'ubah_persalinan_bayi' => 'Mengubah persalinan & antropometri bayi',
        'ubah_apgar_bayi' => 'Mengubah APGAR & resusitasi bayi',
        'ubah_penyulit_bayi' => 'Mengubah penyulit & diagnosis bayi',
        'ubah_perawatan_bayi' => 'Mengubah imunisasi, stabilisasi & NIPS bayi',
        'hapus_lab' => 'Menghapus hasil laboratorium',
        'ubah_diagnosis' => 'Mengubah diagnosa kerja',
        'ubah_stabilisasi' => 'Mengubah tindakan stabilisasi',
        'ubah_disposisi_esi' => 'Menetapkan disposisi ESI protokol stabilisasi',
        'kirim' => 'Mengirim rujukan',
        'batal_kirim' => 'Membatalkan pengiriman',
        'tambah_dokter' => 'Menambah dokter',
        'ubah_dokter' => 'Mengubah dokter',
        'hapus_dokter' => 'Menghapus dokter',
        'terima' => 'Menerima rujukan',
        'tolak' => 'Menolak rujukan',
        'alihkan' => 'Mengalihkan rujukan',
        'berangkat' => 'Mencatat pasien berangkat',
        'tiba' => 'Mencatat kedatangan',
        'umpan_balik' => 'Mengisi umpan balik'
    ];

    /**
     * Mencatat satu aksi. Kegagalan mencatat tidak boleh menggagalkan pelayanan,
     * jadi kesalahan hanya ditulis ke log aplikasi.
     */
    public function catat($user, $aksi, $id_kunjungan = null, $keterangan = null)
    {
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;

        try {
            $agent = (string) $this->input->user_agent();

            $berhasil = $this->db->insert('t_audit_log', [
                'waktu' => date('Y-m-d H:i:s'),
                'id_user' => $user ? (int) $user['id_user'] : null,
                'id_faskes' => $user && $user['id_faskes'] ? (int) $user['id_faskes'] : null,
                'aksi' => $aksi,
                'id_kunjungan' => $id_kunjungan ? (int) $id_kunjungan : null,
                'keterangan' => $keterangan === null ? null : mb_substr($keterangan, 0, 255),
                'ip_address' => $this->input->ip_address(),
                'user_agent' => $agent === '' ? null : mb_substr($agent, 0, 255)
            ]);

            if (!$berhasil) {
                log_message('error', 'Log audit gagal dicatat: ' . $aksi);
            }
        } catch (Throwable $exception) {
            log_message('error', 'Log audit gagal dicatat: ' . $exception->getMessage());
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    /**
     * Riwayat akses satu kunjungan, terbaru lebih dulu.
     */
    public function riwayat_kunjungan($id_kunjungan, $limit = 50, $offset = 0)
    {
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;

        try {
            $query = $this->db
                ->select('a.waktu, a.aksi, a.keterangan, u.nama AS nama_user, f.nama_faskes')
                ->from('t_audit_log a')
                ->join('m_user u', 'u.id_user = a.id_user', 'left')
                ->join('m_faskes f', 'f.id_faskes = a.id_faskes', 'left')
                ->where('a.id_kunjungan', $id_kunjungan)
                ->order_by('a.id_log', 'DESC')
                ->limit($limit, $offset)
                ->get();

            return $query ? $query->result_array() : [];
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    public function jumlah_riwayat_kunjungan($id_kunjungan)
    {
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;

        try {
            return (int) $this->db
                ->where('id_kunjungan', $id_kunjungan)
                ->count_all_results('t_audit_log');
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    public function label($aksi)
    {
        return isset(self::LABEL_AKSI[$aksi]) ? self::LABEL_AKSI[$aksi] : $aksi;
    }
}
