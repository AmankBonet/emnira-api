<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$rules = $diagnosis_rules;

// Isian gagal validasi diutamakan; selain itu form diisi dari data tersimpan.
if ($state_data) {
    $values = $state_data;
} elseif ($penyulit_bayi || $diagnosis_bayi) {
    $values = $penyulit_bayi ?: [];

    foreach (array_keys($rules['penyulit']) as $kategori) {
        $field = 'penyulit_' . $kategori;
        $values[$field] = !empty($penyulit_bayi[$field]) ? explode(',', $penyulit_bayi[$field]) : [];
    }

    $values['diagnosis_utama'] = isset($diagnosis_bayi[0]) ? $diagnosis_bayi[0] : '';
    $values['diagnosis_penyerta'] = array_values(array_slice($diagnosis_bayi, 1, null, true));
} else {
    // Belum pernah disimpan: kategori berat dan masa gestasi diisi dari saran data persalinan.
    $values = $saran_klasifikasi;
}

$value = function ($field) use ($values) {
    return isset($values[$field]) && $values[$field] !== null ? (string) $values[$field] : '';
};

$terpilih = function ($field) use ($values) {
    return isset($values[$field]) && is_array($values[$field]) ? $values[$field] : [];
};

$penyerta = isset($values['diagnosis_penyerta']) && is_array($values['diagnosis_penyerta'])
    ? $values['diagnosis_penyerta']
    : [];

// Opsi ICD-10 berkelompok; dipakai untuk diagnosis utama dan penyerta.
$opsi_icd10 = function ($pilihan) use ($rules) {
    $html = '';

    foreach ($rules['icd10'] as $kelompok => $daftar) {
        $html .= '<optgroup label="' . html_escape($kelompok) . '">';

        foreach ($daftar as $kode => $label) {
            $html .= '<option value="' . html_escape($kode) . '"' . ($pilihan === $kode ? ' selected' : '') . '>'
                . html_escape($label . ' [' . $kode . ']') . '</option>';
        }

        $html .= '</optgroup>';
    }

    return $html;
};

// Sumber saran klasifikasi untuk ditampilkan di bawah pilihan.
$sumber_saran = [
    'klasifikasi_bb' => $persalinan_bayi && $persalinan_bayi['bb_gram'] !== null
        ? 'BB ' . number_format((int) $persalinan_bayi['bb_gram'], 0, ',', '.') . ' g'
        : null,
    'klasifikasi_gestasi' => $persalinan_bayi && $persalinan_bayi['usia_gestasi_minggu'] !== null
        ? (int) $persalinan_bayi['usia_gestasi_minggu'] . ' minggu'
        : null
];

// Isian pelengkap ditampilkan tepat di bawah pilihan pemicunya.
$pelengkap_per_opsi = [];
foreach ($rules['pelengkap'] as $field => $pelengkap) {
    $pelengkap_per_opsi[$pelengkap['kategori'] . '.' . $pelengkap['opsi']] = $field;
}
?>
<div class="card-body p-4">
    <h2 class="h5 mb-1">Penyulit, klasifikasi lahir &amp; diagnosis rujukan</h2>
    <p class="text-secondary small mb-0">
        Diagnosis utama menjadi alasan rujukan dan wajib diisi sebelum rujukan dikirim.
        Isian lain boleh disimpan bertahap.
    </p>
</div>

<?= form_open('web/rm/' . $id . '/save_penyulit', [
    'id' => 'penyulitForm',
    'data-dirty-guard' => '1'
]) ?>
    <div class="card-body px-4 pt-0 pb-4">
        <section class="mb-4" aria-labelledby="judul-klasifikasi">
            <h3 class="h6 border-bottom pb-2 mb-3" id="judul-klasifikasi">Klasifikasi lahir</h3>
            <div class="row g-3">
                <?php foreach ($rules['klasifikasi'] as $field => $klasifikasi): ?>
                    <div class="col-md-4">
                        <label class="form-label" for="<?= $field ?>"><?= html_escape($klasifikasi['label']) ?></label>
                        <select class="form-select" id="<?= $field ?>" name="<?= $field ?>">
                            <option value="">— Pilih —</option>
                            <?php foreach ($klasifikasi['opsi'] as $kode => $opsi): ?>
                                <option value="<?= html_escape($kode) ?>" <?= $value($field) === $kode ? 'selected' : '' ?>><?= html_escape($opsi['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($saran_klasifikasi[$field])): ?>
                            <div class="form-text <?= $value($field) !== '' && $value($field) !== $saran_klasifikasi[$field] ? 'text-warning-emphasis fw-semibold' : '' ?>">
                                Saran dari <?= html_escape($sumber_saran[$field]) ?>: <?= html_escape($saran_klasifikasi[$field]) ?>
                                <?= $value($field) !== '' && $value($field) !== $saran_klasifikasi[$field] ? '— berbeda dengan pilihan' : '' ?>
                            </div>
                        <?php elseif ($klasifikasi['sumber'] !== null): ?>
                            <div class="form-text">Isi data di tab Persalinan &amp; antropometri untuk saran otomatis.</div>
                        <?php else: ?>
                            <div class="form-text">Nilai dengan kurva pertumbuhan sesuai usia gestasi.</div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="mb-4" aria-labelledby="judul-diagnosis-bayi">
            <h3 class="h6 border-bottom pb-2 mb-3" id="judul-diagnosis-bayi">Diagnosis rujukan (ICD-10)</h3>
            <div class="row g-3">
                <div class="col-lg-6">
                    <label class="form-label" for="diagnosis_utama">Diagnosis utama / alasan rujukan</label>
                    <select class="form-select" id="diagnosis_utama" name="diagnosis_utama">
                        <option value="">— Pilih diagnosis utama —</option>
                        <?= $opsi_icd10($value('diagnosis_utama')) ?>
                    </select>
                </div>
                <div class="col-lg-6">
                    <span class="form-label d-block">Diagnosis penyerta <span class="text-secondary fw-normal small">(opsional, maksimal <?= (int) $rules['diagnosis_penyerta_maks'] ?>)</span></span>
                    <?php for ($i = 0; $i < $rules['diagnosis_penyerta_maks']; $i++): ?>
                        <select class="form-select mb-2" name="diagnosis_penyerta[]" aria-label="Diagnosis penyerta <?= $i + 1 ?>">
                            <option value="">— Tidak ada —</option>
                            <?= $opsi_icd10(isset($penyerta[$i]) ? (string) $penyerta[$i] : '') ?>
                        </select>
                    <?php endfor; ?>
                </div>
            </div>
            <p class="small text-secondary mt-1 mb-0">
                Daftar ICD-10 masih draf dan menunggu validasi tim klinis &amp; petugas rekam medis.
            </p>
        </section>

        <section aria-labelledby="judul-penyulit">
            <h3 class="h6 border-bottom pb-2 mb-3" id="judul-penyulit">Checklist penyulit kehamilan &amp; persalinan</h3>
            <div class="row g-3">
                <?php $nomor = 0; ?>
                <?php foreach ($rules['penyulit'] as $kategori => $definisi): ?>
                    <?php
                    $nomor++;
                    $field = 'penyulit_' . $kategori;
                    $pilihan = $terpilih($field);
                    ?>
                    <div class="<?= $kategori === 'ibu' ? 'col-lg-8' : 'col-md-6 col-lg-4' ?>">
                        <fieldset class="border rounded-3 p-3 h-100" data-kelompok="<?= $field ?>">
                            <legend class="float-none w-auto fs-6 fw-semibold px-1 mb-2"><?= $nomor ?>. <?= html_escape($definisi['label']) ?></legend>
                            <div class="row g-1">
                                <?php foreach ($definisi['opsi'] as $kode => $label): ?>
                                    <?php
                                    $id_input = $field . '_' . $kode;
                                    $pelengkap_field = isset($pelengkap_per_opsi[$kategori . '.' . $kode]) ? $pelengkap_per_opsi[$kategori . '.' . $kode] : null;
                                    ?>
                                    <div class="<?= $kategori === 'ibu' && $kode !== $definisi['tunggal'] ? 'col-md-6' : 'col-12' ?>">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="<?= $id_input ?>" name="<?= $field ?>[]" value="<?= $kode ?>" <?= in_array($kode, $pilihan, true) ? 'checked' : '' ?> <?= $kode === $definisi['tunggal'] ? 'data-tunggal' : '' ?>>
                                            <label class="form-check-label small" for="<?= $id_input ?>"><?= html_escape($label) ?></label>
                                        </div>

                                        <?php if ($pelengkap_field): ?>
                                            <?php $pelengkap = $rules['pelengkap'][$pelengkap_field]; ?>
                                            <div class="ms-4 mb-1">
                                                <?php if (isset($pelengkap['min'])): ?>
                                                    <div class="input-group input-group-sm neo-pelengkap-angka">
                                                        <input class="form-control" type="number" name="<?= $pelengkap_field ?>" value="<?= html_escape($value($pelengkap_field)) ?>" min="<?= (int) $pelengkap['min'] ?>" max="<?= (int) $pelengkap['max'] ?>" step="1" aria-label="<?= html_escape($pelengkap['label']) ?>" data-centang="<?= $id_input ?>">
                                                        <span class="input-group-text">kali</span>
                                                    </div>
                                                <?php else: ?>
                                                    <input class="form-control form-control-sm" type="text" name="<?= $pelengkap_field ?>" value="<?= html_escape($value($pelengkap_field)) ?>" maxlength="<?= (int) $pelengkap['maks'] ?>" placeholder="Sebutkan…" aria-label="<?= html_escape($pelengkap['label']) ?>" data-centang="<?= $id_input ?>">
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($kategori === 'janin' && $kode === 'ganda' && (int) $patient['jumlah_bayi'] > 1): ?>
                                            <div class="ms-4 mb-1 small text-secondary">
                                                Bayi ke-<?= (int) $patient['bayi_ke'] ?> dari <?= (int) $patient['jumlah_bayi'] ?> (dari identitas bayi)
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
    <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 p-4">
        <small class="text-secondary">
            <?php if ($penyulit_bayi): ?>
                Terakhir disimpan <?= html_escape($format_waktu($penyulit_bayi['updated_at'])) ?>
            <?php endif; ?>
        </small>
        <button type="submit" class="btn btn-primary px-4">Simpan</button>
    </div>
<?= form_close() ?>
