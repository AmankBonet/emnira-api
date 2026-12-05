<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$rules = $perawatan_rules;

// Isian gagal validasi diutamakan; selain itu form diisi dari data tersimpan.
if ($state_data) {
    $values = $state_data;
} else {
    $values = [
        'imunisasi' => $perawatan_bayi && $perawatan_bayi['imunisasi'] ? explode(',', $perawatan_bayi['imunisasi']) : [],
        'perawatan_awal' => $perawatan_bayi && $perawatan_bayi['perawatan_awal'] ? explode(',', $perawatan_bayi['perawatan_awal']) : [],
        'tindakan' => [],
        // Asesmen baru memakai waktu sekarang; asesmen tersimpan menampilkan waktunya sendiri.
        'nips_waktu' => $perawatan_bayi && $perawatan_bayi['nips_waktu']
            ? date('Y-m-d\TH:i', strtotime($perawatan_bayi['nips_waktu']))
            : date('Y-m-d\TH:i')
    ];

    foreach ($tindakan_bayi as $kode => $row) {
        $values['tindakan'][$kode] = [
            'status' => $row['status'],
            'keterangan' => (string) $row['keterangan'],
            'waktu' => $row['waktu'] ? date('Y-m-d\TH:i', strtotime($row['waktu'])) : ''
        ];
    }

    foreach (array_keys($rules['nips']) as $field) {
        $values[$field] = $perawatan_bayi && $perawatan_bayi[$field] !== null ? (string) $perawatan_bayi[$field] : '';
    }
}

$value = function ($field) use ($values) {
    return isset($values[$field]) && $values[$field] !== null ? (string) $values[$field] : '';
};

$tindakan_value = function ($kode, $key) use ($values) {
    return isset($values['tindakan'][$kode][$key]) ? (string) $values['tindakan'][$kode][$key] : '';
};

$waktu_maks = date('Y-m-d\TH:i', time() + 300);
$waktu_min = $patient['waktu_lahir'] ? date('Y-m-d\TH:i', strtotime($patient['waktu_lahir'])) : '';

// Data untuk pratinjau skor NIPS di assets/web/rm-perawatan.js.
$nips_js = [
    'items' => array_keys($rules['nips']),
    'kategori' => $rules['nips_kategori']
];
?>
<div class="card-body p-4">
    <h2 class="h5 mb-1">Imunisasi, stabilisasi prarujukan &amp; NIPS</h2>
    <p class="text-secondary small mb-0">
        Riwayat profilaksis dan perawatan yang sudah diberikan di faskes perujuk, serta asesmen nyeri sebelum dirujuk.
        Semua isian opsional; bagian yang dikosongkan akan terhapus saat disimpan.
    </p>
</div>

<?= form_open('web/rm/' . $id . '/save_perawatan', [
    'id' => 'perawatanForm',
    'data-dirty-guard' => '1',
    // form_open tidak meng-escape atribut, sehingga JSON harus di-escape manual.
    'data-nips' => html_escape(json_encode($nips_js, JSON_UNESCAPED_UNICODE))
]) ?>
    <div class="card-body px-4 pt-0 pb-4">
        <section class="mb-4" aria-labelledby="judul-imunisasi">
            <div class="row g-3">
                <?php
                $kelompok = [
                    'imunisasi' => 'Riwayat imunisasi & profilaksis neonatus',
                    'perawatan_awal' => 'Riwayat perawatan / bantuan napas awal (sebelum dirujuk)'
                ];
                ?>
                <?php foreach ($kelompok as $field => $judul): ?>
                    <?php
                    $terpilih = isset($values[$field]) && is_array($values[$field]) ? $values[$field] : [];
                    $tunggal = $rules[$field . '_tunggal'];
                    ?>
                    <div class="col-lg-6">
                        <fieldset class="border rounded-3 p-3 h-100" data-kelompok="<?= $field ?>">
                            <legend class="float-none w-auto fs-6 fw-semibold px-1 mb-2" <?= $field === 'imunisasi' ? 'id="judul-imunisasi"' : '' ?>><?= html_escape($judul) ?></legend>
                            <div class="row g-2">
                                <?php foreach ($rules[$field] as $kode => $label): ?>
                                    <div class="col-sm-6">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="<?= $field . '_' . $kode ?>" name="<?= $field ?>[]" value="<?= html_escape($kode) ?>" <?= in_array($kode, $terpilih, true) ? 'checked' : '' ?> <?= $kode === $tunggal ? 'data-tunggal' : '' ?>>
                                            <label class="form-check-label" for="<?= $field . '_' . $kode ?>"><?= html_escape($label) ?></label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="mb-4" aria-labelledby="judul-tindakan-bayi">
            <h3 class="h6 border-bottom pb-2 mb-3" id="judul-tindakan-bayi">Tindakan stabilisasi prarujukan yang telah diberikan</h3>
            <?php // Bila protokol sudah dipilih, checklist protokol menjadi catatan utama agar tindakan tidak dicatat dua kali. ?>
            <?php if (!empty($diagnosis_kunjungan)): ?>
                <div class="alert alert-info small py-2" role="note">
                    Protokol stabilisasi sudah dipilih. Catat tindakan pada checklist di tab
                    <a href="<?= site_url('web/rm/' . $id . '?tab=stabilisasi') ?>">Stabilisasi &amp; disposisi ESI</a>;
                    tabel ini hanya untuk tindakan di luar protokol.
                </div>
            <?php endif; ?>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 neo-tindakan">
                    <thead>
                        <tr>
                            <th scope="col">Jenis tindakan / terapi</th>
                            <th scope="col" class="neo-tindakan-status">Status</th>
                            <th scope="col">Metode / dosis / keterangan</th>
                            <th scope="col" class="neo-tindakan-waktu">Jam pemberian</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $nomor = 0; ?>
                        <?php foreach ($rules['tindakan'] as $kode => $definisi): ?>
                            <?php $nomor++; ?>
                            <tr data-tindakan>
                                <th scope="row" class="fw-semibold">
                                    <label for="tindakan_<?= $kode ?>_status"><?= $nomor ?>. <?= html_escape($definisi['label']) ?></label>
                                </th>
                                <td>
                                    <select class="form-select form-select-sm" id="tindakan_<?= $kode ?>_status" name="tindakan[<?= $kode ?>][status]" data-tindakan-status>
                                        <option value="">— Belum dinilai —</option>
                                        <?php foreach ($rules['tindakan_status'] as $status => $label): ?>
                                            <option value="<?= $status ?>" <?= $tindakan_value($kode, 'status') === $status ? 'selected' : '' ?>><?= html_escape($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <input class="form-control form-control-sm" type="text" name="tindakan[<?= $kode ?>][keterangan]" value="<?= html_escape($tindakan_value($kode, 'keterangan')) ?>" maxlength="<?= (int) $rules['tindakan_keterangan_maks'] ?>" placeholder="<?= html_escape($definisi['contoh']) ?>" aria-label="Keterangan <?= html_escape($definisi['label']) ?>">
                                </td>
                                <td>
                                    <input class="form-control form-control-sm" type="datetime-local" name="tindakan[<?= $kode ?>][waktu]" value="<?= html_escape($tindakan_value($kode, 'waktu')) ?>" min="<?= $waktu_min ?>" max="<?= $waktu_maks ?>" aria-label="Jam pemberian <?= html_escape($definisi['label']) ?>" data-tindakan-waktu>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="small text-secondary mt-2 mb-0">Jam pemberian hanya diisi bila status <strong>Ya</strong>.</p>
        </section>

        <section aria-labelledby="judul-nips">
            <h3 class="h6 border-bottom pb-2 mb-3" id="judul-nips">Asesmen nyeri neonatus — skala NIPS</h3>
            <div class="row g-3 align-items-stretch">
                <div class="col-lg-8">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="nips_waktu">Waktu asesmen</label>
                            <input class="form-control" type="datetime-local" id="nips_waktu" name="nips_waktu" value="<?= html_escape($value('nips_waktu')) ?>" min="<?= $waktu_min ?>" max="<?= $waktu_maks ?>">
                        </div>
                        <div class="w-100 m-0"></div>
                        <?php foreach ($rules['nips'] as $field => $item): ?>
                            <div class="col-sm-6">
                                <label class="form-label" for="<?= $field ?>"><?= html_escape($item['label']) ?></label>
                                <select class="form-select" id="<?= $field ?>" name="<?= $field ?>" data-nips>
                                    <option value="">— Pilih —</option>
                                    <?php foreach ($item['skor'] as $skor => $label): ?>
                                        <option value="<?= $skor ?>" <?= $value($field) === (string) $skor ? 'selected' : '' ?>><?= $skor ?> – <?= html_escape($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="neo-downes" id="nipsHasil" data-zona="" aria-live="polite">
                        <span>Total skor NIPS</span>
                        <strong><span data-nips-skor>–</span> <small class="fs-6 text-secondary">/ 7</small></strong>
                        <em data-nips-label>Lengkapi keenam item</em>
                        <small data-nips-tindakan></small>
                    </div>
                </div>
            </div>
            <p class="small text-secondary mt-2 mb-0">
                Aturan <?= html_escape($rules['versi']) ?>.
                <?php foreach ($rules['nips_kategori'] as $index => $kategori): ?>
                    <?php $bawah = $index === 0 ? 0 : $rules['nips_kategori'][$index - 1]['maks'] + 1; ?>
                    <?= $index > 0 ? '·' : '' ?> <?= $bawah ?>–<?= (int) $kategori['maks'] ?> <?= html_escape(mb_strtolower($kategori['label'])) ?>
                <?php endforeach; ?>
            </p>
        </section>
    </div>
    <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 p-4">
        <small class="text-secondary">
            <?php if ($perawatan_bayi): ?>
                Terakhir disimpan <?= html_escape($format_waktu($perawatan_bayi['updated_at'])) ?>
            <?php endif; ?>
        </small>
        <button type="submit" class="btn btn-primary px-4">Simpan</button>
    </div>
<?= form_close() ?>
