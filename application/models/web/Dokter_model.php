<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Daftar dokter per faskes. Parameter $faskes_id null = semua faskes (administrator).
 */
class Dokter_model extends CI_Model
{
    public function listing($search, $faskes_id, $limit, $offset)
    {
        $this->kondisi($search, $faskes_id);

        return $this->db
            ->select('d.id_dokter, d.id_faskes, d.nama, d.spesialisasi, d.id_active')
            ->select('f.nama_faskes')
            ->from('m_dokter d')
            ->join('m_faskes f', 'f.id_faskes = d.id_faskes')
            ->order_by('f.nama_faskes', 'ASC')
            ->order_by('d.id_active', 'DESC')
            ->order_by('d.nama', 'ASC')
            ->limit($limit, $offset)
            ->get()
            ->result_array();
    }

    public function count($search, $faskes_id)
    {
        $this->kondisi($search, $faskes_id);

        return $this->db->count_all_results('m_dokter d');
    }

    /**
     * Dokter yang dapat dipilih sebagai pemberi arahan di satu faskes.
     */
    public function aktif($faskes_id)
    {
        return $this->db
            ->select('id_dokter, nama, spesialisasi')
            ->where('id_faskes', $faskes_id)
            ->where('id_active', 1)
            ->order_by('nama', 'ASC')
            ->get('m_dokter')
            ->result_array();
    }

    public function find($id, $faskes_id = null)
    {
        if ($faskes_id !== null) {
            $this->db->where('id_faskes', $faskes_id);
        }

        return $this->db
            ->where('id_dokter', $id)
            ->get('m_dokter')
            ->row_array();
    }

    public function nama_dipakai($nama, $faskes_id, $kecuali)
    {
        return $this->db
            ->where('nama', $nama)
            ->where('id_faskes', $faskes_id)
            ->where('id_dokter !=', $kecuali)
            ->count_all_results('m_dokter') > 0;
    }

    /**
     * @param int $id 0 = dokter baru
     */
    public function save($id, array $data)
    {
        return $this->write(function () use ($id, $data) {
            if ($id > 0) {
                return $this->db
                    ->where('id_dokter', $id)
                    ->update('m_dokter', $data);
            }

            return $this->db->insert('m_dokter', $data);
        });
    }

    public function delete($id)
    {
        return $this->write(function () use ($id) {
            return $this->db->delete('m_dokter', ['id_dokter' => $id]);
        });
    }

    private function kondisi($search, $faskes_id)
    {
        if ($search !== '') {
            $this->db
                ->group_start()
                ->like('d.nama', $search)
                ->or_like('d.spesialisasi', $search)
                ->group_end();
        }

        if ($faskes_id !== null) {
            $this->db->where('d.id_faskes', $faskes_id);
        }
    }

    private function write($operation)
    {
        // Kesalahan database ditampilkan sebagai pesan form, bukan detail SQL.
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;

        try {
            return (bool) $operation();
        } catch (Throwable $exception) {
            log_message('error', 'Operasi data dokter gagal.');

            return false;
        } finally {
            $this->db->db_debug = $debug;
        }
    }
}
