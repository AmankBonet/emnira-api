<?php

defined('BASEPATH') or exit('No direct script access allowed');

class User_model extends CI_Model
{
    public function role_options()
    {
        return $this->db
            ->select('id_role, nama_role')
            ->order_by('nama_role', 'ASC')
            ->get('m_role')
            ->result_array();
    }

    public function faskes_options()
    {
        return $this->db
            ->select('id_faskes, nama_faskes, kategori')
            ->order_by('nama_faskes', 'ASC')
            ->get('m_faskes')
            ->result_array();
    }

    /**
     * Petugas aktif satu faskes beserta SIP/STR, untuk pilihan pendamping rujukan.
     */
    public function petugas_options($id_faskes)
    {
        return $this->db
            ->select('id_user, nama, no_sip, no_str')
            ->where('id_faskes', $id_faskes)
            ->where('id_active', 1)
            ->order_by('nama', 'ASC')
            ->get('m_user')
            ->result_array();
    }

    public function role_exists($id)
    {
        return $this->db
            ->where('id_role', $id)
            ->count_all_results('m_role') > 0;
    }

    public function faskes_exists($id)
    {
        return $this->db
            ->where('id_faskes', $id)
            ->count_all_results('m_faskes') > 0;
    }

    /**
     * Daftar pengguna beserta nama faskes, role, dan waktu login terakhir dari log audit.
     */
    public function listing($search, $limit, $offset, $aktif = null)
    {
        $this->search($search);
        $this->filter_aktif($aktif);

        return $this->db
            ->select('u.id_user, u.nama, u.username, u.no_sip, u.no_str, u.id_faskes, u.id_role, u.id_active')
            ->select('f.nama_faskes, f.kategori AS kategori_faskes, r.nama_role')
            ->select(
                "(SELECT MAX(a.waktu) FROM t_audit_log a WHERE a.id_user = u.id_user AND a.aksi = 'login') AS login_terakhir",
                false
            )
            ->from('m_user u')
            ->join('m_faskes f', 'f.id_faskes = u.id_faskes', 'left')
            ->join('m_role r', 'r.id_role = u.id_role', 'left')
            ->order_by('u.id_user', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->result_array();
    }

    public function count_filtered($search, $aktif = null)
    {
        $this->search($search);
        $this->filter_aktif($aktif);

        return $this->db
            ->from('m_user u')
            ->count_all_results();
    }

    /**
     * @return array [1 => jumlah aktif, 0 => jumlah nonaktif]
     */
    public function count_per_status($search)
    {
        $this->search($search);

        $rows = $this->db
            ->select('u.id_active, COUNT(*) AS jumlah')
            ->from('m_user u')
            ->group_by('u.id_active')
            ->get()
            ->result_array();

        $hasil = [1 => 0, 0 => 0];
        foreach ($rows as $row) {
            $hasil[(int) $row['id_active'] === 1 ? 1 : 0] += (int) $row['jumlah'];
        }

        return $hasil;
    }

    private function search($search)
    {
        if ($search !== '') {
            $this->db
                ->group_start()
                ->like('u.nama', $search)
                ->or_like('u.username', $search)
                ->group_end();
        }
    }

    private function filter_aktif($aktif)
    {
        if ($aktif !== null) {
            $this->db->where('u.id_active', $aktif);
        }
    }

    public function find($id)
    {
        return $this->db
            ->select('id_user, nama, username, no_sip, no_str, id_faskes, id_role, id_active')
            ->get_where('m_user', ['id_user' => $id])
            ->row_array();
    }

    public function username_exists($username, $except_id)
    {
        return $this->db
            ->where('username', $username)
            ->where('id_user !=', $except_id)
            ->count_all_results('m_user') > 0;
    }

    public function save($id, array $data)
    {
        return $this->write(function () use ($id, $data) {
            if ($id > 0) {
                return $this->db->where('id_user', $id)->update('m_user', $data);
            }

            return $this->db->insert('m_user', $data);
        });
    }

    public function delete($id)
    {
        return $this->write(function () use ($id) {
            return $this->db->delete('m_user', ['id_user' => $id]);
        });
    }

    private function write($operation)
    {
        // Kesalahan relasi database ditampilkan sebagai pesan form, bukan detail SQL.
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;

        try {
            return $operation();
        } catch (Throwable $exception) {
            log_message('error', 'Operasi CRUD pengguna web gagal.');

            return false;
        } finally {
            $this->db->db_debug = $debug;
        }
    }
}
