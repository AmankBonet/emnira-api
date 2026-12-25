<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
// Tab ini memiliki dua form; isian gagal simpan dikembalikan ke form asalnya (penanda _form).
$state_lab = $state_data && isset($state_data['_form']) && $state_data['_form'] === 'lab' ? $state_data : null;
$state_pemeriksaan = $state_lab ? null : $state_data;

// Anamnesis, Leopold, dan VT tidak diisi ulang dari pemeriksaan sebelumnya: setiap catatan harus hasil periksa saat itu.
$values = $state_pemeriksaan ?: [
    'waktu_pemeriksaan' => date('Y-m-d\TH:i')
];

$lab_values = $state_lab ?: [
    'waktu_lab' => date('Y-m-d\TH:i')
];

$lab_value = function ($field) use ($lab_values) {
    return isset($lab_values[$field]) && $lab_values[$field] !== null ? (string) $lab_values[$field] : '';
};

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
// Dipstick observasi terakhir ditampilkan di form lab agar hasil protein urin tidak saling bertentangan.
$observasi_tfu = null;
$observasi_djj = null;
$observasi_protein = null;

foreach ($observasi as $row) {
    if ($observasi_tfu === null && $row['tfu_cm'] !== null) {
        $observasi_tfu = $row;
    }

    if ($observasi_djj === null && $row['djj_per_menit'] !== null) {
        $observasi_djj = $row;
    }

    if ($observasi_protein === null && $row['proteinuria'] !== null) {
        $observasi_protein = $row;
    }
}

$hodge_romawi = [
    '1' => 'I',
    '2' => 'II',
    '3' => 'III',
    '4' => 'IV'
];

// Ringkasan singkat satu pemeriksaan untuk daftar riwayat.
$ringkasan = function ($row) use ($format_waktu, $hodge_romawi, $pemeriksaan_rules) {
    $keluhan = [];

    if ($row['keluhan_utama'] !== null) {
        $keluhan[] = $row['keluhan_utama'];
    }

    if ($row['keluhan_sejak'] !== null) {
        $keluhan[] = 'sejak ' . $format_waktu($row['keluhan_sejak']);
    }

    $his = [];
    $his_rules = $pemeriksaan_rules['anamnesis']['kelompok']['Kenceng-kenceng / his'];

    foreach (['his_status', 'his_frekuensi', 'his_durasi', 'his_intensitas'] as $field) {
        if ($row[$field] === null) {
            continue;
        }

        // Jumlah pasti menggantikan label "> 5 kali" bila dicatat.
        $his[] = $field === 'his_frekuensi' && $row['his_frekuensi_jumlah'] !== null
            ? (int) $row['his_frekuensi_jumlah'] . ' kali / 10 menit'
            : $his_rules[$field]['pilihan'][$row[$field]];
    }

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

    return array_filter([
        'Keluhan' => $keluhan,
        'His' => $his,
        'Leopold' => $leopold,
        'VT' => $vt
    ]);
};

// Nilai tampilan satu field pada rincian riwayat.
$tampil = function ($parameter, $nilai) use ($format_angka, $format_waktu) {
    if ($parameter['tipe'] === 'pilihan') {
        return isset($parameter['pilihan'][$nilai]) ? $parameter['pilihan'][$nilai] : $nilai;
    }

    if ($parameter['tipe'] === 'teks') {
        return $nilai;
    }

    if ($parameter['tipe'] === 'waktu') {
        return $format_waktu($nilai);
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
            <h2 class="h5 mb-1">Input keluhan, his, Leopold &amp; VT</h2>
            <p class="text-secondary small mb-0">
                Isi bagian yang diperiksa saja. His dan VT dapat dicatat berulang untuk memantau kemajuan persalinan.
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
                                    <?php elseif ($parameter['tipe'] === 'teks'): ?>
                                        <textarea class="form-control" id="<?= $field ?>" name="<?= $field ?>" rows="2" maxlength="<?= (int) $parameter['maks'] ?>"><?= html_escape($value($field)) ?></textarea>
                                    <?php elseif ($parameter['tipe'] === 'waktu'): ?>
                                        <input class="form-control" type="datetime-local" id="<?= $field ?>" name="<?= $field ?>" value="<?= html_escape($value($field)) ?>" max="<?= date('Y-m-d\TH:i', time() + 300) ?>">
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

<div class="card-body border-top p-4" id="lab">
    <?= form_open('web/rm/' . $id . '/save_lab', [
        'id' => 'labForm',
        'data-dirty-guard' => '1'
    ]) ?>
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h5 mb-1">Hasil pemeriksaan laboratorium <span class="badge text-bg-light border align-middle ms-1">Opsional</span></h2>
                <p class="text-secondary small mb-0">
                    Isi hanya hasil lab yang sudah diperiksa; boleh dikosongkan bila tidak dilakukan.
                    Pemeriksaan ulang (contoh Hb setelah perdarahan) dicatat sebagai hasil baru.
                </p>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-sm-6 col-lg-4">
                <label class="form-label" for="waktu_lab">Tanggal / jam pemeriksaan lab</label>
                <input class="form-control" type="datetime-local" id="waktu_lab" name="waktu_lab" value="<?= html_escape($lab_value('waktu_lab')) ?>" max="<?= date('Y-m-d\TH:i', time() + 300) ?>">
            </div>
            <div class="w-100 m-0"></div>

            <?php $kelompok_lab = null; ?>
            <?php foreach ($lab_rules as $field => $parameter): ?>
                <?php if (isset($parameter['kelompok']) && $parameter['kelompok'] !== $kelompok_lab): ?>
                    <?php $kelompok_lab = $parameter['kelompok']; ?>
                    <div class="col-12">
                        <h3 class="h6 border-top pt-3 mb-0"><?= html_escape($kelompok_lab) ?></h3>
                    </div>
                <?php endif; ?>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="<?= $field ?>"><?= html_escape($parameter['label']) ?></label>
                    <?php if ($parameter['tipe'] === 'pilihan'): ?>
                        <select class="form-select" id="<?= $field ?>" name="<?= $field ?>">
                            <option value=""><?= html_escape(isset($parameter['pilihan_kosong']) ? $parameter['pilihan_kosong'] : '— Tidak diperiksa —') ?></option>
                            <?php foreach ($parameter['pilihan'] as $key => $label_pilihan): ?>
                                <option value="<?= html_escape($key) ?>" <?= $lab_value($field) === (string) $key ? 'selected' : '' ?>><?= html_escape($label_pilihan) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($field === 'protein_urin'): ?>
                            <div class="form-text">
                                <?php if ($observasi_protein && isset($parameter['pilihan'][$observasi_protein['proteinuria']])): ?>
                                    Dipstick di observasi <?= html_escape($format_waktu($observasi_protein['waktu_observasi'])) ?>:
                                    <strong><?= html_escape($parameter['pilihan'][$observasi_protein['proteinuria']]) ?></strong>.
                                    Pastikan tidak bertentangan.
                                <?php else: ?>
                                    Belum ada dipstick di observasi tanda vital.
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="input-group">
                            <input class="form-control" type="number" id="<?= $field ?>" name="<?= $field ?>" value="<?= html_escape($lab_value($field)) ?>" min="<?= $parameter['min'] ?>" max="<?= $parameter['max'] ?>" step="<?= $parameter['step'] ?>" inputmode="decimal" placeholder="<?= html_escape($parameter['contoh']) ?>">
                            <span class="input-group-text"><?= html_escape($parameter['satuan']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="d-flex justify-content-end mt-3">
            <button type="submit" class="btn btn-outline-primary px-4">Simpan hasil lab</button>
        </div>
    <?= form_close() ?>

    <h3 class="h6 mt-4 mb-2">Riwayat hasil lab <span class="badge text-bg-light border ms-1"><?= count($lab) ?></span></h3>
    <?php if (!$lab): ?>
        <p class="text-secondary small mb-0">Belum ada hasil laboratorium untuk kunjungan ini.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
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
                        <th scope="col">Pemeriksa</th>
                        <?php if ($boleh_edit): ?>
                            <th scope="col"><span class="visually-hidden">Tindakan</span></th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lab as $row): ?>
                        <tr>
                            <td class="text-nowrap"><?= html_escape($format_waktu($row['waktu_pemeriksaan'])) ?></td>
                            <?php foreach ($lab_rules as $field => $parameter): ?>
                                <td>
                                    <?php if ($row[$field] === null): ?>
                                        <span class="text-secondary">—</span>
                                    <?php elseif ($parameter['tipe'] === 'pilihan'): ?>
                                        <?= html_escape(isset($parameter['pilihan'][$row[$field]]) ? $parameter['pilihan'][$row[$field]] : $row[$field]) ?>
                                    <?php else: ?>
                                        <?= html_escape($format_angka($row[$field])) ?>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            <td class="text-secondary"><?= html_escape($row['nama_pemeriksa'] ?: '—') ?></td>
                            <?php if ($boleh_edit): ?>
                                <td class="text-end">
                                    <?= form_open('web/rm/' . $id . '/delete_lab/' . (int) $row['id_lab'], [
                                        'class' => 'd-inline',
                                        'data-confirm-title' => 'Hapus hasil lab?',
                                        'data-confirm' => html_escape('Hasil lab ' . $format_waktu($row['waktu_pemeriksaan']) . ' akan dihapus permanen.')
                                    ]) ?>
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                    <?= form_close() ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card-body border-top p-4">
    <h2 class="h5 mb-3">Riwayat pemeriksaan <span class="badge text-bg-light border ms-1"><?= count($pemeriksaan) ?></span></h2>
    <?php if (!$pemeriksaan): ?>
        <p class="text-secondary mb-0">Belum ada catatan keluhan, his, Leopold, atau VT untuk kunjungan ini.</p>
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
                                <?php foreach ($singkat as $judul_singkat => $isi_singkat): ?>
                                    <div><span class="text-secondary"><?= $judul_singkat ?>:</span> <?= html_escape(implode(' · ', $isi_singkat)) ?></div>
                                <?php endforeach; ?>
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
