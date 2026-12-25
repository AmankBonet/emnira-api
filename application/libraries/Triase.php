<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Penentuan level triase ESI maternal berdasarkan application/config/triase.php.
 * Logika yang sama dijalankan di assets/web/rm-detail.js untuk tampilan realtime;
 * level yang disimpan selalu berasal dari kelas ini.
 */
class Triase
{
    private $ci;

    private $rules;

    public function __construct()
    {
        $this->ci = &get_instance();
        $this->ci->config->load('triase');
        $this->ci->load->library('meows');
        $this->rules = $this->ci->config->item('triase');
    }

    public function rules()
    {
        return $this->rules;
    }

    public function versi()
    {
        return $this->rules['versi'];
    }

    /**
     * Menghitung level usulan.
     *
     * @param array $terpilih    ['a' => [kode], 'b' => [kode], 'c' => [kode]] yang sudah divalidasi
     * @param array $zona_bahaya hasil zona_bahaya(); kosong berarti titik D tidak berlaku
     * @param bool  $naik_d      petugas memilih menaikkan kandidat ESI 3 ke ESI 2
     */
    public function hitung(array $terpilih, array $zona_bahaya, $naik_d)
    {
        $titik = $this->rules['titik'];

        if ($terpilih['a']) {
            return $this->hasil(1, 'A', 'Kriteria penyelamatan nyawa: ' . $this->label_list('a', $terpilih['a']) . '.', false);
        }

        if ($terpilih['b']) {
            return $this->hasil(2, 'B', 'Situasi risiko tinggi: ' . $this->label_list('b', $terpilih['b']) . '.', false);
        }

        $jumlah = count($terpilih['c']);
        $level = 5;
        foreach ($this->rules['sumber_daya'] as $ambang) {
            if ($jumlah >= $ambang['min']) {
                $level = $ambang['level'];

                break;
            }
        }

        $rasional = 'A & B negatif; butuh ' . $jumlah . ' sumber daya'
            . ($jumlah ? ' (' . $this->label_list('c', $terpilih['c']) . ')' : '') . '.';

        // Titik D hanya untuk kandidat ESI 3 dan kenaikannya tetap keputusan petugas.
        $d_berlaku = $level === 3 && $zona_bahaya;
        if ($d_berlaku && $naik_d) {
            return $this->hasil(
                $titik['b']['level'],
                'D',
                $rasional . ' Dinaikkan ke ESI 2 karena tanda vital zona bahaya: ' . implode(', ', $zona_bahaya) . '.',
                true
            );
        }

        return $this->hasil($level, 'C', $rasional, $d_berlaku);
    }

    /**
     * Parameter MEOWS observasi terakhir yang bernilai > 0, untuk titik D.
     *
     * @return string[] contoh: ['TD sistolik 145 mmHg', 'RR 11 x/menit']
     */
    public function zona_bahaya($observasi)
    {
        if (!$observasi) {
            return [];
        }

        $meows = $this->ci->meows;
        $rules = $meows->rules();
        $hasil = $meows->hitung($observasi);
        $list = [];

        foreach ($hasil['parameter'] as $field => $nilai) {
            if ($nilai === null || $nilai['skor'] < 1) {
                continue;
            }

            $parameter = $rules['parameter'][$field];

            if ($parameter['tipe'] === 'pilihan') {
                $tampil = $parameter['pilihan'][$observasi[$field]]['label'];
            } else {
                // Desimal dari database (contoh 36.80) dirapikan tanpa memotong nol bilangan bulat (contoh 150).
                $angka = (float) $observasi[$field];
                $tampil = ($angka == floor($angka) ? (string) (int) $angka : str_replace('.', ',', (string) $angka))
                    . ' ' . $parameter['satuan'];
            }

            $list[] = $parameter['label'] . ' ' . $tampil;
        }

        return $list;
    }

    /**
     * Kriteria yang dapat disarankan dari observasi terakhir (tetap dikonfirmasi petugas).
     *
     * @return array [kode => keterangan nilai]
     */
    public function saran($observasi)
    {
        if (!$observasi) {
            return [];
        }

        $saran = [];
        $avpu = $observasi['avpu'];
        $spo2 = $observasi['spo2_persen'];
        $sis = $observasi['td_sistolik_mmhg'];
        $dia = $observasi['td_diastolik_mmhg'];
        $djj = $observasi['djj_per_menit'];

        if (in_array($avpu, ['P', 'U'], true)) {
            $saran['tidak_sadar'] = 'AVPU ' . $avpu;
        }

        if ($avpu === 'V') {
            $saran['bingung_letargi'] = 'AVPU V';
        }

        if ($spo2 !== null && (int) $spo2 < 90) {
            $saran['gagal_napas'] = 'SpO2 ' . (int) $spo2 . '%';
        }

        if (($sis !== null && (int) $sis >= 160) || ($dia !== null && (int) $dia >= 110)) {
            $saran['hipertensi_berat'] = 'TD ' . (int) $sis . '/' . (int) $dia;
        }

        if ($djj !== null && ((int) $djj < 110 || (int) $djj > 160)) {
            $saran['gawat_janin'] = 'DJJ ' . (int) $djj;
        }

        return $saran;
    }

    /**
     * Kriteria A/B yang sepadan dengan tanda bahaya klinis pada observasi terakhir.
     *
     * @return array [kode kriteria => [label tanda bahaya]]
     */
    public function saran_dari_tanda_bahaya($observasi)
    {
        if (!$observasi || empty($observasi['tanda_bahaya'])) {
            return [];
        }

        $label = $this->ci->meows->rules()['tanda_bahaya'];
        $saran = [];

        foreach ($this->ci->meows->tanda_bahaya($observasi['tanda_bahaya']) as $tanda) {
            foreach ($this->rules['padanan_tanda_bahaya'][$tanda] ?? [] as $kode) {
                $saran[$kode][] = $label[$tanda];
            }
        }

        return $saran;
    }

    /**
     * Tanda bahaya MEOWS yang sepadan dengan temuan triase terakhir. Hanya berlaku sampai ada
     * observasi sesudah triase; setelah itu temuan triase sudah dinilai ulang petugas.
     *
     * @return array [kode tanda bahaya => [label kriteria triase]]
     */
    public function saran_tanda_bahaya($triase, $observasi)
    {
        if (!$triase || ($observasi && $observasi['waktu_observasi'] >= $triase['waktu_triase'])) {
            return [];
        }

        $temuan = [];
        foreach (['a', 'b'] as $titik) {
            foreach ($this->kriteria($titik, $triase['kriteria_' . $titik]) as $kode) {
                $temuan[$kode] = $this->rules['titik'][$titik]['kriteria'][$kode];
            }
        }

        $saran = [];
        foreach ($this->rules['padanan_tanda_bahaya'] as $tanda => $padanan) {
            $cocok = array_intersect_key($temuan, array_flip($padanan));

            if ($cocok) {
                $saran[$tanda] = array_values($cocok);
            }
        }

        return $saran;
    }

    /**
     * Kode kriteria valid dari isian form (array) atau kolom tersimpan (teks dipisah koma).
     */
    public function kriteria($titik, $value)
    {
        if ($value === null || $value === '') {
            return [];
        }

        $list = is_array($value) ? array_filter($value, 'is_string') : explode(',', (string) $value);

        return array_values(array_intersect(array_keys($this->rules['titik'][$titik]['kriteria']), $list));
    }

    public function label_list($titik, array $kode_list)
    {
        $kriteria = $this->rules['titik'][$titik]['kriteria'];

        return implode('; ', array_map(function ($kode) use ($kriteria) {
            return $kriteria[$kode];
        }, $kode_list));
    }

    /**
     * Penanda kewaspadaan dari triase terakhir; ESI 1–2 menuntut tindakan segera.
     */
    public function flags($triase)
    {
        if (!$triase) {
            return [];
        }

        $level = $this->rules['level'][(int) $triase['level_akhir']];

        if ((int) $triase['level_akhir'] > 2) {
            return [];
        }

        return [[
            'level' => 'bahaya',
            'text' => 'Triase ' . $level['label'] . ' (target ' . $level['target'] . '). ' . $level['tindak_lanjut']
        ]];
    }

    private function hasil($level, $titik, $rasional, $d_berlaku)
    {
        return [
            'level' => $level,
            'titik' => $titik,
            'rasional' => $rasional,
            'd_berlaku' => (bool) $d_berlaku
        ];
    }
}
