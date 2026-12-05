<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Stabilisasi_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();

        $this->config->load('stabilisasi');
    }

    /**
     * Pilihan diagnosa kerja; protokol ibu dan bayi dipisah agar checklist tidak tertukar.
     *
     * @param string $jenis maternal | neonatal
     */
    public function diagnosis_options($jenis = 'maternal')
    {
        return $this->db
            ->select('d.id_diagnosis, d.kode, d.nama')
            ->select('(SELECT COUNT(*) FROM m_stabilisasi_item i WHERE i.id_diagnosis = d.id_diagnosis AND i.id_active = 1) AS jumlah_item', false)
            ->from('m_diagnosis_ponek d')
            ->where('d.id_active', 1)
            ->where('d.jenis', $jenis)
            ->order_by('d.nama', 'ASC')
            ->get()
            ->result_array();
    }

    public function diagnosis_kunjungan($id_kunjungan)
    {
        $rows = $this->db
            ->select('kd.id_diagnosis, kd.waktu_ditetapkan, d.kode, d.nama')
            ->from('t_kunjungan_diagnosis kd')
            ->join('m_diagnosis_ponek d', 'd.id_diagnosis = kd.id_diagnosis')
            ->where('kd.id_kunjungan', $id_kunjungan)
            ->order_by('d.nama', 'ASC')
            ->get()
            ->result_array();

        return array_column($rows, null, 'id_diagnosis');
    }

    public function items(array $diagnosis_ids)
    {
        if (!$diagnosis_ids) {
            return [];
        }

        // Komponen diurutkan dari config, bukan urutan enum, karena komponen neonatal
        // ditambahkan di akhir enum.
        $urutan_komponen = implode(', ', array_map(
            [$this->db, 'escape'],
            $this->config->item('stabilisasi_urutan_komponen')
        ));

        $rows = $this->db
            ->where_in('id_diagnosis', $diagnosis_ids)
            ->where('id_active', 1)
            ->order_by('id_diagnosis', 'ASC')
            ->order_by('FIELD(komponen, ' . $urutan_komponen . ')', '', false)
            ->order_by('urutan', 'ASC')
            ->get('m_stabilisasi_item')
            ->result_array();

        return array_column($rows, null, 'id_item');
    }

    public function pelaksanaan($id_kunjungan)
    {
        $rows = $this->db
            ->get_where('t_kunjungan_stabilisasi', ['id_kunjungan' => $id_kunjungan])
            ->result_array();

        return array_column($rows, null, 'id_item');
    }

    /**
     * Titik nol target waktu (contoh: evaluasi < 10 menit).
     * Maternal: trigger merah MEOWS pertama; neonatal: zona merah pemantauan bayi pertama.
     *
     * @param string $jenis maternal | neonatal
     */
    public function trigger_merah($id_kunjungan, $jenis = 'maternal')
    {
        if ($jenis === 'neonatal') {
            $row = $this->db
                ->select_min('waktu_monitoring', 'waktu')
                ->where('id_kunjungan', $id_kunjungan)
                ->where('zona', 'merah')
                ->get('t_neonatus_monitoring')
                ->row_array();

            return $row ? $row['waktu'] : null;
        }

        $row = $this->db
            ->select_min('waktu_observasi', 'waktu')
            ->where('id_kunjungan', $id_kunjungan)
            ->where('meows_zona', 'merah')
            ->get('t_kunjungan_observasi')
            ->row_array();

        return $row ? $row['waktu'] : null;
    }

    public function save_diagnosis($id_kunjungan, array $diagnosis_ids, $id_user)
    {
        return $this->transaction(function () use ($id_kunjungan, $diagnosis_ids, $id_user) {
            $existing = array_keys($this->diagnosis_kunjungan($id_kunjungan));

            // Data pelaksanaan diagnosa yang dilepas tetap disimpan agar kembali bila dipilih ulang.
            $removed = array_diff($existing, $diagnosis_ids);
            if ($removed) {
                $this->db
                    ->where('id_kunjungan', $id_kunjungan)
                    ->where_in('id_diagnosis', $removed)
                    ->delete('t_kunjungan_diagnosis');
            }

            foreach (array_diff($diagnosis_ids, $existing) as $id_diagnosis) {
                $this->db->insert('t_kunjungan_diagnosis', [
                    'id_kunjungan' => $id_kunjungan,
                    'id_diagnosis' => $id_diagnosis,
                    'id_user' => $id_user
                ]);
            }
        });
    }

    /**
     * @param array $rows [id_item => data atau null untuk menghapus catatan]
     */
    public function save_pelaksanaan($id_kunjungan, array $rows)
    {
        return $this->transaction(function () use ($id_kunjungan, $rows) {
            $existing = $this->pelaksanaan($id_kunjungan);

            foreach ($rows as $id_item => $data) {
                $where = [
                    'id_kunjungan' => $id_kunjungan,
                    'id_item' => $id_item
                ];

                if ($data === null) {
                    if (isset($existing[$id_item])) {
                        $this->db->delete('t_kunjungan_stabilisasi', $where);
                    }

                    continue;
                }

                if (isset($existing[$id_item])) {
                    $this->db
                        ->where($where)
                        ->update('t_kunjungan_stabilisasi', $data);
                } else {
                    $this->db->insert('t_kunjungan_stabilisasi', $data + $where);
                }
            }
        });
    }

    /**
     * Menilai kode_aturan dari observasi terakhir.
     * Mengembalikan null bila data observasi belum cukup untuk dinilai.
     */
    public function evaluasi_aturan($kode_aturan, $observasi)
    {
        if (!$kode_aturan || !$observasi) {
            return null;
        }

        if ($kode_aturan === 'td_berat') {
            $sis = $observasi['td_sistolik_mmhg'];
            $dia = $observasi['td_diastolik_mmhg'];

            if ($sis === null && $dia === null) {
                return null;
            }

            return [
                'terpenuhi' => (int) $sis >= 160 || (int) $dia >= 110,
                'teks' => 'TD ' . ($sis ?? '—') . '/' . ($dia ?? '—') . ' mmHg'
            ];
        }

        if ($kode_aturan === 'proteinuria_plus2') {
            if ($observasi['proteinuria'] === null) {
                return null;
            }

            return [
                'terpenuhi' => in_array($observasi['proteinuria'], ['plus_2', 'plus_3', 'plus_4'], true),
                'teks' => 'Proteinuria ' . str_replace('plus_', '+', $observasi['proteinuria'])
            ];
        }

        return null;
    }

    /**
     * Menyusun nilai klinis bayi untuk penilaian otomatis butir neonatal.
     * Nilai pemantauan diambil dari baris terbaru yang mengisi parameter tersebut, karena
     * tidak setiap pemantauan mengukur semua parameter (contoh: GDS).
     *
     * @param array $monitoring baris pemantauan bayi, terbaru lebih dulu
     * @param array|null $persalinan baris t_neonatus_persalinan
     * @param array $apgar [menit => baris t_neonatus_apgar]
     * @param array|null $penyulit baris t_neonatus_penyulit
     * @return array [nama nilai => ['nilai' => ..., 'waktu' => datetime|null]]; nilai null = belum diketahui
     */
    public function konteks_neonatal(array $monitoring, $persalinan, array $apgar, $penyulit)
    {
        $konteks = [];

        foreach (['downes_skor', 'napas_per_menit', 'nadi_per_menit', 'suhu_celsius', 'gds_mgdl', 'crt_detik'] as $field) {
            $konteks[$field] = ['nilai' => null, 'waktu' => null];

            foreach ($monitoring as $row) {
                if (isset($row[$field]) && $row[$field] !== '') {
                    $konteks[$field] = [
                        'nilai' => (float) $row[$field],
                        'waktu' => $row['waktu_monitoring']
                    ];

                    break;
                }
            }
        }

        foreach (['bb_gram', 'usia_gestasi_minggu'] as $field) {
            $konteks[$field] = [
                'nilai' => $persalinan && $persalinan[$field] !== null ? (float) $persalinan[$field] : null,
                'waktu' => null
            ];
        }

        foreach ([1, 5] as $menit) {
            $skor = isset($apgar[$menit]['skor']) ? $apgar[$menit]['skor'] : null;
            $konteks['apgar_' . $menit] = [
                'nilai' => $skor !== null ? (float) $skor : null,
                'waktu' => null
            ];
        }

        // Kolom penyulit bertipe SET; NULL berarti kategori belum diisi, bukan "tidak ada".
        $pilihan = function ($kolom, $nilai) use ($penyulit) {
            if (!$penyulit || $penyulit[$kolom] === null) {
                return null;
            }

            return in_array($nilai, explode(',', $penyulit[$kolom]), true);
        };

        $konteks['ketuban_mekonium'] = ['nilai' => $pilihan('penyulit_ketuban', 'mekonium'), 'waktu' => null];
        $konteks['ibu_demam'] = ['nilai' => $pilihan('penyulit_ketuban', 'ibu_demam'), 'waktu' => null];
        $konteks['ibu_dm'] = ['nilai' => $pilihan('penyulit_ibu', 'dm'), 'waktu' => null];

        return $konteks;
    }

    /**
     * Menilai kode_aturan neonatal dari konteks_neonatal().
     * Syarat dalam satu aturan digabung dengan "atau"; daftar aturan ada di config stabilisasi.
     *
     * @return array|null ['terpenuhi' => bool, 'teks' => string]; null bila belum dapat dinilai
     */
    public function evaluasi_aturan_neonatal($kode_aturan, array $konteks)
    {
        $aturan = $this->config->item('stabilisasi_aturan_neonatal');

        if (!$kode_aturan || !isset($aturan[$kode_aturan])) {
            return null;
        }

        $label = $this->config->item('stabilisasi_nilai_neonatal');
        $terpenuhi = false;
        $semua_terukur = true;
        $teks = [];

        foreach ($aturan[$kode_aturan] as $syarat) {
            list($nama, $operator, $ambang) = $syarat;
            $nilai = isset($konteks[$nama]) ? $konteks[$nama]['nilai'] : null;

            if ($nilai === null) {
                $semua_terukur = false;

                continue;
            }

            if ($this->bandingkan($nilai, $operator, $ambang)) {
                $terpenuhi = true;
            }

            $teks[$nama] = $this->teks_nilai($label[$nama], $nilai, $konteks[$nama]['waktu']);
        }

        // Tanpa syarat yang terpenuhi, hasil "tidak terpenuhi" baru sahih bila semua syarat terukur.
        if (!$terpenuhi && !$semua_terukur) {
            return null;
        }

        return [
            'terpenuhi' => $terpenuhi,
            // Kunci $teks = nama nilai, sehingga nilai yang dipakai dua syarat hanya tampil sekali.
            'teks' => implode('; ', $teks)
        ];
    }

    /**
     * Saran level ESI bayi: level paling gawat dari kriteria disposisi yang terpenuhi.
     * Status tersimpan petugas didahulukan; butir yang belum dinilai memakai saran otomatis.
     *
     * @param array $aturan_otomatis [id_item => hasil evaluasi_aturan_neonatal() atau null]
     * @return array ['level' => int|null, 'dasar' => [id_item, ...]]
     */
    public function saran_esi(array $items, array $pelaksanaan, array $aturan_otomatis)
    {
        $level = null;
        $dasar = [];

        foreach ($items as $id_item => $item) {
            if ($item['komponen'] !== 'disposisi_esi' || $item['esi_level'] === null) {
                continue;
            }

            $status = isset($pelaksanaan[$id_item]) ? $pelaksanaan[$id_item]['status'] : 'belum';

            if ($status === 'belum' && !empty($aturan_otomatis[$id_item])) {
                $status = $aturan_otomatis[$id_item]['terpenuhi'] ? 'terpenuhi' : 'tidak_terpenuhi';
            }

            if ($status !== 'terpenuhi') {
                continue;
            }

            $dasar[] = $id_item;
            $level = $level === null ? (int) $item['esi_level'] : min($level, (int) $item['esi_level']);
        }

        return [
            'level' => $level,
            'dasar' => $dasar
        ];
    }

    /**
     * Saran protokol stabilisasi bayi dari diagnosis ICD-10 (utama dan penyerta).
     *
     * @param array $kode_icd10 [urutan => kode ICD-10]
     * @return array [id_diagnosis => [kode ICD-10 pemicu, ...]]
     */
    public function saran_diagnosis_neonatal(array $kode_icd10)
    {
        $peta = $this->config->item('stabilisasi_protokol_icd10');
        $pemicu = [];

        foreach ($kode_icd10 as $kode) {
            if (isset($peta[$kode])) {
                $pemicu[$peta[$kode]][] = $kode;
            }
        }

        if (!$pemicu) {
            return [];
        }

        $rows = $this->db
            ->select('id_diagnosis, kode')
            ->where_in('kode', array_keys($pemicu))
            ->where('jenis', 'neonatal')
            ->where('id_active', 1)
            ->get('m_diagnosis_ponek')
            ->result_array();

        $saran = [];
        foreach ($rows as $row) {
            $saran[(int) $row['id_diagnosis']] = $pemicu[$row['kode']];
        }

        return $saran;
    }

    /**
     * Memisahkan butir stabilisasi menjadi kriteria terpenuhi, tindakan terlaksana (kronologis),
     * dan tindakan wajib/alternatif yang belum terlaksana. Dipakai ringkasan rujukan ibu dan bayi.
     * Kriteria disposisi ESI tidak masuk daftar kriteria karena dilaporkan sebagai disposisi.
     *
     * @param array $komponen label komponen (config stabilisasi_komponen atau _neonatal)
     */
    public function pisah_sbar(array $items, array $pelaksanaan, array $komponen)
    {
        $dilakukan = [];
        $belum = [];
        $kriteria = [];
        $alternatif_tertangani = [];

        // Kelompok alternatif dianggap tertangani bila salah satu anggotanya dilakukan atau sedang berjalan.
        foreach ($items as $id_item => $item) {
            $row = isset($pelaksanaan[$id_item]) ? $pelaksanaan[$id_item] : null;
            if ($item['sifat'] === 'alternatif' && $row && in_array($row['status'], ['dilakukan', 'dalam_proses'], true)) {
                $alternatif_tertangani[$item['kelompok_alternatif']] = true;
            }
        }

        foreach ($items as $id_item => $item) {
            $row = isset($pelaksanaan[$id_item]) ? $pelaksanaan[$id_item] : null;
            $status = $row ? $row['status'] : 'belum';

            if ($item['jenis'] === 'kriteria') {
                if ($status === 'terpenuhi' && $item['komponen'] !== 'disposisi_esi') {
                    $kriteria[] = $item['teks_standar'] . ($row['detail_tindakan'] ? ' (' . $row['detail_tindakan'] . ')' : '');
                }

                continue;
            }

            if (in_array($status, ['dilakukan', 'dalam_proses'], true)) {
                // Detail isian petugas (contoh "3 lpm") baru bermakna bila disertai komponennya;
                // teks protokol hanya dipakai bila petugas tidak menulis detail.
                $dilakukan[] = [
                    'waktu' => $row['waktu_pelaksanaan'],
                    'komponen' => isset($komponen[$item['komponen']]) ? $komponen[$item['komponen']] : $item['komponen'],
                    'teks' => $row['detail_tindakan'] ?: $item['teks_standar'],
                    'proses' => $status === 'dalam_proses'
                ];

                continue;
            }

            $perlu = $item['sifat'] === 'wajib'
                || ($item['sifat'] === 'alternatif' && empty($alternatif_tertangani[$item['kelompok_alternatif']]));

            if ($perlu && $status !== 'tidak_diperlukan') {
                $belum[] = [
                    'teks' => $item['teks_standar'],
                    'alasan' => $row ? $row['alasan'] : null,
                    'status' => $status
                ];
            }
        }

        usort($dilakukan, function ($a, $b) {
            return strcmp($a['waktu'] ?: '9999', $b['waktu'] ?: '9999');
        });

        return [
            'dilakukan' => $dilakukan,
            'belum' => $belum,
            'kriteria' => $kriteria
        ];
    }

    /**
     * Penanda disposisi ESI bayi untuk header rekam medis dan lembar rujukan.
     *
     * @param bool $ada_protokol sudah ada protokol stabilisasi terpilih
     * @param array|null $disposisi baris t_neonatus_disposisi_esi
     * @param array $saran hasil saran_esi()
     */
    public function flags_disposisi($ada_protokol, $disposisi, array $saran)
    {
        $flags = [];

        if ($ada_protokol && !$disposisi) {
            $flags[] = [
                'level' => 'data',
                'text' => 'Disposisi triase ESI bayi belum ditetapkan di tab Stabilisasi & disposisi ESI.'
            ];
        }

        // Kondisi bayi dapat memburuk setelah disposisi disimpan; saran yang lebih gawat harus terlihat.
        if (
            $disposisi
            && $saran['level'] !== null
            && $saran['level'] < (int) $disposisi['esi_level']
        ) {
            $flags[] = [
                'level' => 'bahaya',
                'text' => 'Saran disposisi kini ESI ' . $saran['level']
                    . ', lebih gawat dari ESI ' . (int) $disposisi['esi_level'] . ' yang tersimpan.'
            ];
        }

        return $flags;
    }

    public function disposisi_esi($id_kunjungan)
    {
        return $this->db
            ->get_where('t_neonatus_disposisi_esi', ['id_kunjungan' => $id_kunjungan])
            ->row_array();
    }

    /**
     * @param array $data esi_level_saran, esi_level, alasan_beda, id_user
     */
    public function save_disposisi_esi($id_kunjungan, array $data)
    {
        return $this->transaction(function () use ($id_kunjungan, $data) {
            if ($this->disposisi_esi($id_kunjungan)) {
                $this->db
                    ->where('id_kunjungan', $id_kunjungan)
                    ->update('t_neonatus_disposisi_esi', $data);
            } else {
                $this->db->insert('t_neonatus_disposisi_esi', $data + ['id_kunjungan' => $id_kunjungan]);
            }
        });
    }

    private function bandingkan($nilai, $operator, $ambang)
    {
        switch ($operator) {
            case '<':
                return $nilai < $ambang;
            case '<=':
                return $nilai <= $ambang;
            case '>':
                return $nilai > $ambang;
            case '>=':
                return $nilai >= $ambang;
            case '=':
                return $nilai === $ambang;
        }

        return false;
    }

    private function teks_nilai(array $label, $nilai, $waktu)
    {
        list($nama, $satuan) = $label;

        if ($satuan === null) {
            return $nama . ': ' . ($nilai ? 'ya' : 'tidak');
        }

        // Angka bulat ditampilkan tanpa desimal; desimal memakai koma sesuai penulisan Indonesia.
        $angka = floor($nilai) == $nilai
            ? (string) (int) $nilai
            : str_replace('.', ',', rtrim(rtrim(number_format($nilai, 2, '.', ''), '0'), '.'));
        $teks = trim($nama . ' ' . $angka . ' ' . $satuan);

        // Nilai pemantauan bisa berasal dari jam sebelumnya, jadi waktunya ikut ditampilkan.
        if ($waktu) {
            $teks .= ' (' . date('d/m H:i', strtotime($waktu)) . ')';
        }

        return $teks;
    }

    /**
     * Menghitung kepatuhan, status target waktu, dan peringatan jeda dosis.
     *
     * Aturan kepatuhan:
     * - kriteria tidak dihitung;
     * - wajib dihitung, selesai bila dilakukan;
     * - alternatif dihitung satu per kelompok, selesai bila salah satu dilakukan,
     *   dan dikecualikan bila seluruh anggotanya tidak diperlukan;
     * - kondisional hanya dihitung bila petugas menyatakan perlu (status selain belum/tidak diperlukan).
     */
    public function ringkasan(array $items, array $pelaksanaan, $trigger_merah, $now)
    {
        $status = function ($id_item) use ($pelaksanaan) {
            return isset($pelaksanaan[$id_item]) ? $pelaksanaan[$id_item]['status'] : 'belum';
        };

        $unit = [];
        $alternatif = [];

        foreach ($items as $id_item => $item) {
            if ($item['jenis'] === 'kriteria') {
                continue;
            }

            $current = $status($id_item);

            if ($item['sifat'] === 'alternatif') {
                $alternatif[$item['kelompok_alternatif']][] = $current;

                continue;
            }

            if ($item['sifat'] === 'kondisional' && in_array($current, ['belum', 'tidak_diperlukan'], true)) {
                continue;
            }

            $unit[] = $current === 'dilakukan';
        }

        foreach ($alternatif as $statuses) {
            if (count(array_diff($statuses, ['tidak_diperlukan'])) === 0) {
                continue;
            }

            $unit[] = in_array('dilakukan', $statuses, true);
        }

        $trigger_ts = $trigger_merah ? strtotime($trigger_merah) : null;
        $target = [];
        $peringatan = [];

        foreach ($items as $id_item => $item) {
            if ($item['target_menit'] === null || !$trigger_ts) {
                continue;
            }

            $deadline = $trigger_ts + (int) $item['target_menit'] * 60;
            $row = isset($pelaksanaan[$id_item]) ? $pelaksanaan[$id_item] : null;

            if ($row && $row['status'] === 'dilakukan' && $row['waktu_pelaksanaan']) {
                $hasil = strtotime($row['waktu_pelaksanaan']) <= $deadline ? 'tercapai' : 'terlambat';
            } else {
                $hasil = $now > $deadline ? 'terlewat' : 'berjalan';
            }

            $target[$id_item] = [
                'deadline' => $deadline,
                'status' => $hasil
            ];

            if ($hasil === 'terlewat' || $hasil === 'terlambat') {
                $peringatan[] = [
                    'level' => 'bahaya',
                    'text' => 'Target ' . (int) $item['target_menit'] . ' menit sejak trigger merah '
                        . ($hasil === 'terlewat' ? 'terlewat' : 'tidak tercapai')
                        . ': ' . mb_strimwidth($item['teks_standar'], 0, 70, '…')
                ];
            }
        }

        // Jeda antar dosis berurutan (contoh Nifedipin ke-2 minimal 30 menit setelah ke-1).
        $dosis = [];
        foreach ($items as $id_item => $item) {
            if ($item['kelompok_dosis'] !== null && $status($id_item) === 'dilakukan') {
                $dosis[$item['kelompok_dosis']][(int) $item['dosis_ke']] = $id_item;
            }
        }

        foreach ($dosis as $urutan) {
            foreach ($urutan as $ke => $id_item) {
                $item = $items[$id_item];
                $sebelumnya = isset($urutan[$ke - 1]) ? $pelaksanaan[$urutan[$ke - 1]] : null;
                $sekarang = $pelaksanaan[$id_item];

                if (
                    !$sebelumnya
                    || !$item['jeda_menit']
                    || !$sebelumnya['waktu_pelaksanaan']
                    || !$sekarang['waktu_pelaksanaan']
                ) {
                    continue;
                }

                $jeda = (strtotime($sekarang['waktu_pelaksanaan']) - strtotime($sebelumnya['waktu_pelaksanaan'])) / 60;
                if ($jeda < (int) $item['jeda_menit']) {
                    $peringatan[] = [
                        'level' => 'risiko',
                        'text' => 'Dosis ke-' . $ke . ' diberikan ' . (int) $jeda . ' menit setelah dosis sebelumnya (minimal '
                            . (int) $item['jeda_menit'] . ' menit): ' . mb_strimwidth($item['teks_standar'], 0, 50, '…')
                    ];
                }
            }
        }

        $selesai = count(array_filter($unit));

        return [
            'total' => count($unit),
            'selesai' => $selesai,
            'persen' => $unit ? (int) floor($selesai * 100 / count($unit)) : null,
            'target' => $target,
            'peringatan' => $peringatan
        ];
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
            log_message('error', 'Operasi stabilisasi gagal: ' . $exception->getMessage());

            return false;
        } finally {
            $this->db->db_debug = $debug;
        }
    }
}
