<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Riwayat triase ESI per kunjungan.
 */
class Triase_model extends CI_Model
{
    public function listing($id_kunjungan, $limit = 20)
    {
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;

        try {
            $query = $this->db
                ->select('t.*, u.nama AS nama_petugas')
                ->from('t_kunjungan_triase t')
                ->join('m_user u', 'u.id_user = t.id_user_petugas', 'left')
                ->where('t.id_kunjungan', $id_kunjungan)
                ->order_by('t.waktu_triase', 'DESC')
                ->order_by('t.id_triase', 'DESC')
                ->limit($limit)
                ->get();

            // Tabel belum dibuat tidak boleh membuat seluruh rekam medis gagal dibuka.
            return $query ? $query->result_array() : [];
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    public function find($id_kunjungan, $id_triase)
    {
        return $this->db
            ->get_where('t_kunjungan_triase', [
                'id_kunjungan' => $id_kunjungan,
                'id_triase' => $id_triase
            ])
            ->row_array();
    }

    public function insert(array $data)
    {
        return $this->write(function () use ($data) {
            return $this->db->insert('t_kunjungan_triase', $data);
        });
    }

    public function delete($id_kunjungan, $id_triase)
    {
        return $this->write(function () use ($id_kunjungan, $id_triase) {
            return $this->db->delete('t_kunjungan_triase', [
                'id_kunjungan' => $id_kunjungan,
                'id_triase' => $id_triase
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

            // Dengan db_debug mati, query gagal hanya mengembalikan false tanpa exception,
            // sehingga pesan database dicatat di log agar penyebabnya dapat ditelusuri.
            if ($result === false) {
                $error = $this->db->error();
                log_message('error', 'Operasi triase gagal: [' . $error['code'] . '] ' . $error['message']);
            }

            return $result;
        } catch (Throwable $exception) {
            log_message('error', 'Operasi triase gagal: ' . $exception->getMessage());

            return false;
        } finally {
            $this->db->db_debug = $debug;
        }
    }
}
