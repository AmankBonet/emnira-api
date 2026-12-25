<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$e = function ($value) {
    return html_escape($value === null || $value === '' ? '—' : (string) $value);
};

$tanggal = function ($value) {
    $date = $value ? DateTime::createFromFormat('!Y-m-d', $value) : false;

    return $date ? $date->format('d/m/Y') : '—';
};

$waktu = function ($value) {
    $date = $value ? DateTime::createFromFormat('Y-m-d H:i:s', $value) : false;

    return $date ? $date->format('d/m/Y H:i') : '—';
};

$jam = function ($value) {
    return $value ? substr($value, 11, 5) : '—';
};

$durasi = function ($dari, $sampai) {
    if (!$dari || !$sampai) {
        return '—';
    }

    // Waktu tiba hanya sampai menit, sehingga selisih di menit yang sama bisa negatif beberapa detik.
    $menit = max(0, (int) floor((strtotime($sampai) - strtotime($dari)) / 60));

    return $menit >= 60 ? floor($menit / 60) . ' jam ' . ($menit % 60) . ' mnt' : $menit . ' mnt';
};

$status = $status_rujukan[$patient['status_rujukan']];
$zona_warna = [
    'normal' => '#198754',
    'kuning' => '#b38600',
    'merah' => '#c62828'
];
// Warna Bootstrap pada config level ESI dipetakan ke heks karena dompdf tidak memuat Bootstrap.
$warna_level = [
    'danger' => '#c62828',
    'warning' => '#b38600',
    'success' => '#198754',
    'primary' => '#1f5fa8',
    'biru' => '#1f5fa8',
    'info' => '#0b7285',
    'secondary' => '#6c7a86'
];
$hex_level = function ($level) use ($warna_level) {
    return $level && isset($warna_level[$level['warna']]) ? $warna_level[$level['warna']] : '#6c7a86';
};
$flag_warna = [
    'bahaya' => ['#fdecee', '#c62828'],
    'risiko' => ['#fff7e0', '#b38600'],
    'data' => ['#e8f4fb', '#2f6fa8']
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Ringkasan rujukan <?= $e($patient['nama']) ?></title>
    <style>
        @page { margin: 12mm 12mm 16mm 12mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 8.2pt; color: #243746; line-height: 1.3; }
        h1 { font-size: 13pt; margin: 0; color: #152d3b; }
        h2 { font-size: 9.5pt; margin: 9px 0 4px; padding: 3px 8px; background: #152d3b; color: #fff; }
        h2 .huruf { display: inline-block; width: 14px; margin-right: 6px; padding: 0 3px; background: #8b2c5f; text-align: center; }
        h3 { font-size: 8.2pt; margin: 6px 0 3px; color: #8b2c5f; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; }
        .kop td { vertical-align: top; }
        .kop .logo { font-size: 15pt; font-weight: bold; color: #8b2c5f; letter-spacing: 1px; }
        .kop .sub { font-size: 7.5pt; color: #617382; }
        .kop .meta { text-align: right; font-size: 7.5pt; color: #617382; }
        .garis { border-bottom: 2px solid #8b2c5f; margin: 4px 0 6px; }
        .badge { display: inline-block; padding: 1px 6px; border-radius: 3px; font-size: 7.5pt; font-weight: bold; color: #fff; }
        .info td { padding: 2px 6px; border: 1px solid #dfe7ec; vertical-align: top; }
        .info .label { width: 23%; background: #f4f7fa; color: #4b5f6d; }
        .data th { background: #eef3f6; color: #34495a; font-size: 7.6pt; text-align: left; padding: 4px 5px; border: 1px solid #dfe7ec; }
        .data td { padding: 3px 5px; border: 1px solid #dfe7ec; vertical-align: top; }
        .flag { margin: 0 0 3px; padding: 3px 7px; border-left: 3px solid; }
        .muted { color: #5a6873; }
        .kotak { padding: 6px 8px; border: 1px solid #dfe7ec; }
        .skor { font-size: 20pt; font-weight: bold; line-height: 1; }
        .kecil { font-size: 7.5pt; }
        .tengah { text-align: center; }
        .kanan { text-align: right; }
        .tebal { font-weight: bold; }
        .tidak-pecah, tr { page-break-inside: avoid; }
        .catatan-kaki { margin-top: 10px; padding-top: 4px; border-top: 1px solid #dfe7ec; font-size: 7pt; color: #5a6873; }
        .hasil { margin-top: 6px; }
        .hasil td { padding: 6px 10px; color: #fff; vertical-align: middle; }
        .hasil-judul { font-size: 7.5pt; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; }
        .hasil-level { font-size: 17pt; font-weight: bold; line-height: 1.15; }
        .hasil-sub { font-size: 8.5pt; font-weight: bold; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td style="width: 60%;">
                <div class="logo">EMNIRA</div>
                <div class="sub">Electronic Maternal Neonatal Integrated Referral and Analysis System</div>
            </td>
            <td class="meta">
                <div>No. dokumen: <strong>RJK-<?= str_pad((int) $patient['id_kunjungan'], 6, '0', STR_PAD_LEFT) ?></strong></div>
                <div>Dicetak: <?= $e(date('d/m/Y H:i')) ?></div>
                <div>Oleh: <?= $e($dicetak_oleh) ?></div>
            </td>
        </tr>
    </table>
    <div class="garis"></div>

    <table>
        <tr>
            <td><h1>Ringkasan Rujukan Maternal</h1></td>
            <td class="kanan"><span class="badge" style="background: <?= $patient['status_rujukan'] === 'draf' ? '#7a8c99' : '#8b2c5f' ?>;">STATUS: <?= $e(mb_strtoupper($status['label'])) ?></span></td>
        </tr>
    </table>

    <table class="info" style="margin-top: 8px;">
        <tr>
            <td class="label">Nama pasien</td>
            <td class="tebal"><?= $e($patient['nama']) ?></td>
            <td class="label">No. RM</td>
            <td><?= $e($patient['no_rm']) ?></td>
        </tr>
        <tr>
            <td class="label">Tgl. lahir / umur</td>
            <td><?= $e($tanggal($patient['tgl_lahir'])) ?> (<?= $e($umur) ?>)</td>
            <td class="label">Tgl. registrasi</td>
            <td><?= $e($tanggal($patient['tgl_reg'])) ?></td>
        </tr>
        <tr>
            <td class="label">NIK</td>
            <td><?= $e($patient['nik']) ?></td>
            <td class="label">Penjamin</td>
            <td><?= $e(Kunjungan_model::label_penjamin($patient)) ?></td>
        </tr>
        <tr>
            <td class="label">Alamat</td>
            <td colspan="3"><?= $e($patient['alamat']) ?></td>
        </tr>
        <tr>
            <td class="label">Faskes perujuk</td>
            <td><?= $e($patient['nama_faskes_perujuk']) ?></td>
            <td class="label">Faskes tujuan</td>
            <td><?= $e($patient['nama_faskes_tujuan']) ?></td>
        </tr>
        <tr>
            <td class="label">Dikirim</td>
            <td><?= $e($waktu($patient['waktu_dikirim'])) ?><?= $patient['nama_pengirim'] ? ' · ' . $e($patient['nama_pengirim']) : '' ?></td>
            <td class="label">Diterima</td>
            <td><?= $e($waktu($patient['waktu_diterima'])) ?><?= $patient['nama_penerima'] ? ' · ' . $e($patient['nama_penerima']) : '' ?></td>
        </tr>
        <?php if ($patient['siap_bed'] !== null): ?>
            <tr>
                <td class="label">Kesiapan RS</td>
                <td colspan="3">
                    <?php foreach ($kesiapan_rs as $field => $label): ?>
                        <span style="margin-right: 8px; color: <?= (int) $patient[$field] === 1 ? '#198754' : '#c62828' ?>;">
                            <?= $e($label) ?>: <strong><?= (int) $patient[$field] === 1 ? 'tersedia' : 'tidak tersedia' ?></strong>
                        </span>
                    <?php endforeach; ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="label">Dokter arahan</td>
            <td><?= $e($patient['dokter_arahan']) ?></td>
            <td class="label">Berangkat</td>
            <td><?= $e($waktu($patient['waktu_berangkat'])) ?></td>
        </tr>
        <?php if ($patient['pendamping_petugas'] || $patient['pendamping_keluarga']): ?>
            <tr>
                <td class="label">Petugas pendamping</td>
                <td>
                    <?= $e($patient['pendamping_petugas']) ?>
                    <?php if ($patient['pendamping_petugas_nip']): ?>
                        <div class="kecil muted">NIP/STR <?= $e($patient['pendamping_petugas_nip']) ?></div>
                    <?php endif; ?>
                    <?php if ($patient['pendamping_petugas_sip']): ?>
                        <div class="kecil muted">SIP <?= $e($patient['pendamping_petugas_sip']) ?></div>
                    <?php endif; ?>
                </td>
                <td class="label">Keluarga pendamping</td>
                <td>
                    <?= $e($patient['pendamping_keluarga']) ?>
                    <?php if ($patient['pendamping_keluarga_hubungan']): ?>
                        <span class="muted">(<?= $e($patient['pendamping_keluarga_hubungan']) ?>)</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="label">Tiba</td>
            <td><?= $e($waktu($patient['waktu_tiba'])) ?></td>
            <td class="label">Waktu tempuh</td>
            <td><?= $e($durasi($patient['waktu_dikirim'], $patient['waktu_tiba'])) ?> <span class="muted">(target &lt; <?= (int) ($target_tiba_menit / 60) ?> jam)</span></td>
        </tr>
        <?php if ($patient['catatan_penerimaan']): ?>
            <tr>
                <td class="label">Catatan penerimaan</td>
                <td colspan="3"><?= $e($patient['catatan_penerimaan']) ?></td>
            </tr>
        <?php endif; ?>
        <?php if ($patient['umpan_balik']): ?>
            <tr>
                <td class="label">Umpan balik RS</td>
                <td colspan="3">
                    <?= nl2br($e($patient['umpan_balik'])) ?>
                    <div class="kecil muted"><?= $e($waktu($patient['waktu_umpan_balik'])) ?> · <?= $e($patient['nama_pengisi_umpan_balik']) ?></div>
                </td>
            </tr>
        <?php endif; ?>
    </table>

    <?php
    // Keputusan triase dan zona layanan adalah informasi pertama yang dibutuhkan IGD PONEK,
    // sehingga dicetak paling besar sebelum rincian SBAR.
    $level_triase = $triase_terakhir ? $triase_rules['level'][(int) $triase_terakhir['level_akhir']] : null;
    $level_zona = $disposisi_esi ? $esi_levels[(int) $disposisi_esi['esi_level']] : null;
    ?>
    <table class="hasil tidak-pecah">
        <tr>
            <td style="width: <?= $ada_disposisi ? 50 : 100 ?>%; background: <?= $hex_level($level_triase) ?>;">
                <div class="hasil-judul">Triase ESI (Puskesmas)</div>
                <div class="hasil-level"><?= $level_triase ? $e($level_triase['label']) : 'Belum ditriase' ?></div>
                <?php if ($level_triase): ?>
                    <div class="hasil-sub">Target <?= $e($level_triase['target']) ?> · <?= $e($waktu($triase_terakhir['waktu_triase'])) ?></div>
                <?php endif; ?>
            </td>
            <?php if ($ada_disposisi): ?>
                <td style="width: 2%; padding: 0; background: #fff;"></td>
                <td style="width: 48%; background: <?= $hex_level($level_zona) ?>;">
                    <div class="hasil-judul">Zona layanan IGD PONEK</div>
                    <?php if ($level_zona): ?>
                        <div class="hasil-level"><?= $e($level_zona['label']) ?></div>
                        <div class="hasil-sub"><?= $e($level_zona['target']) ?></div>
                    <?php else: ?>
                        <?php // Setelah dikirim data terkunci, jadi "belum" berarti memang tidak ditetapkan perujuk. ?>
                        <div class="hasil-level"><?= $patient['status_rujukan'] === 'draf' ? 'Belum ditetapkan' : 'Tidak ditetapkan perujuk' ?></div>
                        <?php if ($esi_saran['level'] !== null): ?>
                            <div class="hasil-sub">Saran sistem: <?= $e($esi_levels[$esi_saran['level']]['label']) ?></div>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
            <?php endif; ?>
        </tr>
    </table>

    <?php if ($flags): ?>
        <h3>Kewaspadaan</h3>
        <?php foreach ($flags as $flag): ?>
            <?php list($latar, $warna) = $flag_warna[$flag['level']]; ?>
            <div class="flag" style="background: <?= $latar ?>; border-color: <?= $warna ?>; color: <?= $warna ?>;"><?= $e($flag['text']) ?></div>
        <?php endforeach; ?>
    <?php endif; ?>

    <h2><span class="huruf">S</span>Situation</h2>
    <table class="info">
        <?php if ($triase_terakhir): ?>
            <?php // Level dan target sudah dicetak besar di panel hasil; di sini cukup dasar penetapannya. ?>
            <tr>
                <td class="label">Dasar triase</td>
                <td>
                    <?= $e($triase_terakhir['rasional']) ?>
                    <?php if ((int) $triase_terakhir['level_akhir'] !== (int) $triase_terakhir['level_usulan']): ?>
                        <div class="kecil muted">Usulan algoritma ESI <?= (int) $triase_terakhir['level_usulan'] ?>; alasan: <?= $e($triase_terakhir['alasan_ubah']) ?></div>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ($disposisi_esi && $disposisi_esi['alasan_beda']): ?>
            <tr>
                <td class="label">Zona layanan</td>
                <td class="kecil">Saran ESI <?= (int) $disposisi_esi['esi_level_saran'] ?>; ditetapkan berbeda karena: <?= $e($disposisi_esi['alasan_beda']) ?></td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="label">Diagnosa kerja</td>
            <td>
                <?php if (!$diagnosis): ?>—<?php endif; ?>
                <?php foreach ($diagnosis as $item): ?>
                    <div><?= $e($item['kode'] . ' ' . $item['nama']) ?></div>
                <?php endforeach; ?>
            </td>
        </tr>
        <tr>
            <td class="label">Usia kehamilan</td>
            <td><?= $e(Kunjungan_model::label_usia_kehamilan($patient)) ?><?= Kunjungan_model::masih_hamil($patient) && $patient['usia_kehamilan'] && $patient['dasar_usia_kehamilan'] === 'usg' ? ' (dasar USG ' . $e($tanggal($patient['tgl_usg'])) . ')' : '' ?> · HPHT <?= $e($tanggal($patient['hpht'])) ?><?= Kunjungan_model::masih_hamil($patient) ? ' · HPL ' . $e($tanggal($patient['hpl'])) : '' ?></td>
        </tr>
        <tr>
            <td class="label">Lokasi asal</td>
            <td><?= $e($patient['lokasi']) ?></td>
        </tr>
    </table>

    <h2><span class="huruf">B</span>Background</h2>
    <table class="info">
        <tr>
            <td class="label">Status obstetri</td>
            <td>
                <?php if ($gpa): ?>
                    <strong><?= $e($gpa['kode_gpa']) ?></strong> · anak hidup <?= (int) $gpa['anak_hidup'] ?> · anak meninggal <?= (int) $gpa['anak_meninggal'] ?>
                <?php else: ?>
                    <?= $e($patient['status_obstetri']) ?>
                <?php endif; ?>
            </td>
        </tr>
        <?php foreach (['penyakit' => 'Komorbid ibu', 'alergi' => 'Alergi'] as $bagian => $label_bagian): ?>
            <tr>
                <td class="label"><?= $label_bagian ?></td>
                <td>
                    <?php if ($status_kondisi_ibu[$bagian] !== 'ada'): ?>
                        <?= $status_kondisi_ibu[$bagian] === 'tidak_ada' ? 'Tidak ada' : 'Belum dikaji' ?>
                    <?php endif; ?>
                    <?php foreach ($kondisi_ibu as $kode => $catatan): ?>
                        <?php
                        if ($this->obstetri->bagian_kondisi($kode) !== $bagian) {
                            continue;
                        }

                        $pilihan = isset($pilihan_map[$kode]) ? $pilihan_map[$kode] : null;
                        ?>
                        <div>
                            <?= $e($pilihan ? $pilihan['label'] : $kode) ?>
                            <?php if ($pilihan && $pilihan['kode_icd10']): ?><span class="muted">[<?= $e($pilihan['kode_icd10']) ?>]</span><?php endif; ?>
                            <?php if ($catatan): ?>— <?= $e($catatan) ?><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <?php if ($riwayat): ?>
        <h3>Riwayat kehamilan terdahulu</h3>
        <table class="data">
            <tr>
                <th style="width: 6%;">Ke</th>
                <th style="width: 9%;">Tahun</th>
                <th style="width: 18%;">Luaran</th>
                <th style="width: 20%;">Metode</th>
                <th>Penyakit / komplikasi</th>
                <th style="width: 22%;">Keterangan</th>
            </tr>
            <?php foreach ($riwayat as $ke => $row): ?>
                <tr>
                    <td class="tengah"><?= (int) $ke ?></td>
                    <td><?= $e($row['tahun_persalinan']) ?></td>
                    <td><?= $e($row['luaran'] ? $riwayat_options['luaran'][$row['luaran']] : null) ?></td>
                    <td><?= $e($row['metode_persalinan'] ? $riwayat_options['metode_persalinan'][$row['metode_persalinan']] : null) ?></td>
                    <td>
                        <?php
                        $label_kondisi = array_map(function ($kode) use ($pilihan_map) {
                            return isset($pilihan_map[$kode]) ? $pilihan_map[$kode]['label'] : $kode;
                        }, $row['kondisi']);
                        ?>
                        <?= $e(implode(', ', $label_kondisi)) ?>
                    </td>
                    <td><?= $e($row['keterangan']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <h2><span class="huruf">A</span>Assessment</h2>
    <?php if ($observasi_terakhir && $observasi_terakhir['meows_zona'] !== null): ?>
        <?php $warna_zona = $zona_warna[$observasi_terakhir['meows_zona']]; ?>
        <table class="tidak-pecah">
            <tr>
                <td class="kotak tengah" style="width: 20%; border-color: <?= $warna_zona ?>; color: <?= $warna_zona ?>;">
                    <div class="kecil tebal">MEOWS TERAKHIR</div>
                    <div class="skor"><?= (int) $observasi_terakhir['meows_skor'] ?></div>
                    <div class="tebal kecil"><?= $e($this->meows->kategori_tersimpan($observasi_terakhir)['label']) ?></div>
                </td>
                <td class="kotak" style="padding-left: 10px;">
                    <div class="tebal"><?= $e($waktu($observasi_terakhir['waktu_observasi'])) ?></div>
                    <div>
                        <?= (int) $observasi_terakhir['meows_jumlah_merah'] ?> parameter merah ·
                        <?= (int) $observasi_terakhir['meows_jumlah_kuning'] ?> kuning ·
                        <?= (int) $observasi_terakhir['meows_parameter_terisi'] ?>/<?= count($meows_rules['parameter']) ?> terisi
                    </div>
                    <div>
                        MAP <?= $e($observasi_terakhir['map_mmhg']) ?> · SI <?= $e($observasi_terakhir['shock_index']) ?>
                        · DJJ <?= $e($observasi_terakhir['djj_per_menit']) ?> · His <?= $e($this->meows->his_ringkas($observasi_terakhir)) ?>
                        · TBJ <?= $e($observasi_terakhir['tbj_gram'] !== null ? $observasi_terakhir['tbj_gram'] . ' g' : null) ?>
                        · Urin <?= $e($observasi_terakhir['urin_ml_kg_jam'] !== null ? $observasi_terakhir['urin_ml_kg_jam'] . ' mL/kgBB/jam' : null) ?>
                    </div>
                    <?php if (!empty($observasi_terakhir['catatan'])): ?>
                        <div><span class="tebal">Catatan:</span> <?= $e($observasi_terakhir['catatan']) ?></div>
                    <?php endif; ?>
                    <?php
                    // Hanya parameter berskor (zona kuning/merah) yang dicetak; parameter normal cukup dihitung.
                    $abnormal = [];
                    foreach ($meows_rules['parameter'] as $field => $parameter) {
                        $hasil = $observasi_terakhir_hasil['parameter'][$field];
                        $nilai = $observasi_terakhir[$field];

                        if (!$hasil || ((int) $hasil['skor'] === 0 && $hasil['zona'] === 'normal')) {
                            continue;
                        }

                        if ($parameter['tipe'] === 'pilihan') {
                            $nilai = isset($parameter['pilihan'][$nilai]) ? $parameter['pilihan'][$nilai]['label'] : $nilai;
                        } else {
                            $nilai = (float) $nilai == floor((float) $nilai) ? (int) $nilai : str_replace('.', ',', (string) (float) $nilai);
                            $nilai .= isset($parameter['satuan_tampil']) ? $parameter['satuan_tampil'] : ' ' . $parameter['satuan'];
                        }

                        $abnormal[] = '<span style="color: ' . $zona_warna[$hasil['zona']] . ';"><strong>' . $e($parameter['label']) . '</strong> '
                            . $e($nilai) . ' (skor ' . (int) $hasil['skor'] . ')</span>';
                    }
                    ?>
                    <div style="margin-top: 3px;">
                        <span class="tebal">Parameter abnormal:</span>
                        <?= $abnormal ? implode('; ', $abnormal) : 'tidak ada' ?>
                    </div>
                    <?php if ($tanda_bahaya_terakhir): ?>
                        <div style="color: #c62828;"><span class="tebal">Tanda bahaya klinis:</span> <?= $e(implode(', ', $tanda_bahaya_terakhir)) ?></div>
                    <?php endif; ?>
                    <?php if ($meows_kategori && $meows_kategori['kode'] !== 'normal'): ?>
                        <div class="kecil muted"><?= $e($meows_kategori['ringkas']) ?></div>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    <?php else: ?>
        <p class="muted">Belum ada observasi MEOWS.</p>
    <?php endif; ?>

    <?php if (count($observasi) > 1): ?>
        <h3>Tren observasi</h3>
        <table class="data">
            <tr>
                <th>Waktu</th>
                <th class="tengah">TD</th>
                <th class="tengah">Nadi</th>
                <th class="tengah">RR</th>
                <th class="tengah">SpO2</th>
                <th class="tengah">Suhu</th>
                <th class="tengah">DJJ</th>
                <th class="tengah">His</th>
                <th class="tengah">MEOWS</th>
            </tr>
            <?php // Enam observasi terakhir cukup menunjukkan arah perubahan tanpa memenuhi halaman. ?>
            <?php foreach (array_reverse(array_slice($observasi, 0, 6)) as $row): ?>
                <tr>
                    <td><?= $e($waktu($row['waktu_observasi'])) ?></td>
                    <td class="tengah"><?= $e($row['td_sistolik_mmhg']) ?>/<?= $e($row['td_diastolik_mmhg']) ?></td>
                    <td class="tengah"><?= $e($row['nadi_per_menit']) ?></td>
                    <td class="tengah"><?= $e($row['rr_per_menit']) ?></td>
                    <td class="tengah"><?= $e($row['spo2_persen']) ?></td>
                    <td class="tengah"><?= $e($row['suhu_celsius']) ?></td>
                    <td class="tengah"><?= $e($row['djj_per_menit']) ?></td>
                    <td class="tengah kecil"><?= $e($this->meows->his_ringkas($row)) ?></td>
                    <td class="tengah tebal" style="color: <?= $row['meows_zona'] ? $zona_warna[$row['meows_zona']] : '#7a8c99' ?>;"><?= $e($row['meows_skor']) ?></td>
                </tr>
                <?php if (!empty($row['catatan'])): ?>
                    <tr>
                        <td colspan="9" class="kecil"><span class="tebal">Catatan:</span> <?= $e($row['catatan']) ?></td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <h3>Keluhan, his, Leopold &amp; VT terakhir</h3>
    <?php if (!$pemeriksaan_terakhir): ?>
        <p class="muted">Belum ada catatan keluhan, his, Leopold, atau VT.</p>
    <?php endif; ?>
    <?php if ($pemeriksaan_terakhir): ?>
        <?php // Satu baris narasi per bagian (anamnesis, his, Leopold I–IV, VT), bukan tabel per butir. ?>
        <table class="info tidak-pecah">
            <?php foreach ($pemeriksaan_terakhir as $judul_bagian => $kelompok_list): ?>
                <?php
                $waktu_bagian = max(array_column($kelompok_list, 'waktu'));
                $kalimat = [];
                foreach ($kelompok_list as $judul_kelompok => $kelompok) {
                    $isi = [];
                    foreach ($kelompok['isi'] as $label => $nilai) {
                        $isi[] = $label . ' ' . $nilai;
                    }

                    // Kelompok yang diambil dari pemeriksaan lebih lama diberi jamnya sendiri.
                    $jam_lain = $kelompok['waktu'] !== $waktu_bagian ? ' (' . $jam($kelompok['waktu']) . ')' : '';
                    $kalimat[] = '<strong>' . $e($judul_kelompok) . '</strong>' . $e($jam_lain) . ': ' . $e(implode(', ', $isi));
                }
                ?>
                <tr>
                    <td class="label">
                        <?= $e($judul_bagian) ?>
                        <div class="kecil muted"><?= $e($waktu($waktu_bagian)) ?></div>
                    </td>
                    <td><?= implode('. ', $kalimat) ?>.</td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <?php
    // Tren VT hanya bermakna bila ada lebih dari satu VT dengan data kemajuan persalinan.
    $riwayat_vt = array_filter($pemeriksaan, function ($row) {
        return $row['vt_pembukaan_cm'] !== null
            || $row['vt_penipisan_persen'] !== null
            || $row['vt_hodge'] !== null
            || $row['vt_ketuban_status'] !== null;
    });
    ?>
    <?php if (count($riwayat_vt) > 1): ?>
        <h3>Tren VT (kemajuan persalinan)</h3>
        <table class="data">
            <tr>
                <th>Waktu</th>
                <th class="tengah">Pembukaan</th>
                <th class="tengah">Penipisan</th>
                <th class="tengah">Hodge</th>
                <th class="tengah">Molase</th>
                <th>Ketuban</th>
            </tr>
            <?php foreach (array_reverse(array_slice($riwayat_vt, 0, 6)) as $row): ?>
                <tr>
                    <td><?= $e($waktu($row['waktu_pemeriksaan'])) ?></td>
                    <td class="tengah"><?= $e($row['vt_pembukaan_cm'] !== null ? (int) $row['vt_pembukaan_cm'] . ' cm' : null) ?></td>
                    <td class="tengah"><?= $e($row['vt_penipisan_persen'] !== null ? (int) $row['vt_penipisan_persen'] . '%' : null) ?></td>
                    <td class="tengah"><?= $e($row['vt_hodge'] !== null ? $pemeriksaan_field['vt_hodge']['pilihan'][(int) $row['vt_hodge']] : null) ?></td>
                    <td class="tengah"><?= $e($row['vt_molase']) ?></td>
                    <td>
                        <?= $e($row['vt_ketuban_status'] !== null ? $pemeriksaan_field['vt_ketuban_status']['pilihan'][$row['vt_ketuban_status']] : null) ?>
                        <?php if ($row['vt_ketuban_warna'] !== null): ?>
                            · <?= $e($pemeriksaan_field['vt_ketuban_warna']['pilihan'][$row['vt_ketuban_warna']]) ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <h3>Hasil laboratorium</h3>
    <?php if (!$lab): ?>
        <p class="muted">Tidak ada hasil laboratorium dari faskes perujuk.</p>
    <?php else: ?>
        <?php
        $angka_lab = function ($nilai) {
            $angka = (float) $nilai;

            return $angka == floor($angka) ? (string) (int) $angka : str_replace('.', ',', (string) round($angka, 1));
        };
        ?>
        <?php
        // Kolom parameter yang tidak pernah diperiksa dibuang agar tabel tidak penuh tanda "—".
        $lab_tampil = array_slice($lab, 0, 8);
        $lab_rules = array_filter($lab_rules, function ($field) use ($lab_tampil) {
            foreach ($lab_tampil as $row) {
                if ($row[$field] !== null) {
                    return true;
                }
            }

            return false;
        }, ARRAY_FILTER_USE_KEY);
        ?>
        <table class="data tidak-pecah">
            <tr>
                <th>Waktu</th>
                <?php foreach ($lab_rules as $parameter): ?>
                    <th class="tengah">
                        <?= $e($parameter['label']) ?>
                        <?php if ($parameter['tipe'] === 'angka'): ?>
                            <div class="kecil">(<?= $e($parameter['satuan']) ?>)</div>
                        <?php endif; ?>
                    </th>
                <?php endforeach; ?>
            </tr>
            <?php foreach ($lab_tampil as $row): ?>
                <tr>
                    <td><?= $e($waktu($row['waktu_pemeriksaan'])) ?></td>
                    <?php foreach ($lab_rules as $field => $parameter): ?>
                        <td class="tengah">
                            <?php if ($row[$field] === null): ?>
                                —
                            <?php elseif ($parameter['tipe'] === 'pilihan'): ?>
                                <?= $e(isset($parameter['pilihan'][$row[$field]]) ? $parameter['pilihan'][$row[$field]] : $row[$field]) ?>
                            <?php else: ?>
                                <?= $e($angka_lab($row[$field])) ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <?php if ($sbar['kriteria']): ?>
        <h3>Red flag terpenuhi</h3>
        <?php foreach ($sbar['kriteria'] as $teks): ?>
            <div>• <?= $e($teks) ?></div>
        <?php endforeach; ?>
    <?php endif; ?>

    <h2><span class="huruf">R</span>Tindakan stabilisasi di faskes perujuk</h2>
    <?php if (!$stabilisasi_items): ?>
        <p class="muted">Checklist stabilisasi belum diisi (diagnosa kerja belum dipilih).</p>
    <?php else: ?>
        <p class="muted kecil">
            Tindakan dilakukan sesuai kewenangan, kemampuan fasilitas, dan keputusan klinisi faskes perujuk.
        </p>
        <p>
            Kelengkapan tindakan stabilisasi:
            <strong><?= $stabilisasi_ringkasan['persen'] === null ? '—' : (int) $stabilisasi_ringkasan['persen'] . '%' ?></strong>
            (<?= (int) $stabilisasi_ringkasan['selesai'] ?> dari <?= (int) $stabilisasi_ringkasan['total'] ?> tindakan selesai<?= !empty($stabilisasi_ringkasan['proses']) ? ', ' . (int) $stabilisasi_ringkasan['proses'] . ' dalam proses' : '' ?>)
        </p>

        <h3>Sudah dilakukan</h3>
        <?php if ($sbar['dilakukan']): ?>
            <table class="data">
                <tr>
                    <th style="width: 10%;">Jam</th>
                    <th style="width: 30%;">Komponen</th>
                    <th>Tindakan</th>
                </tr>
                <?php foreach ($sbar['dilakukan'] as $row): ?>
                    <tr>
                        <td class="tebal"><?= $e($jam($row['waktu'])) ?></td>
                        <td class="muted"><?= $e($row['komponen']) ?></td>
                        <td><?= $e($row['teks']) ?><?= $row['proses'] ? ' <span class="muted">(dalam proses)</span>' : '' ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php else: ?>
            <p class="muted">Belum ada tindakan tercatat.</p>
        <?php endif; ?>

        <?php if ($sbar['belum']): ?>
            <h3 style="color: #c62828;">Belum dilakukan (perlu dilanjutkan)</h3>
            <?php foreach ($sbar['belum'] as $row): ?>
                <div>• <?= $e($row['teks']) ?><?= $row['alasan'] ? ' <span class="muted">— alasan: ' . $e($row['alasan']) . '</span>' : '' ?></div>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>

    <div class="catatan-kaki">
        Dokumen ini dihasilkan otomatis oleh EMNIRA dari data yang tercatat saat dicetak.
        Gunakan sebagai ringkasan rujukan; keputusan klinis tetap pada tenaga kesehatan yang menangani.
    </div>
</body>
</html>
