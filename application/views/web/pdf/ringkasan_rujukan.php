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
        @page { margin: 22mm 14mm 18mm 14mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 8.6pt; color: #243746; line-height: 1.35; }
        h1 { font-size: 14pt; margin: 0; color: #152d3b; }
        h2 { font-size: 10pt; margin: 14px 0 6px; padding: 4px 8px; background: #152d3b; color: #fff; }
        h2 .huruf { display: inline-block; width: 14px; margin-right: 6px; padding: 0 3px; background: #8b2c5f; text-align: center; }
        h3 { font-size: 8.6pt; margin: 8px 0 4px; color: #8b2c5f; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; }
        .kop td { vertical-align: top; }
        .kop .logo { font-size: 15pt; font-weight: bold; color: #8b2c5f; letter-spacing: 1px; }
        .kop .sub { font-size: 7.5pt; color: #617382; }
        .kop .meta { text-align: right; font-size: 7.5pt; color: #617382; }
        .garis { border-bottom: 2px solid #8b2c5f; margin: 6px 0 10px; }
        .badge { display: inline-block; padding: 1px 6px; border-radius: 3px; font-size: 7.5pt; font-weight: bold; color: #fff; }
        .info td { padding: 3px 6px; border: 1px solid #dfe7ec; vertical-align: top; }
        .info .label { width: 23%; background: #f4f7fa; color: #4b5f6d; }
        .data th { background: #eef3f6; color: #34495a; font-size: 7.6pt; text-align: left; padding: 4px 5px; border: 1px solid #dfe7ec; }
        .data td { padding: 3px 5px; border: 1px solid #dfe7ec; vertical-align: top; }
        .flag { margin: 0 0 3px; padding: 3px 7px; border-left: 3px solid; }
        .muted { color: #7a8c99; }
        .kotak { padding: 6px 8px; border: 1px solid #dfe7ec; }
        .skor { font-size: 20pt; font-weight: bold; line-height: 1; }
        .kecil { font-size: 7.5pt; }
        .tengah { text-align: center; }
        .kanan { text-align: right; }
        .tebal { font-weight: bold; }
        .tidak-pecah, tr { page-break-inside: avoid; }
        .catatan-kaki { margin-top: 14px; padding-top: 6px; border-top: 1px solid #dfe7ec; font-size: 7pt; color: #7a8c99; }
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

    <?php if ($flags): ?>
        <h3>Kewaspadaan</h3>
        <?php foreach ($flags as $flag): ?>
            <?php list($latar, $warna) = $flag_warna[$flag['level']]; ?>
            <div class="flag" style="background: <?= $latar ?>; border-color: <?= $warna ?>; color: <?= $warna ?>;"><?= $e($flag['text']) ?></div>
        <?php endforeach; ?>
    <?php endif; ?>

    <h2><span class="huruf">S</span>Situation</h2>
    <table class="info">
        <tr>
            <td class="label">Triase ESI (Puskesmas)</td>
            <td>
                <?php if ($triase_terakhir): ?>
                    <?php $level_triase = $triase_rules['level'][(int) $triase_terakhir['level_akhir']]; ?>
                    <strong><?= $e($level_triase['label']) ?></strong>
                    <span class="muted">· target <?= $e($level_triase['target']) ?> · <?= $e($waktu($triase_terakhir['waktu_triase'])) ?></span>
                    <div class="kecil"><?= $e($triase_terakhir['rasional']) ?></div>
                    <?php if ((int) $triase_terakhir['level_akhir'] !== (int) $triase_terakhir['level_usulan']): ?>
                        <div class="kecil muted">Usulan algoritma ESI <?= (int) $triase_terakhir['level_usulan'] ?>; alasan: <?= $e($triase_terakhir['alasan_ubah']) ?></div>
                    <?php endif; ?>
                <?php else: ?>
                    —
                <?php endif; ?>
            </td>
        </tr>
        <?php if ($ada_disposisi): ?>
            <?php // Disposisi per protokol melengkapi triase saat datang; level yang lebih gawat menentukan urgensi. ?>
            <tr>
                <td class="label">Disposisi ESI (protokol stabilisasi)</td>
                <td>
                    <?php if ($disposisi_esi): ?>
                        <?php $level_esi = $esi_levels[(int) $disposisi_esi['esi_level']]; ?>
                        <strong><?= $e($level_esi['label']) ?></strong>
                        <span class="muted">· <?= $e($level_esi['target']) ?> · <?= $e($waktu($disposisi_esi['updated_at'])) ?></span>
                        <?php if ($disposisi_esi['alasan_beda']): ?>
                            <div class="kecil muted">Saran ESI <?= (int) $disposisi_esi['esi_level_saran'] ?>; alasan berbeda: <?= $e($disposisi_esi['alasan_beda']) ?></div>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php // Setelah dikirim data terkunci, jadi "belum" berarti memang tidak ditetapkan perujuk. ?>
                        <?= $patient['status_rujukan'] === 'draf' ? 'Belum ditetapkan' : 'Tidak ditetapkan perujuk' ?><?= $esi_saran['level'] !== null ? ' (saran ' . $e($esi_levels[$esi_saran['level']]['label']) . ')' : '' ?>
                    <?php endif; ?>
                </td>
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
            <td><?= $e($patient['usia_kehamilan']) ?><?= $patient['usia_kehamilan'] && $patient['dasar_usia_kehamilan'] === 'usg' ? ' (dasar USG ' . $e($tanggal($patient['tgl_usg'])) . ')' : '' ?> · HPHT <?= $e($tanggal($patient['hpht'])) ?> · HPL <?= $e($tanggal($patient['hpl'])) ?></td>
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
        <tr>
            <td class="label">Komorbid ibu</td>
            <td>
                <?php if (!$kondisi_ibu): ?>—<?php endif; ?>
                <?php foreach ($kondisi_ibu as $kode => $catatan): ?>
                    <?php $pilihan = isset($pilihan_map[$kode]) ? $pilihan_map[$kode] : null; ?>
                    <div>
                        <?= $e($pilihan ? $pilihan['label'] : $kode) ?>
                        <?php if ($pilihan && $pilihan['kode_icd10']): ?><span class="muted">[<?= $e($pilihan['kode_icd10']) ?>]</span><?php endif; ?>
                        <?php if ($catatan): ?>— <?= $e($catatan) ?><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </td>
        </tr>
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
                        · DJJ <?= $e($observasi_terakhir['djj_per_menit']) ?> · TBJ <?= $e($observasi_terakhir['tbj_gram'] !== null ? $observasi_terakhir['tbj_gram'] . ' g' : null) ?>
                        · Urin <?= $e($observasi_terakhir['urin_ml_kg_jam'] !== null ? $observasi_terakhir['urin_ml_kg_jam'] . ' mL/kgBB/jam' : null) ?>
                    </div>
                </td>
            </tr>
        </table>

        <table class="data" style="margin-top: 6px;">
            <tr>
                <th>Parameter MEOWS</th>
                <th style="width: 22%;">Nilai</th>
                <th style="width: 10%;" class="tengah">Skor</th>
                <th style="width: 14%;">Zona</th>
            </tr>
            <?php foreach ($meows_rules['parameter'] as $field => $parameter): ?>
                <?php
                $hasil = $observasi_terakhir_hasil['parameter'][$field];
                $nilai = $observasi_terakhir[$field];
                if ($nilai !== null && $parameter['tipe'] === 'pilihan') {
                    $nilai = isset($parameter['pilihan'][$nilai]) ? $parameter['pilihan'][$nilai]['label'] : $nilai;
                } elseif ($nilai !== null) {
                    $nilai = (float) $nilai == floor((float) $nilai) ? (int) $nilai : str_replace('.', ',', (string) (float) $nilai);
                    $nilai .= isset($parameter['satuan_tampil']) ? $parameter['satuan_tampil'] : ' ' . $parameter['satuan'];
                }
                ?>
                <tr>
                    <td><?= $e($parameter['label']) ?></td>
                    <td><?= $e($nilai) ?></td>
                    <td class="tengah"><?= $hasil ? (int) $hasil['skor'] : '—' ?></td>
                    <td style="color: <?= $hasil ? $zona_warna[$hasil['zona']] : '#7a8c99' ?>;" class="tebal"><?= $hasil ? $e(ucfirst($hasil['zona'])) : '—' ?></td>
                </tr>
            <?php endforeach; ?>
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
                <th class="tengah">MEOWS</th>
            </tr>
            <?php foreach (array_reverse(array_slice($observasi, 0, 12)) as $row): ?>
                <tr>
                    <td><?= $e($waktu($row['waktu_observasi'])) ?></td>
                    <td class="tengah"><?= $e($row['td_sistolik_mmhg']) ?>/<?= $e($row['td_diastolik_mmhg']) ?></td>
                    <td class="tengah"><?= $e($row['nadi_per_menit']) ?></td>
                    <td class="tengah"><?= $e($row['rr_per_menit']) ?></td>
                    <td class="tengah"><?= $e($row['spo2_persen']) ?></td>
                    <td class="tengah"><?= $e($row['suhu_celsius']) ?></td>
                    <td class="tengah tebal" style="color: <?= $row['meows_zona'] ? $zona_warna[$row['meows_zona']] : '#7a8c99' ?>;"><?= $e($row['meows_skor']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <h3>Keluhan, his, Leopold &amp; VT terakhir</h3>
    <?php if (!$pemeriksaan_terakhir): ?>
        <p class="muted">Belum ada catatan keluhan, his, Leopold, atau VT.</p>
    <?php endif; ?>
    <?php foreach ($pemeriksaan_terakhir as $judul_bagian => $kelompok_list): ?>
        <table class="info tidak-pecah" style="margin-bottom: 4px;">
            <?php foreach ($kelompok_list as $judul_kelompok => $kelompok): ?>
                <tr>
                    <td class="label">
                        <?= $e($judul_kelompok) ?>
                        <div class="kecil muted"><?= $e($waktu($kelompok['waktu'])) ?></div>
                    </td>
                    <td>
                        <?php foreach ($kelompok['isi'] as $label => $nilai): ?>
                            <div><span class="muted"><?= $e($label) ?>:</span> <?= $e($nilai) ?></div>
                        <?php endforeach; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endforeach; ?>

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
            <?php foreach (array_reverse(array_slice($riwayat_vt, 0, 12)) as $row): ?>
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
            <?php foreach (array_slice($lab, 0, 8) as $row): ?>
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
        Skor MEOWS memakai aturan <?= $e($meows_rules['versi']) ?>. Gunakan sebagai ringkasan rujukan; keputusan klinis tetap pada tenaga kesehatan yang menangani.
    </div>
</body>
</html>
