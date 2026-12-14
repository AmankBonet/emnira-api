<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$id = (int) $patient['id_kunjungan'];
$status = $status_rujukan[$patient['status_rujukan']];

$format_tanggal = function ($value) {
    $date = $value ? DateTime::createFromFormat('!Y-m-d', $value) : false;

    return $date ? $date->format('d/m/Y') : '—';
};

$format_waktu = function ($value) {
    $date = $value ? DateTime::createFromFormat('Y-m-d H:i:s', $value) : false;

    return $date ? $date->format('d/m/Y H:i') : '—';
};

$jam = function ($value) {
    return $value ? substr($value, 11, 5) : '—';
};

$selisih_menit = function ($dari, $sampai) {
    // Waktu tiba hanya sampai menit; selisih di menit yang sama tidak boleh tampil negatif.
    return $dari && $sampai ? max(0, (int) floor((strtotime($sampai) - strtotime($dari)) / 60)) : null;
};

$durasi = function ($menit) {
    if ($menit === null) {
        return '—';
    }

    return $menit >= 60 ? floor($menit / 60) . ' jam ' . ($menit % 60) . ' mnt' : $menit . ' mnt';
};

// $umur disediakan libraries/Ringkasan_rujukan.php.

$zona_class = [
    'normal' => 'success',
    'kuning' => 'warning',
    'merah' => 'danger'
];

$flag_class = [
    'bahaya' => 'danger',
    'risiko' => 'warning',
    'data' => 'info'
];

// Waktu respon dan waktu tempuh dibandingkan dengan target tiba < 2 jam.
$menit_respon = $selisih_menit($patient['waktu_dikirim'], $patient['waktu_diterima']);
$menit_tempuh = $patient['waktu_tiba']
    ? $selisih_menit($patient['waktu_dikirim'], $patient['waktu_tiba'])
    : $selisih_menit($patient['waktu_dikirim'], date('Y-m-d H:i:s'));

// R: dipisah oleh libraries/Ringkasan_rujukan.php (sama dengan isi dokumen PDF).
$dilakukan = $sbar['dilakukan'];
$belum = $sbar['belum'];
$kriteria = $sbar['kriteria'];

// Tren MEOWS: maksimal 12 observasi terakhir, urut waktu.
$tren = array_reverse(array_slice($observasi, 0, 12));
$skor_maks = max(10, $tren ? max(array_map('intval', array_column($tren, 'meows_skor'))) : 0);
?>
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="<?= html_escape(site_url('web/rujukan')) ?>">Rujukan masuk</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= html_escape($patient['nama'] ?: 'Pasien') ?></li>
    </ol>
</nav>

<?php $this->load->view('web/rm/partials/nonaktif', ['patient' => $patient]); ?>

<div class="sbar-layout">
    <div class="sbar-main">
        <section class="card shadow-sm mb-3">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <h1 class="h4 fw-bold mb-1"><?= html_escape($patient['nama'] ?: '—') ?></h1>
                        <div class="text-secondary small">
                            RM <?= html_escape($patient['no_rm'] ?: '—') ?> · <?= html_escape($umur) ?>
                            · dari <strong><?= html_escape($patient['nama_faskes_perujuk'] ?: '—') ?></strong>
                        </div>
                    </div>
                    <span class="badge <?= $status['badge'] ?> fs-6"><?= html_escape($status['label']) ?></span>
                </div>

                <?php if (!$is_bayi): ?>
                    <?php
                    // Keputusan triase dan zona layanan IGD PONEK ditampilkan paling besar
                    // agar terbaca sekilas sebelum petugas membaca rincian SBAR.
                    $hasil_triase = $triase_terakhir ? $triase_rules['level'][(int) $triase_terakhir['level_akhir']] : null;
                    $hasil_zona = $disposisi_esi ? $esi_levels[(int) $disposisi_esi['esi_level']] : null;
                    ?>
                    <div class="hasil-triase mt-3">
                        <div class="hasil-triase-kotak text-bg-<?= html_escape($hasil_triase ? $hasil_triase['warna'] : 'secondary') ?>">
                            <span>Triase ESI (Puskesmas)</span>
                            <strong><?= html_escape($hasil_triase ? $hasil_triase['label'] : 'Belum ditriase') ?></strong>
                            <?php if ($hasil_triase): ?>
                                <em>Target <?= html_escape($hasil_triase['target']) ?> · <?= html_escape($format_waktu($triase_terakhir['waktu_triase'])) ?></em>
                            <?php endif; ?>
                        </div>
                        <?php if ($ada_disposisi): ?>
                            <div class="hasil-triase-kotak text-bg-<?= html_escape($hasil_zona ? $hasil_zona['warna'] : 'secondary') ?>">
                                <span>Zona layanan IGD PONEK</span>
                                <strong><?= html_escape($hasil_zona ? $hasil_zona['label'] : 'Tidak ditetapkan perujuk') ?></strong>
                                <?php if ($hasil_zona): ?>
                                    <em><?= html_escape($hasil_zona['target']) ?></em>
                                <?php elseif ($esi_saran['level'] !== null): ?>
                                    <em>Saran sistem: <?= html_escape($esi_levels[$esi_saran['level']]['label']) ?></em>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($flags): ?>
                    <ul class="list-unstyled d-flex flex-column gap-1 mt-3 mb-0">
                        <?php foreach ($flags as $flag): ?>
                            <li class="flag flag-<?= $flag_class[$flag['level']] ?>"><?= html_escape($flag['text']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($is_bayi): ?>
            <?php // Rujukan bayi: SBAR dan lembar rujukan neonatus dari libraries/Ringkasan_neonatal.php. ?>
            <?php $this->load->view('web/rm/partials/sbar_neonatal', [
                'sbar_data' => $lembar_bayi,
                'id' => $id
            ]); ?>

            <section class="card shadow-sm mb-3">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-2">Lembar rujukan neonatus</h2>
                    <iframe class="neo-pratinjau" src="<?= html_escape(site_url('web/rm/' . $id . '/pdf') . '?html=1') ?>" title="Lembar rujukan neonatus" loading="lazy"></iframe>
                </div>
            </section>
        <?php else: ?>
        <section class="card shadow-sm mb-3 sbar-section">
            <div class="card-body p-4">
                <h2 class="sbar-title"><span>S</span> Situation</h2>
                <dl class="sbar-dl">
                    <?php // Level triase dan zona layanan sudah tampil besar di kartu atas; di sini cukup dasarnya. ?>
                    <?php if ($triase_terakhir): ?>
                        <dt>Dasar triase</dt>
                        <dd>
                            <?= html_escape($triase_terakhir['rasional']) ?>
                            <?php if ((int) $triase_terakhir['level_akhir'] !== (int) $triase_terakhir['level_usulan']): ?>
                                <div class="small text-secondary">Usulan algoritma ESI <?= (int) $triase_terakhir['level_usulan'] ?>; alasan: <?= html_escape($triase_terakhir['alasan_ubah']) ?></div>
                            <?php endif; ?>
                        </dd>
                    <?php endif; ?>
                    <?php if ($disposisi_esi && $disposisi_esi['alasan_beda']): ?>
                        <dt>Zona layanan</dt>
                        <dd class="small">Saran ESI <?= (int) $disposisi_esi['esi_level_saran'] ?>; ditetapkan berbeda karena: <?= html_escape($disposisi_esi['alasan_beda']) ?></dd>
                    <?php endif; ?>
                    <?php foreach ($anamnesis_terakhir as $judul_anamnesis => $anamnesis): ?>
                        <dt><?= html_escape($judul_anamnesis) ?></dt>
                        <dd>
                            <?php foreach ($anamnesis['isi'] as $label_anamnesis => $nilai_anamnesis): ?>
                                <div><span class="text-secondary"><?= html_escape($label_anamnesis) ?>:</span> <?= html_escape($nilai_anamnesis) ?></div>
                            <?php endforeach; ?>
                            <div class="small text-secondary">Diperiksa <?= html_escape($format_waktu($anamnesis['waktu'])) ?></div>
                        </dd>
                    <?php endforeach; ?>
                    <dt>Diagnosa kerja</dt>
                    <dd><?= $diagnosis ? html_escape(implode(', ', array_map(function ($d) { return $d['kode'] . ' ' . $d['nama']; }, $diagnosis))) : '—' ?></dd>
                    <dt>Usia kehamilan</dt>
                    <dd><?= html_escape(Kunjungan_model::label_usia_kehamilan($patient) ?: '—') ?><?php if (Kunjungan_model::masih_hamil($patient) && $patient['usia_kehamilan'] && $patient['dasar_usia_kehamilan'] === 'usg'): ?> <span class="badge text-bg-light border">dasar USG <?= html_escape($format_tanggal($patient['tgl_usg'])) ?></span><?php endif; ?> · HPHT <?= html_escape($format_tanggal($patient['hpht'])) ?><?php if (Kunjungan_model::masih_hamil($patient)): ?> · HPL <?= html_escape($format_tanggal($patient['hpl'])) ?><?php endif; ?></dd>
                    <dt>Lokasi asal</dt>
                    <dd><?= html_escape($patient['lokasi'] ?: '—') ?></dd>
                    <dt>Alamat</dt>
                    <dd><?= html_escape($patient['alamat'] ?: '—') ?></dd>
                    <dt>NIK</dt>
                    <dd><?= html_escape($patient['nik'] ?: '—') ?></dd>
                    <dt>Penjamin</dt>
                    <dd><?= html_escape(Kunjungan_model::label_penjamin($patient) ?: '—') ?></dd>
                </dl>
            </div>
        </section>

        <section class="card shadow-sm mb-3 sbar-section">
            <div class="card-body p-4">
                <h2 class="sbar-title"><span>B</span> Background</h2>
                <dl class="sbar-dl">
                    <dt>Status obstetri</dt>
                    <dd>
                        <?php if ($gpa): ?>
                            <strong><?= html_escape($gpa['kode_gpa']) ?></strong>
                            · anak hidup <?= (int) $gpa['anak_hidup'] ?> · anak meninggal <?= (int) $gpa['anak_meninggal'] ?>
                        <?php else: ?>
                            <?= html_escape($patient['status_obstetri'] ?: '—') ?>
                        <?php endif; ?>
                    </dd>
                    <?php foreach (['penyakit' => 'Komorbid ibu', 'alergi' => 'Alergi'] as $bagian => $label_bagian): ?>
                        <dt><?= $label_bagian ?></dt>
                        <dd>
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
                                    <?= html_escape($pilihan ? $pilihan['label'] : $kode) ?>
                                    <?php if ($pilihan && $pilihan['kode_icd10']): ?><span class="badge text-bg-light border font-monospace"><?= html_escape($pilihan['kode_icd10']) ?></span><?php endif; ?>
                                    <?php if ($catatan): ?><span class="text-secondary">— <?= html_escape($catatan) ?></span><?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </dd>
                    <?php endforeach; ?>
                </dl>

                <?php if ($riwayat): ?>
                    <div class="table-responsive mt-2">
                        <table class="table table-sm align-middle mb-0 sbar-table">
                            <thead>
                                <tr>
                                    <th scope="col">Ke</th>
                                    <th scope="col">Tahun</th>
                                    <th scope="col">Luaran</th>
                                    <th scope="col">Metode</th>
                                    <th scope="col">Penyakit / komplikasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($riwayat as $ke => $row): ?>
                                    <tr>
                                        <td><?= (int) $ke ?></td>
                                        <td><?= html_escape($row['tahun_persalinan'] ?: '—') ?></td>
                                        <td><?= html_escape($row['luaran'] ? $riwayat_options['luaran'][$row['luaran']] : '—') ?></td>
                                        <td><?= html_escape($row['metode_persalinan'] ? $riwayat_options['metode_persalinan'][$row['metode_persalinan']] : '—') ?></td>
                                        <td>
                                            <?php foreach ($row['kondisi'] as $kode): ?>
                                                <?php $pilihan = isset($pilihan_map[$kode]) ? $pilihan_map[$kode] : null; ?>
                                                <span class="badge <?= $pilihan && $pilihan['tingkat_risiko'] === 'bahaya' ? 'text-bg-danger' : 'text-bg-light border' ?>"><?= html_escape($pilihan ? $pilihan['label'] : $kode) ?></span>
                                            <?php endforeach; ?>
                                            <?= $row['kondisi'] ? '' : '—' ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="card shadow-sm mb-3 sbar-section">
            <div class="card-body p-4">
                <h2 class="sbar-title"><span>A</span> Assessment</h2>

                <?php if ($observasi_terakhir && $observasi_terakhir['meows_zona'] !== null): ?>
                    <?php $zona_terakhir = $observasi_terakhir['meows_zona']; ?>
                    <div class="meows-last meows-last-<?= $zona_class[$zona_terakhir] ?>">
                        <div class="meows-last-score">
                            <span>MEOWS terakhir</span>
                            <strong><?= (int) $observasi_terakhir['meows_skor'] ?></strong>
                            <em><?= html_escape($this->meows->kategori_tersimpan($observasi_terakhir)['label']) ?></em>
                        </div>
                        <div class="meows-last-info">
                            <div class="fw-semibold"><?= html_escape($format_waktu($observasi_terakhir['waktu_observasi'])) ?></div>
                            <div class="small">
                                TD <?= html_escape(($observasi_terakhir['td_sistolik_mmhg'] ?? '—') . '/' . ($observasi_terakhir['td_diastolik_mmhg'] ?? '—')) ?>
                                · Nadi <?= html_escape($observasi_terakhir['nadi_per_menit'] ?? '—') ?>
                                · RR <?= html_escape($observasi_terakhir['rr_per_menit'] ?? '—') ?>
                                · SpO2 <?= html_escape($observasi_terakhir['spo2_persen'] ?? '—') ?>%
                                · Suhu <?= html_escape($observasi_terakhir['suhu_celsius'] ?? '—') ?>
                            </div>
                            <div class="small">
                                MAP <?= html_escape($observasi_terakhir['map_mmhg'] ?? '—') ?>
                                · SI <?= html_escape($observasi_terakhir['shock_index'] ?? '—') ?>
                                · DJJ <?= html_escape($observasi_terakhir['djj_per_menit'] ?? '—') ?>
                                · His <?= html_escape($this->meows->his_ringkas($observasi_terakhir) ?: '—') ?>
                                · TBJ <?= html_escape($observasi_terakhir['tbj_gram'] !== null ? $observasi_terakhir['tbj_gram'] . ' g' : '—') ?>
                            </div>
                            <?php if (!empty($observasi_terakhir['catatan'])): ?>
                                <div class="small text-break">Catatan: <?= html_escape($observasi_terakhir['catatan']) ?></div>
                            <?php endif; ?>
                            <?php // Dipindah dari kotak kewaspadaan agar peringatan MEOWS hanya muncul di satu tempat. ?>
                            <?php if ($tanda_bahaya_terakhir): ?>
                                <div class="small fw-semibold">Tanda bahaya klinis: <?= html_escape(implode(', ', $tanda_bahaya_terakhir)) ?></div>
                            <?php endif; ?>
                            <?php if ($meows_kategori && $meows_kategori['kode'] !== 'normal'): ?>
                                <div class="small"><?= html_escape($meows_kategori['ringkas']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="text-secondary">Belum ada observasi MEOWS.</p>
                <?php endif; ?>

                <?php if (count($tren) > 1): ?>
                    <h3 class="sbar-sub mt-3">Tren MEOWS (<?= count($tren) ?> observasi)</h3>
                    <?php $lebar = count($tren) * 44; ?>
                    <svg class="meows-trend" viewBox="0 0 <?= $lebar ?> 110" preserveAspectRatio="xMinYMid meet" role="img" aria-label="Tren skor MEOWS">
                        <?php foreach ($tren as $i => $row): ?>
                            <?php
                            $skor = (int) $row['meows_skor'];
                            $tinggi = max(2, round($skor / $skor_maks * 70));
                            $x = $i * 44 + 8;
                            ?>
                            <rect class="bar-<?= html_escape((string) $row['meows_zona']) ?>" x="<?= $x ?>" y="<?= 85 - $tinggi ?>" width="28" height="<?= $tinggi ?>" rx="4"></rect>
                            <text x="<?= $x + 14 ?>" y="<?= 80 - $tinggi ?>" text-anchor="middle" class="trend-value"><?= $skor ?></text>
                            <text x="<?= $x + 14 ?>" y="103" text-anchor="middle" class="trend-label"><?= html_escape($jam($row['waktu_observasi'])) ?></text>
                        <?php endforeach; ?>
                    </svg>
                <?php endif; ?>

                <?php
                // Observasi yang mencatat DJJ, his, atau catatan ditampilkan agar RS tujuan tahu kejadian
                // selama pemantauan di faskes perujuk, bukan hanya skor MEOWS-nya.
                $pemantauan = array_values(array_filter($tren, function ($row) {
                    return $row['djj_per_menit'] !== null
                        || (isset($row['his_per_10_menit']) && $row['his_per_10_menit'] !== null)
                        || !empty($row['catatan']);
                }));
                ?>
                <?php if ($pemantauan): ?>
                    <h3 class="sbar-sub mt-3">Pemantauan DJJ, his &amp; catatan</h3>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 sbar-table">
                            <thead>
                                <tr>
                                    <th scope="col">Waktu</th>
                                    <th scope="col">DJJ</th>
                                    <th scope="col">His</th>
                                    <th scope="col">Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pemantauan as $row): ?>
                                    <tr>
                                        <td class="text-nowrap"><?= html_escape($format_waktu($row['waktu_observasi'])) ?></td>
                                        <td><?= html_escape($row['djj_per_menit'] ?? '—') ?></td>
                                        <td class="text-nowrap"><?= html_escape($this->meows->his_ringkas($row) ?: '—') ?></td>
                                        <td class="text-break"><?= html_escape(!empty($row['catatan']) ? $row['catatan'] : '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <h3 class="sbar-sub mt-3">Hasil laboratorium</h3>
                <?php if (!$lab): ?>
                    <p class="text-secondary small mb-0">Tidak ada hasil laboratorium dari faskes perujuk.</p>
                <?php else: ?>
                    <?php
                    // Angka lab ditampilkan dengan koma desimal; bilangan bulat tanpa ",0".
                    $angka_lab = function ($nilai) {
                        $angka = (float) $nilai;

                        return $angka == floor($angka) ? (string) (int) $angka : str_replace('.', ',', (string) round($angka, 1));
                    };
                    ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 sbar-table">
                            <thead>
                                <tr>
                                    <th scope="col">Waktu</th>
                                    <?php foreach ($lab_rules as $parameter): ?>
                                        <th scope="col">
                                            <?= html_escape($parameter['label']) ?>
                                            <?php if ($parameter['tipe'] === 'angka'): ?>
                                                <span class="fw-normal text-lowercase">(<?= html_escape($parameter['satuan']) ?>)</span>
                                            <?php endif; ?>
                                        </th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($lab, 0, 5) as $row): ?>
                                    <tr>
                                        <td class="text-nowrap"><?= html_escape($format_waktu($row['waktu_pemeriksaan'])) ?></td>
                                        <?php foreach ($lab_rules as $field => $parameter): ?>
                                            <td>
                                                <?php if ($row[$field] === null): ?>
                                                    <span class="text-secondary">—</span>
                                                <?php elseif ($parameter['tipe'] === 'pilihan'): ?>
                                                    <?= html_escape(isset($parameter['pilihan'][$row[$field]]) ? $parameter['pilihan'][$row[$field]] : $row[$field]) ?>
                                                <?php else: ?>
                                                    <?= html_escape($angka_lab($row[$field])) ?>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <?php if ($kriteria): ?>
                    <h3 class="sbar-sub mt-3">Red flag terpenuhi</h3>
                    <ul class="mb-0 small">
                        <?php foreach ($kriteria as $teks): ?>
                            <li><?= html_escape($teks) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>

        <section class="card shadow-sm mb-3 sbar-section">
            <div class="card-body p-4">
                <h2 class="sbar-title"><span>R</span> Tindakan stabilisasi di faskes perujuk</h2>
                <?php if (!$stabilisasi_items): ?>
                    <p class="text-secondary mb-0">Checklist stabilisasi belum diisi (diagnosa kerja belum dipilih).</p>
                <?php else: ?>
                    <p class="small text-secondary mb-2">
                        Tindakan dilakukan sesuai kewenangan, kemampuan fasilitas, dan keputusan klinisi faskes perujuk.
                    </p>
                    <p class="small mb-2">
                        Kelengkapan tindakan stabilisasi:
                        <strong><?= $stabilisasi_ringkasan['persen'] === null ? '—' : (int) $stabilisasi_ringkasan['persen'] . '%' ?></strong>
                        (<?= (int) $stabilisasi_ringkasan['selesai'] ?> dari <?= (int) $stabilisasi_ringkasan['total'] ?> tindakan selesai<?= !empty($stabilisasi_ringkasan['proses']) ? ', ' . (int) $stabilisasi_ringkasan['proses'] . ' dalam proses' : '' ?>)
                    </p>

                    <h3 class="sbar-sub">Sudah dilakukan</h3>
                    <?php if ($dilakukan): ?>
                        <ul class="sbar-timeline">
                            <?php foreach ($dilakukan as $row): ?>
                                <li>
                                    <span class="sbar-time"><?= html_escape($jam($row['waktu'])) ?></span>
                                    <span>
                                        <span class="d-block small fw-semibold text-secondary"><?= html_escape($row['komponen']) ?></span>
                                        <?= html_escape($row['teks']) ?>
                                        <?php if ($row['proses']): ?><span class="badge text-bg-warning">dalam proses</span><?php endif; ?>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="small text-secondary">Belum ada tindakan tercatat.</p>
                    <?php endif; ?>

                    <?php if ($belum): ?>
                        <h3 class="sbar-sub text-danger mt-3">Belum dilakukan (perlu dilanjutkan)</h3>
                        <ul class="small mb-0">
                            <?php foreach ($belum as $row): ?>
                                <li>
                                    <?= html_escape($row['teks']) ?>
                                    <?php if ($row['alasan']): ?><span class="text-secondary">— alasan: <?= html_escape($row['alasan']) ?></span><?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </section>
        <?php endif; ?>

        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm btn-primary" href="<?= html_escape(site_url('web/rm/' . $id . '/pdf')) ?>" target="_blank" rel="noopener">Buka PDF</a>
            <a class="btn btn-sm btn-outline-primary" href="<?= html_escape(site_url('web/rm/' . $id . '/pdf?unduh=1')) ?>">Unduh PDF</a>
            <a class="btn btn-sm btn-outline-secondary" href="<?= html_escape(site_url('web/rm/' . $id)) ?>">Lihat rekam medis lengkap (baca saja)</a>
        </div>
    </div>

    <aside class="sbar-aside">
        <section class="card shadow-sm">
            <div class="card-body p-3">
                <h2 class="h6 fw-bold mb-3">Status rujukan</h2>
                <ol class="sbar-steps">
                    <li class="is-done">
                        <strong>Dikirim</strong>
                        <span><?= html_escape($format_waktu($patient['waktu_dikirim'])) ?></span>
                        <small><?= html_escape($patient['nama_pengirim'] ?: '—') ?> · <?= html_escape($patient['nama_faskes_perujuk'] ?: '—') ?></small>
                    </li>
                    <li class="<?= $patient['waktu_diterima'] ? 'is-done' : 'is-current' ?>">
                        <strong>Diterima</strong>
                        <?php if ($patient['waktu_diterima']): ?>
                            <span><?= html_escape($format_waktu($patient['waktu_diterima'])) ?> · respon <?= html_escape($durasi($menit_respon)) ?></span>
                            <small><?= html_escape($patient['nama_penerima'] ?: '—') ?></small>
                            <?php if ($patient['dokter_arahan']): ?>
                                <small>Arahan: <?= html_escape($patient['dokter_arahan']) ?></small>
                            <?php endif; ?>
                            <?php if ($patient['siap_bed'] !== null): ?>
                                <small>
                                    <?php foreach ($kesiapan_rs as $field => $label): ?>
                                        <span class="badge <?= (int) $patient[$field] === 1 ? 'text-bg-success' : 'text-bg-danger' ?>"><?= html_escape($label) ?> <?= (int) $patient[$field] === 1 ? '✓' : '✗' ?></span>
                                    <?php endforeach; ?>
                                </small>
                            <?php endif; ?>
                        <?php else: ?>
                            <span>Menunggu</span>
                        <?php endif; ?>
                    </li>
                    <li class="<?= $patient['waktu_berangkat'] || $patient['waktu_tiba'] ? 'is-done' : ($patient['waktu_diterima'] ? 'is-current' : '') ?>">
                        <strong>Berangkat</strong>
                        <?php if ($patient['waktu_berangkat']): ?>
                            <span><?= html_escape($format_waktu($patient['waktu_berangkat'])) ?></span>
                            <small><?= html_escape($patient['nama_pencatat_berangkat'] ?: '—') ?> · <?= html_escape($patient['nama_faskes_perujuk'] ?: '—') ?></small>
                            <?php if ($patient['pendamping_petugas']): ?>
                                <small>
                                    Pendamping: <?= html_escape($patient['pendamping_petugas']) ?>
                                    <?= $patient['pendamping_petugas_nip'] ? '(' . html_escape($patient['pendamping_petugas_nip']) . ')' : '' ?>
                                    <?= $patient['pendamping_petugas_sip'] ? '· SIP ' . html_escape($patient['pendamping_petugas_sip']) : '' ?>
                                </small>
                            <?php endif; ?>
                            <?php if ($patient['pendamping_keluarga']): ?>
                                <small>
                                    Keluarga: <?= html_escape($patient['pendamping_keluarga']) ?>
                                    <?= $patient['pendamping_keluarga_hubungan'] ? '(' . html_escape($patient['pendamping_keluarga_hubungan']) . ')' : '' ?>
                                </small>
                            <?php endif; ?>
                        <?php else: ?>
                            <span>Belum dicatat perujuk</span>
                        <?php endif; ?>
                    </li>
                    <li class="<?= $patient['waktu_tiba'] ? 'is-done' : ($patient['waktu_berangkat'] ? 'is-current' : '') ?>">
                        <strong>Tiba</strong>
                        <?php if ($patient['waktu_tiba']): ?>
                            <span><?= html_escape($format_waktu($patient['waktu_tiba'])) ?></span>
                            <small><?= html_escape($patient['nama_pencatat_tiba'] ?: '—') ?></small>
                        <?php else: ?>
                            <span>Belum</span>
                        <?php endif; ?>
                    </li>
                </ol>

                <div class="sbar-metric <?= $menit_tempuh !== null && $menit_tempuh > $target_tiba_menit ? 'is-late' : '' ?>">
                    <span><?= $patient['waktu_tiba'] ? 'Waktu tempuh' : 'Sejak dikirim' ?></span>
                    <strong><?= html_escape($durasi($menit_tempuh)) ?></strong>
                    <small>Target tiba &lt; <?= (int) ($target_tiba_menit / 60) ?> jam</small>
                </div>

                <?php if ($patient['catatan_penerimaan']): ?>
                    <div class="small mt-3">
                        <div class="text-secondary fw-semibold">Catatan penerimaan</div>
                        <?= html_escape($patient['catatan_penerimaan']) ?>
                    </div>
                <?php endif; ?>

                <?php if ($boleh_terima): ?>
                    <?= form_open('web/rujukan/' . $id . '/terima', ['class' => 'mt-3']) ?>
                        <?php if ($dokter_options): ?>
                            <label class="form-label small" for="id_dokter">Dokter pemberi arahan <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm mb-2" id="id_dokter" name="id_dokter" required data-dokter-pilihan>
                                <option value="">— Pilih dokter —</option>
                                <?php foreach ($dokter_options as $dokter): ?>
                                    <option value="<?= (int) $dokter['id_dokter'] ?>"><?= html_escape($dokter['nama'] . ($dokter['spesialisasi'] ? ' — ' . $dokter['spesialisasi'] : '')) ?></option>
                                <?php endforeach; ?>
                                <option value="lain">Dokter lain (ketik nama)…</option>
                            </select>
                            <input class="form-control form-control-sm mb-2" id="dokter_arahan" name="dokter_arahan" maxlength="150" placeholder="Nama dokter lain, contoh: dr. A, Sp.OG" aria-label="Nama dokter lain" hidden disabled required>
                        <?php else: ?>
                            <label class="form-label small" for="dokter_arahan">Dokter pemberi arahan <span class="text-danger">*</span></label>
                            <input class="form-control form-control-sm mb-1" id="dokter_arahan" name="dokter_arahan" maxlength="150" placeholder="Contoh: dr. A, Sp.OG" required aria-describedby="dokterHelp">
                            <div class="form-text mt-0 mb-2" id="dokterHelp">Isi daftar di menu <a href="<?= html_escape(site_url('web/dokter')) ?>">Dokter</a> agar dapat dipilih.</div>
                        <?php endif; ?>
                        <fieldset class="mb-2">
                            <legend class="form-label small mb-1">Kesiapan RS <span class="text-danger">*</span></legend>
                            <?php foreach ($kesiapan_rs as $field => $label): ?>
                                <div class="d-flex justify-content-between align-items-center gap-2 small mb-1">
                                    <span><?= html_escape($label) ?></span>
                                    <span class="btn-group btn-group-sm" role="group" aria-label="<?= html_escape($label) ?>">
                                        <input type="radio" class="btn-check" name="<?= $field ?>" id="<?= $field ?>_1" value="1" required>
                                        <label class="btn btn-outline-success" for="<?= $field ?>_1">Tersedia</label>
                                        <input type="radio" class="btn-check" name="<?= $field ?>" id="<?= $field ?>_0" value="0">
                                        <label class="btn btn-outline-danger" for="<?= $field ?>_0">Tidak</label>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </fieldset>
                        <label class="form-label small" for="catatan_penerimaan">Catatan untuk perujuk (opsional)</label>
                        <textarea class="form-control form-control-sm mb-2" id="catatan_penerimaan" name="catatan_penerimaan" rows="2" maxlength="500" placeholder="Contoh: VK siap, Sp.OG on site, darah tersedia"></textarea>
                        <button type="submit" class="btn btn-primary w-100">Terima rujukan</button>
                    <?= form_close() ?>
                <?php endif; ?>

                <?php if ($boleh_tolak): ?>
                    <details class="mt-3">
                        <summary class="small text-danger fw-semibold">Tidak dapat menerima? Tolak atau alihkan</summary>
                        <?= form_open('web/rujukan/' . $id . '/tolak', [
                            'class' => 'mt-2',
                            'data-confirm-title' => 'Kembalikan rujukan ke perujuk?',
                            'data-confirm' => 'Rujukan akan hilang dari daftar Rujukan masuk dan kembali ke faskes perujuk beserta alasannya.',
                            'data-confirm-button' => 'Ya, kembalikan'
                        ]) ?>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="jenis" id="jenis_ditolak" value="ditolak" checked>
                                <label class="form-check-label small" for="jenis_ditolak">Tolak (tidak dapat dilayani)</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="jenis" id="jenis_dialihkan" value="dialihkan">
                                <label class="form-check-label small" for="jenis_dialihkan">Alihkan ke faskes lain</label>
                            </div>
                            <label class="form-label small" for="id_faskes_saran">Faskes tujuan pengalihan</label>
                            <select class="form-select form-select-sm mb-2" id="id_faskes_saran" name="id_faskes_saran">
                                <option value="">— Hanya untuk pengalihan —</option>
                                <?php foreach ($faskes_saran as $faskes): ?>
                                    <?php $nonaktif = !(int) $faskes['id_active']; ?>
                                    <option value="<?= (int) $faskes['id_faskes'] ?>"<?= $nonaktif ? ' disabled' : '' ?>>
                                        <?= html_escape($faskes['nama_faskes']) ?><?= $nonaktif ? ' — tidak aktif' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <label class="form-label small" for="alasan">Alasan <span class="text-danger">*</span></label>
                            <textarea class="form-control form-control-sm mb-2" id="alasan" name="alasan" rows="2" maxlength="500" placeholder="Contoh: ICU penuh, Sp.OG tidak di tempat, stok darah kosong" required></textarea>
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">Kembalikan ke perujuk</button>
                        <?= form_close() ?>
                    </details>
                <?php endif; ?>

                <?php if ($boleh_tiba): ?>
                    <?= form_open('web/rujukan/' . $id . '/tiba', ['class' => 'mt-3']) ?>
                        <label class="form-label small" for="waktu_tiba">Waktu pasien tiba</label>
                        <input class="form-control form-control-sm mb-2" type="datetime-local" id="waktu_tiba" name="waktu_tiba" value="<?= date('Y-m-d\TH:i') ?>" max="<?= date('Y-m-d\TH:i', time() + 300) ?>" required>
                        <button type="submit" class="btn btn-primary w-100">Catat kedatangan</button>
                    <?= form_close() ?>
                <?php endif; ?>

                <?php if ($patient['umpan_balik'] && !$boleh_umpan_balik): ?>
                    <div class="small mt-3">
                        <div class="text-secondary fw-semibold">Umpan balik ke perujuk</div>
                        <div style="white-space: pre-line;"><?= html_escape($patient['umpan_balik']) ?></div>
                    </div>
                <?php endif; ?>

                <?php if ($boleh_umpan_balik): ?>
                    <?= form_open('web/rujukan/' . $id . '/umpan_balik', ['class' => 'mt-3']) ?>
                        <label class="form-label small" for="umpan_balik">Umpan balik ke <?= html_escape($patient['nama_faskes_perujuk'] ?: 'perujuk') ?></label>
                        <textarea class="form-control form-control-sm mb-1" id="umpan_balik" name="umpan_balik" rows="5" maxlength="<?= (int) $maks_umpan_balik ?>" placeholder="Diagnosis akhir, tindakan di RS, kondisi ibu/bayi, rencana kontrol & tindak lanjut di FKTP" required><?= html_escape((string) $patient['umpan_balik']) ?></textarea>
                        <?php if ($patient['waktu_umpan_balik']): ?>
                            <div class="small text-secondary mb-2">Terakhir diisi <?= html_escape($format_waktu($patient['waktu_umpan_balik'])) ?> · <?= html_escape($patient['nama_pengisi_umpan_balik'] ?: '—') ?></div>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-outline-primary btn-sm w-100"><?= $patient['umpan_balik'] ? 'Perbarui umpan balik' : 'Kirim umpan balik' ?></button>
                    <?= form_close() ?>
                <?php endif; ?>
            </div>
        </section>
    </aside>
</div>
