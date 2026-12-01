<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Pemantauan berkala bayi (skor Downes dan tanda vital) per kunjungan neonatal.
 */
class Neonatus_monitoring_model extends CI_Model
{
    public function listing($id_kunjungan, $limit = 100)
    {
        return $this->db
            ->select('m.*, u.nama AS nama_pencatat')
            ->from('t_neonatus_monitoring m')
            ->join('m_user u', 'u.id_user = m.id_user_pencatat', 'left')
            ->where('m.id_kunjungan', $id_kunjungan)
            ->order_by('m.waktu_monitoring', 'DESC')
            ->order_by('m.id_monitoring', 'DESC')
            ->limit($limit)
            ->get()
            ->result_array();
    }

    /**
     * Pemantauan terakhir tiap bayi untuk daftar pasien.
     *
     * @return array [id_kunjungan => baris terakhir]
     */
    public function terakhir_per_kunjungan(array $ids)
    {
        if (!$ids) {
            return [];
        }

        $rows = $this->db
            ->select('id_kunjungan, waktu_monitoring, downes_skor, downes_zona, zona')
            ->where_in('id_kunjungan', $ids)
            ->order_by('waktu_monitoring', 'DESC')
            ->order_by('id_monitoring', 'DESC')
            ->get('t_neonatus_monitoring')
            ->result_array();

        $hasil = [];
        foreach ($rows as $row) {
            $id = (int) $row['id_kunjungan'];

            if (!isset($hasil[$id])) {
                $hasil[$id] = $row;
            }
        }

        return $hasil;
    }

    public function find($id_kunjungan, $id_monitoring)
    {
        return $this->db
            ->get_where('t_neonatus_monitoring', [
                'id_kunjungan' => $id_kunjungan,
                'id_monitoring' => $id_monitoring
            ])
            ->row_array();
    }

    public function insert(array $data)
    {
        return $this->write(function () use ($data) {
            return $this->db->insert('t_neonatus_monitoring', $data);
        });
    }

    public function delete($id_kunjungan, $id_monitoring)
    {
        return $this->write(function () use ($id_kunjungan, $id_monitoring) {
            return $this->db->delete('t_neonatus_monitoring', [
                'id_kunjungan' => $id_kunjungan,
                'id_monitoring' => $id_monitoring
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

            if ($result === false) {
                $error = $this->db->error();
                log_message('error', 'Operasi pemantauan bayi gagal: [' . $error['code'] . '] ' . $error['message']);
            }

            return $result;
        } catch (Throwable $exception) {
            log_message('error', 'Operasi pemantauan bayi gagal: ' . $exception->getMessage());

            return false;
        } finally {
            $this->db->db_debug = $debug;
        }
    }
}
