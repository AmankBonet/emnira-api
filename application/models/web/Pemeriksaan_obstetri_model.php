<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Anamnesis keluhan & his, pemeriksaan Leopold, dan vaginal toucher (VT) per kunjungan.
 */
class Pemeriksaan_obstetri_model extends CI_Model
{
    public function listing($id_kunjungan, $limit = 50)
    {
        return $this->db
            ->select('p.*, u.nama AS nama_pemeriksa')
            ->from('t_kunjungan_pemeriksaan_obstetri p')
            ->join('m_user u', 'u.id_user = p.id_user_pemeriksa', 'left')
            ->where('p.id_kunjungan', $id_kunjungan)
            ->order_by('p.waktu_pemeriksaan', 'DESC')
            ->order_by('p.id_pemeriksaan', 'DESC')
            ->limit($limit)
            ->get()
            ->result_array();
    }

    public function find($id_kunjungan, $id_pemeriksaan)
    {
        return $this->db
            ->get_where('t_kunjungan_pemeriksaan_obstetri', [
                'id_kunjungan' => $id_kunjungan,
                'id_pemeriksaan' => $id_pemeriksaan
            ])
            ->row_array();
    }

    public function insert(array $data)
    {
        return $this->write(function () use ($data) {
            return $this->db->insert('t_kunjungan_pemeriksaan_obstetri', $data);
        });
    }

    public function delete($id_kunjungan, $id_pemeriksaan)
    {
        return $this->write(function () use ($id_kunjungan, $id_pemeriksaan) {
            return $this->db->delete('t_kunjungan_pemeriksaan_obstetri', [
                'id_kunjungan' => $id_kunjungan,
                'id_pemeriksaan' => $id_pemeriksaan
            ]);
        });
    }

    private function write($operation)
    {
        // Kesalahan database ditampilkan sebagai pesan form, bukan detail SQL.
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;

        try {
            return $operation();
        } catch (Throwable $exception) {
            log_message('error', 'Operasi pemeriksaan obstetri gagal: ' . $exception->getMessage());

            return false;
        } finally {
            $this->db->db_debug = $debug;
        }
    }
}
