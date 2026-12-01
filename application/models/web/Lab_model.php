<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Hasil pemeriksaan laboratorium per kunjungan.
 */
class Lab_model extends CI_Model
{
    public function listing($id_kunjungan, $limit = 50)
    {
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;

        try {
            // Tabel mungkin belum dibuat di server yang belum menjalankan migrasi; halaman tetap tampil.
            $query = $this->db
                ->select('l.*, u.nama AS nama_pemeriksa')
                ->from('t_kunjungan_lab l')
                ->join('m_user u', 'u.id_user = l.id_user_pemeriksa', 'left')
                ->where('l.id_kunjungan', $id_kunjungan)
                ->order_by('l.waktu_pemeriksaan', 'DESC')
                ->order_by('l.id_lab', 'DESC')
                ->limit($limit)
                ->get();

            return $query ? $query->result_array() : [];
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    public function find($id_kunjungan, $id_lab)
    {
        return $this->db
            ->get_where('t_kunjungan_lab', [
                'id_kunjungan' => $id_kunjungan,
                'id_lab' => $id_lab
            ])
            ->row_array();
    }

    public function insert(array $data)
    {
        return $this->write(function () use ($data) {
            return $this->db->insert('t_kunjungan_lab', $data);
        });
    }

    public function delete($id_kunjungan, $id_lab)
    {
        return $this->write(function () use ($id_kunjungan, $id_lab) {
            return $this->db->delete('t_kunjungan_lab', [
                'id_kunjungan' => $id_kunjungan,
                'id_lab' => $id_lab
            ]);
        });
    }

    private function write($operation)
    {
        // Kesalahan database ditampilkan sebagai pesan form, bukan detail SQL.
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;

        try {
            $result = $operation();

            // Dengan db_debug mati, query gagal hanya mengembalikan false tanpa exception.
            if ($result === false) {
                $error = $this->db->error();
                log_message('error', 'Operasi lab gagal: [' . $error['code'] . '] ' . $error['message']);
            }

            return $result;
        } catch (Throwable $exception) {
            log_message('error', 'Operasi lab gagal: ' . $exception->getMessage());

            return false;
        } finally {
            $this->db->db_debug = $debug;
        }
    }
}
