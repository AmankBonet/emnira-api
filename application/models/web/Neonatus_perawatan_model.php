<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Imunisasi, perawatan awal, tindakan stabilisasi prarujukan, dan NIPS per kunjungan bayi.
 * Aturan di application/config/neonatal_perawatan.php.
 */
class Neonatus_perawatan_model extends CI_Model
{
    private $rules;

    public function __construct()
    {
        parent::__construct();

        $this->config->load('neonatal_perawatan');
        $this->rules = $this->config->item('neonatal_perawatan');
    }

    public function rules()
    {
        return $this->rules;
    }

    public function find($id_kunjungan)
    {
        return $this->db
            ->get_where('t_neonatus_perawatan', ['id_kunjungan' => $id_kunjungan])
            ->row_array();
    }

    /**
     * @return array [kode => baris tindakan]
     */
    public function tindakan($id_kunjungan)
    {
        $rows = $this->db
            ->get_where('t_neonatus_tindakan', ['id_kunjungan' => $id_kunjungan])
            ->result_array();

        return array_column($rows, null, 'kode');
    }

    /**
     * Skor dan kategori NIPS; null bila keenam item belum lengkap agar tidak tampak lebih ringan.
     *
     * @return array|null skor, zona, label, tindakan
     */
    public function hitung_nips(array $row)
    {
        $skor = 0;

        foreach (array_keys($this->rules['nips']) as $field) {
            if (!isset($row[$field]) || $row[$field] === null || $row[$field] === '') {
                return null;
            }

            $skor += (int) $row[$field];
        }

        $kategori = end($this->rules['nips_kategori']);
        foreach ($this->rules['nips_kategori'] as $calon) {
            if ($skor <= $calon['maks']) {
                $kategori = $calon;

                break;
            }
        }

        return [
            'skor' => $skor,
            'zona' => $kategori['zona'],
            'label' => $kategori['label'],
            'tindakan' => $kategori['tindakan']
        ];
    }

    /**
     * Penanda panel kewaspadaan dari asesmen NIPS yang tersimpan.
     */
    public function flags($perawatan)
    {
        if (!$perawatan) {
            return [];
        }

        $nips = $this->hitung_nips($perawatan);
        if (!$nips || $nips['zona'] === 'hijau') {
            return [];
        }

        return [
            [
                'level' => $nips['zona'] === 'merah' ? 'bahaya' : 'risiko',
                'text' => 'NIPS ' . $nips['skor'] . ' (' . mb_strtolower($nips['label']) . '): ' . $nips['tindakan']
            ]
        ];
    }

    /**
     * Simpan seluruh isian tab dalam satu transaksi: baris perawatan diganti dan
     * daftar tindakan ditulis ulang agar tindakan yang dikosongkan ikut terhapus.
     */
    public function simpan($id_kunjungan, array $perawatan, array $tindakan)
    {
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        $this->db->trans_begin();

        try {
            $ada = $this->db
                ->where('id_kunjungan', $id_kunjungan)
                ->count_all_results('t_neonatus_perawatan') > 0;

            if ($ada) {
                $this->db
                    ->where('id_kunjungan', $id_kunjungan)
                    ->update('t_neonatus_perawatan', $perawatan);
            } else {
                $this->db->insert('t_neonatus_perawatan', $perawatan + ['id_kunjungan' => $id_kunjungan]);
            }

            $this->db->delete('t_neonatus_tindakan', ['id_kunjungan' => $id_kunjungan]);

            if ($tindakan) {
                foreach ($tindakan as &$row) {
                    $row['id_kunjungan'] = $id_kunjungan;
                }
                unset($row);

                $this->db->insert_batch('t_neonatus_tindakan', $tindakan);
            }

            if ($this->db->trans_status() === false) {
                $error = $this->db->error();
                $this->db->trans_rollback();
                log_message('error', 'Simpan perawatan bayi gagal: [' . $error['code'] . '] ' . $error['message']);

                return false;
            }

            $this->db->trans_commit();

            return true;
        } catch (Throwable $exception) {
            $this->db->trans_rollback();
            log_message('error', 'Simpan perawatan bayi gagal: ' . $exception->getMessage());

            return false;
        } finally {
            $this->db->db_debug = $debug;
        }
    }
}
