<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Checklist penyulit, klasifikasi lahir, dan diagnosis rujukan (ICD-10) per kunjungan bayi.
 * Aturan di application/config/neonatal_diagnosis.php.
 */
class Neonatus_diagnosis_model extends CI_Model
{
    private $rules;

    // Peta kode ICD-10 => label, diratakan dari daftar berkelompok.
    private $icd10_map;

    public function __construct()
    {
        parent::__construct();

        $this->config->load('neonatal_diagnosis');
        $this->rules = $this->config->item('neonatal_diagnosis');
        $this->icd10_map = array_merge(...array_values($this->rules['icd10']));
    }

    public function rules()
    {
        return $this->rules;
    }

    public function icd10_label($kode)
    {
        return isset($this->icd10_map[$kode]) ? $this->icd10_map[$kode] : null;
    }

    public function find($id_kunjungan)
    {
        return $this->db
            ->get_where('t_neonatus_penyulit', ['id_kunjungan' => $id_kunjungan])
            ->row_array();
    }

    /**
     * @return array [urutan => kode ICD-10]; urutan 0 = diagnosis utama
     */
    public function diagnosis($id_kunjungan)
    {
        $rows = $this->db
            ->where('id_kunjungan', $id_kunjungan)
            ->order_by('urutan', 'ASC')
            ->get('t_neonatus_diagnosis')
            ->result_array();

        return array_map('strval', array_column($rows, 'kode_icd10', 'urutan'));
    }

    /**
     * Saran kategori berat lahir dan masa gestasi dari data persalinan.
     *
     * @return array [klasifikasi_bb => kode|null, klasifikasi_gestasi => kode|null]
     */
    public function saran_klasifikasi($persalinan)
    {
        $saran = [];

        foreach ($this->rules['klasifikasi'] as $field => $klasifikasi) {
            if ($klasifikasi['sumber'] === null) {
                continue;
            }

            $saran[$field] = null;

            if (!$persalinan || $persalinan[$klasifikasi['sumber']] === null) {
                continue;
            }

            $nilai = (float) $persalinan[$klasifikasi['sumber']];

            foreach ($klasifikasi['opsi'] as $kode => $opsi) {
                if ($opsi['kurang_dari'] === null || $nilai < $opsi['kurang_dari']) {
                    $saran[$field] = $kode;

                    break;
                }
            }
        }

        return $saran;
    }

    /**
     * Klasifikasi ringkas untuk dokumen dan ringkasan, contoh "BBLC – CB – SMK".
     */
    public function label_klasifikasi($penyulit)
    {
        if (!$penyulit) {
            return null;
        }

        $bagian = array_filter([
            $penyulit['klasifikasi_bb'],
            $penyulit['klasifikasi_gestasi'],
            $penyulit['klasifikasi_smk']
        ]);

        return $bagian ? implode(' – ', $bagian) : null;
    }

    /**
     * Simpan isian tab dalam satu transaksi; daftar diagnosis ditulis ulang
     * agar diagnosis yang dikosongkan ikut terhapus.
     *
     * @param array $diagnosis [urutan => kode ICD-10]
     */
    public function simpan($id_kunjungan, array $penyulit, array $diagnosis)
    {
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        $this->db->trans_begin();

        try {
            $ada = $this->db
                ->where('id_kunjungan', $id_kunjungan)
                ->count_all_results('t_neonatus_penyulit') > 0;

            if ($ada) {
                $this->db
                    ->where('id_kunjungan', $id_kunjungan)
                    ->update('t_neonatus_penyulit', $penyulit);
            } else {
                $this->db->insert('t_neonatus_penyulit', $penyulit + ['id_kunjungan' => $id_kunjungan]);
            }

            $this->db->delete('t_neonatus_diagnosis', ['id_kunjungan' => $id_kunjungan]);

            if ($diagnosis) {
                $rows = [];
                foreach ($diagnosis as $urutan => $kode) {
                    $rows[] = [
                        'id_kunjungan' => $id_kunjungan,
                        'urutan' => $urutan,
                        'kode_icd10' => $kode
                    ];
                }

                $this->db->insert_batch('t_neonatus_diagnosis', $rows);
            }

            if ($this->db->trans_status() === false) {
                $error = $this->db->error();
                $this->db->trans_rollback();
                log_message('error', 'Simpan diagnosis bayi gagal: [' . $error['code'] . '] ' . $error['message']);

                return false;
            }

            $this->db->trans_commit();

            return true;
        } catch (Throwable $exception) {
            $this->db->trans_rollback();
            log_message('error', 'Simpan diagnosis bayi gagal: ' . $exception->getMessage());

            return false;
        } finally {
            $this->db->db_debug = $debug;
        }
    }
}
