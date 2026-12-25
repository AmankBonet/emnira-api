<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Menyusun data ringkasan rujukan (SBAR) satu kunjungan.
 * Dipakai halaman Rujukan masuk dan dokumen PDF agar isi keduanya selalu sama.
 */
class Ringkasan_rujukan
{
    private $ci;

    public function __construct()
    {
        $this->ci = &get_instance();

        $this->ci->config->load('obstetri');
        $this->ci->config->load('stabilisasi');
        $this->ci->config->load('rujukan_status');
        $this->ci->config->load('pemeriksaan_obstetri');
        $this->ci->config->load('pemeriksaan_lab');
        $this->ci->load->model('web/Lab_model', 'lab');
        $this->ci->load->model('web/Obstetri_model', 'obstetri');
        $this->ci->load->model('web/Observasi_model', 'observasi');
        $this->ci->load->model('web/Stabilisasi_model', 'stabilisasi');
        $this->ci->load->model('web/Pemeriksaan_obstetri_model', 'pemeriksaan');
        $this->ci->load->model('web/Triase_model', 'triase_m');
        $this->ci->load->library('triase');
        $this->ci->load->library('meows');
    }

    public function build(array $patient)
    {
        $ci = $this->ci;
        $id = (int) $patient['id_kunjungan'];

        $gpa = $ci->obstetri->find_gpa($id);
        $riwayat = $ci->obstetri->riwayat($id);
        $kondisi_ibu = $ci->obstetri->kondisi_ibu($id);
        $pilihan_map = $ci->obstetri->pilihan_map();
        $observasi = $ci->observasi->listing($id);
        $observasi_terakhir = $observasi ? $observasi[0] : null;
        $pemeriksaan = $ci->pemeriksaan->listing($id);
        $pemeriksaan_terakhir = $this->pemeriksaan_terakhir($pemeriksaan);
        $judul_anamnesis = $ci->config->item('pemeriksaan_obstetri')['anamnesis']['judul'];
        $triase = $ci->triase_m->listing($id, 1);
        $triase_terakhir = $triase ? $triase[0] : null;

        $diagnosis = $ci->stabilisasi->diagnosis_kunjungan($id);
        $items = $ci->stabilisasi->items(array_keys($diagnosis), $id);
        $pelaksanaan = $ci->stabilisasi->pelaksanaan($id);
        $ringkasan = $ci->stabilisasi->ringkasan(
            $items,
            $pelaksanaan,
            $ci->stabilisasi->trigger_merah($id, 'maternal'),
            time()
        );

        // Disposisi ESI per protokol; saran memakai observasi MEOWS yang sama dengan tab Stabilisasi.
        $konteks = $ci->stabilisasi->konteks_maternal($observasi);
        $aturan_otomatis = [];
        foreach ($items as $id_item => $item) {
            $aturan_otomatis[$id_item] = $ci->stabilisasi->evaluasi_aturan($item['kode_aturan'], $konteks, 'maternal');
        }

        $red_flag = $ci->stabilisasi->red_flag($items, $pelaksanaan, $aturan_otomatis);
        $esi_saran = $ci->stabilisasi->saran_esi($items, $pelaksanaan, $aturan_otomatis);
        $disposisi_esi = $ci->stabilisasi->disposisi_esi($id);
        $ada_disposisi = $ci->stabilisasi->ada_kriteria_esi($items);

        // Triase dan MEOWS terakhir sudah tampil besar di panel hasil dan bagian Assessment,
        // jadi tidak diulang di kotak kewaspadaan agar lembar SBAR tidak berisi peringatan ganda.
        $flags = array_merge(
            $ringkasan['peringatan'],
            $ci->stabilisasi->flags_disposisi(
                $ada_disposisi,
                $disposisi_esi,
                $esi_saran,
                'maternal',
                $triase_terakhir ? (int) $triase_terakhir['level_akhir'] : null
            ),
            $ci->obstetri->analisis($gpa, $riwayat, $kondisi_ibu, $pilihan_map, $patient['tgl_reg'])
        );

        return [
            'umur' => $this->umur($patient),
            'gpa' => $gpa,
            'riwayat' => $riwayat,
            'riwayat_options' => $ci->config->item('riwayat_options'),
            'kondisi_ibu' => $kondisi_ibu,
            'status_kondisi_ibu' => $ci->obstetri->status_kondisi($patient, $kondisi_ibu),
            'pilihan_map' => $pilihan_map,
            'observasi' => $observasi,
            'observasi_terakhir' => $observasi_terakhir,
            'observasi_terakhir_hasil' => $observasi_terakhir ? $ci->meows->hitung($observasi_terakhir) : null,
            'meows_kategori' => $ci->meows->kategori_tersimpan($observasi_terakhir),
            'tanda_bahaya_terakhir' => $this->tanda_bahaya($observasi_terakhir),
            'meows_rules' => $ci->meows->rules(),
            'pemeriksaan' => $pemeriksaan,
            'triase_terakhir' => $triase_terakhir,
            'triase_rules' => $ci->triase->rules(),
            'pemeriksaan_field' => $this->pemeriksaan_field(),
            'pemeriksaan_terakhir' => $pemeriksaan_terakhir,
            'anamnesis_terakhir' => isset($pemeriksaan_terakhir[$judul_anamnesis])
                ? $pemeriksaan_terakhir[$judul_anamnesis]
                : [],
            'lab' => $ci->lab->listing($id),
            'lab_rules' => $ci->config->item('pemeriksaan_lab'),
            'diagnosis' => $diagnosis,
            'stabilisasi_items' => $items,
            'pelaksanaan' => $pelaksanaan,
            'stabilisasi_ringkasan' => $ringkasan,
            'stabilisasi_komponen' => $ci->config->item('stabilisasi_komponen'),
            'sbar' => $ci->stabilisasi->pisah_sbar(
                $items,
                $pelaksanaan,
                $ci->config->item('stabilisasi_komponen'),
                $red_flag
            ),
            'esi_saran' => $esi_saran,
            'disposisi_esi' => $disposisi_esi,
            'ada_disposisi' => $ada_disposisi,
            'esi_levels' => $ci->config->item('stabilisasi_esi_maternal'),
            'flags' => $flags,
            'status_rujukan' => $ci->config->item('status_rujukan'),
            'kesiapan_rs' => $ci->config->item('kesiapan_rs'),
            'target_tiba_menit' => (int) $ci->config->item('target_tiba_menit')
        ];
    }

    /**
     * Anamnesis serta temuan Leopold & VT terakhir per kelompok (his, Leopold I, VT selaput ketuban, dst.).
     * Satu kelompok selalu diambil utuh dari satu pemeriksaan agar temuan yang saling terkait
     * (contoh status dan warna ketuban) tidak tercampur dari waktu yang berbeda.
     *
     * @param array $pemeriksaan urut terbaru lebih dulu
     * @return array [judul bagian => [judul kelompok => ['waktu' => ..., 'isi' => [label => nilai]]]]
     */
    private function pemeriksaan_terakhir(array $pemeriksaan)
    {
        $rules = $this->ci->config->item('pemeriksaan_obstetri');
        $hasil = [];

        foreach ($rules as $definisi) {
            foreach ($definisi['kelompok'] as $judul_kelompok => $kelompok) {
                foreach ($pemeriksaan as $row) {
                    $isi = [];

                    foreach ($kelompok as $field => $parameter) {
                        if ($row[$field] !== null) {
                            $isi[$parameter['label']] = $this->nilai_pemeriksaan($parameter, $row[$field]);
                        }
                    }

                    if ($isi) {
                        $hasil[$definisi['judul']][$judul_kelompok] = [
                            'waktu' => $row['waktu_pemeriksaan'],
                            'isi' => $isi
                        ];

                        break;
                    }
                }
            }
        }

        return $hasil;
    }

    /**
     * Definisi field anamnesis, Leopold & VT tanpa pengelompokan, untuk mengambil label pilihan per field.
     */
    private function pemeriksaan_field()
    {
        $fields = [];

        foreach ($this->ci->config->item('pemeriksaan_obstetri') as $definisi) {
            foreach ($definisi['kelompok'] as $kelompok) {
                $fields += $kelompok;
            }
        }

        return $fields;
    }

    private function nilai_pemeriksaan(array $parameter, $nilai)
    {
        if ($parameter['tipe'] === 'pilihan') {
            return isset($parameter['pilihan'][$nilai]) ? $parameter['pilihan'][$nilai] : $nilai;
        }

        if ($parameter['tipe'] === 'teks') {
            return $nilai;
        }

        if ($parameter['tipe'] === 'waktu') {
            return date('d/m/Y H:i', strtotime($nilai));
        }

        $angka = (float) $nilai;
        $teks = $angka == floor($angka) ? (string) (int) $angka : str_replace('.', ',', (string) $angka);

        return $teks . ' ' . $parameter['satuan'];
    }

    /**
     * Label tanda bahaya klinis pada observasi terakhir (pemicu merah di luar parameter MEOWS).
     */
    private function tanda_bahaya($observasi)
    {
        if (!$observasi) {
            return [];
        }

        $label = $this->ci->meows->rules()['tanda_bahaya'];
        $kode = $this->ci->meows->tanda_bahaya(isset($observasi['tanda_bahaya']) ? $observasi['tanda_bahaya'] : null);

        return array_map(function ($item) use ($label) {
            return isset($label[$item]) ? $label[$item] : $item;
        }, $kode);
    }

    /**
     * Umur dihitung per tanggal registrasi agar sesuai kondisi saat kunjungan.
     */
    private function umur(array $patient)
    {
        if (!$patient['tgl_lahir']) {
            return '—';
        }

        $lahir = DateTime::createFromFormat('!Y-m-d', $patient['tgl_lahir']);
        $acuan = DateTime::createFromFormat('!Y-m-d', $patient['tgl_reg'] ?: date('Y-m-d'));

        return $lahir && $acuan && $lahir <= $acuan ? $lahir->diff($acuan)->y . ' tahun' : '—';
    }
}
