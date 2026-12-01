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

    // Tab rekam medis bayi; tab klinis lain (persalinan, APGAR, stabilisasi) menyusul.
    private $tabs_bayi = [
        'identitas' => 'Identitas bayi',
        'monitoring' => 'Downes & tanda vital'
    ];

    // Aksi yang sudah berlaku untuk pasien bayi.
    private $aksi_bayi = [
        'index',
        'save_monitoring',
        'delete_monitoring'
    ];

    private $tabs = [
        'identitas' => 'Identitas',
        'triase' => 'Triase ESI',
        'obstetri' => 'Status obstetri',
        'riwayat' => 'Riwayat kehamilan',
        'kondisi' => 'Kondisi medis ibu',
        'vital' => 'Tanda vital & MEOWS',
        'pemeriksaan' => 'Pemeriksaan Leopold, VT & lab',
        'stabilisasi' => 'Stabilisasi pra-rujukan'
    ];

    // Data obstetri pendukung pada observasi (di luar skor MEOWS): [label, min, max, desimal].
    private $observasi_angka = [
        'berat_badan_kg' => ['Berat badan ibu', 20, 300, 2],
        'tfu_cm' => ['Tinggi fundus uteri', 0, 60, 1],
        'djj_per_menit' => ['Denyut jantung janin', 0, 250, 0]
    ];

    // Toleransi jam perangkat yang sedikit berbeda dengan server.
    const TOLERANSI_WAKTU_DETIK = 300;

    // Data pendamping saat berangkat: [label, panjang maksimal].
    private $pendamping_fields = [
        'pendamping_petugas' => ['Nama petugas pendamping', 255],
        'pendamping_petugas_nip' => ['NIP / No. STR petugas pendamping', 50],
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
        $this->load->library('meows');
        $this->load->library('triase');
        $this->load->model('web/Neonatus_monitoring_model', 'monitoring_bayi');
        $this->load->library('downes');
    }

    public function index($id = '')
    {
        $patient = $this->load_patient($id);
        $id = (int) $patient['id_kunjungan'];

        // Tahap 1 neonatal: rekam medis bayi baru berisi identitas; tab klinis maternal tidak berlaku.
        $is_bayi = $patient['jenis'] === 'neonatal';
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
        $stabilisasi_items = $this->stabilisasi->items(array_keys($diagnosis_kunjungan));
        $pelaksanaan = $this->stabilisasi->pelaksanaan($id);
        $trigger_merah = $this->stabilisasi->trigger_merah($id);
        $stabilisasi_ringkasan = $this->stabilisasi->ringkasan(
            $stabilisasi_items,
            $pelaksanaan,
            $trigger_merah,
            time()
        );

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

        if ($is_bayi) {
            $flags = array_merge($this->downes->flags($monitoring_terakhir), $flags);
        }

        $aturan_otomatis = [];
        foreach ($stabilisasi_items as $id_item => $item) {
            $aturan_otomatis[$id_item] = $this->stabilisasi->evaluasi_aturan($item['kode_aturan'], $observasi_terakhir);
        }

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
                // Rujukan bayi baru dapat dikirim setelah data klinis neonatal tersedia (tahap 2).
                'kirim' => !$is_bayi && $this->akses->can_send($patient),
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
            'riwayat_options' => $this->config->item('riwayat_options'),
            'luaran_tanpa_bayi' => $this->config->item('luaran_tanpa_bayi'),
            'max_gravida' => self::MAX_GRAVIDA,
            'diagnosis_options' => $this->stabilisasi->diagnosis_options(),
            'diagnosis_kunjungan' => $diagnosis_kunjungan,
            'stabilisasi_items' => $stabilisasi_items,
            'pelaksanaan' => $pelaksanaan,
            'trigger_merah' => $trigger_merah,
            'stabilisasi_ringkasan' => $stabilisasi_ringkasan,
            'aturan_otomatis' => $aturan_otomatis,
            'stabilisasi_komponen' => $this->config->item('stabilisasi_komponen'),
            'stabilisasi_status' => $this->config->item('stabilisasi_status'),
            'stabilisasi_status_beralasan' => $this->config->item('stabilisasi_status_beralasan'),
            'form_state' => $form_state,
            'riwayat_akses' => $akses['rows'],
            'akses' => $akses,
            'penolakan' => $this->kunjungan->penolakan_aktif($id),
            'akses_berangkat' => $this->akses->can_record_departure($patient),
            'page_scripts' => $is_bayi
                ? ['assets/web/rm-detail.js', 'assets/web/rm-neonatal.js']
                : ['assets/web/rm-detail.js']
        ]);
    }

    public function save_gpa($id = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id, 'edit');
        $id = (int) $patient['id_kunjungan'];

        $data = [];
        $errors = [];

        foreach ($this->gpa_fields as $field => $label) {
            $value = $this->input->post($field);

            if (!is_string($value) || !preg_match('/^[0-9]{1,2}$/D', $value) || (int) $value > self::MAX_GRAVIDA) {
                $errors[] = $label . ' harus berupa angka 0–' . self::MAX_GRAVIDA . '.';
                $data[$field] = is_string($value) ? $value : '';

                continue;
            }

            $data[$field] = (int) $value;
        }

        // Aturan konsistensi GPA sama dengan CHECK di database.
        if (!$errors) {
            if ($data['gravida'] < 1) {
                $errors[] = 'Gravida minimal 1 (termasuk kehamilan saat ini).';
            }

            if ($data['partus'] + $data['abortus'] >= $data['gravida']) {
                $errors[] = 'Partus + abortus harus lebih kecil dari gravida.';
            }
        }

        if ($errors) {
            $this->form_error($id, 'obstetri', $data, $errors);

            return;
        }

        if (!$this->obstetri->save_gpa($id, $data)) {
            $this->form_error($id, 'obstetri', $data, ['Status obstetri gagal disimpan. Coba lagi.']);

            return;
        }

        $this->audit('ubah_gpa', $id);
        $this->session->set_flashdata('success', 'Status obstetri berhasil disimpan.');
        $this->redirect_tab($id, $data['gravida'] > 1 ? 'riwayat' : 'obstetri');
    }

    public function save_riwayat($id = '')
    {
        $this->require_post();
        $patient = $this->load_patient($id, 'edit');
        $id = (int) $patient['id_kunjungan'];

        $gpa = $this->obstetri->find_gpa($id);
        $jumlah = $gpa ? (int) $gpa['gravida'] - 1 : 0;

        if ($jumlah < 1) {
            $this->session->set_flashdata('error', 'Isi status obstetri dengan gravida lebih dari 1 terlebih dahulu.');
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
        $this->session->set_flashdata('success', 'Riwayat kehamilan berhasil disimpan.');
        $this->redirect_tab($id, 'riwayat');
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

        if ($errors) {
            $this->form_error($id, 'kondisi', ['kondisi' => $items], array_values(array_unique($errors)));

            return;
        }

        if (!$this->obstetri->save_kondisi_ibu($id, $items)) {
            $this->form_error($id, 'kondisi', ['kondisi' => $items], ['Kondisi medis ibu gagal disimpan. Coba lagi.']);

            return;
        }

        $this->audit('ubah_kondisi', $id);
        $this->session->set_flashdata('success', 'Kondisi medis ibu berhasil disimpan.');
        $this->redirect_tab($id, 'kondisi');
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
        $this->session->set_flashdata('success', 'Triase tersimpan: ' . $label . '.');
        $this->redirect_tab($id, 'triase');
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
            $raw = is_string($raw) ? trim(str_replace(',', '.', $raw)) : '';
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

            $bulat = $parameter['step'] >= 1;

            if (
                !$this->is_valid_number($raw, $parameter['min'], $parameter['max'])
                || ($bulat && !ctype_digit($raw))
            ) {
                $errors[] = $parameter['label'] . ' harus angka ' . ($bulat ? 'bulat ' : '')
                    . $parameter['min'] . '–' . $parameter['max'] . '.';

                continue;
            }

            $data[$field] = round((float) $raw, $bulat ? 0 : 1);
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
        $terisi = [
            'leopold' => 0,
            'vt' => 0
        ];

        foreach ($fields as $field => $parameter) {
            if ($data[$field] !== null && $field !== 'vt_indikasi') {
                $terisi[$field_bagian[$field]]++;
            }
        }

        if ($terisi['leopold'] === 0 && $terisi['vt'] === 0) {
            $errors[] = 'Isi minimal satu hasil pemeriksaan Leopold atau VT.';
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
        $this->session->set_flashdata('success', 'Pemeriksaan Leopold & VT berhasil disimpan.');
        $this->redirect_tab($id, 'pemeriksaan');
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
        $this->session->set_flashdata('success', 'Hasil laboratorium berhasil disimpan.');

        // Kembali ke bagian lab agar petugas langsung melihat hasil yang baru disimpan.
        redirect('web/rm/' . $id . '?tab=pemeriksaan#lab');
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
        $options = array_column($this->stabilisasi->diagnosis_options(), null, 'id_diagnosis');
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

        $items = $this->stabilisasi->items(array_keys($this->stabilisasi->diagnosis_kunjungan($id)));
        if (!$items) {
            $this->session->set_flashdata('error', 'Pilih diagnosa kerja terlebih dahulu.');
            $this->redirect_tab($id, 'stabilisasi');

            return;
        }

        $input = $this->input->post('item');
        $input = is_array($input) ? $input : [];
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
            $this->form_error($id, 'stabilisasi', ['item' => $state], array_values(array_unique($errors)));

            return;
        }

        if (!$this->stabilisasi->save_pelaksanaan($id, $rows)) {
            $this->form_error($id, 'stabilisasi', ['item' => $state], ['Checklist stabilisasi gagal disimpan. Coba lagi.']);

            return;
        }

        $this->audit('ubah_stabilisasi', $id);
        $this->session->set_flashdata('success', 'Tindakan stabilisasi berhasil disimpan.');
        $this->redirect_tab($id, 'stabilisasi');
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

        $berhasil = $this->kunjungan->ubah_status($id, 'draf', [
            'status_rujukan' => 'dikirim',
            'waktu_dikirim' => date('Y-m-d H:i:s'),
            'id_user_pengirim' => (int) $this->web_user['id_user']
        ]);

        if ($berhasil) {
            // Penolakan sebelumnya dianggap selesai ditindaklanjuti karena rujukan sudah dikirim ulang.
            $this->kunjungan->tutup_penolakan($id);
            $this->audit('kirim', $id, 'Ke ' . $patient['nama_faskes_tujuan']);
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

        $this->load->library('ringkasan_rujukan');
        $data = $this->ringkasan_rujukan->build($patient);
        $data['patient'] = $patient;
        $data['dicetak_oleh'] = $this->web_user['nama'] ?: $this->web_user['username'];

        $html = $this->load->view('web/pdf/ringkasan_rujukan', $data, true);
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
            $canvas->page_text(40, 815, 'EMNIRA · Ringkasan rujukan ' . $patient['nama'], $font, 7, [0.48, 0.55, 0.6]);
            $canvas->page_text(500, 815, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 7, [0.48, 0.55, 0.6]);

            $pdf = $dompdf->output();
        } finally {
            error_reporting($level);
        }

        $slug = trim(preg_replace('/[^A-Za-z0-9]+/', '-', $patient['nama'] ?: 'pasien'), '-');
        $nama_file = 'Rujukan-' . preg_replace('/[^A-Za-z0-9]+/', '', (string) $patient['no_rm']) . '-' . $slug . '-' . date('Ymd') . '.pdf';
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
        $this->session->set_flashdata(
            'success',
            'Pemantauan tersimpan. Pemantauan berikutnya dalam ' . $hasil['interval_menit'] . ' menit.'
        );
        $this->redirect_tab($id, 'monitoring');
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

        // Aksi rekam medis maternal (GPA, MEOWS, kirim, dst.) tidak berlaku untuk bayi pada tahap ini.
        if ($patient['jenis'] === 'neonatal' && !in_array($this->router->fetch_method(), $this->aksi_bayi, true)) {
            $this->session->set_flashdata('error', 'Fitur ini belum tersedia untuk rekam medis bayi.');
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

    private function require_post()
    {
        if ($this->input->method() !== 'post') {
            $this->output->set_header('Allow: POST');
            show_error('Gunakan metode POST.', 405);
        }
    }
}
