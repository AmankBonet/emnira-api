<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
// Satu template untuk PDF (dompdf) dan pratinjau HTML di tab Lembar rujukan; $mode = 'pdf' | 'html'.
// Tata letak memakai tabel karena dompdf tidak mendukung flexbox/grid.
$e = function ($value) {
    return html_escape($value === null || $value === '' ? '—' : (string) $value);
};

$waktu = function ($value) {
    $date = $value ? DateTime::createFromFormat('Y-m-d H:i:s', $value) : false;

    return $date ? $date->format('d/m/Y H:i') : '—';
};

$jam = function ($value) {
    return $value ? substr($value, 11, 5) : '—';
};

$angka = function ($nilai) {
    if ($nilai === null || $nilai === '') {
        return '—';
    }

    $angka = (float) $nilai;

    return $angka == floor($angka) ? (string) (int) $angka : str_replace('.', ',', (string) round($angka, 1));
};

$pr = $persalinan_rules;
$dr = $downes_rules;
$p = $persalinan ?: [];
$nilai_p = function ($field) use ($p) {
    return isset($p[$field]) ? $p[$field] : null;
};

$jenis_kelamin = [
    'L' => 'Laki-laki',
    'P' => 'Perempuan',
    'ambigu' => 'Belum dapat ditentukan'
];

$status = $status_rujukan[$patient['status_rujukan']];

$zona_sel = [
    'hijau' => '',
    'kuning' => 'background: #fff4cc; color: #7a5b00;',
    'merah' => 'background: #fde2e4; color: #a4161a; font-weight: bold;'
];

$flag_warna = [
    'bahaya' => ['#fdecee', '#c62828'],
    'risiko' => ['#fff7e0', '#b38600'],
    'data' => ['#e8f4fb', '#2f6fa8']
];

$utama = null;
$penyerta = [];
foreach ($diagnosis as $row) {
    if ($row['utama']) {
        $utama = $row;
    } else {
        $penyerta[] = $row;
    }
}

// Baris kosong tabel monitoring untuk dilanjutkan manual selama transport.
$baris_kosong = max(3, 6 - count($monitoring));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Lembar rujukan neonatus <?= $e($patient['nama']) ?></title>
    <style>
        <?php if ($mode === 'pdf'): ?>
        @page { margin: 14mm 12mm 16mm 12mm; }
        <?php else: ?>
        html { background: #e9eef2; }
        body { max-width: 210mm; margin: 16px auto; padding: 12mm; background: #fff; box-shadow: 0 2px 12px rgba(21, 45, 59, .15); }
        <?php endif; ?>
        body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 7.8pt; color: #1f3340; line-height: 1.35; }
        table { width: 100%; border-collapse: collapse; }
        .kop td { vertical-align: top; padding: 5px 7px; border: 1px solid #12505f; }
        .kop .logo { font-size: 13pt; font-weight: bold; color: #12505f; letter-spacing: 1px; }
        .kop .sub { font-size: 6.8pt; color: #4b5f6d; }
        .kop .meta { width: 36%; font-size: 7pt; }
        .judul { margin: 6px 0 0; padding: 5px; background: #12505f; color: #fff; font-weight: bold; text-align: center; font-size: 8.4pt; }
        h2 { font-size: 7.8pt; margin: 8px 0 0; padding: 4px 7px; background: #12505f; color: #fff; text-transform: uppercase; }
        .info td { padding: 3px 6px; border: 1px solid #b9cbd3; vertical-align: top; }
        .info .lbl { font-weight: bold; }
        .data th { background: #d9f2ef; color: #12505f; font-size: 7pt; padding: 3px 4px; border: 1px solid #b9cbd3; text-align: center; vertical-align: middle; }
        .data td { padding: 3px 4px; border: 1px solid #b9cbd3; vertical-align: top; }
        .data .kiri { text-align: left; }
        .data th .rentang { display: block; font-weight: normal; color: #4b5f6d; }
        .tengah { text-align: center; }
        .tebal { font-weight: bold; }
        .merah { color: #b42318; font-weight: bold; }
        .biru { color: #12505f; font-weight: bold; }
        .muted { color: #5a6873; }
        .flag { margin: 3px 0 0; padding: 3px 7px; border-left: 3px solid; }
        .sbar td { padding: 4px 6px; border: 1px solid #b9cbd3; vertical-align: top; }
        .sbar .huruf { width: 21%; font-weight: bold; }
        .sbar .huruf small { display: block; font-weight: normal; color: #6b7d89; }
        .ttd td { border: 1px solid #b9cbd3; padding: 4px 6px; text-align: center; vertical-align: bottom; height: 74px; }
        .ttd th { background: #d9f2ef; color: #12505f; border: 1px solid #b9cbd3; padding: 3px; }
        tr { page-break-inside: avoid; }
        .pisah-halaman { page-break-before: always; }
        <?php if ($mode === 'html'): ?>
        .pisah-halaman { page-break-before: auto; margin-top: 14px; padding-top: 14px; border-top: 1px dashed #9fb3bd; }
        <?php endif; ?>
        .catatan-kaki { margin-top: 8px; font-size: 6.6pt; color: #6b7d89; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td>
                <div class="logo">EMNIRA</div>
                <div class="sub">Electronic Maternal Neonatal Integrated Referral and Analysis System</div>
                <div class="tebal" style="margin-top: 3px;"><?= $e($patient['nama_faskes_perujuk']) ?></div>
            </td>
            <td class="meta">
                <div><span class="tebal">No. dokumen:</span> RJK-<?= str_pad((int) $patient['id_kunjungan'], 6, '0', STR_PAD_LEFT) ?></div>
                <div><span class="tebal">Tanggal rujukan:</span> <?= $patient['waktu_dikirim'] ? $e($waktu($patient['waktu_dikirim'])) : 'belum dikirim' ?></div>
                <div><span class="tebal">Status:</span> <?= $e($status['label']) ?></div>
                <div><span class="tebal">RS tujuan:</span> <?= $e($patient['nama_faskes_tujuan']) ?></div>
                <div class="muted">Dicetak <?= $e(date('d/m/Y H:i')) ?> · <?= $e($dicetak_oleh) ?></div>
            </td>
        </tr>
    </table>

    <div class="judul">FORMULIR RUJUKAN NEONATUS TERINTEGRASI (SBAR, KLASIFIKASI LAHIR &amp; DIAGNOSIS ICD-10)</div>

    <?php if ($flags): ?>
        <?php foreach ($flags as $flag): ?>
            <div class="flag" style="background: <?= $flag_warna[$flag['level']][0] ?>; border-color: <?= $flag_warna[$flag['level']][1] ?>;"><?= $e($flag['text']) ?></div>
        <?php endforeach; ?>
    <?php endif; ?>

    <h2>1. Identitas neonatus, orang tua &amp; riwayat persalinan</h2>
    <table class="info">
        <tr>
            <td style="width: 50%;"><span class="lbl">Nama bayi:</span> <?= $e($patient['nama']) ?> · <span class="lbl">No. RM:</span> <?= $e($patient['no_rm']) ?></td>
            <td><span class="lbl">JK:</span> <?= $e($patient['jenis_kelamin'] ? $jenis_kelamin[$patient['jenis_kelamin']] : null) ?> · <span class="lbl">Bayi ke-</span><?= (int) $patient['bayi_ke'] ?> dari <?= (int) $patient['jumlah_bayi'] ?></td>
        </tr>
        <tr>
            <td><span class="lbl">Nama ibu / ayah:</span> <?= $e($patient['nama_ibu_tertaut'] ?: $patient['nama_ibu']) ?> / <?= $e($patient['nama_ayah']) ?></td>
            <td><span class="lbl">NIK ibu:</span> <?= $e($patient['nik_ibu']) ?> · <span class="lbl">NIK bayi:</span> <?= $e($patient['nik']) ?></td>
        </tr>
        <tr>
            <td colspan="2"><span class="lbl">Penjamin:</span> <?= $e(Kunjungan_model::label_penjamin($patient)) ?></td>
        </tr>
        <tr>
            <td><span class="lbl">Tgl/jam lahir:</span> <?= $e($waktu($patient['waktu_lahir'])) ?> · <span class="lbl">Usia dirujuk:</span> <?= $e($umur_dirujuk) ?></td>
            <td><span class="lbl">Alamat:</span> <?= $e($patient['alamat']) ?></td>
        </tr>
        <tr>
            <td><span class="lbl">Gravida / usia gestasi:</span> <?= $e($nilai_p('gravida_ibu')) ?> / <?= $nilai_p('usia_gestasi_minggu') !== null ? (int) $nilai_p('usia_gestasi_minggu') . ' mgg' : '—' ?> · <span class="lbl">Penolong:</span> <?= $e($teks['pilihan']['penolong']) ?></td>
            <td><span class="lbl">Steroid antepartum:</span> <?= $e($teks['pilihan']['steroid_antepartum']) ?></td>
        </tr>
        <tr>
            <td colspan="2">
                <span class="lbl">Skrining triple eliminasi ibu:</span>
                <?php $bagian = []; ?>
                <?php foreach ($pr['skrining'] as $field => $item): ?>
                    <?php $bagian[] = '<span class="' . ($nilai_p($field) === 'reaktif' ? 'merah' : '') . '">' . html_escape($item['label']) . ': ' . $e($teks['skrining'][$field]) . '</span>'; ?>
                <?php endforeach; ?>
                <?= implode(' | ', $bagian) ?>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <span class="lbl">Cara persalinan utama:</span> <?= $e($teks['pilihan']['cara_persalinan']) ?><br>
                <span class="lbl">Tindakan / intervensi penyerta:</span> <?= $e($teks['tindakan_penyerta'] ?: 'Tidak ada') ?>
            </td>
        </tr>
        <tr>
            <td><span class="lbl">Indikasi / penyulit utama:</span> <?= $e($teks['pilihan']['penyulit_utama']) ?></td>
            <td>
                <span class="lbl">Ketuban:</span> <?= $e($teks['pilihan']['warna_ketuban']) ?>
                (pecah: <?= $e($nilai_p('waktu_ketuban_pecah') ? $waktu($nilai_p('waktu_ketuban_pecah')) : null) ?>
                | durasi: <?= $lama_ketuban_jam !== null ? (int) floor($lama_ketuban_jam) . ' jam ' . ((int) round($lama_ketuban_jam * 60) % 60) . ' mnt' : '—' ?>)
            </td>
        </tr>
        <tr>
            <td>
                <span class="lbl">Antropometri:</span>
                BB <?= $e($angka($nilai_p('bb_gram'))) ?> g | PB <?= $e($angka($nilai_p('pb_cm'))) ?> cm |
                LK <?= $e($angka($nilai_p('lk_cm'))) ?> cm | LD <?= $e($angka($nilai_p('ld_cm'))) ?> cm
            </td>
            <td>
                <span class="lbl">Lama persalinan:</span>
                Kala I <?= $e($angka($nilai_p('kala1_jam'))) ?> jam | Kala II <?= $e($angka($nilai_p('kala2_menit'))) ?> mnt |
                Kala III <?= $e($angka($nilai_p('kala3_menit'))) ?> mnt | Kala IV <?= $e($angka($nilai_p('kala4_jam'))) ?> jam
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <span class="lbl">Skor APGAR:</span> <?= $apgar ? '' : 'belum diisi' ?>
                <?php if ($apgar): ?>
                    <table class="data" style="margin-top: 3px;">
                        <tr>
                            <th class="kiri">Kriteria APGAR</th>
                            <?php foreach ($pr['apgar_menit'] as $menit): ?>
                                <th>Mnt-<?= (int) $menit ?></th>
                            <?php endforeach; ?>
                        </tr>
                        <?php foreach ($pr['apgar'] as $field => $kriteria): ?>
                            <tr>
                                <td class="kiri"><?= $e($kriteria['label']) ?></td>
                                <?php foreach ($pr['apgar_menit'] as $menit): ?>
                                    <td class="tengah"><?= isset($apgar[$menit]) ? (int) $apgar[$menit][$field] : '—' ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td class="kiri tebal">Total skor APGAR</td>
                            <?php foreach ($pr['apgar_menit'] as $menit): ?>
                                <td class="tengah tebal" style="<?= isset($apgar[$menit]) ? $zona_sel[$apgar[$menit]['hasil']['zona']] : '' ?>">
                                    <?= isset($apgar[$menit]) ? (int) $apgar[$menit]['skor'] : '—' ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    </table>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td colspan="2"><span class="lbl">Riwayat resusitasi saat lahir (IDAI 2022):</span> <?= $e($teks['resusitasi'] ?: 'Tidak ada data') ?></td>
        </tr>
    </table>

    <h2>2. Status klasifikasi lahir &amp; diagnosis rujukan (ICD-10)</h2>
    <table class="info">
        <tr>
            <td class="lbl" style="width: 32%;">1. Status klasifikasi lahir</td>
            <td class="biru"><?= $e($klasifikasi) ?></td>
        </tr>
        <tr>
            <td class="lbl">2. Diagnosis utama / alasan rujukan</td>
            <td class="merah"><?= $utama ? $e($utama['label'] . ' [' . $utama['kode'] . ']') : '—' ?></td>
        </tr>
        <tr>
            <td class="lbl">3. Diagnosis penyerta / sekunder</td>
            <td>
                <?= $penyerta ? $e(implode('; ', array_map(function ($row) {
                    return $row['label'] . ' [' . $row['kode'] . ']';
                }, $penyerta))) : 'Tidak ada' ?>
            </td>
        </tr>
    </table>

    <h2>3. Daftar tilik penyulit perinatal, imunisasi &amp; asesmen nyeri (NIPS)</h2>
    <table class="info">
        <?php
        $sel_penyulit = [];
        $nomor = 0;
        foreach ($diagnosis_rules['penyulit'] as $kategori => $definisi) {
            $nomor++;
            $sel_penyulit[] = '<span class="lbl">' . $nomor . '. ' . html_escape($definisi['label']) . ':</span><br>'
                . $e($teks['penyulit'][$kategori] ?: 'Tidak ada data');
        }
        $sel_penyulit[] = '<span class="lbl">Perawatan awal:</span><br>' . $e($teks['perawatan_awal'] ?: 'Tidak ada data');
        ?>
        <?php foreach (array_chunk($sel_penyulit, 3) as $baris): ?>
            <tr>
                <?php foreach ($baris as $sel): ?>
                    <td style="width: 33.3%;"><?= $sel ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        <tr>
            <td colspan="2"><span class="lbl">Riwayat imunisasi &amp; profilaksis:</span> <?= $e($teks['imunisasi'] ?: 'Tidak ada data') ?></td>
            <td>
                <span class="lbl">Total skor nyeri NIPS:</span>
                <?= $nips ? (int) $nips['skor'] . ' / 7 (' . $e($nips['label']) . ')' : '—' ?>
            </td>
        </tr>
    </table>

    <h2>4. Ringkasan komunikasi serah terima klinis (SBAR)</h2>
    <table class="sbar">
        <?php
        $sbar_label = [
            'S' => ['S — Situation', 'Situasi & diagnosis'],
            'B' => ['B — Background', 'Latar belakang klinis'],
            'A' => ['A — Assessment', 'Penilaian terkini'],
            'R' => ['R — Recommendation', 'Tindakan & permintaan']
        ];
        ?>
        <?php foreach ($sbar_label as $huruf => list($label, $sub)): ?>
            <tr>
                <td class="huruf"><?= $label ?><small><?= $sub ?></small></td>
                <td><?= $e($sbar[$huruf]) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <div class="pisah-halaman"></div>
    <div class="judul">LAMPIRAN: LEMBAR STABILISASI &amp; MONITORING NEONATUS (PRARUJUKAN &amp; TRANSPOR)</div>

    <h2>B. Tindakan stabilisasi yang telah diberikan di faskes perujuk</h2>
    <?php if ($protokol): ?>
        <?php
        $status_label = function ($item, $status) use ($stabilisasi_status) {
            if ($status === 'tidak_diperlukan') {
                return $stabilisasi_status['tidak_diperlukan'];
            }

            return isset($stabilisasi_status[$item['jenis']][$status]) ? $stabilisasi_status[$item['jenis']][$status] : $status;
        };

        // Kelompokkan per protokol lalu per komponen, mengikuti urutan dari model.
        $checklist = [];
        foreach ($stabilisasi_items as $id_item => $item) {
            $checklist[$item['id_diagnosis']][$item['komponen']][$id_item] = $item;
        }
        ?>
        <table class="info">
            <tr>
                <td style="width: 22%;" class="tebal">Disposisi triase ESI</td>
                <td>
                    <?= $disposisi_esi
                        ? $e($this->ringkasan_neonatal->label_esi($esi_neonatal, $disposisi_esi['esi_level']))
                        : ($patient['status_rujukan'] === 'draf' ? 'Belum ditetapkan' : 'Tidak ditetapkan perujuk') ?>
                    <?php if ($disposisi_esi && $disposisi_esi['alasan_beda']): ?>
                        — berbeda dari saran ESI <?= (int) $disposisi_esi['esi_level_saran'] ?>: <?= $e($disposisi_esi['alasan_beda']) ?>
                    <?php endif; ?>
                </td>
                <td style="width: 22%;" class="tebal">Kelengkapan protokol</td>
                <td style="width: 16%;">
                    <?= $stabilisasi_ringkasan['persen'] === null ? '—' : (int) $stabilisasi_ringkasan['persen'] . '%' ?>
                    (<?= (int) $stabilisasi_ringkasan['selesai'] ?>/<?= (int) $stabilisasi_ringkasan['total'] ?><?= !empty($stabilisasi_ringkasan['proses']) ? ', ' . (int) $stabilisasi_ringkasan['proses'] . ' dalam proses' : '' ?>)
                </td>
            </tr>
        </table>

        <?php foreach ($checklist as $id_diagnosis => $komponen_list): ?>
            <table class="data">
                <tr>
                    <th class="kiri" colspan="4"><?= $e($protokol[$id_diagnosis]['kode'] . ' · ' . $protokol[$id_diagnosis]['nama']) ?></th>
                </tr>
                <tr>
                    <th class="kiri">Butir protokol</th>
                    <th style="width: 13%;">Status</th>
                    <th class="kiri" style="width: 25%;">Detail / alasan</th>
                    <th style="width: 9%;">Jam</th>
                </tr>
                <?php foreach ($komponen_list as $komponen => $komponen_items): ?>
                    <tr>
                        <td colspan="4" class="tebal" style="background: #f1f7f9;"><?= $e($stabilisasi_komponen[$komponen]) ?></td>
                    </tr>
                    <?php foreach ($komponen_items as $id_item => $item): ?>
                        <?php
                        $row = isset($pelaksanaan[$id_item]) ? $pelaksanaan[$id_item] : null;
                        $status_item = $row ? $row['status'] : 'belum';
                        $catatan = $row ? implode(' — ', array_filter([$this->stabilisasi->satuan_oksigen($row['detail_tindakan']), $row['alasan']])) : '';
                        $label_item = $status_label($item, $status_item);

                        // Red flag adalah peringatan; yang tidak terdeteksi bukan berarti dinilai tidak ada.
                        if (isset($red_flag[$id_item])) {
                            $label_item = $red_flag[$id_item]['aktif'] ? 'Terpenuhi' : '—';
                            $catatan = $red_flag[$id_item]['keterangan'];
                        }
                        ?>
                        <tr>
                            <td><?= $e($item['teks_standar']) ?></td>
                            <td class="tengah"><?= $e($label_item) ?></td>
                            <td><?= $e($catatan) ?></td>
                            <td class="tengah"><?= $row && $row['waktu_pelaksanaan'] ? $e($jam($row['waktu_pelaksanaan'])) : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </table>
        <?php endforeach; ?>

        <p class="tebal" style="margin: 6px 0 2px;">Tindakan di luar protokol</p>
    <?php endif; ?>
    <table class="data">
        <tr>
            <th class="kiri" style="width: 28%;">Jenis tindakan / terapi</th>
            <th style="width: 10%;">Status</th>
            <th class="kiri">Metode / dosis / keterangan</th>
            <th style="width: 13%;">Jam pemberian</th>
        </tr>
        <?php $nomor = 0; ?>
        <?php foreach ($perawatan_rules['tindakan'] as $kode => $definisi): ?>
            <?php
            $nomor++;
            $row = isset($tindakan[$kode]) ? $tindakan[$kode] : null;
            ?>
            <tr>
                <td class="tebal"><?= $nomor ?>. <?= $e($definisi['label']) ?></td>
                <td class="tengah"><?= $row ? $e($perawatan_rules['tindakan_status'][$row['status']]) : '—' ?></td>
                <td><?= $e($row ? $row['keterangan'] : null) ?></td>
                <td class="tengah"><?= $row && $row['waktu'] ? $e($jam($row['waktu'])) : '—' ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <h2>C. Tabel monitoring berkala (prarujukan &amp; selama di ambulans)</h2>
    <table class="data">
        <tr>
            <th>Jam</th>
            <?php foreach ($dr['vital'] as $parameter): ?>
                <th><?= $e($parameter['label']) ?><span class="rentang"><?= $e($this->downes->rentang($parameter)) ?></span></th>
            <?php endforeach; ?>
            <th>Warna kulit &amp; tonus</th>
            <th>Skor Downes</th>
            <th>Zona</th>
            <th>Keterangan / tindakan</th>
        </tr>
        <?php foreach ($monitoring as $row): ?>
            <tr>
                <td class="tengah"><?= $e($jam($row['waktu_monitoring'])) ?></td>
                <?php foreach (array_keys($dr['vital']) as $field): ?>
                    <?php $zona = isset($row['hasil']['parameter'][$field]) ? $row['hasil']['parameter'][$field] : 'hijau'; ?>
                    <td class="tengah" style="<?= $row[$field] !== null ? $zona_sel[$zona] : '' ?>"><?= $e($angka($row[$field])) ?></td>
                <?php endforeach; ?>
                <td>
                    <?php
                    $kulit = [];
                    foreach (['warna_kulit', 'tonus'] as $field) {
                        if ($row[$field] !== null && isset($dr['pilihan'][$field][$row[$field]])) {
                            $kulit[] = $dr['pilihan'][$field][$row[$field]]['label'];
                        }
                    }
                    ?>
                    <?= $e(implode(', ', $kulit)) ?>
                </td>
                <td class="tengah tebal" style="<?= $row['downes_zona'] ? $zona_sel[$row['downes_zona']] : '' ?>"><?= $row['downes_skor'] !== null ? (int) $row['downes_skor'] : '—' ?></td>
                <td class="tengah" style="<?= $zona_sel[$row['zona']] ?>"><?= $e(ucfirst($row['zona'])) ?></td>
                <td><?= $e($row['keterangan']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php for ($i = 0; $i < $baris_kosong; $i++): ?>
            <tr>
                <?php for ($kolom = 0; $kolom < count($dr['vital']) + 5; $kolom++): ?>
                    <td style="height: 14px;"></td>
                <?php endfor; ?>
            </tr>
        <?php endfor; ?>
    </table>

    <h2>D. Panduan penilaian skor Downes</h2>
    <table class="data">
        <tr>
            <th class="kiri">Parameter</th>
            <th>Skor 0</th>
            <th style="background: #fff4cc;">Skor 1</th>
            <th style="background: #fde2e4;">Skor 2</th>
        </tr>
        <?php foreach ($dr['downes'] as $kriteria): ?>
            <tr>
                <td class="tebal"><?= $e($kriteria['label']) ?></td>
                <?php foreach ($kriteria['skor'] as $label): ?>
                    <td class="tengah"><?= $e($label) ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        <tr>
            <td colspan="4">
                <span class="tebal">Interpretasi:</span>
                <?php $bawah = 0; ?>
                <?php foreach ($dr['downes_zona'] as $kategori): ?>
                    • <?= $bawah === (int) $kategori['maks'] ? $bawah : $bawah . '–' . (int) $kategori['maks'] ?>:
                    <?= $e(mb_strtoupper($kategori['zona']) . ' — ' . $kategori['label']) ?> (<?= $e($kategori['tindakan']) ?>)
                    <?php $bawah = (int) $kategori['maks'] + 1; ?>
                <?php endforeach; ?>
            </td>
        </tr>
    </table>

    <h2>E. Serah terima pasien &amp; tanda tangan pengesahan</h2>
    <table class="info">
        <tr>
            <td>
                <span class="lbl">Jam berangkat dari faskes perujuk:</span> <?= $patient['waktu_berangkat'] ? $e($waktu($patient['waktu_berangkat'])) : '........ WIB' ?>
                | <span class="lbl">Jam tiba di RS tujuan:</span> <?= $patient['waktu_tiba'] ? $e($waktu($patient['waktu_tiba'])) : '........ WIB' ?><br>
                <span class="lbl">Tanda vital saat tiba:</span>
                Suhu ........ °C | Napas ........ x/mnt | Nadi ........ x/mnt | SpO₂ ........ % | GDS ........ mg/dL | Skor Downes ........
            </td>
        </tr>
    </table>
    <table class="ttd">
        <tr>
            <th>Petugas faskes perujuk</th>
            <th>Petugas RS penerima</th>
            <th>Keluarga / wali pasien</th>
        </tr>
        <tr>
            <td>
                ( <?= $patient['pendamping_petugas'] ? $e($patient['pendamping_petugas']) : str_repeat('.', 40) ?> )<br>
                SIP: <?= $patient['pendamping_petugas_sip'] ? $e($patient['pendamping_petugas_sip']) : str_repeat('.', 30) ?><br>
                NIP/STR: <?= $patient['pendamping_petugas_nip'] ? $e($patient['pendamping_petugas_nip']) : str_repeat('.', 30) ?>
            </td>
            <td>
                <?php // Petugas RS yang mencatat kedatangan adalah penerima serah terima pasien. ?>
                ( <?= $patient['nama_pencatat_tiba'] ? $e($patient['nama_pencatat_tiba']) : str_repeat('.', 40) ?> )<br>
                SIP: <?= $patient['sip_pencatat_tiba'] ? $e($patient['sip_pencatat_tiba']) : str_repeat('.', 30) ?><br>
                NIP/STR: <?= $patient['str_pencatat_tiba'] ? $e($patient['str_pencatat_tiba']) : str_repeat('.', 30) ?>
            </td>
            <td>
                ( <?= $patient['pendamping_keluarga'] ? $e($patient['pendamping_keluarga']) : str_repeat('.', 40) ?> )<br>
                Hubungan: <?= $patient['pendamping_keluarga_hubungan'] ? $e($patient['pendamping_keluarga_hubungan']) : 'wali / orang tua bayi' ?>
            </td>
        </tr>
    </table>

    <div class="catatan-kaki">
        Dokumen disusun otomatis oleh EMNIRA dari rekam medis bayi. Sel merah/kuning = di luar batas normal.
    </div>
</body>
</html>
