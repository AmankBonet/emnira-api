<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Menyusun data lembar rujukan neonatus dan teks SBAR satu kunjungan bayi.
 * Dipakai tab Lembar rujukan, dokumen PDF, dan halaman Rujukan masuk agar isi ketiganya selalu sama.
 */
class Ringkasan_neonatal
{
    private $ci;

    public function __construct()
    {
        $this->ci = &get_instance();

        $this->ci->config->load('rujukan_status');
        $this->ci->config->load('stabilisasi');
        $this->ci->load->model('web/Stabilisasi_model', 'stabilisasi');
        $this->ci->load->model('web/Neonatus_persalinan_model', 'persalinan_bayi');
        $this->ci->load->model('web/Neonatus_perawatan_model', 'perawatan_bayi');
        $this->ci->load->model('web/Neonatus_diagnosis_model', 'diagnosis_bayi');
        $this->ci->load->model('web/Neonatus_monitoring_model', 'monitoring_bayi');
        $this->ci->load->library('downes');
    }

    public function build(array $patient)
    {
        $ci = $this->ci;
        $id = (int) $patient['id_kunjungan'];

        $persalinan_rules = $ci->persalinan_bayi->rules();
        $perawatan_rules = $ci->perawatan_bayi->rules();
        $diagnosis_rules = $ci->diagnosis_bayi->rules();
        $downes_rules = $ci->downes->rules();

        $persalinan = $ci->persalinan_bayi->find($id);
        $apgar = $ci->persalinan_bayi->apgar($id);
        foreach ($apgar as $menit => $row) {
            $apgar[$menit]['hasil'] = $ci->persalinan_bayi->hitung_apgar($row);
        }

        $penyulit = $ci->diagnosis_bayi->find($id);
        $diagnosis = [];
        foreach ($ci->diagnosis_bayi->diagnosis($id) as $urutan => $kode) {
            $diagnosis[] = [
                'utama' => (int) $urutan === 0,
                'kode' => $kode,
                'label' => $ci->diagnosis_bayi->icd10_label($kode) ?: $kode
            ];
        }

        $perawatan = $ci->perawatan_bayi->find($id);
        $tindakan = $ci->perawatan_bayi->tindakan($id);
        $nips = $perawatan ? $ci->perawatan_bayi->hitung_nips($perawatan) : null;

        // Riwayat pemantauan disimpan terbaru dulu; dokumen menampilkannya urut waktu.
        $monitoring = $ci->monitoring_bayi->listing($id);
        $monitoring_terakhir = $monitoring ? $monitoring[0] : null;
        $monitoring_kronologis = array_reverse($monitoring);
        foreach ($monitoring_kronologis as $index => $row) {
            $monitoring_kronologis[$index]['hasil'] = $ci->downes->hitung($row);
        }

        // Checklist protokol stabilisasi dan disposisi ESI; saran otomatis memakai data bayi yang sama.
        $protokol = $ci->stabilisasi->diagnosis_kunjungan($id);
        $items = $ci->stabilisasi->items(array_keys($protokol), $id);
        $pelaksanaan = $ci->stabilisasi->pelaksanaan($id);
        $stabilisasi_ringkasan = $ci->stabilisasi->ringkasan(
            $items,
            $pelaksanaan,
            $ci->stabilisasi->trigger_merah($id, 'neonatal'),
            time()
        );

        $konteks = $ci->stabilisasi->konteks_neonatal($monitoring, $persalinan, $apgar, $penyulit);
        $aturan_otomatis = [];
        foreach ($items as $id_item => $item) {
            $aturan_otomatis[$id_item] = $ci->stabilisasi->evaluasi_aturan($item['kode_aturan'], $konteks, 'neonatal');
        }

        $esi_saran = $ci->stabilisasi->saran_esi($items, $pelaksanaan, $aturan_otomatis);
        $disposisi_esi = $ci->stabilisasi->disposisi_esi($id);
        $komponen = $ci->config->item('stabilisasi_komponen_neonatal');

        $flags = array_merge(
            $ci->downes->flags($monitoring_terakhir),
            $ci->persalinan_bayi->flags($persalinan, $apgar, $patient['waktu_lahir']),
            $ci->perawatan_bayi->flags($perawatan),
            $stabilisasi_ringkasan['peringatan'],
            $ci->stabilisasi->flags_disposisi(
                $ci->stabilisasi->ada_kriteria_esi($items),
                $disposisi_esi,
                $esi_saran
            )
        );

        $data = [
            'umur' => $this->umur($patient['waktu_lahir'], date('Y-m-d H:i:s')),
            // Usia saat dirujuk dihitung sampai waktu kirim; selama draf memakai waktu sekarang.
            'umur_dirujuk' => $this->umur($patient['waktu_lahir'], $patient['waktu_dikirim'] ?: date('Y-m-d H:i:s')),
            'persalinan' => $persalinan,
            'persalinan_rules' => $persalinan_rules,
            'lama_ketuban_jam' => $ci->persalinan_bayi->lama_ketuban_jam($persalinan, $patient['waktu_lahir']),
            'apgar' => $apgar,
            'penyulit' => $penyulit,
            'diagnosis' => $diagnosis,
            'diagnosis_rules' => $diagnosis_rules,
            'klasifikasi' => $ci->diagnosis_bayi->label_klasifikasi($penyulit),
            'perawatan' => $perawatan,
            'perawatan_rules' => $perawatan_rules,
            'tindakan' => $tindakan,
            'nips' => $nips,
            'protokol' => $protokol,
            'stabilisasi_items' => $items,
            'pelaksanaan' => $pelaksanaan,
            'stabilisasi_ringkasan' => $stabilisasi_ringkasan,
            'stabilisasi_komponen' => $komponen,
            'stabilisasi_status' => $ci->config->item('stabilisasi_status'),
            'stabilisasi_sbar' => $ci->stabilisasi->pisah_sbar($items, $pelaksanaan, $komponen),
            'esi_saran' => $esi_saran,
            'disposisi_esi' => $disposisi_esi,
            'esi_neonatal' => $ci->config->item('stabilisasi_esi_neonatal'),
            'monitoring' => $monitoring_kronologis,
            'monitoring_terakhir' => $monitoring_terakhir,
            'monitoring_terakhir_hasil' => $monitoring_terakhir ? $ci->downes->hitung($monitoring_terakhir) : null,
            'downes_rules' => $downes_rules,
            'flags' => $flags,
            'status_rujukan' => $ci->config->item('status_rujukan'),
            'kesiapan_rs' => $ci->config->item('kesiapan_rs'),
            'target_tiba_menit' => (int) $ci->config->item('target_tiba_menit')
        ];

        $data['teks'] = $this->teks($data);
        $data['sbar'] = $this->sbar($patient, $data);
        $data['sbar_salin'] = $this->sbar_salin($patient, $data['sbar']);

        return $data;
    }

    /**
     * Label siap tampil untuk pilihan berkode (checklist, select), dipakai dokumen dan SBAR.
     */
    private function teks(array $d)
    {
        $persalinan = $d['persalinan'];
        $penyulit = $d['penyulit'];
        $perawatan = $d['perawatan'];
        $pr = $d['persalinan_rules'];
        $dr = $d['diagnosis_rules'];
        $wr = $d['perawatan_rules'];

        $teks = [
            'pilihan' => [],
            'skrining' => [],
            'tindakan_penyerta' => null,
            'resusitasi' => null,
            'penyulit' => [],
            'penyulit_temuan' => [],
            'imunisasi' => null,
            'perawatan_awal' => null
        ];

        foreach ($pr['pilihan'] as $field => $pilihan) {
            $kode = $persalinan ? $persalinan[$field] : null;
            $teks['pilihan'][$field] = $kode !== null && isset($pilihan['opsi'][$kode]) ? $pilihan['opsi'][$kode] : null;
        }

        foreach ($pr['skrining'] as $field => $skrining) {
            $kode = $persalinan ? $persalinan[$field] : null;
            $teks['skrining'][$field] = $kode !== null && isset($pr['skrining_hasil'][$kode]) ? $pr['skrining_hasil'][$kode] : null;
        }

        if ($persalinan) {
            $penyerta = $this->label_set($persalinan['tindakan_penyerta'], $pr['tindakan_penyerta']);
            if ($persalinan['tindakan_penyerta_lain']) {
                $penyerta = array_diff($penyerta, [$pr['tindakan_penyerta']['lainnya']]);
                $penyerta[] = $persalinan['tindakan_penyerta_lain'];
            }
            $teks['tindakan_penyerta'] = $penyerta ? implode('; ', $penyerta) : null;

            $resusitasi = array_map(function ($tahapan) {
                return $tahapan['label'];
            }, array_intersect_key($pr['resusitasi'], array_flip($this->kode_set($persalinan['resusitasi']))));
            $teks['resusitasi'] = $resusitasi ? implode('; ', $resusitasi) : null;
        }

        // Penyulit per kategori, termasuk isian pelengkap (jumlah lilitan, kelainan kongenital, dst.).
        foreach ($dr['penyulit'] as $kategori => $definisi) {
            $labels = [];

            foreach ($this->kode_set($penyulit ? $penyulit['penyulit_' . $kategori] : null) as $kode) {
                if (!isset($definisi['opsi'][$kode])) {
                    continue;
                }

                $label = $definisi['opsi'][$kode];

                foreach ($dr['pelengkap'] as $field => $pelengkap) {
                    if ($pelengkap['kategori'] === $kategori && $pelengkap['opsi'] === $kode && $penyulit[$field] !== null) {
                        $label .= isset($pelengkap['min'])
                            ? ' (' . (int) $penyulit[$field] . ' kali)'
                            : ': ' . $penyulit[$field];
                    }
                }

                $labels[] = $label;

                // Pilihan "tidak ada / normal" bukan temuan, jadi tidak disebut sebagai penyulit di SBAR.
                if ($kode !== $definisi['tunggal']) {
                    $teks['penyulit_temuan'][] = $label;
                }
            }

            $teks['penyulit'][$kategori] = $labels ? implode('; ', $labels) : null;
        }

        if ($perawatan) {
            $imunisasi = $this->label_set($perawatan['imunisasi'], $wr['imunisasi']);
            $awal = $this->label_set($perawatan['perawatan_awal'], $wr['perawatan_awal']);
            $teks['imunisasi'] = $imunisasi ? implode('; ', $imunisasi) : null;
            $teks['perawatan_awal'] = $awal ? implode('; ', $awal) : null;
        }

        return $teks;
    }

    /**
     * Empat bagian SBAR dalam kalimat ringkas. Data yang belum diisi dilewati, bukan ditulis "—",
     * agar teks yang disalin ke WhatsApp/SISRUTE tetap enak dibaca.
     */
    private function sbar(array $patient, array $d)
    {
        $persalinan = $d['persalinan'];
        $teks = $d['teks'];
        $pr = $d['persalinan_rules'];
        $jenis_kelamin = [
            'L' => 'laki-laki',
            'P' => 'perempuan',
            'ambigu' => 'jenis kelamin belum dapat ditentukan'
        ];

        // S — situasi dan diagnosis.
        $ciri = array_filter([
            'usia ' . $d['umur_dirujuk'],
            $patient['jenis_kelamin'] ? $jenis_kelamin[$patient['jenis_kelamin']] : null,
            $persalinan && $persalinan['bb_gram'] !== null ? 'BBL ' . $this->angka($persalinan['bb_gram']) . ' g' : null,
            $persalinan && $persalinan['usia_gestasi_minggu'] !== null ? 'UK ' . (int) $persalinan['usia_gestasi_minggu'] . ' minggu' : null,
            $d['klasifikasi'] ? 'klasifikasi ' . $d['klasifikasi'] : null
        ]);

        $s = 'Merujuk ' . ($patient['nama'] ?: 'bayi') . ' (' . implode(', ', $ciri) . ')'
            . ($patient['nama_faskes_tujuan'] ? ' ke ' . $patient['nama_faskes_tujuan'] : '') . '.';

        $utama = array_values(array_filter($d['diagnosis'], function ($row) {
            return $row['utama'];
        }));
        $penyerta = array_values(array_filter($d['diagnosis'], function ($row) {
            return !$row['utama'];
        }));

        $s .= $utama
            ? ' Diagnosis utama: ' . $utama[0]['label'] . ' [' . $utama[0]['kode'] . '].'
            : ' Diagnosis utama belum diisi.';

        if ($penyerta) {
            $s .= ' Diagnosis penyerta: ' . implode('; ', array_map(function ($row) {
                return $row['label'] . ' [' . $row['kode'] . ']';
            }, $penyerta)) . '.';
        }

        // B — latar belakang persalinan dan riwayat.
        $b = [];

        if ($persalinan) {
            $kehamilan = array_filter([
                $persalinan['gravida_ibu'] ? 'ibu ' . $persalinan['gravida_ibu'] : null,
                $teks['pilihan']['steroid_antepartum'] ? 'steroid antepartum: ' . $this->awal_kecil($teks['pilihan']['steroid_antepartum']) : null
            ]);
            if ($kehamilan) {
                $b[] = ucfirst(implode(', ', $kehamilan));
            }

            $proses = array_filter([
                $teks['pilihan']['cara_persalinan'] ? 'persalinan ' . $this->awal_kecil($teks['pilihan']['cara_persalinan']) : null,
                $teks['pilihan']['penolong'] ? 'ditolong ' . $this->awal_kecil($teks['pilihan']['penolong']) : null,
                $teks['tindakan_penyerta'] ? 'tindakan penyerta: ' . $this->daftar_kecil($teks['tindakan_penyerta']) : null,
                $teks['pilihan']['penyulit_utama'] ? 'penyulit utama: ' . $this->awal_kecil($teks['pilihan']['penyulit_utama']) : null
            ]);
            if ($proses) {
                $b[] = ucfirst(implode(', ', $proses));
            }

            $ketuban = array_filter([
                $teks['pilihan']['warna_ketuban'] ? $this->awal_kecil($teks['pilihan']['warna_ketuban']) : null,
                $d['lama_ketuban_jam'] !== null ? 'pecah ' . $this->durasi_jam($d['lama_ketuban_jam']) . ' sebelum lahir' : null
            ]);
            if ($ketuban) {
                $b[] = 'Ketuban ' . implode(', ', $ketuban);
            }

            $antropometri = [];
            foreach (['bb_gram', 'pb_cm', 'lk_cm', 'ld_cm'] as $field) {
                if ($persalinan[$field] !== null) {
                    $label = explode(' (', $pr['angka'][$field]['label']);
                    $singkat = trim(end($label), ')');
                    $antropometri[] = $singkat . ' ' . $this->angka($persalinan[$field]) . ' ' . $pr['angka'][$field]['satuan'];
                }
            }
            if ($antropometri) {
                $b[] = 'Antropometri: ' . implode(', ', $antropometri);
            }

            $skrining = [];
            foreach ($pr['skrining'] as $field => $item) {
                if ($teks['skrining'][$field]) {
                    $skrining[] = $item['label'] . ' ' . $this->awal_kecil($teks['skrining'][$field]);
                }
            }
            if ($skrining) {
                $b[] = 'Skrining triple eliminasi ibu: ' . implode(', ', $skrining);
            }
        }

        if ($d['apgar']) {
            $b[] = 'APGAR ' . implode(', ', array_map(function ($row) {
                return 'menit ' . (int) $row['menit'] . ': ' . (int) $row['skor'];
            }, $d['apgar']));
        }

        if ($teks['resusitasi']) {
            $b[] = 'Resusitasi saat lahir: ' . $this->daftar_kecil($teks['resusitasi']);
        }

        if ($teks['penyulit_temuan']) {
            $b[] = 'Penyulit: ' . implode('; ', array_map([$this, 'awal_kecil'], $teks['penyulit_temuan']));
        }

        if ($teks['imunisasi']) {
            $b[] = 'Imunisasi/profilaksis: ' . $teks['imunisasi'];
        }

        if ($teks['perawatan_awal']) {
            $b[] = 'Perawatan awal: ' . $this->daftar_kecil($teks['perawatan_awal']);
        }

        // A — penilaian terkini dari pemantauan terakhir dan NIPS.
        $a = [];
        $terakhir = $d['monitoring_terakhir'];

        if ($terakhir) {
            $dr = $d['downes_rules'];
            $vital = [];

            foreach ($dr['vital'] as $field => $parameter) {
                if ($terakhir[$field] !== null) {
                    $vital[] = $parameter['label'] . ' ' . $this->angka($terakhir[$field]) . ' ' . $parameter['satuan'];
                }
            }

            foreach ($dr['pilihan'] as $field => $pilihan) {
                if ($terakhir[$field] === null || !isset($pilihan[$terakhir[$field]])) {
                    continue;
                }

                // Label oksigen sudah menjelaskan dirinya ("O₂ tambahan" / "udara ruangan").
                $label = $this->awal_kecil($pilihan[$terakhir[$field]]['label']);
                $vital[] = $field === 'o2_tambahan'
                    ? $label
                    : $this->awal_kecil($dr['pilihan_label'][$field]) . ': ' . $label;
            }

            $kalimat = 'Kondisi terakhir (pukul ' . substr($terakhir['waktu_monitoring'], 11, 5) . ')';
            $kalimat .= $vital ? ': ' . implode(', ', $vital) : '';
            $a[] = $kalimat;

            $hasil = $d['monitoring_terakhir_hasil'];
            if ($hasil['skor'] !== null) {
                $a[] = 'Skor Downes ' . $hasil['skor'] . ' (' . $this->awal_kecil($hasil['downes_label']) . ')';
            }

            if ($terakhir['tanda_bahaya']) {
                $a[] = 'Tanda bahaya: ' . $this->awal_kecil(implode(', ', array_map(function ($kode) use ($dr) {
                    return isset($dr['tanda_bahaya'][$kode]) ? $dr['tanda_bahaya'][$kode] : $kode;
                }, explode(',', $terakhir['tanda_bahaya']))));
            }

            $a[] = 'Zona akhir ' . $terakhir['zona'] . ', pantau ulang tiap ' . $hasil['interval_menit'] . ' menit';
        } else {
            $a[] = 'Belum ada pemantauan Downes dan tanda vital';
        }

        if ($d['nips']) {
            $a[] = 'Skor nyeri NIPS ' . $d['nips']['skor'] . '/7 (' . $this->awal_kecil($d['nips']['label']) . ')';
        }

        // Protokol, red flag, dan disposisi ESI menentukan kesiapan layanan di faskes tujuan.
        if ($d['protokol']) {
            $a[] = 'Protokol stabilisasi: ' . implode('; ', array_map(function ($row) {
                return $row['kode'] . ' ' . $row['nama'];
            }, $d['protokol']));

            // Disusun dari butir langsung (bukan pisah_sbar) agar titik akhir teks protokol dibuang
            // sebelum temuan petugas ditambahkan.
            $red_flag = [];
            foreach ($d['stabilisasi_items'] as $id_item => $item) {
                $row = isset($d['pelaksanaan'][$id_item]) ? $d['pelaksanaan'][$id_item] : null;

                if ($item['komponen'] === 'red_flag' && $row && $row['status'] === 'terpenuhi') {
                    $red_flag[] = $this->tanpa_titik($item['teks_standar'])
                        . ($row['detail_tindakan'] ? ' (' . $this->ci->stabilisasi->satuan_oksigen($row['detail_tindakan']) . ')' : '');
                }
            }

            if ($red_flag) {
                $a[] = 'Red flag terpenuhi: ' . implode('; ', $red_flag);
            }

            $a[] = $d['disposisi_esi']
                ? 'Disposisi triase ' . $this->label_esi($d['esi_neonatal'], $d['disposisi_esi']['esi_level'])
                : (
                    $patient['status_rujukan'] === 'draf'
                        ? 'Disposisi triase ESI belum ditetapkan'
                        : 'Disposisi triase ESI tidak ditetapkan perujuk'
                );
        }

        // R — tindakan yang sudah diberikan dan permintaan ke faskes tujuan.
        $r = [];
        $diberikan = [];
        $tidak = [];

        // Tindakan checklist protokol lebih dulu dan kronologis, lalu tindakan umum di luar protokol.
        foreach ($d['stabilisasi_sbar']['dilakukan'] as $row) {
            $diberikan[] = ($row['waktu'] ? 'pukul ' . substr($row['waktu'], 11, 5) . ' ' : '')
                . $this->awal_kecil($this->tanpa_titik($row['teks']))
                . ($row['proses'] ? ' [dalam proses]' : '');
        }

        foreach ($d['stabilisasi_sbar']['belum'] as $row) {
            if ($row['status'] === 'tidak_dilakukan') {
                $tidak[] = $this->awal_kecil($this->tanpa_titik($row['teks'])) . ($row['alasan'] ? ' (alasan: ' . $row['alasan'] . ')' : '');
            }
        }

        foreach ($d['perawatan_rules']['tindakan'] as $kode => $definisi) {
            if (!isset($d['tindakan'][$kode])) {
                continue;
            }

            $row = $d['tindakan'][$kode];

            if ($row['status'] === 'ya') {
                $detail = array_filter([
                    $row['keterangan'],
                    $row['waktu'] ? 'pukul ' . substr($row['waktu'], 11, 5) : null
                ]);
                $diberikan[] = $definisi['label'] . ($detail ? ' (' . implode(', ', $detail) . ')' : '');
            } else {
                $tidak[] = $this->awal_kecil($definisi['label']);
            }
        }

        $r[] = $diberikan
            ? 'Stabilisasi yang sudah diberikan: ' . implode('; ', $diberikan)
            : 'Belum ada tindakan stabilisasi yang dicatat';

        if ($tidak) {
            $r[] = 'Tidak diberikan: ' . implode(', ', $tidak);
        }

        $ringkasan = $d['stabilisasi_ringkasan'];
        if ($d['protokol'] && $ringkasan['persen'] !== null) {
            $r[] = 'Kelengkapan protokol stabilisasi ' . $ringkasan['persen'] . '% ('
                . $ringkasan['selesai'] . ' dari ' . $ringkasan['total'] . ' tindakan)';
        }

        if ($terakhir && $d['monitoring_terakhir_hasil']['downes_tindakan'] && $d['monitoring_terakhir_hasil']['downes_zona'] !== 'hijau') {
            $r[] = 'Anjuran sesuai skor Downes: ' . $d['monitoring_terakhir_hasil']['downes_tindakan'];
        }

        $r[] = 'Mohon evaluasi dan penanganan lanjutan oleh dokter spesialis anak / tim perinatologi di faskes tujuan';

        return [
            'S' => $s,
            'B' => $b ? implode('. ', $b) . '.' : 'Data persalinan belum diisi.',
            'A' => implode('. ', $a) . '.',
            'R' => implode('. ', $r) . '.'
        ];
    }

    /**
     * Label level ESI bayi beserta target waktunya, contoh "ESI 2 — MERAH (Rujuk CITO < 2 jam)".
     */
    public function label_esi(array $esi_neonatal, $level)
    {
        $level = (int) $level;

        if (!isset($esi_neonatal[$level])) {
            return 'ESI ' . $level;
        }

        return $esi_neonatal[$level]['label'] . ' (' . $esi_neonatal[$level]['target'] . ')';
    }

    /**
     * Teks protokol diakhiri titik; titik dibuang agar tidak ganda saat digabung menjadi kalimat SBAR.
     */
    public function tanpa_titik($teks)
    {
        return rtrim(trim($teks), '.');
    }

    /**
     * Teks polos untuk disalin ke WhatsApp / SISRUTE.
     */
    private function sbar_salin(array $patient, array $sbar)
    {
        $baris = [
            'RUJUKAN NEONATUS — EMNIRA',
            ($patient['nama'] ?: 'Bayi') . ' · RM ' . ($patient['no_rm'] ?: '—'),
            'Dari: ' . ($patient['nama_faskes_perujuk'] ?: '—') . ' → ' . ($patient['nama_faskes_tujuan'] ?: '—'),
            '',
            'S (Situation): ' . $sbar['S'],
            '',
            'B (Background): ' . $sbar['B'],
            '',
            'A (Assessment): ' . $sbar['A'],
            '',
            'R (Recommendation): ' . $sbar['R']
        ];

        return implode("\n", $baris);
    }

    /**
     * Huruf pertama dikecilkan agar label pilihan menyatu dalam kalimat.
     * Singkatan (dua huruf awal kapital, mis. KPD, HIV, VTP, O₂) dibiarkan apa adanya.
     */
    public function awal_kecil($teks)
    {
        $teks = (string) $teks;
        $awal = mb_substr($teks, 0, 2);

        if (mb_strlen($awal) === 2 && mb_strtoupper($awal) === $awal && mb_strtolower($awal) !== $awal) {
            return $teks;
        }

        return mb_strtolower(mb_substr($teks, 0, 1)) . mb_substr($teks, 1);
    }

    /**
     * Daftar berpemisah "; " dengan setiap butir dikecilkan huruf awalnya.
     */
    private function daftar_kecil($teks)
    {
        return implode('; ', array_map([$this, 'awal_kecil'], explode('; ', (string) $teks)));
    }

    private function kode_set($nilai)
    {
        return $nilai ? explode(',', $nilai) : [];
    }

    private function label_set($nilai, array $opsi)
    {
        return array_values(array_intersect_key($opsi, array_flip($this->kode_set($nilai))));
    }

    /**
     * Usia bayi: di bawah 48 jam ditulis jam dan menit, selebihnya dalam hari.
     */
    private function umur($waktu_lahir, $acuan)
    {
        if (!$waktu_lahir) {
            return '—';
        }

        $menit = max(0, (int) floor((strtotime($acuan) - strtotime($waktu_lahir)) / 60));

        if ($menit < 48 * 60) {
            return intdiv($menit, 60) . ' jam ' . ($menit % 60) . ' menit';
        }

        return intdiv($menit, 1440) . ' hari';
    }

    private function durasi_jam($jam)
    {
        $menit = (int) round($jam * 60);

        return intdiv($menit, 60) . ' jam ' . ($menit % 60) . ' menit';
    }

    private function angka($nilai)
    {
        $angka = (float) $nilai;

        if ($angka >= 1000 && $angka == floor($angka)) {
            return number_format($angka, 0, ',', '.');
        }

        return $angka == floor($angka) ? (string) (int) $angka : str_replace('.', ',', (string) round($angka, 1));
    }
}
