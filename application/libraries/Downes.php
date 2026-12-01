<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Penilai pemantauan bayi: skor Downes, zona tanda vital, dan zona akhir.
 * Aturan di application/config/neonatal_monitoring.php. Logika yang sama dijalankan
 * di assets/web/rm-neonatal.js untuk tampilan realtime; nilai yang disimpan berasal dari kelas ini.
 */
class Downes
{
    // Urutan keparahan zona untuk memilih zona terburuk.
    const PERINGKAT = [
        'hijau' => 0,
        'kuning' => 1,
        'merah' => 2
    ];

    private $rules;

    public function __construct()
    {
        $ci = &get_instance();
        $ci->config->load('neonatal_monitoring');
        $this->rules = $ci->config->item('neonatal_monitoring');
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
     * Menilai satu baris pemantauan.
     *
     * @return array skor, downes_zona, downes_label, downes_tindakan, zona (akhir),
     *               parameter (zona per isian), pemicu (alasan zona kuning/merah), interval_menit
     */
    public function hitung(array $row)
    {
        $hasil = [
            'skor' => null,
            'downes_zona' => null,
            'downes_label' => null,
            'downes_tindakan' => null,
            'zona' => 'hijau',
            'parameter' => [],
            'pemicu' => [],
            'interval_menit' => null
        ];

        // Skor Downes hanya dihitung bila kelima kriteria terisi agar tidak tampak lebih ringan dari kenyataan.
        $lengkap = true;
        $skor = 0;

        foreach (array_keys($this->rules['downes']) as $field) {
            if (!isset($row[$field]) || $row[$field] === null || $row[$field] === '') {
                $lengkap = false;

                continue;
            }

            $skor += (int) $row[$field];
        }

        if ($lengkap) {
            $kategori = $this->kategori_downes($skor);

            $hasil['skor'] = $skor;
            $hasil['downes_zona'] = $kategori['zona'];
            $hasil['downes_label'] = $kategori['label'];
            $hasil['downes_tindakan'] = $kategori['tindakan'];
            $this->naikkan($hasil, $kategori['zona'], 'Skor Downes ' . $skor . ' (' . mb_strtolower($kategori['label']) . ')');
        }

        foreach ($this->rules['vital'] as $field => $parameter) {
            if (!isset($row[$field]) || $row[$field] === null || $row[$field] === '') {
                continue;
            }

            $nilai = (float) $row[$field];
            $normal = $nilai >= $parameter['normal'][0] && $nilai <= $parameter['normal'][1];
            $zona = $normal ? 'hijau' : $parameter['zona_abnormal'];

            $hasil['parameter'][$field] = $zona;

            if (!$normal) {
                $this->naikkan(
                    $hasil,
                    $zona,
                    $parameter['label'] . ' ' . $this->angka($nilai) . ' ' . $parameter['satuan']
                        . ' (normal ' . $this->rentang($parameter) . ')'
                );
            }
        }

        // Hiperoksia: SpO₂ tinggi saat O₂ tambahan berbahaya terutama bagi bayi prematur.
        if (
            isset($row['o2_tambahan'], $row['spo2_persen'])
            && $row['o2_tambahan'] === 'ya'
            && $row['spo2_persen'] !== null
            && $row['spo2_persen'] !== ''
            && (float) $row['spo2_persen'] > $this->rules['spo2_atas_dengan_o2']
        ) {
            $hasil['parameter']['spo2_persen'] = 'kuning';
            $this->naikkan($hasil, 'kuning', 'SpO₂ > ' . $this->rules['spo2_atas_dengan_o2'] . '% dengan O₂ tambahan, pertimbangkan turunkan O₂');
        }

        foreach ($this->rules['pilihan'] as $field => $pilihan) {
            if (!isset($row[$field]) || !isset($pilihan[$row[$field]])) {
                continue;
            }

            $zona = $pilihan[$row[$field]]['zona'];
            $hasil['parameter'][$field] = $zona;

            if ($zona !== 'hijau') {
                $this->naikkan($hasil, $zona, $this->rules['pilihan_label'][$field] . ': ' . $pilihan[$row[$field]]['label']);
            }
        }

        $tanda = isset($row['tanda_bahaya']) && $row['tanda_bahaya'] !== null && $row['tanda_bahaya'] !== ''
            ? (is_array($row['tanda_bahaya']) ? $row['tanda_bahaya'] : explode(',', $row['tanda_bahaya']))
            : [];

        foreach ($tanda as $kode) {
            if (isset($this->rules['tanda_bahaya'][$kode])) {
                $this->naikkan($hasil, 'merah', 'Tanda bahaya: ' . $this->rules['tanda_bahaya'][$kode]);
            }
        }

        $hasil['interval_menit'] = $this->rules['interval_menit'][$hasil['zona']];

        return $hasil;
    }

    public function kategori_downes($skor)
    {
        foreach ($this->rules['downes_zona'] as $kategori) {
            if ($skor <= $kategori['maks']) {
                return $kategori;
            }
        }

        return end($this->rules['downes_zona']);
    }

    /**
     * Penanda untuk panel kewaspadaan dari pemantauan terakhir, termasuk pemantauan yang terlambat.
     */
    public function flags($terakhir)
    {
        if (!$terakhir) {
            return [];
        }

        $hasil = $this->hitung($terakhir);
        $flags = [];
        $level = [
            'merah' => 'bahaya',
            'kuning' => 'risiko'
        ];

        foreach ($hasil['pemicu'] as $pemicu) {
            $flags[] = [
                'level' => $level[$pemicu['zona']],
                'text' => 'Pemantauan bayi: ' . $pemicu['teks'] . '.'
            ];
        }

        if ($hasil['downes_tindakan'] && $hasil['downes_zona'] !== 'hijau') {
            $flags[] = [
                'level' => $level[$hasil['downes_zona']],
                'text' => 'Tindakan Downes: ' . $hasil['downes_tindakan']
            ];
        }

        $jatuh_tempo = $this->jatuh_tempo($terakhir);
        if ($jatuh_tempo !== null && $jatuh_tempo < time()) {
            $flags[] = [
                'level' => $hasil['zona'] === 'hijau' ? 'risiko' : 'bahaya',
                'text' => 'Pemantauan bayi terlambat '
                    . (int) floor((time() - $jatuh_tempo) / 60) . ' menit (jadwal tiap '
                    . $hasil['interval_menit'] . ' menit).'
            ];
        }

        return $flags;
    }

    /**
     * Waktu (timestamp) pemantauan berikutnya berdasarkan zona akhir pemantauan terakhir.
     */
    public function jatuh_tempo($terakhir)
    {
        if (!$terakhir || !$terakhir['zona']) {
            return null;
        }

        return strtotime($terakhir['waktu_monitoring']) + $this->rules['interval_menit'][$terakhir['zona']] * 60;
    }

    private function naikkan(array &$hasil, $zona, $teks)
    {
        if ($zona === 'hijau') {
            return;
        }

        $hasil['pemicu'][] = [
            'zona' => $zona,
            'teks' => $teks
        ];

        if (self::PERINGKAT[$zona] > self::PERINGKAT[$hasil['zona']]) {
            $hasil['zona'] = $zona;
        }
    }

    /**
     * Rentang normal untuk ditampilkan; batas yang sama dengan batas input ditulis sebagai ≥ / ≤.
     */
    public function rentang(array $parameter)
    {
        list($bawah, $atas) = $parameter['normal'];

        if ($atas >= $parameter['max']) {
            return '≥ ' . $this->angka($bawah);
        }

        if ($bawah <= $parameter['min']) {
            return '≤ ' . $this->angka($atas);
        }

        return $this->angka($bawah) . '–' . $this->angka($atas);
    }

    private function angka($nilai)
    {
        return $nilai == floor($nilai) ? (string) (int) $nilai : str_replace('.', ',', (string) round($nilai, 1));
    }
}
