<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Riwayat persalinan, antropometri, APGAR, dan resusitasi per kunjungan bayi.
 * Aturan di application/config/neonatal_persalinan.php.
 */
class Neonatus_persalinan_model extends CI_Model
{
    private $rules;

    public function __construct()
    {
        parent::__construct();

        $this->config->load('neonatal_persalinan');
        $this->rules = $this->config->item('neonatal_persalinan');
    }

    public function rules()
    {
        return $this->rules;
    }

    public function find($id_kunjungan)
    {
        return $this->db
            ->get_where('t_neonatus_persalinan', ['id_kunjungan' => $id_kunjungan])
            ->row_array();
    }

    /**
     * @return array [menit => baris APGAR], urut menit
     */
    public function apgar($id_kunjungan)
    {
        $rows = $this->db
            ->where('id_kunjungan', $id_kunjungan)
            ->order_by('menit', 'ASC')
            ->get('t_neonatus_apgar')
            ->result_array();

        return array_column($rows, null, 'menit');
    }

    /**
     * Skor dan kategori APGAR satu menit; null bila kelima kriteria belum lengkap.
     *
     * @return array|null skor, zona, label
     */
    public function hitung_apgar(array $row)
    {
        $skor = 0;

        foreach (array_keys($this->rules['apgar']) as $field) {
            if (!isset($row[$field]) || $row[$field] === null || $row[$field] === '') {
                return null;
            }

            $skor += (int) $row[$field];
        }

        $kategori = end($this->rules['apgar_kategori']);
        foreach ($this->rules['apgar_kategori'] as $calon) {
            if ($skor <= $calon['maks']) {
                $kategori = $calon;

                break;
            }
        }

        return [
            'skor' => $skor,
            'zona' => $kategori['zona'],
            'label' => $kategori['label']
        ];
    }

    /**
     * Lama ketuban pecah sebelum lahir dalam jam; null bila salah satu waktu belum ada.
     */
    public function lama_ketuban_jam($persalinan, $waktu_lahir)
    {
        if (!$persalinan || !$persalinan['waktu_ketuban_pecah'] || !$waktu_lahir) {
            return null;
        }

        return max(0, (strtotime($waktu_lahir) - strtotime($persalinan['waktu_ketuban_pecah'])) / 3600);
    }

    /**
     * Penanda panel kewaspadaan dari data persalinan, APGAR, dan resusitasi.
     */
    public function flags($persalinan, array $apgar, $waktu_lahir)
    {
        $flags = [];

        if ($persalinan) {
            // Skrining ibu reaktif menentukan profilaksis bayi yang harus segera diberikan.
            foreach ($this->rules['skrining'] as $field => $skrining) {
                if ($persalinan[$field] === 'reaktif') {
                    $flags[] = [
                        'level' => 'risiko',
                        'text' => 'Ibu ' . $skrining['label'] . ' reaktif: ' . $skrining['tindak_lanjut'] . '.'
                    ];
                }
            }

            foreach ($this->rules['peringatan_angka'] as $field => $aturan) {
                if ($persalinan[$field] === null) {
                    continue;
                }

                $nilai = (float) $persalinan[$field];

                foreach ($aturan as $batas) {
                    $cocok = isset($batas['kurang_dari'])
                        ? $nilai < $batas['kurang_dari']
                        : $nilai >= $batas['minimal'];

                    if ($cocok) {
                        $flags[] = [
                            'level' => $batas['level'],
                            'text' => $batas['teks']
                        ];

                        break;
                    }
                }
            }

            $lama_ketuban = $this->lama_ketuban_jam($persalinan, $waktu_lahir);
            if ($lama_ketuban !== null && $lama_ketuban >= $this->rules['ketuban_pecah_lama_jam']) {
                $flags[] = [
                    'level' => 'risiko',
                    'text' => 'Ketuban pecah ' . (int) floor($lama_ketuban) . ' jam sebelum lahir (≥ '
                        . $this->rules['ketuban_pecah_lama_jam'] . ' jam): risiko sepsis awitan dini.'
                ];
            }

            if (isset($this->rules['peringatan_ketuban'][(string) $persalinan['warna_ketuban']])) {
                $flags[] = [
                    'level' => 'risiko',
                    'text' => $this->rules['peringatan_ketuban'][$persalinan['warna_ketuban']]
                ];
            }

            $flags = array_merge($flags, $this->flags_resusitasi($persalinan['resusitasi']));
        }

        // APGAR menit terakhir yang dinilai menggambarkan hasil akhir resusitasi.
        if ($apgar) {
            $terakhir = end($apgar);
            $hasil = $this->hitung_apgar($terakhir);

            if ($hasil && $hasil['zona'] !== 'hijau') {
                $flags[] = [
                    'level' => $hasil['zona'] === 'merah' ? 'bahaya' : 'risiko',
                    'text' => 'APGAR menit ke-' . (int) $terakhir['menit'] . ': ' . $hasil['skor']
                        . ' (' . mb_strtolower($hasil['label']) . ').'
                ];
            }
        }

        return $flags;
    }

    /**
     * Satu penanda untuk tahapan resusitasi terberat yang dilakukan.
     */
    private function flags_resusitasi($resusitasi)
    {
        if (!$resusitasi) {
            return [];
        }

        $level = null;
        $tahapan = [];

        foreach (explode(',', $resusitasi) as $kode) {
            if (!isset($this->rules['resusitasi'][$kode]) || $this->rules['resusitasi'][$kode]['level'] === null) {
                continue;
            }

            $tahapan[] = $this->rules['resusitasi'][$kode]['label'];

            if ($level !== 'bahaya') {
                $level = $this->rules['resusitasi'][$kode]['level'];
            }
        }

        if (!$tahapan) {
            return [];
        }

        return [
            [
                'level' => $level,
                'text' => 'Riwayat resusitasi lanjut saat lahir: ' . implode('; ', $tahapan) . '.'
            ]
        ];
    }

    /**
     * Simpan isian tab persalinan & antropometri tanpa menyentuh kolom resusitasi.
     */
    public function simpan($id_kunjungan, array $data)
    {
        return $this->transaksi(function () use ($id_kunjungan, $data) {
            $this->upsert($id_kunjungan, $data);
        });
    }

    /**
     * Simpan tab APGAR & resusitasi: tahapan resusitasi diperbarui dan skor APGAR ditulis ulang
     * agar menit yang dikosongkan ikut terhapus.
     */
    public function simpan_apgar($id_kunjungan, array $apgar, array $persalinan)
    {
        return $this->transaksi(function () use ($id_kunjungan, $apgar, $persalinan) {
            $this->upsert($id_kunjungan, $persalinan);

            $this->db->delete('t_neonatus_apgar', ['id_kunjungan' => $id_kunjungan]);

            if ($apgar) {
                foreach ($apgar as &$row) {
                    $row['id_kunjungan'] = $id_kunjungan;
                }
                unset($row);

                $this->db->insert_batch('t_neonatus_apgar', $apgar);
            }
        });
    }

    private function upsert($id_kunjungan, array $data)
    {
        $ada = $this->db
            ->where('id_kunjungan', $id_kunjungan)
            ->count_all_results('t_neonatus_persalinan') > 0;

        if ($ada) {
            $this->db
                ->where('id_kunjungan', $id_kunjungan)
                ->update('t_neonatus_persalinan', $data);
        } else {
            $this->db->insert('t_neonatus_persalinan', $data + ['id_kunjungan' => $id_kunjungan]);
        }
    }

    private function transaksi($operation)
    {
        // Kesalahan database ditampilkan sebagai pesan form, bukan detail SQL.
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        $this->db->trans_begin();

        try {
            $operation();

            if ($this->db->trans_status() === false) {
                $error = $this->db->error();
                $this->db->trans_rollback();
                log_message('error', 'Simpan persalinan bayi gagal: [' . $error['code'] . '] ' . $error['message']);

                return false;
            }

            $this->db->trans_commit();

            return true;
        } catch (Throwable $exception) {
            $this->db->trans_rollback();
            log_message('error', 'Simpan persalinan bayi gagal: ' . $exception->getMessage());

            return false;
        } finally {
            $this->db->db_debug = $debug;
        }
    }
}
