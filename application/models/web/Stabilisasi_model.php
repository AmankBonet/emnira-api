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

    /**
     * Butir checklist diagnosa terpilih.
     * Butir nonaktif (contoh: PEB versi dokumen lama) tetap dimuat bila sudah tercatat di
     * kunjungan ini, agar riwayat tindakan tidak hilang dari checklist, SBAR, dan PDF.
     *
     * @param int|null $id_kunjungan null = hanya butir aktif
     */
    public function items(array $diagnosis_ids, $id_kunjungan = null)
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

        $this->db
            ->where_in('id_diagnosis', $diagnosis_ids)
            ->group_start()
                ->where('id_active', 1);

        if ($id_kunjungan !== null) {
            $this->db->or_where(
                'id_item IN (SELECT id_item FROM t_kunjungan_stabilisasi WHERE id_kunjungan = '
                    . (int) $id_kunjungan . ')',
                null,
                false
            );
        }

        $rows = $this->db
            ->group_end()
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
     * Menyusun nilai klinis ibu untuk penilaian otomatis butir maternal.
     * Setiap nilai diambil dari observasi terbaru yang mengisinya, karena tidak setiap observasi
     * mengukur semua parameter (contoh: DJJ, urin). Nilai turunan (Shock Index, rentang TD)
     * dihitung dari satu baris yang sama agar tidak mencampur pengukuran dari jam berbeda.
     *
     * @param array $observasi baris t_kunjungan_observasi, terbaru lebih dulu
     * @return array [nama nilai => ['nilai' => ..., 'waktu' => datetime|null]]; nilai null = belum diketahui
     */
    public function konteks_maternal(array $observasi)
    {
        $kosong = ['nilai' => null, 'waktu' => null];
        $konteks = [];

        // Mengambil baris terbaru yang lolos $cek, lalu mengubahnya menjadi nilai dengan $nilai.
        $terbaru = function (callable $cek, callable $nilai) use ($observasi, $kosong) {
            foreach ($observasi as $row) {
                if ($cek($row)) {
                    return [
                        'nilai' => $nilai($row),
                        'waktu' => $row['waktu_observasi']
                    ];
                }
            }

            return $kosong;
        };

        $angka = [
            'td_sistolik_mmhg',
            'td_diastolik_mmhg',
            'nadi_per_menit',
            'rr_per_menit',
            'suhu_celsius',
            'spo2_persen',
            'nyeri_nrs',
            'djj_per_menit',
            'urin_ml_jam',
            'meows_skor'
        ];

        foreach ($angka as $field) {
            $konteks[$field] = $terbaru(
                function ($row) use ($field) {
                    return isset($row[$field]) && $row[$field] !== '';
                },
                function ($row) use ($field) {
                    return (float) $row[$field];
                }
            );
        }

        // Shock Index = nadi ÷ TDS dari observasi yang mengukur keduanya.
        $konteks['shock_index'] = $terbaru(
            function ($row) {
                return isset($row['nadi_per_menit'], $row['td_sistolik_mmhg'])
                    && (float) $row['td_sistolik_mmhg'] > 0;
            },
            function ($row) {
                return round((float) $row['nadi_per_menit'] / (float) $row['td_sistolik_mmhg'], 2);
            }
        );

        // Hipertensi ringan-sedang tanpa TD berat (Metildopa / ESI 3 pada HDK non-preeklampsia).
        $konteks['td_140_159'] = $terbaru(
            function ($row) {
                return isset($row['td_sistolik_mmhg']) || isset($row['td_diastolik_mmhg']);
            },
            function ($row) {
                $sis = isset($row['td_sistolik_mmhg']) ? (float) $row['td_sistolik_mmhg'] : 0;
                $dia = isset($row['td_diastolik_mmhg']) ? (float) $row['td_diastolik_mmhg'] : 0;

                return ($sis >= 140 || $dia >= 90) && !($sis >= 160 || $dia >= 110);
            }
        );

        $konteks['proteinuria_plus'] = $terbaru(
            function ($row) {
                return isset($row['proteinuria']);
            },
            function ($row) {
                // negatif dan trace dianggap 0; plus_n menjadi n.
                return strpos($row['proteinuria'], 'plus_') === 0
                    ? (float) substr($row['proteinuria'], 5)
                    : 0.0;
            }
        );

        // Kolom pilihan: ya bila nilai terbaru yang terisi termasuk salah satu $cocok.
        $pilihan = function ($kolom, array $cocok) use ($terbaru) {
            return $terbaru(
                function ($row) use ($kolom) {
                    return isset($row[$kolom]) && $row[$kolom] !== '';
                },
                function ($row) use ($kolom, $cocok) {
                    return in_array($row[$kolom], $cocok, true);
                }
            );
        };

        $konteks['meows_merah'] = $pilihan('meows_zona', ['merah']);
        $konteks['avpu_pu'] = $pilihan('avpu', ['P', 'U']);
        $konteks['perdarahan_sedang'] = $pilihan('perdarahan', ['sedang', 'banyak', 'masif']);
        $konteks['perdarahan_banyak'] = $pilihan('perdarahan', ['banyak', 'masif']);
        $konteks['perdarahan_masif'] = $pilihan('perdarahan', ['masif']);
        $konteks['ketuban_berbau'] = $pilihan('ketuban', ['pecah_berbau']);
        $konteks['ketuban_mekonium'] = $pilihan('ketuban', ['pecah_keruh_meconium']);

        // Formulir observasi menyimpan NULL bila tidak ada tanda bahaya yang dicentang,
        // sehingga observasi terbaru mana pun sudah menjawab "ada/tidak ada".
        $tanda = [
            'tb_kejang' => 'kejang_kesadaran',
            'tb_sesak' => 'sesak_berat',
            'tb_syok' => 'syok',
            'tb_impending' => 'impending_eklampsia'
        ];

        foreach ($tanda as $nama => $kode) {
            $konteks[$nama] = $terbaru(
                function () {
                    return true;
                },
                function ($row) use ($kode) {
                    return in_array($kode, explode(',', (string) $row['tanda_bahaya']), true);
                }
            );
        }

        return $konteks;
    }

    /**
     * Menilai kode_aturan dari konteks_maternal() atau konteks_neonatal().
     * Syarat dalam satu aturan digabung dengan "atau"; daftar aturan ada di config stabilisasi.
     *
     * @param string $jenis maternal | neonatal
     * @return array|null ['terpenuhi' => bool, 'teks' => string]; null bila belum dapat dinilai
     */
    public function evaluasi_aturan($kode_aturan, array $konteks, $jenis = 'maternal')
    {
        $aturan = $this->config->item('stabilisasi_aturan_' . $jenis);

        if (!$kode_aturan || !isset($aturan[$kode_aturan])) {
            return null;
        }

        $label = $this->config->item('stabilisasi_nilai_' . $jenis);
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
     * Saran level ESI ibu/bayi: level paling gawat dari kriteria disposisi yang terpenuhi.
     * Status tersimpan petugas didahulukan; butir yang belum dinilai memakai saran otomatis.
     * Butir nonaktif tidak dipakai karena hanya disimpan sebagai riwayat.
     *
     * @param array $aturan_otomatis [id_item => hasil evaluasi_aturan() atau null]
     * @return array ['level' => int|null, 'dasar' => [id_item, ...]]
     */
    public function saran_esi(array $items, array $pelaksanaan, array $aturan_otomatis)
    {
        $level = null;
        $dasar = [];

        foreach ($items as $id_item => $item) {
            if (
                $item['komponen'] !== 'disposisi_esi'
                || $item['esi_level'] === null
                || !$item['id_active']
            ) {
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
     * Menyeragamkan satuan aliran oksigen isian bebas petugas ("4 lpm", "4 Ipm") menjadi "4 L/menit".
     * Pada font cetak, huruf l kecil sulit dibedakan dari I besar sehingga "lpm" terbaca salah ketik.
     */
    public function satuan_oksigen($teks)
    {
        return preg_replace('/(\d)\s*[lI]pm\b/i', '$1 L/menit', (string) $teks);
    }

    /**
     * Red flag protokol sebagai peringatan. Aktif bila terdeteksi dari data klinis atau dicentang
     * "Ditemukan" oleh petugas untuk temuan yang tidak terbaca dari data. Data klinis tetap diperiksa
     * walau dulu dicatat "tidak terpenuhi" karena kondisi pasien dapat memburuk.
     *
     * @param array $aturan_otomatis [id_item => hasil evaluasi_aturan() atau null]
     * @return array [id_item => ['aktif' => bool, 'terdeteksi' => bool, 'keterangan' => string]]
     */
    public function red_flag(array $items, array $pelaksanaan, array $aturan_otomatis)
    {
        $hasil = [];

        foreach ($items as $id_item => $item) {
            if ($item['komponen'] !== 'red_flag') {
                continue;
            }

            $auto = isset($aturan_otomatis[$id_item]) ? $aturan_otomatis[$id_item] : null;
            $row = isset($pelaksanaan[$id_item]) ? $pelaksanaan[$id_item] : null;

            // Butir nonaktif hanya riwayat, jadi tidak dinilai ulang dari data terbaru.
            $terdeteksi = $item['id_active'] && $auto && $auto['terpenuhi'];
            $dicatat = $row && $row['status'] === 'terpenuhi';
            $keterangan = [];

            if ($terdeteksi) {
                $keterangan[] = 'terdeteksi dari data: ' . $auto['teks'];
            }

            if ($dicatat) {
                $keterangan[] = 'dicatat petugas'
                    . ($row['detail_tindakan'] ? ': ' . $this->satuan_oksigen($row['detail_tindakan']) : '');
            }

            $hasil[$id_item] = [
                'aktif' => $terdeteksi || $dicatat,
                'terdeteksi' => (bool) $terdeteksi,
                'keterangan' => implode('; ', $keterangan)
            ];
        }

        return $hasil;
    }

    /**
     * Perubahan catatan red flag dari centang "Ditemukan". Butir yang tidak dikirim (sudah terdeteksi
     * otomatis) dan yang tidak berubah dilewati agar catatan lama beserta petugasnya tidak tertimpa.
     *
     * @param array $dikirim [id_item => bool dicentang]
     * @return array baris untuk save_pelaksanaan()
     */
    public function perubahan_red_flag(array $items, array $pelaksanaan, array $dikirim, $id_user)
    {
        $rows = [];

        foreach ($dikirim as $id_item => $dicentang) {
            if (
                !isset($items[$id_item])
                || $items[$id_item]['komponen'] !== 'red_flag'
                || !$items[$id_item]['id_active']
            ) {
                continue;
            }

            $tercatat = isset($pelaksanaan[$id_item]) && $pelaksanaan[$id_item]['status'] === 'terpenuhi';

            if ($dicentang === $tercatat) {
                continue;
            }

            $rows[$id_item] = !$dicentang ? null : [
                'status' => 'terpenuhi',
                'detail_tindakan' => null,
                'alasan' => null,
                'waktu_pelaksanaan' => null,
                'id_user' => $id_user
            ];
        }

        return $rows;
    }

    /**
     * Memisahkan butir stabilisasi menjadi kriteria terpenuhi, tindakan terlaksana (kronologis),
     * dan tindakan wajib/alternatif yang belum terlaksana. Dipakai ringkasan rujukan ibu dan bayi.
     * Kriteria disposisi ESI tidak masuk daftar kriteria karena dilaporkan sebagai disposisi.
     *
     * @param array $komponen label komponen (config stabilisasi_komponen atau _neonatal)
     * @param array $red_flag hasil red_flag()
     */
    public function pisah_sbar(array $items, array $pelaksanaan, array $komponen, array $red_flag)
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

            if (isset($red_flag[$id_item])) {
                // Kriteria umum "skor MEOWS >= 5 / trigger merah" sudah dilaporkan di bagian Assessment,
                // jadi tidak diulang; kriteria spesifik (contoh TD >= 160) tetap dicantumkan.
                if ($red_flag[$id_item]['aktif'] && $item['kode_aturan'] !== 'meows_5_merah') {
                    $kriteria[] = $item['teks_standar'] . ' (' . $red_flag[$id_item]['keterangan'] . ')';
                }

                continue;
            }

            if ($item['jenis'] === 'kriteria') {
                if ($status === 'terpenuhi' && $item['komponen'] !== 'disposisi_esi') {
                    $kriteria[] = $item['teks_standar']
                        . ($row['detail_tindakan'] ? ' (' . $this->satuan_oksigen($row['detail_tindakan']) . ')' : '');
                }

                continue;
            }

            if (in_array($status, ['dilakukan', 'dalam_proses'], true)) {
                // Detail isian petugas (contoh "3 lpm") baru bermakna bila disertai komponennya;
                // teks protokol hanya dipakai bila petugas tidak menulis detail.
                $dilakukan[] = [
                    'waktu' => $row['waktu_pelaksanaan'],
                    'komponen' => isset($komponen[$item['komponen']]) ? $komponen[$item['komponen']] : $item['komponen'],
                    'teks' => $row['detail_tindakan'] ? $this->satuan_oksigen($row['detail_tindakan']) : $item['teks_standar'],
                    'proses' => $status === 'dalam_proses'
                ];

                continue;
            }

            // Butir nonaktif hanya riwayat (penggantinya ada di protokol aktif), jadi tidak diminta dilanjutkan.
            $perlu = $item['id_active']
                && (
                    $item['sifat'] === 'wajib'
                    || ($item['sifat'] === 'alternatif' && empty($alternatif_tertangani[$item['kelompok_alternatif']]))
                );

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
     * Disposisi ESI hanya bermakna bila protokol terpilih memiliki kriteria disposisi aktif
     * (butir PEB versi lama, misalnya, tidak memilikinya).
     */
    public function ada_kriteria_esi(array $items)
    {
        foreach ($items as $item) {
            if ($item['komponen'] === 'disposisi_esi' && $item['id_active']) {
                return true;
            }
        }

        return false;
    }

    /**
     * Penanda disposisi ESI ibu/bayi untuk header rekam medis dan lembar rujukan.
     *
     * @param bool $ada_protokol sudah ada protokol stabilisasi terpilih
     * @param array|null $disposisi baris t_kunjungan_disposisi_esi
     * @param array $saran hasil saran_esi()
     * @param string $jenis maternal | neonatal
     * @param int|null $level_triase level akhir tab Triase ESI terakhir (maternal); null = belum ada
     */
    public function flags_disposisi($ada_protokol, $disposisi, array $saran, $jenis = 'neonatal', $level_triase = null)
    {
        $flags = [];
        $subjek = $jenis === 'neonatal' ? 'bayi' : 'ibu';

        if ($ada_protokol && !$disposisi) {
            $flags[] = [
                'level' => 'data',
                'text' => 'Disposisi triase ESI ' . $subjek . ' belum ditetapkan di tab Stabilisasi & disposisi ESI.'
            ];
        }

        // Kondisi pasien dapat memburuk setelah disposisi disimpan; saran yang lebih gawat harus terlihat.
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

        // Triase saat datang dan disposisi per protokol saling melengkapi; selisih keduanya
        // perlu dicek petugas karena salah satunya mungkin belum diperbarui.
        $level_protokol = $disposisi ? (int) $disposisi['esi_level'] : $saran['level'];

        if (
            $ada_protokol
            && $level_triase !== null
            && $level_protokol !== null
            && (int) $level_triase !== $level_protokol
        ) {
            $flags[] = [
                'level' => 'risiko',
                'text' => 'Triase ESI ' . (int) $level_triase . ' berbeda dari '
                    . ($disposisi ? 'disposisi' : 'saran disposisi') . ' protokol stabilisasi ESI '
                    . $level_protokol . '; periksa kembali keduanya.'
            ];
        }

        return $flags;
    }

    public function disposisi_esi($id_kunjungan)
    {
        return $this->db
            ->get_where('t_kunjungan_disposisi_esi', ['id_kunjungan' => $id_kunjungan])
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
                    ->update('t_kunjungan_disposisi_esi', $data);
            } else {
                $this->db->insert('t_kunjungan_disposisi_esi', $data + ['id_kunjungan' => $id_kunjungan]);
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

        // Proteinuria dipstick ditulis +n, sedangkan negatif/trace (0) ditulis "negatif".
        if ($satuan === '+') {
            $teks = $nama . ' ' . ($nilai > 0 ? '+' . (int) $nilai : 'negatif');

            return $waktu ? $teks . ' (' . date('d/m H:i', strtotime($waktu)) . ')' : $teks;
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
     * Butir nonaktif yang masih tercatat di kunjungan hanya riwayat, sehingga tidak ikut dihitung
     * dan tidak memicu peringatan target (penggantinya sudah ada di protokol aktif).
     */
    public function ringkasan(array $items, array $pelaksanaan, $trigger_merah, $now)
    {
        $items = array_filter($items, function ($item) {
            return (bool) $item['id_active'];
        });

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

            $unit[] = $current;
        }

        // Satu kelompok alternatif = satu tindakan; status terbaik anggotanya mewakili kelompok.
        foreach ($alternatif as $statuses) {
            if (count(array_diff($statuses, ['tidak_diperlukan'])) === 0) {
                continue;
            }

            if (in_array('dilakukan', $statuses, true)) {
                $unit[] = 'dilakukan';
            } elseif (in_array('dalam_proses', $statuses, true)) {
                $unit[] = 'dalam_proses';
            } else {
                $unit[] = 'belum';
            }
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

        $selesai = count(array_keys($unit, 'dilakukan', true));

        // Butir dalam proses ikut tampil di tabel tindakan, jadi jumlahnya dilaporkan terpisah
        // agar angka ringkasan sama dengan jumlah baris tabel.
        return [
            'total' => count($unit),
            'selesai' => $selesai,
            'proses' => count(array_keys($unit, 'dalam_proses', true)),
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
