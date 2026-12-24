<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Obstetri_model extends CI_Model
{
    // Kolom t_kunjungan yang mencatat pernyataan "Tidak ada" untuk setiap bagian.
    private $kolom_tanpa_kondisi = [
        'penyakit' => 'tanpa_penyakit_penyerta',
        'alergi' => 'tanpa_alergi'
    ];

    public function pilihan($kelompok)
    {
        return $this->db
            ->select('kode, kelompok, kategori_klinis, label, tingkat_risiko, dampak_risiko, rekomendasi, kode_icd10, wajib_catatan')
            ->where('kelompok', $kelompok)
            ->where('id_active', 1)
            ->order_by('urutan', 'ASC')
            ->order_by('label', 'ASC')
            ->get('m_obstetri_pilihan')
            ->result_array();
    }

    public function pilihan_map()
    {
        $rows = $this->db
            ->select('kode, kelompok, kategori_klinis, label, tingkat_risiko, dampak_risiko, rekomendasi, kode_icd10, wajib_catatan')
            ->get('m_obstetri_pilihan')
            ->result_array();

        return array_column($rows, null, 'kode');
    }

    public function find_gpa($id_kunjungan)
    {
        return $this->db
            ->get_where('t_kunjungan_obstetri', ['id_kunjungan' => $id_kunjungan])
            ->row_array();
    }

    /**
     * Ibu yang sudah tidak hamil ditulis tanpa G, contoh P1A0.
     * Formatnya harus sama dengan kolom kode_gpa di database.
     */
    public function kode_gpa(array $gpa)
    {
        $gravida = $gpa['status_ibu'] === 'hamil' ? 'G' . $gpa['gravida'] : '';

        return $gravida . 'P' . $gpa['partus'] . 'A' . $gpa['abortus'];
    }

    /**
     * Jumlah kehamilan yang sudah berakhir dan perlu dicatat riwayatnya.
     * Saat hamil, kehamilan sekarang tidak dihitung (G - 1). Setelah kehamilan berakhir,
     * persalinan atau keguguran terakhir ikut dicatat (P + A).
     */
    public function jumlah_riwayat($gpa)
    {
        if (!$gpa) {
            return 0;
        }

        return $gpa['status_ibu'] === 'hamil'
            ? (int) $gpa['gravida'] - 1
            : (int) $gpa['partus'] + (int) $gpa['abortus'];
    }

    /**
     * Aturan konsistensi GPA, sama dengan CHECK di database.
     */
    public function validasi_gpa(array $gpa, $maksimal)
    {
        $errors = [];
        $jumlah = $gpa['partus'] + $gpa['abortus'];

        if ($gpa['status_ibu'] === 'hamil') {
            if ($gpa['gravida'] < 1) {
                $errors[] = 'Gravida minimal 1 (termasuk kehamilan saat ini).';
            }

            if ($jumlah >= $gpa['gravida']) {
                $errors[] = 'Partus + abortus harus lebih kecil dari gravida.';
            }

            return $errors;
        }

        if ($gpa['status_ibu'] === 'pascasalin' && $gpa['partus'] < 1) {
            $errors[] = 'Partus minimal 1 (termasuk persalinan yang baru terjadi).';
        }

        if ($gpa['status_ibu'] === 'pascakeguguran' && $gpa['abortus'] < 1) {
            $errors[] = 'Abortus minimal 1 (termasuk keguguran yang baru terjadi).';
        }

        if ($jumlah > $maksimal) {
            $errors[] = 'Partus + abortus maksimal ' . $maksimal . '.';
        }

        return $errors;
    }

    public function riwayat($id_kunjungan)
    {
        $rows = $this->db
            ->where('id_kunjungan', $id_kunjungan)
            ->order_by('kehamilan_ke', 'ASC')
            ->get('t_riwayat_kehamilan')
            ->result_array();

        if (!$rows) {
            return [];
        }

        $kondisi = $this->db
            ->select('id_riwayat_kehamilan, kode_pilihan')
            ->where_in('id_riwayat_kehamilan', array_column($rows, 'id_riwayat_kehamilan'))
            ->get('t_riwayat_kehamilan_kondisi')
            ->result_array();

        $result = [];
        foreach ($rows as $row) {
            $row['kondisi'] = [];
            $result[(int) $row['kehamilan_ke']] = $row;
        }

        $by_id = array_column($rows, 'kehamilan_ke', 'id_riwayat_kehamilan');
        foreach ($kondisi as $item) {
            $result[(int) $by_id[$item['id_riwayat_kehamilan']]]['kondisi'][] = $item['kode_pilihan'];
        }

        return $result;
    }

    public function kondisi_ibu($id_kunjungan)
    {
        // Urutan mengikuti nomor pada master agar ringkasan sesuai checklist.
        $rows = $this->db
            ->select('k.kode_pilihan, k.catatan')
            ->from('t_kunjungan_kondisi_ibu k')
            ->join('m_obstetri_pilihan p', 'p.kode = k.kode_pilihan', 'left')
            ->where('k.id_kunjungan', $id_kunjungan)
            ->order_by('p.urutan', 'ASC')
            ->get()
            ->result_array();

        return array_column($rows, 'catatan', 'kode_pilihan');
    }

    /**
     * Alergi dinilai terpisah dari penyakit penyerta. Kode pilihan alergi di master
     * selalu berawalan "ibu_alergi".
     */
    public function bagian_kondisi($kode)
    {
        return strpos($kode, 'ibu_alergi') === 0 ? 'alergi' : 'penyakit';
    }

    /**
     * Status pengkajian per bagian: "ada", "tidak_ada", atau "belum" dikaji.
     *
     * @param array $kunjungan baris t_kunjungan yang memuat kolom tanpa_*
     * @param array $kondisi_ibu kondisi tersimpan, [kode => catatan]
     */
    public function status_kondisi(array $kunjungan, array $kondisi_ibu)
    {
        $jumlah = $this->jumlah_kondisi($kondisi_ibu);
        $status = [];

        foreach ($this->kolom_tanpa_kondisi as $bagian => $kolom) {
            if ($jumlah[$bagian] > 0) {
                $status[$bagian] = 'ada';
            } else {
                $status[$bagian] = !empty($kunjungan[$kolom]) ? 'tidak_ada' : 'belum';
            }
        }

        return $status;
    }

    /**
     * Mencegah pernyataan yang bertentangan dengan daftar kondisi yang dicentang.
     */
    public function validasi_status_kondisi(array $status, array $items)
    {
        $jumlah = $this->jumlah_kondisi($items);
        $label = [
            'penyakit' => 'Penyakit penyerta',
            'alergi' => 'Alergi obat / makanan'
        ];
        $errors = [];

        foreach ($label as $bagian => $nama) {
            if ($status[$bagian] === 'ada' && $jumlah[$bagian] === 0) {
                $errors[] = $nama . ': pilih minimal satu kondisi, atau pilih Tidak ada.';
            }

            if ($status[$bagian] !== 'ada' && $jumlah[$bagian] > 0) {
                $errors[] = $nama . ': pilih Ada bila terdapat kondisi yang dicentang.';
            }
        }

        return $errors;
    }

    /**
     * Label langkah di navigasi rekam medis. Langkah baru selesai bila penyakit penyerta
     * dan alergi sama-sama sudah dikaji.
     */
    public function label_langkah_kondisi(array $status, $jumlah)
    {
        $belum = count(array_keys($status, 'belum', true));

        if ($belum === count($status)) {
            return null;
        }

        if ($belum > 0) {
            return 'Belum';
        }

        return $jumlah > 0 ? (string) $jumlah : 'Tidak ada';
    }

    private function jumlah_kondisi(array $items)
    {
        $jumlah = [
            'penyakit' => 0,
            'alergi' => 0
        ];

        foreach (array_keys($items) as $kode) {
            $jumlah[$this->bagian_kondisi($kode)]++;
        }

        return $jumlah;
    }

    /**
     * @param array $kehamilan kolom HPHT/USG, HPL, dan usia kehamilan di t_kunjungan; kosong = tidak diubah
     */
    public function save_gpa($id_kunjungan, array $data, array $kehamilan = [])
    {
        return $this->transaction(function () use ($id_kunjungan, $data, $kehamilan) {
            if ($this->find_gpa($id_kunjungan)) {
                $this->db
                    ->where('id_kunjungan', $id_kunjungan)
                    ->update('t_kunjungan_obstetri', $data);
            } else {
                $this->db->insert('t_kunjungan_obstetri', $data + ['id_kunjungan' => $id_kunjungan]);
            }

            // Riwayat di luar jumlah kehamilan yang sudah berakhir tidak lagi relevan.
            $this->db
                ->where('id_kunjungan', $id_kunjungan)
                ->where('kehamilan_ke >', $this->jumlah_riwayat($data))
                ->delete('t_riwayat_kehamilan');

            // status_obstetri tetap diisi agar API lama yang membacanya tidak berubah.
            $this->db
                ->where('id_kunjungan', $id_kunjungan)
                ->update('t_kunjungan', $kehamilan + [
                    'status_obstetri' => $this->kode_gpa($data)
                ]);
        });
    }

    public function save_riwayat($id_kunjungan, array $rows)
    {
        return $this->transaction(function () use ($id_kunjungan, $rows) {
            $existing = $this->db
                ->select('id_riwayat_kehamilan, kehamilan_ke')
                ->get_where('t_riwayat_kehamilan', ['id_kunjungan' => $id_kunjungan])
                ->result_array();
            $existing = array_column($existing, 'id_riwayat_kehamilan', 'kehamilan_ke');

            foreach ($rows as $ke => $row) {
                $kondisi = $row['kondisi'];
                unset($row['kondisi']);

                if (isset($existing[$ke])) {
                    $id_riwayat = (int) $existing[$ke];
                    $this->db
                        ->where('id_riwayat_kehamilan', $id_riwayat)
                        ->update('t_riwayat_kehamilan', $row);
                } else {
                    $this->db->insert('t_riwayat_kehamilan', $row + [
                        'id_kunjungan' => $id_kunjungan,
                        'kehamilan_ke' => $ke
                    ]);
                    $id_riwayat = (int) $this->db->insert_id();
                }

                $this->db->delete('t_riwayat_kehamilan_kondisi', ['id_riwayat_kehamilan' => $id_riwayat]);

                foreach ($kondisi as $kode) {
                    $this->db->insert('t_riwayat_kehamilan_kondisi', [
                        'id_riwayat_kehamilan' => $id_riwayat,
                        'kode_pilihan' => $kode
                    ]);
                }
            }
        });
    }

    public function save_kondisi_ibu($id_kunjungan, array $items, array $status)
    {
        return $this->transaction(function () use ($id_kunjungan, $items, $status) {
            $pernyataan = [];
            foreach ($this->kolom_tanpa_kondisi as $bagian => $kolom) {
                $pernyataan[$kolom] = $status[$bagian] === 'tidak_ada' ? 1 : 0;
            }

            $this->db
                ->where('id_kunjungan', $id_kunjungan)
                ->update('t_kunjungan', $pernyataan);

            $this->db->delete('t_kunjungan_kondisi_ibu', ['id_kunjungan' => $id_kunjungan]);

            foreach ($items as $kode => $catatan) {
                $this->db->insert('t_kunjungan_kondisi_ibu', [
                    'id_kunjungan' => $id_kunjungan,
                    'kode_pilihan' => $kode,
                    'catatan' => $catatan
                ]);
            }
        });
    }

    /**
     * Menyusun penanda kewaspadaan dari kondisi ibu, GPA, dan riwayat kehamilan.
     * Hasil hanya informasi untuk tenaga kesehatan, bukan keputusan klinis.
     */
    public function analisis($gpa, array $riwayat, array $kondisi_ibu, array $pilihan_map, $tgl_reg)
    {
        $flags = [];

        // Komorbid ibu tetap ditampilkan walaupun GPA belum diisi.
        foreach ($kondisi_ibu as $kode => $catatan) {
            if (!isset($pilihan_map[$kode]) || $pilihan_map[$kode]['tingkat_risiko'] === 'normal') {
                continue;
            }

            $pilihan = $pilihan_map[$kode];
            $flags[] = [
                'level' => $pilihan['tingkat_risiko'],
                'text' => 'Komorbid: ' . $pilihan['label']
                    . ($pilihan['kode_icd10'] ? ' [' . $pilihan['kode_icd10'] . ']' : '')
                    . ($catatan ? ' — ' . $catatan : '')
            ];
        }

        if (!$gpa) {
            return $flags;
        }

        if ((int) $gpa['anak_hidup'] > (int) $gpa['partus']) {
            $flags[] = [
                'level' => 'risiko',
                'text' => 'Anak hidup melebihi partus. Pastikan ada riwayat kehamilan kembar.'
            ];
        }

        if ((int) $gpa['anak_meninggal'] > 0) {
            $flags[] = [
                'level' => 'risiko',
                'text' => 'Riwayat obstetri buruk: ' . (int) $gpa['anak_meninggal'] . ' anak meninggal.'
            ];
        }

        // Abortus berulang dihitung dari A, bukan dipilih per kehamilan.
        if ((int) $gpa['abortus'] >= 2) {
            $flags[] = [
                'level' => 'risiko',
                'text' => 'Abortus berulang (' . (int) $gpa['abortus'] . '×): evaluasi penyebab (APS, inkompetensi serviks).'
            ];
        } elseif ((int) $gpa['abortus'] > 0) {
            $flags[] = [
                'level' => 'risiko',
                'text' => 'Riwayat abortus ' . (int) $gpa['abortus'] . '×.'
            ];
        }

        $sedang_hamil = $gpa['status_ibu'] === 'hamil';
        $jumlah_sc = 0;
        $jumlah_abortus = 0;
        $jumlah_partus = 0;
        $luaran_lengkap = true;
        $tahun_terakhir = null;

        foreach ($riwayat as $row) {
            if ($row['metode_persalinan'] === 'sectio_caesarea') {
                $jumlah_sc++;
            }

            if ($row['luaran'] === null) {
                $luaran_lengkap = false;
            } elseif ($row['luaran'] === 'abortus') {
                $jumlah_abortus++;
            } elseif (!$sedang_hamil && in_array($row['luaran'], ['kehamilan_ektopik', 'mola_hidatidosa'], true)) {
                // Tanpa G, ektopik dan mola hanya dapat dihitung lewat A.
                $jumlah_abortus++;
            } elseif (in_array($row['luaran'], ['lahir_hidup', 'lahir_mati'], true)) {
                $jumlah_partus++;
            }

            if ($row['tahun_persalinan'] !== null) {
                $tahun_terakhir = max((int) $tahun_terakhir, (int) $row['tahun_persalinan']);
            }

            foreach ($this->flag_riwayat_terstruktur($row) as $flag) {
                $flags[] = $flag;
            }

            foreach ($row['kondisi'] as $kode) {
                $pilihan = isset($pilihan_map[$kode]) ? $pilihan_map[$kode] : null;
                if (!$pilihan || $pilihan['tingkat_risiko'] === 'normal') {
                    continue;
                }

                $flags[] = [
                    'level' => $pilihan['tingkat_risiko'],
                    'text' => 'Kehamilan ke-' . $row['kehamilan_ke'] . ': ' . $pilihan['label']
                        . ($pilihan['rekomendasi'] ? ' — ' . $pilihan['rekomendasi'] : '')
                ];
            }
        }

        // SC berulang meningkatkan risiko plasenta akreta, sehingga dinaikkan ke level bahaya.
        if ($jumlah_sc >= 2) {
            $flags[] = [
                'level' => 'bahaya',
                'text' => 'Bekas SC ' . $jumlah_sc . '× (risiko ruptur uteri & plasenta akreta).'
            ];
        } elseif ($jumlah_sc > 0) {
            $flags[] = [
                'level' => 'risiko',
                'text' => 'Bekas SC ' . $jumlah_sc . '× (uterus berparut, pantau ruptur).'
            ];
        }

        // Setelah melahirkan, tahun terakhir adalah kehamilan ini sendiri, bukan jarak antarkehamilan.
        if ($sedang_hamil && $tahun_terakhir && $tgl_reg) {
            $jarak = (int) substr($tgl_reg, 0, 4) - $tahun_terakhir;
            $ideal = $this->config->item('jarak_kehamilan_ideal');

            if ($jarak < $ideal['min'] || $jarak > $ideal['max']) {
                $flags[] = [
                    'level' => 'risiko',
                    'text' => 'Jarak kehamilan terakhir ' . $jarak . ' tahun (ideal '
                        . $ideal['min'] . '–' . $ideal['max'] . ' tahun).'
                ];
            }
        }

        // Konsistensi hanya dicek bila semua luaran sudah diisi agar tidak muncul saat entri bertahap.
        if ($riwayat && $luaran_lengkap && count($riwayat) === $this->jumlah_riwayat($gpa)) {
            if ($jumlah_abortus !== (int) $gpa['abortus']) {
                $flags[] = [
                    'level' => 'data',
                    'text' => 'Jumlah riwayat abortus (' . $jumlah_abortus . ') tidak sama dengan A ('
                        . (int) $gpa['abortus'] . ').'
                ];
            }

            if ($jumlah_partus !== (int) $gpa['partus']) {
                $flags[] = [
                    'level' => 'data',
                    'text' => 'Jumlah riwayat persalinan (' . $jumlah_partus . ') tidak sama dengan P ('
                        . (int) $gpa['partus'] . ').'
                ];
            }
        }

        return $flags;
    }

    /**
     * Penanda dari isian dropdown riwayat satu kehamilan.
     * Dipakai sebagai pengganti pilihan checklist agar data tidak dicatat dua kali.
     */
    private function flag_riwayat_terstruktur(array $row)
    {
        $awalan = 'Kehamilan ke-' . $row['kehamilan_ke'] . ': ';
        $persalinan = in_array($row['luaran'], ['lahir_hidup', 'lahir_mati'], true);
        $temuan = [];

        if ($row['luaran'] === 'kehamilan_ektopik') {
            $temuan[] = 'kehamilan ektopik (KET), pastikan lokasi kehamilan dengan USG dini.';
        } elseif ($row['luaran'] === 'mola_hidatidosa') {
            $temuan[] = 'mola hidatidosa, pastikan kehamilan intrauterin normal dengan USG dini.';
        } elseif ($row['luaran'] === 'lahir_mati') {
            $temuan[] = 'lahir mati (IUFD / stillbirth).';
        }

        if ($persalinan && in_array($row['usia_kehamilan_lahir'], ['22_27', '28_36'], true)) {
            $temuan[] = 'persalinan prematur (< 37 minggu).';
        }

        if (in_array($row['metode_persalinan'], ['vakum', 'forsep'], true)) {
            $temuan[] = 'persalinan dengan tindakan (' . $row['metode_persalinan'] . ').';
        }

        if ($row['berat_lahir_kategori'] === 'gt_4000') {
            $temuan[] = 'makrosomia (> 4000 gr).';
        }

        // Lahir mati sudah ditandai di atas; meninggal perinatal pada bayi lahir hidup = kematian neonatal dini.
        if ($row['luaran'] === 'lahir_hidup' && $row['kondisi_bayi'] === 'meninggal_perinatal') {
            $temuan[] = 'kematian neonatal dini (0–7 hari).';
        }

        $flags = [];

        foreach ($temuan as $teks) {
            $flags[] = [
                'level' => 'risiko',
                'text' => $awalan . $teks
            ];
        }

        return $flags;
    }

    private function transaction($operation)
    {
        // Kesalahan database ditampilkan sebagai pesan form, bukan detail SQL.
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        $this->db->trans_begin();

        try {
            $operation();

            if ($this->db->trans_status() === false) {
                $this->db->trans_rollback();

                return false;
            }

            $this->db->trans_commit();

            return true;
        } catch (Throwable $exception) {
            $this->db->trans_rollback();
            log_message('error', 'Operasi data obstetri gagal: ' . $exception->getMessage());

            return false;
        } finally {
            $this->db->db_debug = $debug;
        }
    }
}
