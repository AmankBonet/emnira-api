<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Web_Controller.php';

/**
 * Halaman entri rekam medis per kunjungan pasien.
 * Setiap tab memiliki form dan endpoint simpan sendiri agar isian tidak saling menimpa.
 */
class Rm_detail extends Web_Controller
{
    const MAX_GRAVIDA = 20;

    // Tab rekam medis bayi, urut sesuai alur pengisian rujukan neonatal.
    private $tabs_bayi = [
        'identitas' => 'Identitas bayi',
        'persalinan' => 'Persalinan & antropometri',
        'apgar' => 'APGAR & resusitasi',
        'penyulit' => 'Penyulit & diagnosis',
        'stabilisasi' => 'Stabilisasi & disposisi ESI',
        'perawatan' => 'Imunisasi, stabilisasi & NIPS',
        'monitoring' => 'Downes & tanda vital',
        'lembar' => 'Lembar rujukan (SBAR)'
    ];

    // Aksi yang berlaku untuk pasien bayi; aksi klinis maternal (GPA, MEOWS, dst.) tidak termasuk.
    private $aksi_bayi = [
        'index',
        'pdf',
        'kirim',
        'batal_kirim',
        'berangkat',
        'save_persalinan',
        'save_apgar',
        'save_penyulit',
        'save_perawatan',
        'save_monitoring',
        'delete_monitoring',
        'save_diagnosis',
        'save_stabilisasi',
        'save_disposisi_esi'
    ];

    private $tabs = [
        'identitas' => 'Identitas',
        'triase' => 'Triase ESI',
        'obstetri' => 'Status obstetri',
        'riwayat' => 'Riwayat kehamilan',
        'kondisi' => 'Kondisi medis ibu',
        'vital' => 'Tanda vital & MEOWS',
        'pemeriksaan' => 'Pemeriksaan his, Leopold, VT & lab',
        'stabilisasi' => 'Stabilisasi & disposisi ESI'
    ];

    // Data obstetri pendukung pada observasi (di luar skor MEOWS): [label, min, max, desimal].
    private $observasi_angka = [
        'berat_badan_kg' => ['Berat badan ibu', 20, 300, 2],
        'tfu_cm' => ['Tinggi fundus uteri', 0, 60, 1],
        'djj_per_menit' => ['Denyut jantung janin', 0, 250, 0],
        'his_per_10_menit' => ['Frekuensi his', 0, 10, 0]
    ];

    // Batas panjang catatan bebas observasi, sama dengan kolom t_kunjungan_observasi.catatan.
    const MAKS_CATATAN_OBSERVASI = 500;

    // Toleransi jam perangkat yang sedikit berbeda dengan server.
    const TOLERANSI_WAKTU_DETIK = 300;

    // Data pendamping saat berangkat: [label, panjang maksimal].
    private $pendamping_fields = [
        'pendamping_petugas' => ['Nama petugas pendamping', 255],
        'pendamping_petugas_nip' => ['NIP / No. STR petugas pendamping', 50],
        'pendamping_petugas_sip' => ['No. SIP petugas pendamping', 100],
        'pendamping_keluarga' => ['Nama keluarga pendamping', 255],
        'pendamping_keluarga_hubungan' => ['Hubungan keluarga', 50]
    ];

    // Jumlah baris riwayat akses per halaman di tab identitas.
    const AKSES_PER_PAGE = 10;

    private $gpa_fields = [
        'gravida' => 'Gravida',
        'partus' => 'Partus',
        'abortus' => 'Abortus',
        'anak_hidup' => 'Anak hidup'
    ];

    // Kelompok pilihan yang boleh dipakai pada riwayat per kehamilan.
    private $kelompok_riwayat = [
        'penyakit_hamil',
        'komplikasi_persalinan_nifas',
        'komplikasi_nifas'
    ];

    public function __construct()
    {
        parent::__construct();

        $this->config->load('obstetri');
        $this->config->load('stabilisasi');
        $this->config->load('rujukan_status');
        $this->config->load('pemeriksaan_obstetri');
        $this->config->load('pemeriksaan_lab');
        $this->load->model('web/Kunjungan_model', 'kunjungan');
        $this->load->model('web/Pemeriksaan_obstetri_model', 'pemeriksaan');
        $this->load->model('web/Lab_model', 'lab');
        $this->load->model('web/Triase_model', 'triase_m');
        $this->load->model('web/Obstetri_model', 'obstetri');
        $this->load->model('web/Observasi_model', 'observasi');
        $this->load->model('web/Stabilisasi_model', 'stabilisasi');
        $this->load->library('kehamilan');
        $this->load->library('meows');
        $this->load->library('triase');
        $this->load->model('web/Neonatus_monitoring_model', 'monitoring_bayi');
        $this->load->library('downes');
        $this->load->model('web/Neonatus_perawatan_model', 'perawatan_bayi');
        $this->load->model('web/Neonatus_persalinan_model', 'persalinan_bayi');
        $this->load->model('web/Neonatus_diagnosis_model', 'diagnosis_bayi');
    }

    public function index($id = '')
    {
        $patient = $this->load_patient($id);
        $id = (int) $patient['id_kunjungan'];

        // Tahap 1 neonatal: rekam medis bayi baru berisi identitas; tab klinis maternal tidak berlaku.
        $is_bayi = $patient['jenis'] === 'neonatal';
        $jenis_pasien = $is_bayi ? 'neonatal' : 'maternal';
        $tabs = $is_bayi ? $this->tabs_bayi : $this->tabs;

        $tab = $this->input->get('tab');
        $tab = is_string($tab) && isset($tabs[$tab]) ? $tab : 'identitas';

        $gpa = $this->obstetri->find_gpa($id);
        $riwayat = $this->obstetri->riwayat($id);
        $kondisi_ibu = $this->obstetri->kondisi_ibu($id);
        $pilihan_map = $this->obstetri->pilihan_map();

        $observasi = $this->observasi->listing($id);
        $observasi_terakhir = $observasi ? $observasi[0] : null;
        $pemeriksaan = $this->pemeriksaan->listing($id);
        $lab = $this->lab->listing($id);
        $triase = $this->triase_m->listing($id);
        $triase_terakhir = $triase ? $triase[0] : null;

        $diagnosis_kunjungan = $this->stabilisasi->diagnosis_kunjungan($id);
        $stabilisasi_items = $this->stabilisasi->items(array_keys($diagnosis_kunjungan), $id);
        $pelaksanaan = $this->stabilisasi->pelaksanaan($id);
        $trigger_merah = $this->stabilisasi->trigger_merah($id, $jenis_pasien);
        $stabilisasi_ringkasan = $this->stabilisasi->ringkasan(
            $stabilisasi_items,
            $pelaksanaan,
            $trigger_merah,
            time()
        );

        // Pilihan pendamping hanya diperlukan selama keberangkatan masih dapat dicatat.
        $akses_berangkat = $this->akses->can_record_departure($patient);
        $petugas_options = [];
        if ($akses_berangkat) {
            $this->load->model('web/User_model', 'web_users');
            $petugas_options = $this->web_users->petugas_options((int) $patient['id_faskes_perujuk']);
        }

        // Riwayat akses hanya dimuat di tab identitas agar tab lain tidak menanggung query tambahan.
        $akses = [
            'rows' => [],
            'total' => 0,
            'page' => 1,
            'pages' => 1,
            'per_page' => self::AKSES_PER_PAGE
        ];

        if ($tab === 'identitas') {
            $akses['total'] = $this->audit_log->jumlah_riwayat_kunjungan($id);
            $akses['pages'] = max(1, (int) ceil($akses['total'] / self::AKSES_PER_PAGE));

            $akses_page = $this->input->get('akses_page');
            $akses_page = is_string($akses_page) && ctype_digit($akses_page) ? max(1, (int) $akses_page) : 1;
            $akses['page'] = min($akses_page, $akses['pages']);

            $akses['rows'] = $this->audit_log->riwayat_kunjungan(
                $id,
                self::AKSES_PER_PAGE,
                ($akses['page'] - 1) * self::AKSES_PER_PAGE
            );
        }

        // Urutan penanda: MEOWS dan target waktu stabilisasi paling mendesak, lalu riwayat.
        $flags = $this->obstetri->analisis($gpa, $riwayat, $kondisi_ibu, $pilihan_map, $patient['tgl_reg']);
        $flags = array_merge(
            $this->triase->flags($triase_terakhir),
            $this->meows->flags($observasi_terakhir),
            $stabilisasi_ringkasan['peringatan'],
            $flags
        );

        // Pemantauan bayi (Downes & tanda vital) hanya dimuat untuk pasien bayi.
        $monitoring_bayi = $is_bayi ? $this->monitoring_bayi->listing($id) : [];
        $monitoring_terakhir = $monitoring_bayi ? $monitoring_bayi[0] : null;

        // Imunisasi, tindakan stabilisasi, dan NIPS bayi.
        $perawatan_bayi = $is_bayi ? $this->perawatan_bayi->find($id) : null;
        $tindakan_bayi = $is_bayi ? $this->perawatan_bayi->tindakan($id) : [];

        // Persalinan, antropometri, dan APGAR bayi; GPA ibu tertaut menjadi nilai awal status gravida.
        $persalinan_bayi = $is_bayi ? $this->persalinan_bayi->find($id) : null;
        $apgar_bayi = $is_bayi ? $this->persalinan_bayi->apgar($id) : [];
        $gpa_ibu = $is_bayi && $patient['id_kunjungan_ibu']
            ? $this->obstetri->find_gpa((int) $patient['id_kunjungan_ibu'])
            : null;

        // Penyulit, klasifikasi lahir, dan diagnosis ICD-10 bayi.
        $penyulit_bayi = $is_bayi ? $this->diagnosis_bayi->find($id) : null;
        $diagnosis_bayi = $is_bayi ? $this->diagnosis_bayi->diagnosis($id) : [];

        if ($is_bayi) {
            $flags = array_merge(
                $this->downes->flags($monitoring_terakhir),
                $this->persalinan_bayi->flags($persalinan_bayi, $apgar_bayi, $patient['waktu_lahir']),
                $this->perawatan_bayi->flags($perawatan_bayi),
                $flags
            );

            // Diagnosis utama menjadi alasan rujukan, jadi kekosongannya perlu terlihat sejak awal.
            if (!isset($diagnosis_bayi[0])) {
                $flags[] = [
                    'level' => 'data',
                    'text' => 'Diagnosis utama bayi (ICD-10) belum diisi di tab Penyulit & diagnosis.'
                ];
            }
        }

        // Lembar rujukan bayi hanya disusun saat tabnya dibuka karena memuat seluruh data klinis.
        $lembar_bayi = null;
        if ($is_bayi && $tab === 'lembar') {
            $this->load->library('ringkasan_neonatal');
            $lembar_bayi = $this->ringkasan_neonatal->build($patient);
        }

        // Butir maternal dinilai dari observasi MEOWS; butir bayi dari pemantauan, persalinan, APGAR, dan penyulit.
        $konteks_stabilisasi = $is_bayi
            ? $this->stabilisasi->konteks_neonatal($monitoring_bayi, $persalinan_bayi, $apgar_bayi, $penyulit_bayi)
            : $this->stabilisasi->konteks_maternal($observasi);
        $aturan_otomatis = $this->evaluasi_stabilisasi($stabilisasi_items, $konteks_stabilisasi, $jenis_pasien);

        // Saran protokol dari ICD-10 hanya untuk bayi; disposisi ESI per protokol berlaku untuk keduanya.
        $saran_diagnosis = $is_bayi ? $this->stabilisasi->saran_diagnosis_neonatal($diagnosis_bayi) : [];
        $esi_saran = $this->stabilisasi->saran_esi($stabilisasi_items, $pelaksanaan, $aturan_otomatis);
        $disposisi_esi = $this->stabilisasi->disposisi_esi($id);
        $ada_disposisi = $this->stabilisasi->ada_kriteria_esi($stabilisasi_items);

        $flags = array_merge(
            $flags,
            $this->stabilisasi->flags_disposisi(
                $ada_disposisi,
                $disposisi_esi,
                $esi_saran,
                $jenis_pasien,
                $triase_terakhir ? (int) $triase_terakhir['level_akhir'] : null
            )
        );

        $form_state = $this->session->flashdata('rm_detail_form');
        if (!$form_state || $form_state['tab'] !== $tab) {
            $form_state = null;
        }

        $meows_rules = $this->meows->rules();

        $peran = $this->akses->peran($patient);

        $this->audit('lihat_rm', $id, 'Tab ' . $tabs[$tab]);

        $this->render('web/rm/detail', [
            'page_title' => 'Rekam medis · ' . $patient['nama'],
            // Faskes tujuan membuka halaman ini dari menu Rujukan masuk.
            'active_menu' => $peran === 'tujuan' ? 'rujukan' : 'rm',
            'patient' => $patient,
            'akses_rm' => [
                'peran' => $peran,
                'edit' => $this->akses->can_edit($patient),
                'observasi' => $this->akses->can_add_observasi($patient),
                'kirim' => $this->akses->can_send($patient),
                'batal_kirim' => $this->akses->can_cancel_send($patient)
            ],
            'status_rujukan' => $this->config->item('status_rujukan'),
            'kesiapan_rs' => $this->config->item('kesiapan_rs'),
            'tabs' => $tabs,
            'is_bayi' => $is_bayi,
            'monitoring_bayi' => $monitoring_bayi,
            'monitoring_terakhir' => $monitoring_terakhir,
            'monitoring_terakhir_hasil' => $monitoring_terakhir ? $this->downes->hitung($monitoring_terakhir) : null,
            'monitoring_jatuh_tempo' => $this->downes->jatuh_tempo($monitoring_terakhir),
            'downes_rules' => $this->downes->rules(),
            'perawatan_bayi' => $perawatan_bayi,
            'tindakan_bayi' => $tindakan_bayi,
            'perawatan_rules' => $this->perawatan_bayi->rules(),
            'nips_hasil' => $perawatan_bayi ? $this->perawatan_bayi->hitung_nips($perawatan_bayi) : null,
            'persalinan_bayi' => $persalinan_bayi,
            'apgar_bayi' => $apgar_bayi,
            'persalinan_rules' => $this->persalinan_bayi->rules(),
            'lama_ketuban_jam' => $this->persalinan_bayi->lama_ketuban_jam($persalinan_bayi, $patient['waktu_lahir']),
            'kode_gpa_ibu' => $gpa_ibu ? $gpa_ibu['kode_gpa'] : null,
            'penyulit_bayi' => $penyulit_bayi,
            'diagnosis_bayi' => $diagnosis_bayi,
            'diagnosis_rules' => $this->diagnosis_bayi->rules(),
            'saran_klasifikasi' => $this->diagnosis_bayi->saran_klasifikasi($persalinan_bayi),
            'lembar_bayi' => $lembar_bayi,
            'tab' => $tab,
            'gpa' => $gpa,
            'riwayat' => $riwayat,
            'flags' => $flags,
            'observasi' => $observasi,
            'observasi_terakhir' => $observasi_terakhir,
            // Zona per parameter untuk kartu observasi terakhir; skor total tetap memakai nilai tersimpan.
            'observasi_terakhir_hasil' => $observasi_terakhir ? $this->meows->hitung($observasi_terakhir) : null,
            'meows_rules' => $meows_rules,
            'observasi_pilihan' => $this->config->item('observasi_pilihan'),
            'pemeriksaan' => $pemeriksaan,
            'triase' => $triase,
            'triase_terakhir' => $triase_terakhir,
            'triase_rules' => $this->triase->rules(),
            'triase_saran' => $this->triase->saran($observasi_terakhir),
            'triase_saran_tanda' => $this->triase->saran_dari_tanda_bahaya($observasi_terakhir),
            'tanda_bahaya_saran' => $this->triase->saran_tanda_bahaya($triase_terakhir, $observasi_terakhir),
            'triase_zona_bahaya' => $this->triase->zona_bahaya($observasi_terakhir),
            'pemeriksaan_rules' => $this->config->item('pemeriksaan_obstetri'),
            'lab' => $lab,
            'lab_rules' => $this->config->item('pemeriksaan_lab'),
            'pilihan_map' => $pilihan_map,
            'pilihan_penyakit' => $this->obstetri->pilihan('penyakit_hamil'),
            'pilihan_komplikasi' => $this->obstetri->pilihan('komplikasi_persalinan_nifas'),
            'pilihan_nifas' => $this->obstetri->pilihan('komplikasi_nifas'),
            'pilihan_kondisi_ibu' => $this->obstetri->pilihan('kondisi_ibu'),
            'kondisi_ibu' => $kondisi_ibu,
            'status_kondisi_ibu' => $this->obstetri->status_kondisi($patient, $kondisi_ibu),
            'riwayat_options' => $this->config->item('riwayat_options'),
            'luaran_tanpa_bayi' => $this->config->item('luaran_tanpa_bayi'),
            'jumlah_riwayat' => $this->obstetri->jumlah_riwayat($gpa),
            'max_gravida' => self::MAX_GRAVIDA,
            'diagnosis_options' => $this->stabilisasi->diagnosis_options($jenis_pasien),
            'diagnosis_kunjungan' => $diagnosis_kunjungan,
            'saran_diagnosis' => $saran_diagnosis,
            'esi_saran' => $esi_saran,
            'disposisi_esi' => $disposisi_esi,
            'ada_disposisi' => $ada_disposisi,
            'esi_levels' => $this->config->item('stabilisasi_esi_' . $jenis_pasien),
            'stabilisasi_items' => $stabilisasi_items,
            'pelaksanaan' => $pelaksanaan,
            'trigger_merah' => $trigger_merah,
            'stabilisasi_ringkasan' => $stabilisasi_ringkasan,
            'aturan_otomatis' => $aturan_otomatis,
            'red_flag' => $this->stabilisasi->red_flag($stabilisasi_items, $pelaksanaan, $aturan_otomatis),
            'stabilisasi_komponen' => $this->config->item($is_bayi ? 'stabilisasi_komponen_neonatal' : 'stabilisasi_komponen'),
            'stabilisasi_status' => $this->config->item('stabilisasi_status'),
            'stabilisasi_status_beralasan' => $this->config->item('stabilisasi_status_beralasan'),
            'form_state' => $form_state,
            'riwayat_akses' => $akses['rows'],
            'akses' => $akses,
            'penolakan' => $this->kunjungan->penolakan_aktif($id),
            'akses_berangkat' => $akses_berangkat,
            'petugas_options' => $petugas_options,
            'page_scripts' => $is_bayi
                ? [
                    'assets/web/rm-detail.js',
                    'assets/web/rm-neonatal.js',
                    'assets/web/rm-persalinan.js',
                    'assets/web/rm-perawatan.js',
                    'assets/web/sbar-salin.js'
                ]
                : ['assets/web/rm-detail.js']
        ]);
    }

    public function save_gpa($id = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id, 'edit');
        $id = (int) $patient['id_kunjungan'];

        $status_ibu = $this->input->post('status_ibu');
        $data = [
            'status_ibu' => 'hamil'
        ];
        $errors = [];

        // Halaman yang terbuka sebelum pembaruan belum mengirim status; saat itu semua ibu dianggap hamil.
        if ($status_ibu !== null) {
            if (in_array($status_ibu, ['hamil', 'pascasalin', 'pascakeguguran'], true)) {
                $data['status_ibu'] = $status_ibu;
            } else {
                $errors[] = 'Status ibu tidak valid.';
            }
        }

        foreach ($this->gpa_fields as $field => $label) {
            if ($field === 'gravida' && $data['status_ibu'] !== 'hamil') {
                $data['gravida'] = null;

                continue;
            }

            $value = $this->input->post($field);

            if (!is_string($value) || !preg_match('/^[0-9]{1,2}$/D', $value) || (int) $value > self::MAX_GRAVIDA) {
                $errors[] = $label . ' harus berupa angka 0–' . self::MAX_GRAVIDA . '.';
                $data[$field] = is_string($value) ? $value : '';

                continue;
            }

            $data[$field] = (int) $value;
        }

        if (!$errors) {
            $errors = $this->obstetri->validasi_gpa($data, self::MAX_GRAVIDA);
        }

        // Halaman yang terbuka sebelum pembaruan belum mengirim data kehamilan; nilai tersimpan dibiarkan.
        $kehamilan = [];
        if ($this->input->post('dasar_usia_kehamilan') !== null) {
            $kehamilan = $this->input_kehamilan();
            $errors = array_merge(
                $errors,
                $this->kehamilan->validasi($kehamilan, $patient['tgl_reg'])
            );
        }

        if ($errors) {
            $this->form_error($id, 'obstetri', $data + $kehamilan, $errors);

            return;
        }

        // HPL dan usia kehamilan selalu dihitung ulang di server agar tidak bergantung pada browser.
        $kolom_kehamilan = $kehamilan
            ? $this->kehamilan->kolom_simpan($kehamilan, $patient['tgl_reg'])
            : [];

        if (!$this->obstetri->save_gpa($id, $data, $kolom_kehamilan)) {
            $this->form_error($id, 'obstetri', $data + $kehamilan, ['Status obstetri gagal disimpan. Coba lagi.']);

            return;
        }

        $this->audit('ubah_gpa', $id);
        // Primigravida tidak punya riwayat kehamilan terdahulu, jadi tab riwayat dilewati.
        $this->lanjut_tab(
            $patient,
            'obstetri',
            'Status obstetri berhasil disimpan.',
            $this->obstetri->jumlah_riwayat($data) > 0 ? [] : ['riwayat']
        );
    }

    private function input_kehamilan()
    {
        $input = [];

        foreach (Kehamilan::FIELDS as $field) {
            $value = $this->input->post($field);

            if ($value !== null && !is_string($value)) {
                show_error('Format data tidak valid.', 400);
            }

            $input[$field] = $value;
        }

        return $this->kehamilan->ambil($input);
    }

    public function save_riwayat($id = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id, 'edit');
        $id = (int) $patient['id_kunjungan'];

        $gpa = $this->obstetri->find_gpa($id);
        $jumlah = $this->obstetri->jumlah_riwayat($gpa);

        if ($jumlah < 1) {
            $this->session->set_flashdata('error', 'Tidak ada riwayat kehamilan untuk dicatat. Periksa status obstetri terlebih dahulu.');
            $this->redirect_tab($id, 'obstetri');

            return;
        }

        $input = $this->input->post('riwayat');
        if (!is_array($input)) {
            show_error('Format data tidak valid.', 400);
        }

        $options = $this->config->item('riwayat_options');
        $tanpa_bayi = $this->config->item('luaran_tanpa_bayi');
        $pilihan_map = $this->obstetri->pilihan_map();
        $tahun_maks = (int) substr($patient['tgl_reg'] ?: date('Y-m-d'), 0, 4);

        $rows = [];
        $errors = [];

        for ($ke = 1; $ke <= $jumlah; $ke++) {
            $raw = isset($input[$ke]) && is_array($input[$ke]) ? $input[$ke] : [];
            $label = 'Kehamilan ke-' . $ke;
            $row = [];

            foreach ($options as $field => $choices) {
                $value = isset($raw[$field]) && is_string($raw[$field]) ? trim($raw[$field]) : '';

                if ($value !== '' && !isset($choices[$value])) {
                    $errors[] = $label . ': pilihan ' . str_replace('_', ' ', $field) . ' tidak valid.';
                    $value = '';
                }

                $row[$field] = $value === '' ? null : $value;
            }

            $tahun = isset($raw['tahun_persalinan']) && is_string($raw['tahun_persalinan'])
                ? trim($raw['tahun_persalinan'])
                : '';

            if ($tahun !== '' && (!preg_match('/^[0-9]{4}$/D', $tahun) || $tahun < 1950 || $tahun > $tahun_maks)) {
                $errors[] = $label . ': tahun persalinan harus antara 1950 dan ' . $tahun_maks . '.';
            }

            $row['tahun_persalinan'] = $tahun === '' ? null : (int) $tahun;

            $keterangan = isset($raw['keterangan']) && is_string($raw['keterangan'])
                ? trim($raw['keterangan'])
                : '';

            if (mb_strlen($keterangan) > 2000) {
                $errors[] = $label . ': keterangan maksimal 2000 karakter.';
            }

            $row['keterangan'] = $keterangan === '' ? null : $keterangan;

            // Data bayi tidak berlaku bila kehamilan tidak berakhir dengan persalinan.
            if (in_array($row['luaran'], $tanpa_bayi, true)) {
                $row['jenis_kelamin'] = null;
                $row['berat_lahir_kategori'] = null;
                $row['kondisi_bayi'] = null;
            }

            $row['kondisi'] = [];
            $kondisi = isset($raw['kondisi']) && is_array($raw['kondisi']) ? $raw['kondisi'] : [];

            foreach ($kondisi as $kode) {
                if (
                    !is_string($kode)
                    || !isset($pilihan_map[$kode])
                    || !in_array($pilihan_map[$kode]['kelompok'], $this->kelompok_riwayat, true)
                ) {
                    $errors[] = $label . ': pilihan penyakit/komplikasi tidak valid.';

                    continue;
                }

                $row['kondisi'][$kode] = $kode;
            }

            $row['kondisi'] = array_values($row['kondisi']);
            $rows[$ke] = $row;
        }

        if ($errors) {
            $this->form_error($id, 'riwayat', ['riwayat' => $rows], array_values(array_unique($errors)));

            return;
        }

        if (!$this->obstetri->save_riwayat($id, $rows)) {
            $this->form_error($id, 'riwayat', ['riwayat' => $rows], ['Riwayat kehamilan gagal disimpan. Coba lagi.']);

            return;
        }

        $this->audit('ubah_riwayat', $id);
        $this->lanjut_tab($patient, 'riwayat', 'Riwayat kehamilan berhasil disimpan.');
    }

    public function save_kondisi($id = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id, 'edit');
        $id = (int) $patient['id_kunjungan'];

        $kode_list = $this->input->post('kondisi');
        $catatan_list = $this->input->post('catatan');
        $kode_list = is_array($kode_list) ? $kode_list : [];
        $catatan_list = is_array($catatan_list) ? $catatan_list : [];

        $pilihan_map = $this->obstetri->pilihan_map();
        $items = [];
        $errors = [];

        foreach ($kode_list as $kode) {
            if (
                !is_string($kode)
                || !isset($pilihan_map[$kode])
                || $pilihan_map[$kode]['kelompok'] !== 'kondisi_ibu'
            ) {
                $errors[] = 'Pilihan kondisi medis tidak valid.';

                continue;
            }

            $catatan = isset($catatan_list[$kode]) && is_string($catatan_list[$kode])
                ? trim($catatan_list[$kode])
                : '';

            if (mb_strlen($catatan) > 255) {
                $errors[] = $pilihan_map[$kode]['label'] . ': catatan maksimal 255 karakter.';
            }

            // Contoh: alergi obat tidak berguna tanpa nama obat penyebabnya.
            if ((int) $pilihan_map[$kode]['wajib_catatan'] === 1 && $catatan === '') {
                $errors[] = $pilihan_map[$kode]['label'] . ': catatan wajib diisi.';
            }

            $items[$kode] = $catatan === '' ? null : $catatan;
        }

        $status_input = $this->input->post('status_kondisi');
        $status_input = is_array($status_input) ? $status_input : [];

        // Halaman yang terbuka sebelum pembaruan belum mengirim status, jadi dibaca dari centangnya.
        $status = $this->obstetri->status_kondisi([], $items);
        foreach (array_keys($status) as $bagian) {
            if (!isset($status_input[$bagian])) {
                continue;
            }

            if (!in_array($status_input[$bagian], ['belum', 'tidak_ada', 'ada'], true)) {
                $errors[] = 'Status kondisi medis tidak valid.';

                continue;
            }

            $status[$bagian] = $status_input[$bagian];
        }

        $errors = array_merge($errors, $this->obstetri->validasi_status_kondisi($status, $items));
        $form_data = [
            'kondisi' => $items,
            'status' => $status
        ];

        if ($errors) {
            $this->form_error($id, 'kondisi', $form_data, array_values(array_unique($errors)));

            return;
        }

        if (!$this->obstetri->save_kondisi_ibu($id, $items, $status)) {
            $this->form_error($id, 'kondisi', $form_data, ['Kondisi medis ibu gagal disimpan. Coba lagi.']);

            return;
        }

        $this->audit('ubah_kondisi', $id);
        $this->lanjut_tab($patient, 'kondisi', 'Kondisi medis ibu berhasil disimpan.');
    }

    public function save_vital($id = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id, 'observasi');
        $id = (int) $patient['id_kunjungan'];

        $rules = $this->meows->rules();
        $pilihan_pendukung = $this->config->item('observasi_pilihan');
        $data = [];
        $errors = [];

        $waktu = $this->input->post('waktu_observasi');
        $waktu = is_string($waktu) ? trim($waktu) : '';
        $waktu_obj = DateTime::createFromFormat('!Y-m-d\TH:i', $waktu);
        $data['waktu_observasi'] = $waktu;

        if (!$waktu_obj || $waktu_obj->format('Y-m-d\TH:i') !== $waktu) {
            $errors[] = 'Waktu observasi tidak valid.';
        } elseif ($waktu_obj->getTimestamp() > time() + self::TOLERANSI_WAKTU_DETIK) {
            $errors[] = 'Waktu observasi tidak boleh melebihi waktu sekarang.';
        }

        // Parameter MEOWS: angka divalidasi terhadap batas config, pilihan terhadap daftar config.
        foreach ($rules['parameter'] as $field => $parameter) {
            $raw = $this->input->post($field);
            $raw = is_string($raw) ? trim(str_replace(',', '.', $raw)) : '';

            if ($raw === '') {
                if ($parameter['wajib']) {
                    $errors[] = $parameter['label'] . ' wajib diisi.';
                }

                $data[$field] = null;

                continue;
            }

            if ($parameter['tipe'] === 'pilihan') {
                if (!isset($parameter['pilihan'][$raw])) {
                    $errors[] = $parameter['label'] . ': pilihan tidak valid.';
                }

                $data[$field] = $raw;

                continue;
            }

            $desimal = $parameter['step'] < 1 ? 1 : 0;
            $data[$field] = $raw;

            if (!$this->is_valid_number($raw, $parameter['min'], $parameter['max'])) {
                $errors[] = $parameter['label'] . ' harus angka ' . $parameter['min'] . '–' . $parameter['max'] . '.';

                continue;
            }

            $data[$field] = round((float) $raw, $desimal);
        }

        foreach ($this->observasi_angka as $field => list($label, $min, $max, $desimal)) {
            $raw = $this->input->post($field);
            $raw = is_string($raw) ? trim(str_replace(',', '.', $raw)) : '';
            $data[$field] = $raw === '' ? null : $raw;

            if ($raw !== '' && !$this->is_valid_number($raw, $min, $max)) {
                $errors[] = $label . ' harus angka ' . $min . '–' . $max . '.';

                continue;
            }

            if ($raw !== '') {
                $data[$field] = round((float) $raw, $desimal);
            }
        }

        foreach ($pilihan_pendukung as $field => $choices) {
            $raw = $this->input->post($field);
            $raw = is_string($raw) ? trim($raw) : '';

            if ($raw !== '' && !isset($choices[$raw])) {
                $errors[] = 'Pilihan ' . str_replace('_', ' ', $field) . ' tidak valid.';
            }

            $data[$field] = $raw === '' ? null : $raw;
        }

        // Tanda bahaya klinis: satu saja menjadikan observasi red trigger walau skor rendah.
        $tanda = $this->input->post('tanda_bahaya');
        $tanda = is_array($tanda) ? array_values(array_filter($tanda, 'is_string')) : [];
        $tanda_valid = $this->meows->tanda_bahaya($tanda);

        if (count($tanda_valid) !== count(array_unique($tanda))) {
            $errors[] = 'Pilihan tanda bahaya tidak valid.';
        }

        $data['tanda_bahaya'] = $tanda_valid ? implode(',', $tanda_valid) : null;

        // Lamanya his hanya bermakna bila ada kontraksi yang dihitung.
        if (
            $data['his_durasi'] !== null
            && ($data['his_per_10_menit'] === null || (int) $data['his_per_10_menit'] === 0)
        ) {
            $errors[] = 'Lamanya his hanya diisi bila frekuensi his lebih dari 0.';
        }

        // Catatan bebas untuk temuan atau kejadian di luar parameter terstruktur.
        $catatan = $this->input->post('catatan');
        $catatan = is_string($catatan) ? trim($catatan) : '';
        $data['catatan'] = $catatan === '' ? null : $catatan;

        if (mb_strlen($catatan) > self::MAKS_CATATAN_OBSERVASI) {
            $errors[] = 'Catatan / pemeriksaan lainnya maksimal ' . self::MAKS_CATATAN_OBSERVASI . ' karakter.';
        }

        if (
            !$errors
            && $data['td_sistolik_mmhg'] !== null
            && $data['td_diastolik_mmhg'] !== null
            && $data['td_diastolik_mmhg'] >= $data['td_sistolik_mmhg']
        ) {
            $errors[] = 'Tekanan darah diastolik harus lebih kecil dari sistolik.';
        }

        if ($errors) {
            $this->form_error($id, 'vital', $data, $errors);

            return;
        }

        // Skor disimpan bersama versi aturan agar hasil lama tetap dapat ditelusuri.
        $hasil = $this->meows->hitung($data);
        $data['waktu_observasi'] = $waktu_obj->format('Y-m-d H:i:00');
        $data['id_kunjungan'] = $id;
        $data['id_user_pencatat'] = (int) $this->web_user['id_user'];
        $data['meows_skor'] = $hasil['skor'];
        $data['meows_jumlah_merah'] = $hasil['jumlah_merah'];
        $data['meows_jumlah_kuning'] = $hasil['jumlah_kuning'];
        $data['meows_zona'] = $hasil['zona'];
        $data['meows_parameter_terisi'] = $hasil['terisi'];
        $data['meows_versi_aturan'] = $this->meows->versi();

        if ($data['kepala_masuk_panggul'] !== null) {
            $data['kepala_masuk_panggul'] = (int) $data['kepala_masuk_panggul'];
        }

        if (!$this->observasi->insert($data)) {
            $this->form_error($id, 'vital', $data, ['Observasi gagal disimpan. Coba lagi.']);

            return;
        }

        $this->audit('tambah_observasi', $id, 'MEOWS ' . $hasil['skor'] . ' zona ' . $hasil['zona']);

        // Observasi dicatat berulang selama pemantauan, jadi petugas tetap di tab ini untuk melihat
        // riwayat dan mencatat observasi berikutnya; pindah tahap lewat tombol Lanjut.
        $this->session->set_flashdata(
            'success',
            'Observasi tersimpan. MEOWS ' . $hasil['skor'] . ' (zona ' . $hasil['zona'] . ').'
        );
        $this->redirect_tab($id, 'vital');
    }

    public function delete_vital($id = '', $id_observasi = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id, 'edit');
        $id = (int) $patient['id_kunjungan'];

        if (
            !preg_match('/^[1-9][0-9]*$/D', (string) $id_observasi)
            || !$this->observasi->find($id, (int) $id_observasi)
        ) {
            show_404();
        }

        if ($this->observasi->delete($id, (int) $id_observasi)) {
            $this->audit('hapus_observasi', $id, 'ID observasi ' . (int) $id_observasi);
            $this->session->set_flashdata('success', 'Observasi berhasil dihapus.');
        } else {
            $this->session->set_flashdata('error', 'Observasi gagal dihapus.');
        }

        $this->redirect_tab($id, 'vital');
    }

    public function save_triase($id = '')
    {
        $this->require_post();
        // Triase ulang tetap boleh selama observasi boleh ditambah (kondisi dapat berubah).
        $patient = $this->load_patient($id, 'observasi');
        $id = (int) $patient['id_kunjungan'];

        $rules = $this->triase->rules();
        $errors = [];

        $waktu = $this->input->post('waktu_triase');
        $waktu = is_string($waktu) ? trim($waktu) : '';
        $waktu_obj = DateTime::createFromFormat('!Y-m-d\TH:i', $waktu);

        if (!$waktu_obj || $waktu_obj->format('Y-m-d\TH:i') !== $waktu) {
            $errors[] = 'Waktu triase tidak valid.';
        } elseif ($waktu_obj->getTimestamp() > time() + self::TOLERANSI_WAKTU_DETIK) {
            $errors[] = 'Waktu triase tidak boleh melebihi waktu sekarang.';
        }

        $terpilih = [];
        foreach (array_keys($rules['titik']) as $titik) {
            $raw = $this->input->post('kriteria_' . $titik);
            $raw = is_array($raw) ? array_values(array_filter($raw, 'is_string')) : [];
            $terpilih[$titik] = $this->triase->kriteria($titik, $raw);

            if (count($terpilih[$titik]) !== count(array_unique($raw))) {
                $errors[] = 'Pilihan kriteria titik ' . strtoupper($titik) . ' tidak valid.';
            }
        }

        // Zona bahaya dihitung ulang di server dari observasi terakhir, bukan dipercaya dari browser.
        $observasi = $this->observasi->listing($id, 1);
        $zona_bahaya = $this->triase->zona_bahaya($observasi ? $observasi[0] : null);
        $naik_d = $this->input->post('naik_d') === '1';

        $hasil = $this->triase->hitung($terpilih, $zona_bahaya, $naik_d);

        // Level boleh ditetapkan berbeda dari usulan, tetapi alasannya wajib tercatat.
        $level_akhir = $this->input->post('level_akhir');
        $level_akhir = is_string($level_akhir) && $level_akhir !== '' ? $level_akhir : (string) $hasil['level'];
        $alasan = $this->input->post('alasan_ubah');
        $alasan = is_string($alasan) ? trim($alasan) : '';

        if (!isset($rules['level'][(int) $level_akhir]) || !ctype_digit($level_akhir)) {
            $errors[] = 'Level triase tidak valid.';
        } elseif ((int) $level_akhir !== $hasil['level'] && $alasan === '') {
            $errors[] = 'Alasan wajib diisi bila level berbeda dari usulan sistem (ESI ' . $hasil['level'] . ').';
        }

        if (mb_strlen($alasan) > 500) {
            $errors[] = 'Alasan maksimal 500 karakter.';
        }

        $state = [
            'waktu_triase' => $waktu,
            'kriteria_a' => implode(',', $terpilih['a']),
            'kriteria_b' => implode(',', $terpilih['b']),
            'kriteria_c' => implode(',', $terpilih['c']),
            'naik_d' => $naik_d ? 1 : 0,
            'level_akhir' => $level_akhir,
            'alasan_ubah' => $alasan
        ];

        if ($errors) {
            $this->form_error($id, 'triase', $state, array_values(array_unique($errors)));

            return;
        }

        $data = [
            'id_kunjungan' => $id,
            'waktu_triase' => $waktu_obj->format('Y-m-d H:i:00'),
            'id_user_petugas' => (int) $this->web_user['id_user'],
            'kriteria_a' => $state['kriteria_a'] === '' ? null : $state['kriteria_a'],
            'kriteria_b' => $state['kriteria_b'] === '' ? null : $state['kriteria_b'],
            'kriteria_c' => $state['kriteria_c'] === '' ? null : $state['kriteria_c'],
            'zona_bahaya' => $zona_bahaya ? mb_substr(implode('; ', $zona_bahaya), 0, 255) : null,
            'naik_d' => $hasil['titik'] === 'D' ? 1 : 0,
            'level_usulan' => $hasil['level'],
            'level_akhir' => (int) $level_akhir,
            'alasan_ubah' => (int) $level_akhir !== $hasil['level'] ? $alasan : null,
            'rasional' => mb_substr($hasil['rasional'], 0, 500),
            'versi_aturan' => $this->triase->versi()
        ];

        if (!$this->triase_m->insert($data)) {
            $this->form_error($id, 'triase', $state, ['Triase gagal disimpan. Coba lagi.']);

            return;
        }

        $label = $rules['level'][(int) $level_akhir]['label'];
        $this->audit('tambah_triase', $id, $label . ((int) $level_akhir !== $hasil['level'] ? ' (usulan ESI ' . $hasil['level'] . ')' : ''));
        $this->lanjut_tab($patient, 'triase', 'Triase tersimpan: ' . $label . '.');
    }

    public function delete_triase($id = '', $id_triase = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id, 'edit');
        $id = (int) $patient['id_kunjungan'];

        if (
            !preg_match('/^[1-9][0-9]*$/D', (string) $id_triase)
            || !$this->triase_m->find($id, (int) $id_triase)
        ) {
            show_404();
        }

        if ($this->triase_m->delete($id, (int) $id_triase)) {
            $this->audit('hapus_triase', $id, 'ID triase ' . (int) $id_triase);
            $this->session->set_flashdata('success', 'Triase berhasil dihapus.');
        } else {
            $this->session->set_flashdata('error', 'Triase gagal dihapus.');
        }

        $this->redirect_tab($id, 'triase');
    }

    public function save_pemeriksaan($id = '')
    {
        $this->require_post();
        // Sama dengan observasi: pemeriksaan dalam perjalanan rujukan tetap boleh dicatat.
        $patient = $this->load_patient($id, 'observasi');
        $id = (int) $patient['id_kunjungan'];

        $rules = $this->config->item('pemeriksaan_obstetri');
        $data = [];
        $errors = [];

        $waktu = $this->input->post('waktu_pemeriksaan');
        $waktu = is_string($waktu) ? trim($waktu) : '';
        $waktu_obj = DateTime::createFromFormat('!Y-m-d\TH:i', $waktu);
        $data['waktu_pemeriksaan'] = $waktu;

        if (!$waktu_obj || $waktu_obj->format('Y-m-d\TH:i') !== $waktu) {
            $errors[] = 'Waktu pemeriksaan tidak valid.';
        } elseif ($waktu_obj->getTimestamp() > time() + self::TOLERANSI_WAKTU_DETIK) {
            $errors[] = 'Waktu pemeriksaan tidak boleh melebihi waktu sekarang.';
        }

        // Tahap 1: setiap isian divalidasi terhadap daftar pilihan atau batas angka di config.
        $fields = [];
        $field_bagian = [];

        foreach ($rules as $bagian => $definisi) {
            foreach ($definisi['kelompok'] as $kelompok) {
                foreach ($kelompok as $field => $parameter) {
                    $fields[$field] = $parameter;
                    $field_bagian[$field] = $bagian;
                }
            }
        }

        foreach ($fields as $field => $parameter) {
            $raw = $this->input->post($field);
            $raw = is_string($raw) ? trim($raw) : '';
            $data[$field] = $raw === '' ? null : $raw;

            if ($raw === '') {
                continue;
            }

            if ($parameter['tipe'] === 'pilihan') {
                if (!isset($parameter['pilihan'][$raw])) {
                    $errors[] = $parameter['label'] . ': pilihan tidak valid.';
                }

                continue;
            }

            if ($parameter['tipe'] === 'teks') {
                // Browser mengirim baris baru sebagai CRLF, padahal maxlength menghitungnya satu karakter.
                $data[$field] = str_replace("\r\n", "\n", $raw);

                if (mb_strlen($data[$field]) > $parameter['maks']) {
                    $errors[] = $parameter['label'] . ' maksimal ' . $parameter['maks'] . ' karakter.';
                }

                continue;
            }

            if ($parameter['tipe'] === 'waktu') {
                $isian_obj = DateTime::createFromFormat('!Y-m-d\TH:i', $raw);

                if (!$isian_obj || $isian_obj->format('Y-m-d\TH:i') !== $raw) {
                    $errors[] = $parameter['label'] . ' tidak valid.';
                } elseif ($waktu_obj && $isian_obj > $waktu_obj) {
                    $errors[] = $parameter['label'] . ' tidak boleh melewati waktu pemeriksaan.';
                }

                continue;
            }

            $angka = str_replace(',', '.', $raw);
            $bulat = $parameter['step'] >= 1;

            if (
                !$this->is_valid_number($angka, $parameter['min'], $parameter['max'])
                || ($bulat && !ctype_digit($angka))
            ) {
                $errors[] = $parameter['label'] . ' harus angka ' . ($bulat ? 'bulat ' : '')
                    . $parameter['min'] . '–' . $parameter['max'] . '.';

                continue;
            }

            $data[$field] = round((float) $angka, $bulat ? 0 : 1);
        }

        // Tahap 2: isian bersyarat, contoh warna ketuban hanya berlaku bila ketuban sudah pecah.
        foreach ($fields as $field => $parameter) {
            if (!isset($parameter['tampil_bila'])) {
                continue;
            }

            $berlaku = true;
            foreach ($parameter['tampil_bila'] as $acuan => $nilai_acuan) {
                if (!in_array($data[$acuan], $nilai_acuan, true)) {
                    $berlaku = false;
                }
            }

            if (!$berlaku) {
                $data[$field] = null;
            } elseif (!empty($parameter['wajib_bila_tampil']) && $data[$field] === null) {
                $errors[] = $parameter['label'] . ' wajib diisi.';
            }
        }

        // Tahap 3: kelengkapan dan konsistensi temuan klinis.
        $terisi = array_fill_keys(array_keys($rules), 0);

        foreach ($fields as $field => $parameter) {
            if ($data[$field] !== null && $field !== 'vt_indikasi') {
                $terisi[$field_bagian[$field]]++;
            }
        }

        if (array_sum($terisi) === 0) {
            $errors[] = 'Isi minimal satu data keluhan, his, Leopold, atau VT.';
        }

        if ($data['keluhan_sejak'] !== null && $data['keluhan_utama'] === null) {
            $errors[] = 'Keluhan wajib diisi bila waktu mulai keluhan dicatat.';
        }

        // Indikasi wajib dicatat karena VT adalah tindakan invasif.
        if ($terisi['vt'] > 0 && $data['vt_indikasi'] === null) {
            $errors[] = 'Indikasi VT wajib diisi bila VT dilakukan.';
        }

        if ($data['leopold2_kanan'] === 'punggung' && $data['leopold2_kiri'] === 'punggung') {
            $errors[] = 'Leopold II: punggung janin tidak mungkin teraba di sisi kanan dan kiri sekaligus.';
        }

        if (
            $data['leopold1_fundus'] !== null
            && $data['leopold1_fundus'] === $data['leopold3_terbawah']
        ) {
            $errors[] = 'Leopold I dan III: bagian di fundus dan bagian terbawah janin tidak boleh sama.';
        }

        if ($errors) {
            $this->form_error($id, 'pemeriksaan', $data, array_values(array_unique($errors)));

            return;
        }

        $data['waktu_pemeriksaan'] = $waktu_obj->format('Y-m-d H:i:00');
        $data['id_kunjungan'] = $id;
        $data['id_user_pemeriksa'] = (int) $this->web_user['id_user'];

        if (!$this->pemeriksaan->insert($data)) {
            $this->form_error($id, 'pemeriksaan', $data, ['Pemeriksaan gagal disimpan. Coba lagi.']);

            return;
        }

        $this->audit('tambah_pemeriksaan', $id);
        // Lab bersifat opsional dan ada di tab yang sama, jadi petugas diarahkan ke bagian lab dulu.
        $this->session->set_flashdata('success', 'Pemeriksaan berhasil disimpan. Isi hasil lab bila ada, atau lanjut ke stabilisasi.');
        redirect('web/rm/' . $id . '?tab=pemeriksaan#lab');
    }

    public function delete_pemeriksaan($id = '', $id_pemeriksaan = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id, 'edit');
        $id = (int) $patient['id_kunjungan'];

        if (
            !preg_match('/^[1-9][0-9]*$/D', (string) $id_pemeriksaan)
            || !$this->pemeriksaan->find($id, (int) $id_pemeriksaan)
        ) {
            show_404();
        }

        if ($this->pemeriksaan->delete($id, (int) $id_pemeriksaan)) {
            $this->audit('hapus_pemeriksaan', $id, 'ID pemeriksaan ' . (int) $id_pemeriksaan);
            $this->session->set_flashdata('success', 'Pemeriksaan berhasil dihapus.');
        } else {
            $this->session->set_flashdata('error', 'Pemeriksaan gagal dihapus.');
        }

        $this->redirect_tab($id, 'pemeriksaan');
    }

    /**
     * Hasil laboratorium yang sudah dilaksanakan. Setiap hasil opsional;
     * minimal satu hasil harus diisi agar catatan bermakna.
     */
    public function save_lab($id = '')
    {
        $this->require_post();
        // Sama dengan pemeriksaan: hasil lab dalam perjalanan rujukan tetap boleh dicatat.
        $patient = $this->load_patient($id, 'observasi');
        $id = (int) $patient['id_kunjungan'];

        $rules = $this->config->item('pemeriksaan_lab');

        // Penanda form: tab pemeriksaan memiliki dua form, isian gagal harus kembali ke form lab.
        $state = ['_form' => 'lab'];
        $data = [];
        $errors = [];

        $waktu = $this->input->post('waktu_lab');
        $waktu = is_string($waktu) ? trim($waktu) : '';
        $waktu_obj = DateTime::createFromFormat('!Y-m-d\TH:i', $waktu);
        $state['waktu_lab'] = $waktu;

        if (!$waktu_obj || $waktu_obj->format('Y-m-d\TH:i') !== $waktu) {
            $errors[] = 'Waktu pemeriksaan lab tidak valid.';
        } elseif ($waktu_obj->getTimestamp() > time() + self::TOLERANSI_WAKTU_DETIK) {
            $errors[] = 'Waktu pemeriksaan lab tidak boleh melebihi waktu sekarang.';
        }

        foreach ($rules as $field => $parameter) {
            $raw = $this->input->post($field);
            $raw = is_string($raw) ? trim(str_replace(',', '.', $raw)) : '';
            $state[$field] = $raw;
            $data[$field] = null;

            if ($raw === '') {
                continue;
            }

            if ($parameter['tipe'] === 'pilihan') {
                if (!isset($parameter['pilihan'][$raw])) {
                    $errors[] = $parameter['label'] . ': pilihan tidak valid.';

                    continue;
                }

                $data[$field] = $raw;

                continue;
            }

            $bulat = $parameter['step'] >= 1;

            if (
                !$this->is_valid_number($raw, $parameter['min'], $parameter['max'])
                || ($bulat && !ctype_digit($raw))
            ) {
                $errors[] = $parameter['label'] . ' harus angka ' . ($bulat ? 'bulat ' : '')
                    . $parameter['min'] . '–' . $parameter['max'] . ' ' . $parameter['satuan'] . '.';

                continue;
            }

            $data[$field] = round((float) $raw, $bulat ? 0 : 1);
        }

        if (!$errors && !array_filter($data, function ($nilai) {
            return $nilai !== null;
        })) {
            $errors[] = 'Isi minimal satu hasil laboratorium yang sudah diperiksa.';
        }

        if ($errors) {
            $this->form_error($id, 'pemeriksaan', $state, array_values(array_unique($errors)));

            return;
        }

        $data['waktu_pemeriksaan'] = $waktu_obj->format('Y-m-d H:i:00');
        $data['id_kunjungan'] = $id;
        $data['id_user_pemeriksa'] = (int) $this->web_user['id_user'];

        if (!$this->lab->insert($data)) {
            $this->form_error($id, 'pemeriksaan', $state, ['Hasil laboratorium gagal disimpan. Coba lagi.']);

            return;
        }

        $this->audit('tambah_lab', $id);
        $this->lanjut_tab($patient, 'pemeriksaan', 'Hasil laboratorium berhasil disimpan.');
    }

    public function delete_lab($id = '', $id_lab = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id, 'edit');
        $id = (int) $patient['id_kunjungan'];

        if (
            !preg_match('/^[1-9][0-9]*$/D', (string) $id_lab)
            || !$this->lab->find($id, (int) $id_lab)
        ) {
            show_404();
        }

        if ($this->lab->delete($id, (int) $id_lab)) {
            $this->audit('hapus_lab', $id, 'ID lab ' . (int) $id_lab);
            $this->session->set_flashdata('success', 'Hasil laboratorium berhasil dihapus.');
        } else {
            $this->session->set_flashdata('error', 'Hasil laboratorium gagal dihapus.');
        }

        $this->redirect_tab($id, 'pemeriksaan');
    }

    public function save_diagnosis($id = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id, 'edit');
        $id = (int) $patient['id_kunjungan'];

        $input = $this->input->post('diagnosis');
        $input = is_array($input) ? $input : [];

        // Protokol bayi hanya boleh dipilih untuk pasien bayi, begitu pula sebaliknya.
        $jenis_pasien = $patient['jenis'] === 'neonatal' ? 'neonatal' : 'maternal';
        $options = array_column($this->stabilisasi->diagnosis_options($jenis_pasien), null, 'id_diagnosis');
        $diagnosis_ids = [];

        foreach ($input as $value) {
            if (!is_string($value) || !ctype_digit($value) || !isset($options[(int) $value])) {
                show_error('Diagnosa tidak valid.', 400);
            }

            $diagnosis_ids[(int) $value] = (int) $value;
        }

        if (!$this->stabilisasi->save_diagnosis($id, array_values($diagnosis_ids), (int) $this->web_user['id_user'])) {
            $this->session->set_flashdata('error', 'Diagnosa kerja gagal disimpan. Coba lagi.');
        } else {
            $this->audit('ubah_diagnosis', $id);
            $this->session->set_flashdata('success', 'Diagnosa kerja berhasil disimpan.');
        }

        $this->redirect_tab($id, 'stabilisasi');
    }

    public function save_stabilisasi($id = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id, 'edit');
        $id = (int) $patient['id_kunjungan'];

        $items = $this->stabilisasi->items(array_keys($this->stabilisasi->diagnosis_kunjungan($id)), $id);
        if (!$items) {
            $this->session->set_flashdata('error', 'Pilih diagnosa kerja terlebih dahulu.');
            $this->redirect_tab($id, 'stabilisasi');

            return;
        }

        $input = $this->input->post('item');
        $input = is_array($input) ? $input : [];

        // Red flag hanya memiliki centang "Ditemukan", jadi diproses terpisah dari tindakan.
        $state_red_flag = [];
        $centang_red_flag = [];
        foreach ($items as $id_item => $item) {
            if ($item['komponen'] === 'red_flag' && isset($input[$id_item]['status'])) {
                $centang = $input[$id_item]['status'] === 'terpenuhi';
                $centang_red_flag[$id_item] = $centang;
                $state_red_flag[$id_item] = [
                    'status' => $centang ? 'terpenuhi' : 'belum'
                ];
            }
        }

        $rows_red_flag = $this->stabilisasi->perubahan_red_flag(
            $items,
            $this->stabilisasi->pelaksanaan($id),
            $centang_red_flag,
            (int) $this->web_user['id_user']
        );

        $items = array_filter($items, function ($item) {
            return $item['komponen'] !== 'red_flag';
        });

        $status_labels = $this->config->item('stabilisasi_status');
        $beralasan = $this->config->item('stabilisasi_status_beralasan');

        $state = [];
        $rows = [];
        $errors = [];

        foreach ($items as $id_item => $item) {
            $raw = isset($input[$id_item]) && is_array($input[$id_item]) ? $input[$id_item] : [];
            $value = function ($key) use ($raw) {
                return isset($raw[$key]) && is_string($raw[$key]) ? trim($raw[$key]) : '';
            };

            $label = mb_strimwidth($item['teks_standar'], 0, 60, '…');
            $status = $value('status') ?: 'belum';
            $detail = $value('detail_tindakan');
            $alasan = $value('alasan');
            $waktu = $value('waktu_pelaksanaan');

            $state[$id_item] = [
                'status' => $status,
                'detail_tindakan' => $detail,
                'alasan' => $alasan,
                'waktu_pelaksanaan' => $waktu
            ];

            // Status yang sah bergantung pada jenis butir; "tidak diperlukan" khusus butir opsional.
            $allowed = array_keys($status_labels[$item['jenis']]);
            if ($item['jenis'] === 'tindakan' && $item['sifat'] !== 'wajib') {
                $allowed[] = 'tidak_diperlukan';
            }

            if (!in_array($status, $allowed, true)) {
                $errors[] = $label . ': status tidak valid.';

                continue;
            }

            if (mb_strlen($detail) > 500) {
                $errors[] = $label . ': detail maksimal 500 karakter.';
            }

            if (mb_strlen($alasan) > 255) {
                $errors[] = $label . ': alasan maksimal 255 karakter.';
            }

            if (in_array($status, $beralasan, true) && $alasan === '') {
                $errors[] = $label . ': alasan wajib diisi.';
            }

            $waktu_db = null;
            if ($waktu !== '') {
                $waktu_obj = DateTime::createFromFormat('!Y-m-d\TH:i', $waktu);

                if (!$waktu_obj || $waktu_obj->format('Y-m-d\TH:i') !== $waktu) {
                    $errors[] = $label . ': waktu pelaksanaan tidak valid.';
                } elseif ($waktu_obj->getTimestamp() > time() + self::TOLERANSI_WAKTU_DETIK) {
                    $errors[] = $label . ': waktu pelaksanaan tidak boleh melebihi waktu sekarang.';
                } else {
                    $waktu_db = $waktu_obj->format('Y-m-d H:i:00');
                }
            } elseif ($status === 'dilakukan') {
                $errors[] = $label . ': waktu pelaksanaan wajib diisi.';
            }

            // Butir yang kembali ke "belum" tanpa catatan dihapus agar tidak tercatat sebagai pelaksanaan.
            $kosong = $status === 'belum' && $detail === '' && $alasan === '' && $waktu === '';
            $rows[$id_item] = $kosong ? null : [
                'status' => $status,
                'detail_tindakan' => $detail === '' ? null : $detail,
                'alasan' => $alasan === '' ? null : $alasan,
                'waktu_pelaksanaan' => $waktu_db,
                'id_user' => (int) $this->web_user['id_user']
            ];
        }

        // Anggota kelompok alternatif saling menggantikan (contoh loading MgSO4 IV atau IM),
        // jadi hanya satu yang boleh tercatat dilakukan/dalam proses.
        $alternatif_terpilih = [];
        foreach ($items as $id_item => $item) {
            if (
                $item['sifat'] === 'alternatif'
                && in_array($state[$id_item]['status'], ['dilakukan', 'dalam_proses'], true)
            ) {
                $alternatif_terpilih[$item['kelompok_alternatif']][] = mb_strimwidth($item['teks_standar'], 0, 60, '…');
            }
        }

        foreach ($alternatif_terpilih as $label_terpilih) {
            if (count($label_terpilih) > 1) {
                $errors[] = 'Pilih salah satu saja dari tindakan alternatif: ' . implode(' / ', $label_terpilih)
                    . '. Tandai yang lain "tidak diperlukan".';
            }
        }

        // Dosis berurutan: dosis ke-n hanya boleh dicatat setelah dosis ke-(n-1) dilakukan lebih dulu.
        foreach ($items as $id_item => $item) {
            if (
                $item['kelompok_dosis'] === null
                || (int) $item['dosis_ke'] < 2
                || $state[$id_item]['status'] !== 'dilakukan'
            ) {
                continue;
            }

            $sebelumnya = null;
            foreach ($items as $id_lain => $lain) {
                if (
                    $lain['kelompok_dosis'] === $item['kelompok_dosis']
                    && (int) $lain['dosis_ke'] === (int) $item['dosis_ke'] - 1
                ) {
                    $sebelumnya = $id_lain;
                }
            }

            if ($sebelumnya === null || $state[$sebelumnya]['status'] !== 'dilakukan') {
                $errors[] = mb_strimwidth($item['teks_standar'], 0, 60, '…') . ': dosis sebelumnya belum dicatat dilakukan.';
            } elseif ($state[$sebelumnya]['waktu_pelaksanaan'] > $state[$id_item]['waktu_pelaksanaan']) {
                $errors[] = mb_strimwidth($item['teks_standar'], 0, 60, '…') . ': waktu lebih awal dari dosis sebelumnya.';
            }
        }

        if ($errors) {
            $this->form_error($id, 'stabilisasi', ['item' => $state + $state_red_flag], array_values(array_unique($errors)));

            return;
        }

        if (!$this->stabilisasi->save_pelaksanaan($id, $rows + $rows_red_flag)) {
            $this->form_error($id, 'stabilisasi', ['item' => $state + $state_red_flag], ['Checklist stabilisasi gagal disimpan. Coba lagi.']);

            return;
        }

        $this->audit('ubah_stabilisasi', $id);
        $this->session->set_flashdata('success', 'Tindakan stabilisasi berhasil disimpan. Lanjut tetapkan disposisi ESI.');

        // Disposisi ESI berada di bawah checklist pada tab yang sama dan dihitung dari checklist tersimpan.
        redirect('web/rm/' . $id . '?tab=stabilisasi#disposisi');
    }

    /**
     * Disposisi triase ESI per protokol stabilisasi (ibu dan bayi). Saran dihitung ulang di server
     * dari checklist tersimpan agar tidak bergantung pada nilai yang dikirim browser.
     */
    public function save_disposisi_esi($id = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id, 'edit');
        $id = (int) $patient['id_kunjungan'];
        $jenis = $patient['jenis'] === 'neonatal' ? 'neonatal' : 'maternal';

        $items = $this->stabilisasi->items(array_keys($this->stabilisasi->diagnosis_kunjungan($id)), $id);
        if (!$this->stabilisasi->ada_kriteria_esi($items)) {
            $this->session->set_flashdata('error', 'Pilih protokol stabilisasi yang memiliki kriteria disposisi ESI terlebih dahulu.');
            $this->redirect_tab($id, 'stabilisasi');

            return;
        }

        // Konteks penilaian sama dengan yang ditampilkan di tab: data bayi atau observasi MEOWS ibu.
        $konteks = $jenis === 'neonatal'
            ? $this->stabilisasi->konteks_neonatal(
                $this->monitoring_bayi->listing($id),
                $this->persalinan_bayi->find($id),
                $this->persalinan_bayi->apgar($id),
                $this->diagnosis_bayi->find($id)
            )
            : $this->stabilisasi->konteks_maternal($this->observasi->listing($id));
        $saran = $this->stabilisasi->saran_esi(
            $items,
            $this->stabilisasi->pelaksanaan($id),
            $this->evaluasi_stabilisasi($items, $konteks, $jenis)
        );

        $level = $this->input->post('esi_level');
        $alasan = $this->input->post('alasan_beda');
        $alasan = is_string($alasan) ? trim($alasan) : '';
        $levels = $this->config->item('stabilisasi_esi_' . $jenis);
        $alasan_maks = $this->config->item('stabilisasi_esi_alasan_maks');

        $state = [
            'esi_level' => is_string($level) ? $level : '',
            'alasan_beda' => $alasan
        ];
        $errors = [];

        if (!is_string($level) || !ctype_digit($level) || !isset($levels[(int) $level])) {
            $errors[] = 'Pilih level ESI.';
        } elseif ($saran['level'] !== null && (int) $level !== $saran['level'] && $alasan === '') {
            $errors[] = 'Alasan wajib diisi karena level berbeda dari saran (ESI ' . $saran['level'] . ').';
        }

        if (mb_strlen($alasan) > $alasan_maks) {
            $errors[] = 'Alasan maksimal ' . $alasan_maks . ' karakter.';
        }

        if ($errors) {
            $this->form_error($id, 'stabilisasi', ['disposisi' => $state], $errors);

            return;
        }

        $data = [
            'esi_level_saran' => $saran['level'],
            'esi_level' => (int) $level,
            'alasan_beda' => $alasan === '' ? null : $alasan,
            'id_user' => (int) $this->web_user['id_user']
        ];

        if (!$this->stabilisasi->save_disposisi_esi($id, $data)) {
            $this->form_error($id, 'stabilisasi', ['disposisi' => $state], ['Disposisi ESI gagal disimpan. Coba lagi.']);

            return;
        }

        $this->audit('ubah_disposisi_esi', $id, 'ESI ' . (int) $level);
        // Untuk ibu, disposisi adalah tahap terakhir sebelum tombol Kirim rujukan.
        $this->lanjut_tab(
            $patient,
            'stabilisasi',
            'Disposisi ESI ' . ($jenis === 'neonatal' ? 'bayi' : 'ibu') . ' berhasil disimpan.'
                . ($jenis === 'neonatal' ? '' : ' Periksa kembali data, lalu tekan Kirim rujukan.')
        );
    }

    /**
     * Penilaian otomatis butir stabilisasi.
     *
     * @param array $konteks hasil konteks_maternal() atau konteks_neonatal()
     * @param string $jenis maternal | neonatal
     * @return array [id_item => hasil penilaian atau null]
     */
    private function evaluasi_stabilisasi(array $items, array $konteks, $jenis)
    {
        $hasil = [];

        foreach ($items as $id_item => $item) {
            $hasil[$id_item] = $this->stabilisasi->evaluasi_aturan($item['kode_aturan'], $konteks, $jenis);
        }

        return $hasil;
    }

    private function is_valid_number($value, $min, $max)
    {
        return preg_match('/^[0-9]{1,4}(\.[0-9]{1,2})?$/D', $value) === 1
            && (float) $value >= $min
            && (float) $value <= $max;
    }

    public function kirim($id = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id);
        $id = (int) $patient['id_kunjungan'];

        if (!$this->akses->can_send($patient)) {
            $this->session->set_flashdata('error', 'Rujukan ini tidak dapat dikirim.');
            $this->redirect_tab($id, 'identitas');

            return;
        }

        // Tanpa tujuan yang jelas, rujukan tidak akan muncul di faskes mana pun.
        if (!$patient['id_faskes_tujuan'] || !$patient['id_faskes_perujuk']) {
            $this->session->set_flashdata('error', 'Lengkapi faskes perujuk dan faskes tujuan di identitas pasien sebelum mengirim.');
            $this->redirect_tab($id, 'identitas');

            return;
        }

        // Tujuan bisa dinonaktifkan admin setelah draf disimpan; rujukan tidak boleh terkirim ke sana.
        if (!$this->kunjungan->faskes_is_active((int) $patient['id_faskes_tujuan'])) {
            $this->session->set_flashdata('error', $patient['nama_faskes_tujuan'] . ' sedang tidak aktif. Ganti faskes tujuan di identitas pasien sebelum mengirim.');
            $this->redirect_tab($id, 'identitas');

            return;
        }

        // Diagnosis utama adalah alasan rujukan bayi; tanpa itu RS tujuan tidak dapat menyiapkan layanan.
        if ($patient['jenis'] === 'neonatal' && !isset($this->diagnosis_bayi->diagnosis($id)[0])) {
            $this->session->set_flashdata('error', 'Isi diagnosis utama bayi (ICD-10) sebelum mengirim rujukan.');
            $this->redirect_tab($id, 'penyulit');

            return;
        }

        // Data terkunci setelah dikirim, sehingga disposisi ESI protokol harus ditetapkan lebih dulu;
        // tanpa itu lembar rujukan selamanya tertulis "belum ditetapkan".
        $items = $this->stabilisasi->items(array_keys($this->stabilisasi->diagnosis_kunjungan($id)), $id);
        if (
            $this->stabilisasi->ada_kriteria_esi($items)
            && !$this->stabilisasi->disposisi_esi($id)
        ) {
            $this->session->set_flashdata('error', 'Tetapkan disposisi triase ESI di tab Stabilisasi & disposisi ESI sebelum mengirim rujukan.');
            $this->redirect_tab($id, 'stabilisasi');

            return;
        }

        $berhasil = $this->kunjungan->ubah_status($id, 'draf', [
            'status_rujukan' => 'dikirim',
            'waktu_dikirim' => date('Y-m-d H:i:s'),
            'id_user_pengirim' => (int) $this->web_user['id_user']
        ]);

        if ($berhasil) {
            // Penolakan sebelumnya dianggap selesai ditindaklanjuti karena rujukan sudah dikirim ulang.
            $this->kunjungan->tutup_penolakan($id);
            $this->audit('kirim', $id, 'Ke ' . $patient['nama_faskes_tujuan']);

            $this->load->library('notifikasi_rujukan');
            $this->notifikasi_rujukan->kirim_baru($id, (int) $patient['id_faskes_tujuan']);
        }

        $this->session->set_flashdata(
            $berhasil ? 'success' : 'error',
            $berhasil
                ? 'Rujukan dikirim ke ' . $patient['nama_faskes_tujuan'] . '. Data terkunci; observasi masih dapat ditambahkan.'
                : 'Rujukan gagal dikirim. Muat ulang halaman dan coba lagi.'
        );
        $this->redirect_tab($id, 'identitas');
    }

    /**
     * Ringkasan rujukan (SBAR) dalam PDF; ?unduh=1 untuk mengunduh, selain itu dibuka di browser.
     */
    public function pdf($id = '')
    {
        $patient = $this->load_patient($id);
        $is_bayi = $patient['jenis'] === 'neonatal';

        // Bayi memakai lembar rujukan neonatus; template yang sama juga menjadi pratinjau HTML.
        if ($is_bayi) {
            $this->load->library('ringkasan_neonatal');
            $data = $this->ringkasan_neonatal->build($patient);
            $view = 'web/pdf/ringkasan_neonatal';
            $judul = 'Lembar rujukan neonatus ';
        } else {
            $this->load->library('ringkasan_rujukan');
            $data = $this->ringkasan_rujukan->build($patient);
            $view = 'web/pdf/ringkasan_rujukan';
            $judul = 'Ringkasan rujukan ';
        }

        $data['patient'] = $patient;
        $data['dicetak_oleh'] = $this->web_user['nama'] ?: $this->web_user['username'];

        // Pratinjau di tab Lembar rujukan: HTML biasa tanpa render PDF. Tidak diaudit tersendiri
        // karena membuka tab rekam medis sudah tercatat sebagai lihat_rm.
        if ($is_bayi && $this->input->get('html') === '1') {
            $data['mode'] = 'html';
            $this->output
                ->set_content_type('text/html', 'UTF-8')
                ->set_header('X-Frame-Options: SAMEORIGIN')
                ->set_output($this->load->view($view, $data, true));

            return;
        }

        $data['mode'] = 'pdf';
        $html = $this->load->view($view, $data, true);
        $this->audit($this->input->get('unduh') === '1' ? 'unduh_pdf' : 'lihat_pdf', (int) $patient['id_kunjungan']);

        $cache = APPPATH . 'cache/dompdf';
        if (!is_dir($cache)) {
            mkdir($cache, 0775, true);
        }

        $options = new \Dompdf\Options();
        // Sumber eksternal dimatikan: dokumen hanya boleh berisi data dari aplikasi ini.
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('fontCache', $cache);
        $options->set('tempDir', $cache);
        $options->set('chroot', FCPATH);

        // Peringatan deprecated dompdf di PHP terbaru tidak boleh tercetak ke dalam berkas PDF.
        $level = error_reporting();
        error_reporting($level & ~E_DEPRECATED & ~E_USER_DEPRECATED);

        try {
            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            $canvas = $dompdf->getCanvas();
            $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
            $canvas->page_text(40, 815, 'EMNIRA · ' . $judul . $patient['nama'], $font, 7, [0.48, 0.55, 0.6]);
            $canvas->page_text(500, 815, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 7, [0.48, 0.55, 0.6]);

            $pdf = $dompdf->output();
        } finally {
            error_reporting($level);
        }

        $slug = trim(preg_replace('/[^A-Za-z0-9]+/', '-', $patient['nama'] ?: 'pasien'), '-');
        $nama_file = ($is_bayi ? 'Rujukan-Neonatus-' : 'Rujukan-') . preg_replace('/[^A-Za-z0-9]+/', '', (string) $patient['no_rm']) . '-' . $slug . '-' . date('Ymd') . '.pdf';
        $disposisi = $this->input->get('unduh') === '1' ? 'attachment' : 'inline';

        $this->output
            ->set_content_type('application/pdf')
            ->set_header('Content-Disposition: ' . $disposisi . '; filename="' . $nama_file . '"')
            ->set_output($pdf);
    }

    public function batal_kirim($id = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id);
        $id = (int) $patient['id_kunjungan'];

        // Pembatalan hanya sah selama faskes tujuan belum menerima.
        $berhasil = $this->akses->can_cancel_send($patient)
            && $this->kunjungan->ubah_status($id, 'dikirim', [
                'status_rujukan' => 'draf',
                'waktu_dikirim' => null,
                'id_user_pengirim' => null
            ]);

        if ($berhasil) {
            $this->audit('batal_kirim', $id);
        }

        $this->session->set_flashdata(
            $berhasil ? 'success' : 'error',
            $berhasil
                ? 'Pengiriman dibatalkan; data dapat diubah kembali.'
                : 'Pengiriman tidak dapat dibatalkan karena rujukan sudah diterima faskes tujuan.'
        );
        $this->redirect_tab($id, 'identitas');
    }

    /**
     * Perujuk mencatat waktu pasien berangkat setelah rujukan diterima faskes tujuan.
     */
    public function berangkat($id = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id);
        $id = (int) $patient['id_kunjungan'];

        if (!$this->akses->can_record_departure($patient)) {
            $this->session->set_flashdata('error', 'Waktu berangkat hanya dapat dicatat setelah rujukan diterima dan sebelum pasien tiba.');
            $this->redirect_tab($id, 'identitas');

            return;
        }

        $waktu = $this->input->post('waktu_berangkat');
        $waktu = is_string($waktu) ? trim($waktu) : '';
        $waktu_obj = DateTime::createFromFormat('!Y-m-d\TH:i', $waktu);

        $error = null;
        if (!$waktu_obj || $waktu_obj->format('Y-m-d\TH:i') !== $waktu) {
            $error = 'Waktu berangkat tidak valid.';
        } elseif ($waktu_obj->getTimestamp() > time() + self::TOLERANSI_WAKTU_DETIK) {
            $error = 'Waktu berangkat tidak boleh melebihi waktu sekarang.';
        } elseif ($waktu_obj->getTimestamp() < strtotime(substr($patient['waktu_dikirim'], 0, 16))) {
            // Input hanya sampai menit, jadi pembanding juga dibulatkan ke menit pengiriman.
            $error = 'Waktu berangkat tidak boleh sebelum rujukan dikirim.';
        }

        if ($error) {
            $this->session->set_flashdata('error', $error);
            $this->redirect_tab($id, 'identitas');

            return;
        }

        // Pendamping opsional, tetapi penting untuk serah terima di RS tujuan.
        $pendamping = [];
        foreach ($this->pendamping_fields as $field => list($label, $maks)) {
            $nilai = $this->input->post($field);
            $nilai = is_string($nilai) ? trim($nilai) : '';

            if (mb_strlen($nilai) > $maks) {
                $this->session->set_flashdata('error', $label . ' maksimal ' . $maks . ' karakter.');
                $this->redirect_tab($id, 'identitas');

                return;
            }

            $pendamping[$field] = $nilai === '' ? null : $nilai;
        }

        $berhasil = $this->kunjungan->catat_berangkat(
            $id,
            $waktu_obj->format('Y-m-d H:i:00'),
            (int) $this->web_user['id_user'],
            $pendamping
        );

        if ($berhasil) {
            $this->audit('berangkat', $id);
        }

        $this->session->set_flashdata(
            $berhasil ? 'success' : 'error',
            $berhasil ? 'Waktu pasien berangkat tercatat.' : 'Waktu berangkat gagal dicatat; muat ulang halaman.'
        );
        $this->redirect_tab($id, 'identitas');
    }

    /**
     * Riwayat persalinan dan antropometri bayi. Semua isian opsional; satu form untuk seluruh tab.
     */
    public function save_persalinan($id = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id, 'edit');
        $id = (int) $patient['id_kunjungan'];

        $rules = $this->persalinan_bayi->rules();
        $lahir = $patient['waktu_lahir'] ? strtotime(substr($patient['waktu_lahir'], 0, 16)) : null;
        $state = [];
        $data = [];
        $errors = [];

        $teks = function ($field) {
            $raw = $this->input->post($field);

            return is_string($raw) ? trim($raw) : '';
        };

        // Format sama seperti rekam medis ibu: GxPxAx saat hamil, PxAx setelah melahirkan.
        $gravida = strtoupper($teks('gravida_ibu'));
        $state['gravida_ibu'] = $gravida;
        $data['gravida_ibu'] = $gravida === '' ? null : $gravida;

        if ($gravida !== '' && !preg_match('/^(G[0-9]{1,2})?P[0-9]{1,2}A[0-9]{1,2}$/D', $gravida)) {
            $errors[] = 'Status gravida ibu harus berformat PxAx atau GxPxAx, contoh P1A0 atau G2P1A0.';
        }

        foreach ($rules['pilihan'] as $field => $pilihan) {
            $raw = $teks($field);
            $state[$field] = $raw;
            $data[$field] = $raw === '' ? null : $raw;

            if ($raw !== '' && !isset($pilihan['opsi'][$raw])) {
                $errors[] = $pilihan['label'] . ': pilihan tidak valid.';
            }
        }

        foreach ($rules['skrining'] as $field => $skrining) {
            $raw = $teks($field);
            $state[$field] = $raw;
            $data[$field] = $raw === '' ? null : $raw;

            if ($raw !== '' && !isset($rules['skrining_hasil'][$raw])) {
                $errors[] = 'Skrining ' . $skrining['label'] . ': pilihan tidak valid.';
            }
        }

        $penyerta = $this->checklist('tindakan_penyerta', $rules['tindakan_penyerta'], null, 'tindakan penyerta', $errors);
        $state['tindakan_penyerta'] = $penyerta;
        $data['tindakan_penyerta'] = $penyerta ? implode(',', $penyerta) : null;

        // Uraian "lainnya" hanya berarti bila pilihan Lainnya dicentang, dan sebaliknya.
        $penyerta_lain = $teks('tindakan_penyerta_lain');
        $state['tindakan_penyerta_lain'] = $penyerta_lain;
        $data['tindakan_penyerta_lain'] = $penyerta_lain === '' ? null : $penyerta_lain;
        $ada_lainnya = in_array('lainnya', $penyerta, true);

        if ($ada_lainnya && $penyerta_lain === '') {
            $errors[] = 'Tuliskan tindakan penyerta lainnya.';
        } elseif (!$ada_lainnya && $penyerta_lain !== '') {
            $errors[] = 'Centang "Lainnya" bila mengisi tindakan penyerta lain.';
        } elseif (mb_strlen($penyerta_lain) > $rules['tindakan_penyerta_lain_maks']) {
            $errors[] = 'Tindakan penyerta lainnya maksimal ' . $rules['tindakan_penyerta_lain_maks'] . ' karakter.';
        }

        // Ketuban pecah terjadi sebelum atau saat bayi lahir, sehingga tidak boleh setelah waktu lahir.
        $ketuban = $teks('waktu_ketuban_pecah');
        $state['waktu_ketuban_pecah'] = $ketuban;
        $data['waktu_ketuban_pecah'] = null;

        if ($ketuban !== '') {
            $ketuban_obj = DateTime::createFromFormat('!Y-m-d\TH:i', $ketuban);

            if (!$ketuban_obj || $ketuban_obj->format('Y-m-d\TH:i') !== $ketuban) {
                $errors[] = 'Waktu ketuban pecah tidak valid.';
            } elseif ($ketuban_obj->getTimestamp() > time() + self::TOLERANSI_WAKTU_DETIK) {
                $errors[] = 'Waktu ketuban pecah tidak boleh melebihi waktu sekarang.';
            } elseif ($lahir && $ketuban_obj->getTimestamp() > $lahir) {
                $errors[] = 'Waktu ketuban pecah tidak boleh setelah bayi lahir.';
            } else {
                $data['waktu_ketuban_pecah'] = $ketuban_obj->format('Y-m-d H:i:00');
            }
        }

        foreach ($rules['angka'] as $field => $parameter) {
            $raw = str_replace(',', '.', $teks($field));
            $state[$field] = $raw;
            $data[$field] = null;

            if ($raw === '') {
                continue;
            }

            $bulat = $parameter['step'] >= 1;

            if (
                !$this->is_valid_number($raw, $parameter['min'], $parameter['max'])
                || ($bulat && !ctype_digit($raw))
            ) {
                $errors[] = $parameter['label'] . ' harus angka ' . ($bulat ? 'bulat ' : '')
                    . $parameter['min'] . '–' . $parameter['max'] . ' ' . $parameter['satuan'] . '.';

                continue;
            }

            $data[$field] = round((float) $raw, $bulat ? 0 : 1);
        }

        if ($errors) {
            $this->form_error($id, 'persalinan', $state, array_values(array_unique($errors)));

            return;
        }

        $data['id_user_pencatat'] = (int) $this->web_user['id_user'];

        if (!$this->persalinan_bayi->simpan($id, $data)) {
            $this->form_error($id, 'persalinan', $state, ['Data persalinan bayi gagal disimpan. Coba lagi.']);

            return;
        }

        $this->audit(
            'ubah_persalinan_bayi',
            $id,
            $data['bb_gram'] !== null ? 'BB ' . (int) $data['bb_gram'] . ' g' : null
        );
        $this->lanjut_tab($patient, 'persalinan', 'Data persalinan dan antropometri bayi berhasil disimpan.');
    }

    /**
     * Skor APGAR per menit dan tahapan resusitasi saat lahir.
     * Setiap menit diisi lengkap (lima kriteria) atau dikosongkan; menit kosong ikut terhapus.
     */
    public function save_apgar($id = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id, 'edit');
        $id = (int) $patient['id_kunjungan'];

        $rules = $this->persalinan_bayi->rules();
        $state = [
            'apgar' => []
        ];
        $rows = [];
        $errors = [];

        $input = $this->input->post('apgar');
        $input = is_array($input) ? $input : [];

        foreach ($rules['apgar_menit'] as $menit) {
            $raw = isset($input[$menit]) && is_array($input[$menit]) ? $input[$menit] : [];
            $row = [
                'menit' => $menit
            ];
            $terisi = 0;

            foreach ($rules['apgar'] as $field => $kriteria) {
                $nilai = isset($raw[$field]) && is_string($raw[$field]) ? trim($raw[$field]) : '';
                $state['apgar'][$menit][$field] = $nilai;

                if ($nilai === '') {
                    continue;
                }

                if (!in_array($nilai, ['0', '1', '2'], true)) {
                    $errors[] = 'APGAR menit ke-' . $menit . ' ' . $kriteria['label'] . ': pilihan skor tidak valid.';

                    continue;
                }

                $row[$field] = (int) $nilai;
                $terisi++;
            }

            if ($terisi === 0) {
                continue;
            }

            // Skor sebagian akan tampak lebih rendah dari kenyataan, jadi harus lengkap.
            if ($terisi < count($rules['apgar'])) {
                $errors[] = 'APGAR menit ke-' . $menit . ': lengkapi kelima kriteria atau kosongkan semuanya.';

                continue;
            }

            $row['skor'] = $this->persalinan_bayi->hitung_apgar($row)['skor'];
            $rows[] = $row;
        }

        $resusitasi = $this->checklist(
            'resusitasi',
            $rules['resusitasi'],
            $rules['resusitasi_tunggal'],
            'resusitasi',
            $errors
        );
        $state['resusitasi'] = $resusitasi;

        if ($errors) {
            $this->form_error($id, 'apgar', $state, array_values(array_unique($errors)));

            return;
        }

        $persalinan = [
            'resusitasi' => $resusitasi ? implode(',', $resusitasi) : null,
            'id_user_pencatat' => (int) $this->web_user['id_user']
        ];

        if (!$this->persalinan_bayi->simpan_apgar($id, $rows, $persalinan)) {
            $this->form_error($id, 'apgar', $state, ['APGAR dan resusitasi gagal disimpan. Coba lagi.']);

            return;
        }

        $ringkasan = array_map(function ($row) {
            return 'menit ' . $row['menit'] . ': ' . $row['skor'];
        }, $rows);

        $this->audit('ubah_apgar_bayi', $id, $ringkasan ? 'APGAR ' . implode(', ', $ringkasan) : null);
        $this->lanjut_tab($patient, 'apgar', 'APGAR dan resusitasi bayi berhasil disimpan.');
    }

    /**
     * Checklist penyulit kehamilan & persalinan, klasifikasi lahir, dan diagnosis rujukan ICD-10 bayi.
     * Semua isian boleh disimpan bertahap; diagnosis utama baru diwajibkan saat rujukan dikirim.
     */
    public function save_penyulit($id = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id, 'edit');
        $id = (int) $patient['id_kunjungan'];

        $rules = $this->diagnosis_bayi->rules();
        $state = [];
        $data = [];
        $errors = [];

        $teks = function ($field) {
            $raw = $this->input->post($field);

            return is_string($raw) ? trim($raw) : '';
        };

        foreach ($rules['penyulit'] as $kategori => $definisi) {
            $field = 'penyulit_' . $kategori;
            $valid = $this->checklist($field, $definisi['opsi'], $definisi['tunggal'], mb_strtolower($definisi['label']), $errors);
            $state[$field] = $valid;
            $data[$field] = $valid ? implode(',', $valid) : null;
        }

        // Isian pelengkap hanya berarti bila pilihan pemicunya dicentang, dan sebaliknya wajib diisi.
        foreach ($rules['pelengkap'] as $field => $pelengkap) {
            $raw = $teks($field);
            $state[$field] = $raw;
            $data[$field] = null;

            $label_opsi = $rules['penyulit'][$pelengkap['kategori']]['opsi'][$pelengkap['opsi']];
            $dicentang = in_array($pelengkap['opsi'], $state['penyulit_' . $pelengkap['kategori']], true);

            if (!$dicentang) {
                if ($raw !== '') {
                    $errors[] = 'Centang "' . $label_opsi . '" bila mengisi ' . mb_strtolower($pelengkap['label']) . '.';
                }

                continue;
            }

            if ($raw === '') {
                $errors[] = $pelengkap['label'] . ' wajib diisi bila "' . $label_opsi . '" dicentang.';

                continue;
            }

            if (isset($pelengkap['min'])) {
                if (!ctype_digit($raw) || (int) $raw < $pelengkap['min'] || (int) $raw > $pelengkap['max']) {
                    $errors[] = $pelengkap['label'] . ' harus angka ' . $pelengkap['min'] . '–' . $pelengkap['max'] . '.';

                    continue;
                }

                $data[$field] = (int) $raw;

                continue;
            }

            if (mb_strlen($raw) > $pelengkap['maks']) {
                $errors[] = $pelengkap['label'] . ' maksimal ' . $pelengkap['maks'] . ' karakter.';

                continue;
            }

            $data[$field] = $raw;
        }

        foreach ($rules['klasifikasi'] as $field => $klasifikasi) {
            $raw = $teks($field);
            $state[$field] = $raw;
            $data[$field] = $raw === '' ? null : $raw;

            if ($raw !== '' && !isset($klasifikasi['opsi'][$raw])) {
                $errors[] = $klasifikasi['label'] . ': pilihan tidak valid.';
            }
        }

        // Diagnosis: satu utama dan beberapa penyerta, tanpa kode ganda.
        $utama = $teks('diagnosis_utama');
        $penyerta = $this->input->post('diagnosis_penyerta');
        $penyerta = is_array($penyerta) ? array_slice($penyerta, 0, $rules['diagnosis_penyerta_maks']) : [];
        $penyerta = array_map(function ($kode) {
            return is_string($kode) ? trim($kode) : '';
        }, $penyerta);

        $state['diagnosis_utama'] = $utama;
        $state['diagnosis_penyerta'] = $penyerta;

        $diagnosis = [];
        foreach (array_merge([$utama], $penyerta) as $kode) {
            if ($kode === '') {
                continue;
            }

            if ($this->diagnosis_bayi->icd10_label($kode) === null) {
                $errors[] = 'Kode diagnosis ' . $kode . ' tidak tersedia dalam daftar.';
            } elseif (in_array($kode, $diagnosis, true)) {
                $errors[] = 'Diagnosis ' . $kode . ' dipilih lebih dari sekali.';
            } else {
                $diagnosis[] = $kode;
            }
        }

        if ($utama === '' && array_filter($penyerta, 'strlen')) {
            $errors[] = 'Pilih diagnosis utama sebelum mengisi diagnosis penyerta.';
        }

        if ($errors) {
            $this->form_error($id, 'penyulit', $state, array_values(array_unique($errors)));

            return;
        }

        $data['id_user_pencatat'] = (int) $this->web_user['id_user'];

        // Urutan 0 = diagnosis utama, 1 dst. = penyerta tanpa celah urutan.
        if (!$this->diagnosis_bayi->simpan($id, $data, $diagnosis)) {
            $this->form_error($id, 'penyulit', $state, ['Penyulit dan diagnosis bayi gagal disimpan. Coba lagi.']);

            return;
        }

        $this->audit('ubah_penyulit_bayi', $id, $diagnosis ? 'Diagnosis ' . implode(', ', $diagnosis) : null);
        $this->lanjut_tab($patient, 'penyulit', 'Penyulit, klasifikasi lahir, dan diagnosis bayi berhasil disimpan.');
    }

    /**
     * Membaca checklist (checkbox array) dan memvalidasinya terhadap daftar opsi.
     * Opsi $tunggal ("belum diberikan", "tidak ada", dst.) tidak boleh dipilih bersama opsi lain.
     *
     * @return array kunci opsi yang dipilih, urut sesuai config
     */
    private function checklist($field, array $opsi, $tunggal, $label, array &$errors)
    {
        $raw = $this->input->post($field);
        $raw = is_array($raw) ? array_values(array_unique(array_filter($raw, 'is_string'))) : [];
        $valid = array_values(array_intersect(array_keys($opsi), $raw));

        if (count($valid) !== count($raw)) {
            $errors[] = 'Pilihan ' . $label . ' tidak valid.';
        }

        if ($tunggal !== null && in_array($tunggal, $valid, true) && count($valid) > 1) {
            $label_tunggal = is_array($opsi[$tunggal]) ? $opsi[$tunggal]['label'] : $opsi[$tunggal];
            $errors[] = '"' . $label_tunggal . '" tidak boleh dipilih bersama pilihan ' . $label . ' lain.';
        }

        return $valid;
    }

    /**
     * Imunisasi & profilaksis, perawatan awal, tindakan stabilisasi prarujukan, dan NIPS bayi.
     * Satu form untuk seluruh tab, sehingga isian yang dikosongkan ikut terhapus saat disimpan.
     */
    public function save_perawatan($id = '')
    {
        $this->require_post();
        // Sama dengan stabilisasi ibu: dicatat dan dikunci sebelum rujukan dikirim.
        $patient = $this->load_patient($id, 'edit');
        $id = (int) $patient['id_kunjungan'];

        $rules = $this->perawatan_bayi->rules();
        $lahir = $patient['waktu_lahir'] ? strtotime(substr($patient['waktu_lahir'], 0, 16)) : null;
        $state = [];
        $errors = [];

        // Checklist imunisasi dan perawatan awal, disimpan sebagai kolom SET.
        $checklist = [];
        $kelompok = [
            'imunisasi' => 'imunisasi',
            'perawatan_awal' => 'perawatan awal'
        ];

        foreach ($kelompok as $field => $label) {
            $valid = $this->checklist($field, $rules[$field], $rules[$field . '_tunggal'], $label, $errors);
            $state[$field] = $valid;
            $checklist[$field] = $valid ? implode(',', $valid) : null;
        }

        // Tindakan stabilisasi: tindakan tanpa status dianggap belum dinilai dan tidak disimpan.
        $input = $this->input->post('tindakan');
        $input = is_array($input) ? $input : [];
        $maks_keterangan = $rules['tindakan_keterangan_maks'];
        $tindakan = [];

        foreach ($rules['tindakan'] as $kode => $definisi) {
            $raw = isset($input[$kode]) && is_array($input[$kode]) ? $input[$kode] : [];
            $ambil = function ($key) use ($raw) {
                return isset($raw[$key]) && is_string($raw[$key]) ? trim($raw[$key]) : '';
            };

            $baris = [
                'status' => $ambil('status'),
                'keterangan' => $ambil('keterangan'),
                'waktu' => $ambil('waktu')
            ];
            $state['tindakan'][$kode] = $baris;
            $label = $definisi['label'];

            if ($baris['status'] === '') {
                if ($baris['keterangan'] !== '' || $baris['waktu'] !== '') {
                    $errors[] = $label . ': pilih status Ya / Tidak.';
                }

                continue;
            }

            if (!isset($rules['tindakan_status'][$baris['status']])) {
                $errors[] = $label . ': status tidak valid.';

                continue;
            }

            if (mb_strlen($baris['keterangan']) > $maks_keterangan) {
                $errors[] = $label . ': keterangan maksimal ' . $maks_keterangan . ' karakter.';
            }

            $waktu = null;
            if ($baris['waktu'] !== '') {
                if ($baris['status'] !== 'ya') {
                    $errors[] = $label . ': jam pemberian hanya diisi bila tindakan diberikan.';
                } else {
                    $waktu = $this->waktu_klinis($baris['waktu'], $label . ': jam pemberian', $lahir, $errors);
                }
            }

            $tindakan[] = [
                'kode' => $kode,
                'status' => $baris['status'],
                'keterangan' => $baris['keterangan'] === '' ? null : $baris['keterangan'],
                'waktu' => $waktu ? $waktu->format('Y-m-d H:i:00') : null
            ];
        }

        // NIPS: skor sebagian akan tampak lebih ringan dari kenyataan, jadi harus lengkap atau kosong.
        $nips = [];
        $nips_terisi = 0;

        foreach ($rules['nips'] as $field => $item) {
            $raw = $this->input->post($field);
            $raw = is_string($raw) ? trim($raw) : '';
            $state[$field] = $raw;
            $nips[$field] = null;

            if ($raw === '') {
                continue;
            }

            if (!ctype_digit($raw) || !isset($item['skor'][(int) $raw])) {
                $errors[] = 'NIPS ' . mb_strtolower($item['label']) . ': pilihan skor tidak valid.';

                continue;
            }

            $nips[$field] = (int) $raw;
            $nips_terisi++;
        }

        if ($nips_terisi > 0 && $nips_terisi < count($rules['nips'])) {
            $errors[] = 'Lengkapi keenam item NIPS, atau kosongkan semuanya bila tidak dinilai.';
        }

        // Waktu asesmen hanya berarti bila NIPS diisi; form selalu mengisinya dengan waktu sekarang.
        $nips_waktu_raw = $this->input->post('nips_waktu');
        $nips_waktu_raw = is_string($nips_waktu_raw) ? trim($nips_waktu_raw) : '';
        $state['nips_waktu'] = $nips_waktu_raw;
        $nips_waktu = null;

        if ($nips_terisi === count($rules['nips'])) {
            if ($nips_waktu_raw === '') {
                $errors[] = 'Waktu asesmen NIPS wajib diisi.';
            } else {
                $nips_waktu = $this->waktu_klinis($nips_waktu_raw, 'Waktu asesmen NIPS', $lahir, $errors);
            }
        }

        if ($errors) {
            $this->form_error($id, 'perawatan', $state, array_values(array_unique($errors)));

            return;
        }

        $hasil_nips = $this->perawatan_bayi->hitung_nips($nips);

        $perawatan = $checklist + $nips + [
            'nips_waktu' => $hasil_nips ? $nips_waktu->format('Y-m-d H:i:00') : null,
            'nips_skor' => $hasil_nips ? $hasil_nips['skor'] : null,
            'nips_zona' => $hasil_nips ? $hasil_nips['zona'] : null,
            'versi_aturan' => $hasil_nips ? $rules['versi'] : null,
            'id_user_pencatat' => (int) $this->web_user['id_user']
        ];

        if (!$this->perawatan_bayi->simpan($id, $perawatan, $tindakan)) {
            $this->form_error($id, 'perawatan', $state, ['Data perawatan bayi gagal disimpan. Coba lagi.']);

            return;
        }

        $this->audit(
            'ubah_perawatan_bayi',
            $id,
            count($tindakan) . ' tindakan' . ($hasil_nips ? ' · NIPS ' . $hasil_nips['skor'] : '')
        );
        $this->lanjut_tab($patient, 'perawatan', 'Imunisasi, stabilisasi, dan NIPS bayi berhasil disimpan.');
    }

    /**
     * Validasi waktu tindakan/asesmen bayi: format datetime-local, tidak di masa depan,
     * dan tidak sebelum bayi lahir.
     *
     * @return DateTime|null null bila tidak valid (pesan ditambahkan ke $errors)
     */
    private function waktu_klinis($raw, $label, $lahir, array &$errors)
    {
        $waktu = DateTime::createFromFormat('!Y-m-d\TH:i', $raw);

        if (!$waktu || $waktu->format('Y-m-d\TH:i') !== $raw) {
            $errors[] = $label . ' tidak valid.';

            return null;
        }

        if ($waktu->getTimestamp() > time() + self::TOLERANSI_WAKTU_DETIK) {
            $errors[] = $label . ' tidak boleh melebihi waktu sekarang.';

            return null;
        }

        if ($lahir && $waktu->getTimestamp() < $lahir) {
            $errors[] = $label . ' tidak boleh sebelum bayi lahir.';

            return null;
        }

        return $waktu;
    }

    /**
     * Pemantauan berkala bayi: skor Downes dan tanda vital. Semua isian opsional,
     * tetapi kriteria Downes harus lengkap (lima-limanya) atau dikosongkan semua.
     */
    public function save_monitoring($id = '')
    {
        $this->require_post();
        // Sama dengan observasi ibu: pemantauan selama transport tetap boleh dicatat.
        $patient = $this->load_patient($id, 'observasi');
        $id = (int) $patient['id_kunjungan'];

        $rules = $this->downes->rules();
        $data = [];
        $errors = [];

        $waktu = $this->input->post('waktu_monitoring');
        $waktu = is_string($waktu) ? trim($waktu) : '';
        $waktu_obj = DateTime::createFromFormat('!Y-m-d\TH:i', $waktu);
        $data['waktu_monitoring'] = $waktu;

        if (!$waktu_obj || $waktu_obj->format('Y-m-d\TH:i') !== $waktu) {
            $errors[] = 'Waktu pemantauan tidak valid.';
        } elseif ($waktu_obj->getTimestamp() > time() + self::TOLERANSI_WAKTU_DETIK) {
            $errors[] = 'Waktu pemantauan tidak boleh melebihi waktu sekarang.';
        } elseif ($patient['waktu_lahir'] && $waktu_obj->getTimestamp() < strtotime(substr($patient['waktu_lahir'], 0, 16))) {
            $errors[] = 'Waktu pemantauan tidak boleh sebelum bayi lahir.';
        }

        $downes_terisi = 0;
        foreach ($rules['downes'] as $field => $kriteria) {
            $raw = $this->input->post($field);
            $raw = is_string($raw) ? trim($raw) : '';
            $data[$field] = null;

            if ($raw === '') {
                continue;
            }

            if (!in_array($raw, ['0', '1', '2'], true)) {
                $errors[] = $kriteria['label'] . ': pilihan skor tidak valid.';

                continue;
            }

            $data[$field] = (int) $raw;
            $downes_terisi++;
        }

        // Skor sebagian akan tampak lebih ringan dari kenyataan, jadi harus lengkap atau kosong.
        if ($downes_terisi > 0 && $downes_terisi < count($rules['downes'])) {
            $errors[] = 'Lengkapi kelima kriteria Downes, atau kosongkan semuanya bila tidak dinilai.';
        }

        foreach ($rules['vital'] as $field => $parameter) {
            $raw = $this->input->post($field);
            $raw = is_string($raw) ? trim(str_replace(',', '.', $raw)) : '';
            $data[$field] = $raw === '' ? null : $raw;

            if ($raw === '') {
                continue;
            }

            $bulat = $parameter['step'] >= 1;

            if (
                !$this->is_valid_number($raw, $parameter['min'], $parameter['max'])
                || ($bulat && !ctype_digit($raw))
            ) {
                $errors[] = $parameter['label'] . ' harus angka ' . ($bulat ? 'bulat ' : '')
                    . $parameter['min'] . '–' . $parameter['max'] . ' ' . $parameter['satuan'] . '.';

                continue;
            }

            $data[$field] = round((float) $raw, $bulat ? 0 : 1);
        }

        foreach ($rules['pilihan'] as $field => $pilihan) {
            $raw = $this->input->post($field);
            $raw = is_string($raw) ? trim($raw) : '';
            $data[$field] = $raw === '' ? null : $raw;

            if ($raw !== '' && !isset($pilihan[$raw])) {
                $errors[] = 'Pilihan ' . str_replace('_', ' ', $field) . ' tidak valid.';
            }
        }

        $tanda = $this->input->post('tanda_bahaya');
        $tanda = is_array($tanda) ? array_values(array_unique(array_filter($tanda, 'is_string'))) : [];
        $tanda_valid = array_values(array_intersect($tanda, array_keys($rules['tanda_bahaya'])));

        if (count($tanda_valid) !== count($tanda)) {
            $errors[] = 'Pilihan tanda bahaya tidak valid.';
        }

        $data['tanda_bahaya'] = $tanda_valid ? implode(',', $tanda_valid) : null;

        $keterangan = $this->input->post('keterangan');
        $keterangan = is_string($keterangan) ? trim($keterangan) : '';

        if (mb_strlen($keterangan) > 500) {
            $errors[] = 'Keterangan / tindakan maksimal 500 karakter.';
        }

        $data['keterangan'] = $keterangan === '' ? null : $keterangan;

        $terisi = array_filter(array_merge(
            array_keys($rules['downes']),
            array_keys($rules['vital']),
            array_keys($rules['pilihan']),
            ['tanda_bahaya']
        ), function ($field) use ($data) {
            return $data[$field] !== null;
        });

        if (!$errors && !$terisi) {
            $errors[] = 'Isi minimal skor Downes atau satu tanda vital.';
        }

        if ($errors) {
            $this->form_error($id, 'monitoring', $data, array_values(array_unique($errors)));

            return;
        }

        $hasil = $this->downes->hitung($data);
        $data['waktu_monitoring'] = $waktu_obj->format('Y-m-d H:i:00');
        $data['id_kunjungan'] = $id;
        $data['id_user_pencatat'] = (int) $this->web_user['id_user'];
        $data['downes_skor'] = $hasil['skor'];
        $data['downes_zona'] = $hasil['downes_zona'];
        $data['zona'] = $hasil['zona'];
        $data['versi_aturan'] = $this->downes->versi();

        if (!$this->monitoring_bayi->insert($data)) {
            $this->form_error($id, 'monitoring', $data, ['Pemantauan gagal disimpan. Coba lagi.']);

            return;
        }

        $this->audit('tambah_monitoring_bayi', $id, 'Zona ' . $hasil['zona'] . ($hasil['skor'] !== null ? ' · Downes ' . $hasil['skor'] : ''));
        $this->lanjut_tab(
            $patient,
            'monitoring',
            'Pemantauan tersimpan. Pemantauan berikutnya dalam ' . $hasil['interval_menit'] . ' menit.'
        );
    }

    public function delete_monitoring($id = '', $id_monitoring = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id, 'edit');
        $id = (int) $patient['id_kunjungan'];

        if (
            !preg_match('/^[1-9][0-9]*$/D', (string) $id_monitoring)
            || !$this->monitoring_bayi->find($id, (int) $id_monitoring)
        ) {
            show_404();
        }

        if ($this->monitoring_bayi->delete($id, (int) $id_monitoring)) {
            $this->audit('hapus_monitoring_bayi', $id, 'ID pemantauan ' . (int) $id_monitoring);
            $this->session->set_flashdata('success', 'Pemantauan berhasil dihapus.');
        } else {
            $this->session->set_flashdata('error', 'Pemantauan gagal dihapus.');
        }

        $this->redirect_tab($id, 'monitoring');
    }

    /**
     * Memuat kunjungan dan memeriksa hak user.
     *
     * @param string $hak lihat | edit | observasi
     */
    private function load_patient($id, $hak = 'lihat')
    {
        if (!preg_match('/^[1-9][0-9]*$/D', (string) $id) || (float) $id > 2147483647) {
            show_404();
        }

        $patient = $this->kunjungan->find_detail((int) $id);

        // Kunjungan faskes lain diperlakukan seperti tidak ada agar keberadaannya tidak bocor.
        if (!$patient || !$this->akses->can_view($patient)) {
            show_404();
        }

        // Aksi klinis maternal (GPA, MEOWS, Leopold, dst.) tidak berlaku untuk rekam medis bayi.
        if ($patient['jenis'] === 'neonatal' && !in_array($this->router->fetch_method(), $this->aksi_bayi, true)) {
            $this->session->set_flashdata('error', 'Fitur ini tidak berlaku untuk rekam medis bayi.');
            $this->redirect_tab((int) $patient['id_kunjungan'], 'identitas');
        }

        $boleh = $hak === 'edit'
            ? $this->akses->can_edit($patient)
            : ($hak === 'observasi' ? $this->akses->can_add_observasi($patient) : true);

        if (!$boleh) {
            $this->session->set_flashdata('error', 'Data terkunci karena rujukan sudah dikirim atau Anda tidak berhak mengubahnya.');
            $this->redirect_tab((int) $patient['id_kunjungan'], 'identitas');
        }

        return $patient;
    }

    private function form_error($id, $tab, array $data, array $errors)
    {
        $this->session->set_flashdata('rm_detail_form', [
            'tab' => $tab,
            'data' => $data,
            'errors' => $errors
        ]);
        $this->redirect_tab($id, $tab);
    }

    private function redirect_tab($id, $tab)
    {
        redirect('web/rm/' . $id . '?tab=' . $tab);
    }

    /**
     * Setelah simpan berhasil, petugas diarahkan ke tab berikutnya sesuai urutan alur pengisian
     * agar tidak perlu memilih tab manual dan tidak disambut form kosong yang memancing input ganda.
     * Setelah rujukan dikirim, yang masih boleh diisi hanya observasi berkala, jadi petugas tetap
     * di tab yang sama untuk mencatat observasi berikutnya.
     *
     * @param array $lewati tab yang tidak relevan untuk pasien ini (contoh riwayat pada primigravida)
     */
    private function lanjut_tab(array $patient, $tab, $pesan, array $lewati = [])
    {
        $id = (int) $patient['id_kunjungan'];
        $tabs = $patient['jenis'] === 'neonatal' ? $this->tabs_bayi : $this->tabs;
        $urutan = array_values(array_diff(array_keys($tabs), $lewati));
        $posisi = array_search($tab, $urutan, true);

        $berikut = null;
        if ($patient['status_rujukan'] === 'draf' && $posisi !== false && isset($urutan[$posisi + 1])) {
            $berikut = $urutan[$posisi + 1];
        }

        $this->session->set_flashdata(
            'success',
            $berikut ? $pesan . ' Lanjut ke tahap ' . $tabs[$berikut] . '.' : $pesan
        );
        $this->redirect_tab($id, $berikut ?: $tab);
    }

    private function require_post()
    {
        if ($this->input->method() !== 'post') {
            $this->output->set_header('Allow: POST');
            show_error('Gunakan metode POST.', 405);
        }
    }
}
