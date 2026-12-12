<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Penghitung skor MEOWS berdasarkan application/config/meows.php.
 * Logika yang sama dijalankan di assets/web/rm-detail.js untuk tampilan realtime;
 * nilai yang disimpan selalu berasal dari kelas ini.
 */
class Meows
{
    private $rules;

    public function __construct()
    {
        $ci = &get_instance();
        $ci->config->load('meows');
        $this->rules = $ci->config->item('meows');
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
     * Menilai satu parameter. Mengembalikan null bila nilai kosong atau tidak masuk rentang.
     *
     * @param array $data seluruh isian observasi, untuk parameter yang bergantung pada
     *                    parameter lain (contoh proteinuria dengan tekanan darah)
     */
    public function nilai_parameter($field, $value, array $data = [])
    {
        if ($value === null || $value === '' || !isset($this->rules['parameter'][$field])) {
            return null;
        }

        $parameter = $this->rules['parameter'][$field];

        if ($parameter['tipe'] === 'pilihan') {
            if (!isset($parameter['pilihan'][$value])) {
                return null;
            }

            if (isset($parameter['naik_bila_td']) && $this->naik_karena_td($parameter['naik_bila_td'], $value, $data)) {
                return [
                    'zona' => $parameter['naik_bila_td']['zona'],
                    'skor' => $parameter['naik_bila_td']['skor']
                ];
            }

            return [
                'zona' => $parameter['pilihan'][$value]['zona'],
                'skor' => $parameter['pilihan'][$value]['skor']
            ];
        }

        $value = (float) $value;
        foreach ($parameter['rentang'] as $rentang) {
            if (
                ($rentang['min'] === null || $value >= $rentang['min'])
                && ($rentang['max'] === null || $value <= $rentang['max'])
            ) {
                return [
                    'zona' => $rentang['zona'],
                    'skor' => $rentang['skor']
                ];
            }
        }

        return null;
    }

    /**
     * Menghitung skor total, kategori, dan zona dari seluruh parameter yang terisi.
     */
    public function hitung(array $data)
    {
        $hasil = [
            'skor' => 0,
            'jumlah_merah' => 0,
            'jumlah_kuning' => 0,
            'terisi' => 0,
            'parameter' => []
        ];

        foreach (array_keys($this->rules['parameter']) as $field) {
            $nilai = $this->nilai_parameter($field, isset($data[$field]) ? $data[$field] : null, $data);
            $hasil['parameter'][$field] = $nilai;

            if ($nilai === null) {
                continue;
            }

            $hasil['terisi']++;
            $hasil['skor'] += $nilai['skor'];

            if ($nilai['zona'] === 'merah') {
                $hasil['jumlah_merah']++;
            } elseif ($nilai['zona'] === 'kuning') {
                $hasil['jumlah_kuning']++;
            }
        }

        $hasil['tanda_bahaya'] = $this->tanda_bahaya(isset($data['tanda_bahaya']) ? $data['tanda_bahaya'] : null);
        $hasil['kode_kategori'] = $this->kode_kategori(
            $hasil['skor'],
            $hasil['jumlah_merah'] > 0 || $hasil['tanda_bahaya']
        );
        $hasil['kategori'] = $this->rules['kategori'][$hasil['kode_kategori']];
        $hasil['zona'] = $hasil['kategori']['zona'];

        return $hasil;
    }

    /**
     * Kategori observasi yang sudah tersimpan, dari skor dan zona yang dicatat saat itu.
     * Tidak dihitung ulang agar observasi lama tetap dibaca sesuai aturan pada waktunya.
     */
    public function kategori_tersimpan($observasi)
    {
        if (!$observasi || $observasi['meows_zona'] === null) {
            return null;
        }

        $kode = $observasi['meows_zona'] === 'merah'
            ? 'merah'
            : $this->kode_kategori((int) $observasi['meows_skor'], false);

        // Data versi lama bisa berzona kuning dengan skor >= 5; tetap ditampilkan sesuai zonanya.
        if ($kode === 'merah' && $observasi['meows_zona'] !== 'merah') {
            $kode = 'kuning_tinggi';
        }

        return $this->rules['kategori'][$kode] + ['kode' => $kode];
    }

    /**
     * Penyebab red trigger tanpa menunggu skor >= 5: parameter merah dan tanda bahaya klinis.
     *
     * @return string[] contoh: ['Tekanan darah sistolik (TDS) (skor 3)', 'Kejang atau penurunan kesadaran']
     */
    public function pemicu_tunggal(array $data)
    {
        $hasil = $this->hitung($data);
        $pemicu = [];

        foreach ($hasil['parameter'] as $field => $nilai) {
            if ($nilai !== null && $nilai['zona'] === 'merah') {
                $pemicu[] = $this->rules['parameter'][$field]['label'] . ' (skor ' . $nilai['skor'] . ')';
            }
        }

        foreach ($hasil['tanda_bahaya'] as $kode) {
            $pemicu[] = $this->rules['tanda_bahaya'][$kode];
        }

        return $pemicu;
    }

    /**
     * Daftar tanda bahaya klinis yang valid dari isian (array) atau kolom SET (teks dipisah koma).
     */
    public function tanda_bahaya($value)
    {
        if ($value === null || $value === '') {
            return [];
        }

        $list = is_array($value) ? $value : explode(',', (string) $value);

        return array_values(array_intersect(array_keys($this->rules['tanda_bahaya']), $list));
    }

    /**
     * Ringkasan his pada satu observasi, contoh "3×/10 mnt · 20–40 detik".
     * Mengembalikan null bila his tidak dinilai pada observasi tersebut.
     */
    public function his_ringkas($observasi)
    {
        if (!$observasi || !isset($observasi['his_per_10_menit']) || $observasi['his_per_10_menit'] === null) {
            return null;
        }

        $jumlah = (int) $observasi['his_per_10_menit'];
        if ($jumlah === 0) {
            return 'Tidak ada his';
        }

        $ci = &get_instance();
        $durasi = $ci->config->item('observasi_pilihan')['his_durasi'];
        $teks = $jumlah . '×/10 mnt';

        if (!empty($observasi['his_durasi']) && isset($durasi[$observasi['his_durasi']])) {
            $teks .= ' · ' . $durasi[$observasi['his_durasi']];
        }

        return $teks;
    }

    /**
     * Penanda kewaspadaan dari observasi terakhir (dipakai rekam medis dan ringkasan rujukan).
     */
    public function flags($observasi)
    {
        $kategori = $this->kategori_tersimpan($observasi);

        if (!$kategori || $kategori['kode'] === 'normal') {
            return [];
        }

        $waktu = DateTime::createFromFormat('Y-m-d H:i:s', $observasi['waktu_observasi']);
        $text = 'MEOWS terakhir ' . (int) $observasi['meows_skor'] . ' — ' . $kategori['label']
            . ($waktu ? ' pada ' . $waktu->format('d/m/Y H:i') : '');

        $tanda = $this->tanda_bahaya(isset($observasi['tanda_bahaya']) ? $observasi['tanda_bahaya'] : null);
        if ($tanda) {
            $text .= '. Tanda bahaya: ' . implode(', ', array_map(function ($kode) {
                return mb_strtolower($this->rules['tanda_bahaya'][$kode]);
            }, $tanda));
        }

        return [[
            'level' => $kategori['zona'] === 'merah' ? 'bahaya' : 'risiko',
            'text' => $text . '. ' . $kategori['ringkas']
        ]];
    }

    /**
     * Kategori dari total skor; satu parameter merah atau tanda bahaya klinis
     * langsung red trigger tanpa menunggu skor >= 5.
     */
    private function kode_kategori($skor, $pemicu_tunggal)
    {
        if ($pemicu_tunggal) {
            return 'merah';
        }

        foreach ($this->rules['kategori'] as $kode => $kategori) {
            if ($skor >= $kategori['min'] && ($kategori['max'] === null || $skor <= $kategori['max'])) {
                return $kode;
            }
        }

        return 'merah';
    }

    /**
     * Pilihan tertentu naik zona bila TD sistolik ATAU diastolik mencapai ambang.
     */
    private function naik_karena_td(array $aturan, $value, array $data)
    {
        if (!in_array($value, $aturan['pilihan'], true)) {
            return false;
        }

        $sistolik = isset($data['td_sistolik_mmhg']) && $data['td_sistolik_mmhg'] !== null && $data['td_sistolik_mmhg'] !== ''
            ? (float) $data['td_sistolik_mmhg']
            : null;
        $diastolik = isset($data['td_diastolik_mmhg']) && $data['td_diastolik_mmhg'] !== null && $data['td_diastolik_mmhg'] !== ''
            ? (float) $data['td_diastolik_mmhg']
            : null;

        return ($sistolik !== null && $sistolik >= $aturan['min_sistolik'])
            || ($diastolik !== null && $diastolik >= $aturan['min_diastolik']);
    }
}
