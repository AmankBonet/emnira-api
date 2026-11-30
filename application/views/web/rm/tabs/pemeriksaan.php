<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
// Leopold dan VT tidak diisi ulang dari pemeriksaan sebelumnya: setiap catatan harus hasil periksa saat itu.
$values = $state_data ?: [
    'waktu_pemeriksaan' => date('Y-m-d\TH:i')
];

$value = function ($field) use ($values) {
    return isset($values[$field]) && $values[$field] !== null ? (string) $values[$field] : '';
};

$format_waktu = function ($value) {
    $date = DateTime::createFromFormat('Y-m-d H:i:s', $value);

    return $date ? $date->format('d/m/Y H:i') : $value;
};

$format_angka = function ($value) {
    $angka = (float) $value;

    return $angka == floor($angka) ? (string) (int) $angka : str_replace('.', ',', (string) round($angka, 1));
};

// TFU dan DJJ dicatat di tab Tanda vital; di sini diambil dari observasi terbaru yang mengisinya.
$observasi_tfu = null;
$observasi_djj = null;

foreach ($observasi as $row) {
    if ($observasi_tfu === null && $row['tfu_cm'] !== null) {
        $observasi_tfu = $row;
    }

    if ($observasi_djj === null && $row['djj_per_menit'] !== null) {
        $observasi_djj = $row;
    }
}

$hodge_romawi = [
    '1' => 'I',
    '2' => 'II',
    '3' => 'III',
    '4' => 'IV'
];

// Ringkasan singkat satu pemeriksaan untuk daftar riwayat.
$ringkasan = function ($row) use ($format_angka, $hodge_romawi) {
    $leopold = [];

    if ($row['leopold2_kanan'] === 'punggung') {
        $leopold[] = 'PUKA';
    } elseif ($row['leopold2_kiri'] === 'punggung') {
        $leopold[] = 'PUKI';
    }

    if ($row['leopold3_terbawah'] !== null) {
        $leopold[] = 'Terbawah ' . $row['leopold3_terbawah'];
    }

    if ($row['leopold4_perlimaan'] !== null) {
        $leopold[] = (int) $row['leopold4_perlimaan'] . '/5';
    }

    $vt = [];

    if ($row['vt_pembukaan_cm'] !== null) {
        $vt[] = 'Pembukaan ' . (int) $row['vt_pembukaan_cm'] . ' cm';
    }

    if ($row['vt_penipisan_persen'] !== null) {
        $vt[] = 'Penipisan ' . (int) $row['vt_penipisan_persen'] . '%';
    }

    if ($row['vt_hodge'] !== null) {
        $vt[] = 'Hodge ' . $hodge_romawi[(string) (int) $row['vt_hodge']];
    }

    if ($row['vt_ketuban_status'] !== null) {
        $vt[] = 'Ketuban ' . str_replace('_', ' ', $row['vt_ketuban_status'])
            . ($row['vt_ketuban_warna'] !== null ? ' (' . $row['vt_ketuban_warna'] . ')' : '');
    }

    if ($row['pel_kesan'] !== null) {
        $vt[] = 'Panggul ' . str_replace('_', ' ', $row['pel_kesan']);
    }

    return [
        'leopold' => $leopold,
        'vt' => $vt
    ];
};

// Nilai tampilan satu field pada rincian riwayat.
$tampil = function ($parameter, $nilai) use ($format_angka) {
    if ($parameter['tipe'] === 'pilihan') {
        return isset($parameter['pilihan'][$nilai]) ? $parameter['pilihan'][$nilai] : $nilai;
    }

    return $format_angka($nilai) . ' ' . $parameter['satuan'];
};
?>
<?= form_open('web/rm/' . $id . '/save_pemeriksaan', [
    'id' => 'pemeriksaanForm',
    'data-dirty-guard' => '1'
]) ?>
    <div class="card-body p-4">
        <div class="mb-4">
            <h2 class="h5 mb-1">Input pemeriksaan Leopold &amp; VT</h2>
            <p class="text-secondary small mb-0">
                Isi bagian yang diperiksa saja. VT dapat dicatat berulang untuk memantau kemajuan persalinan.
            </p>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-4">
                <label class="form-label" for="waktu_pemeriksaan">Tanggal / jam pemeriksaan <span class="text-danger">*</span></label>
                <input class="form-control" type="datetime-local" id="waktu_pemeriksaan" name="waktu_pemeriksaan" value="<?= html_escape($value('waktu_pemeriksaan')) ?>" max="<?= date('Y-m-d\TH:i', time() + 300) ?>" required>
            </div>
        </div>

        <?php foreach ($pemeriksaan_rules as $bagian => $definisi): ?>
            <section class="mb-4" aria-labelledby="judul-<?= $bagian ?>">
                <h3 class="h6 text-uppercase text-secondary border-bottom pb-2 mb-3" id="judul-<?= $bagian ?>"><?= html_escape($definisi['judul']) ?></h3>

                <?php foreach ($definisi['kelompok'] as $judul_kelompok => $kelompok): ?>
                    <div class="mb-3">
                        <h4 class="h6 mb-2"><?= html_escape($judul_kelompok) ?></h4>
                        <div class="row g-3">
                            <?php if ($judul_kelompok === 'Leopold I'): ?>
                                <div class="col-md-6">
                                    <span class="form-label small d-block">Tinggi fundus uteri (TFU)</span>
                                    <div class="form-control bg-light">
                                        <?php if ($observasi_tfu): ?>
                                            <?= html_escape($format_angka($observasi_tfu['tfu_cm'])) ?> cm
                                            <span class="small text-secondary">· observasi <?= html_escape($format_waktu($observasi_tfu['waktu_observasi'])) ?></span>
                                        <?php else: ?>
                                            <span class="text-secondary">Belum dicatat</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php foreach ($kelompok as $field => $parameter): ?>
                                <div class="col-md-6" <?= isset($parameter['tampil_bila']) ? 'data-tampil-bila="' . html_escape(json_encode($parameter['tampil_bila'])) . '"' : '' ?>>
                                    <label class="form-label small" for="<?= $field ?>">
                                        <?= html_escape($parameter['label']) ?>
                                        <?php if (!empty($parameter['wajib_bila_tampil'])): ?><span class="text-danger">*</span><?php endif; ?>
                                    </label>
                                    <?php if ($parameter['tipe'] === 'pilihan'): ?>
                                        <select class="form-select" id="<?= $field ?>" name="<?= $field ?>">
                                            <option value="">— Pilih —</option>
                                            <?php foreach ($parameter['pilihan'] as $key => $label_pilihan): ?>
                                                <option value="<?= html_escape($key) ?>" <?= $value($field) === (string) $key ? 'selected' : '' ?>><?= html_escape($label_pilihan) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <div class="input-group">
                                            <input class="form-control" type="number" id="<?= $field ?>" name="<?= $field ?>" value="<?= html_escape($value($field)) ?>" min="<?= $parameter['min'] ?>" max="<?= $parameter['max'] ?>" step="<?= $parameter['step'] ?>" inputmode="decimal">
                                            <span class="input-group-text"><?= html_escape($parameter['satuan']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

            <?php if ($bagian === 'leopold'): ?>
                <section class="mb-4" aria-labelledby="judul-auskultasi">
                    <h3 class="h6 text-uppercase text-secondary border-bottom pb-2 mb-3" id="judul-auskultasi">Pemeriksaan pendukung (auskultasi &amp; TBJ)</h3>
                    <div class="derived-grid">
                        <div>
                            <span>Denyut jantung janin (DJJ)</span>
                            <strong><?= $observasi_djj ? (int) $observasi_djj['djj_per_menit'] . ' x/menit' : '—' ?></strong>
                            <small><?= $observasi_djj ? 'Observasi ' . html_escape($format_waktu($observasi_djj['waktu_observasi'])) . ' · ' : '' ?>normal 120–160</small>
                        </div>
                        <div>
                            <span>Tinggi fundus uteri (TFU)</span>
                            <strong><?= $observasi_tfu ? html_escape($format_angka($observasi_tfu['tfu_cm'])) . ' cm' : '—' ?></strong>
                            <small><?= $observasi_tfu ? 'Observasi ' . html_escape($format_waktu($observasi_tfu['waktu_observasi'])) : 'Belum dicatat' ?></small>
                        </div>
                        <div>
                            <span>Taksiran berat janin (TBJ)</span>
                            <strong><?= $observasi_tfu && $observasi_tfu['tbj_gram'] !== null ? number_format((int) $observasi_tfu['tbj_gram'], 0, ',', '.') . ' gram' : '—' ?></strong>
                            <small>Johnson-Toshach: (TFU − 11/12) × 155</small>
                        </div>
                    </div>
                    <p class="small text-secondary mt-2 mb-0">
                        DJJ dan TFU diisi di tab
                        <a href="<?= html_escape(site_url('web/rm/' . $id) . '?tab=vital') ?>">Tanda vital &amp; MEOWS</a>
                        agar tidak tercatat dua kali.
                    </p>
                </section>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end p-4">
        <button type="submit" class="btn btn-primary px-4">Simpan pemeriksaan</button>
    </div>
<?= form_close() ?>

<div class="card-body border-top p-4">
    <h2 class="h5 mb-3">Riwayat pemeriksaan <span class="badge text-bg-light border ms-1"><?= count($pemeriksaan) ?></span></h2>
    <?php if (!$pemeriksaan): ?>
        <p class="text-secondary mb-0">Belum ada pemeriksaan Leopold atau VT untuk kunjungan ini.</p>
    <?php else: ?>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($pemeriksaan as $row): ?>
                <?php $singkat = $ringkasan($row); ?>
                <article class="border rounded-3 p-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-semibold">
                                <?= html_escape($format_waktu($row['waktu_pemeriksaan'])) ?>
                                <span class="small text-secondary fw-normal">· <?= html_escape($row['nama_pemeriksa'] ?: '—') ?></span>
                            </div>
                            <div class="small mt-1">
                                <?php if ($singkat['leopold']): ?>
                                    <span class="text-secondary">Leopold:</span> <?= html_escape(implode(' · ', $singkat['leopold'])) ?>
                                <?php endif; ?>
                                <?php if ($singkat['leopold'] && $singkat['vt']): ?><br><?php endif; ?>
                                <?php if ($singkat['vt']): ?>
                                    <span class="text-secondary">VT:</span> <?= html_escape(implode(' · ', $singkat['vt'])) ?>
                                <?php endif; ?>
                            </div>
                            <?php // Temuan yang menuntut tindakan segera ditonjolkan agar tidak tertimbun di rincian. ?>
                            <?php if ($row['vt_menumbung'] === 'tali_pusat'): ?>
                                <span class="badge text-bg-danger mt-1">Tali pusat menumbung</span>
                            <?php endif; ?>
                            <?php if ($row['vt_ketuban_warna'] === 'mekonium'): ?>
                                <span class="badge text-bg-warning mt-1">Ketuban bercampur mekonium</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($boleh_edit): ?>
                            <?= form_open('web/rm/' . $id . '/delete_pemeriksaan/' . (int) $row['id_pemeriksaan'], [
                                'class' => 'd-inline',
                                'data-confirm-title' => 'Hapus pemeriksaan?',
                                'data-confirm' => html_escape('Pemeriksaan ' . $format_waktu($row['waktu_pemeriksaan']) . ' akan dihapus permanen.')
                            ]) ?>
                                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                            <?= form_close() ?>
                        <?php endif; ?>
                    </div>

                    <details class="mt-2">
                        <summary class="small">Rincian pemeriksaan</summary>
                        <?php foreach ($pemeriksaan_rules as $definisi): ?>
                            <?php foreach ($definisi['kelompok'] as $judul_kelompok => $kelompok): ?>
                                <?php
                                $isi = array_filter(array_keys($kelompok), function ($field) use ($row) {
                                    return $row[$field] !== null;
                                });
                                ?>
                                <?php if ($isi): ?>
                                    <div class="small fw-semibold mt-2"><?= html_escape($judul_kelompok) ?></div>
                                    <dl class="row small mb-0">
                                        <?php foreach ($isi as $field): ?>
                                            <dt class="col-sm-4 fw-normal text-secondary"><?= html_escape($kelompok[$field]['label']) ?></dt>
                                            <dd class="col-sm-8 mb-1"><?= html_escape($tampil($kelompok[$field], $row[$field])) ?></dd>
                                        <?php endforeach; ?>
                                    </dl>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </details>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
