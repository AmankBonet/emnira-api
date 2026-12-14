<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$rules = $persalinan_rules;

// Isian gagal validasi diutamakan; selain itu form diisi dari data tersimpan.
if ($state_data) {
    $values = $state_data;
} elseif ($persalinan_bayi) {
    $values = $persalinan_bayi;
    $values['tindakan_penyerta'] = $persalinan_bayi['tindakan_penyerta'] ? explode(',', $persalinan_bayi['tindakan_penyerta']) : [];
    $values['waktu_ketuban_pecah'] = $persalinan_bayi['waktu_ketuban_pecah']
        ? date('Y-m-d\TH:i', strtotime($persalinan_bayi['waktu_ketuban_pecah']))
        : '';
} else {
    // Belum pernah disimpan: status gravida diambil dari rekam medis ibu bila bayi ditautkan.
    $values = [
        'gravida_ibu' => $kode_gpa_ibu,
        'tindakan_penyerta' => []
    ];
}

$value = function ($field) use ($values) {
    return isset($values[$field]) && $values[$field] !== null ? (string) $values[$field] : '';
};

$format_angka = function ($nilai) {
    if ($nilai === '') {
        return '';
    }

    $angka = (float) $nilai;

    return $angka == floor($angka) ? (string) (int) $angka : (string) round($angka, 1);
};

// Satu isian angka dengan satuan, sesuai batas di config.
$input_angka = function ($field) use ($rules, $value, $format_angka) {
    $parameter = $rules['angka'][$field];
    $nilai = $value($field);

    return '<label class="form-label" for="' . $field . '">' . html_escape($parameter['label']) . '</label>'
        . '<div class="input-group">'
        . '<input class="form-control" type="number" id="' . $field . '" name="' . $field . '"'
        . ' value="' . html_escape(is_numeric($nilai) ? $format_angka($nilai) : $nilai) . '"'
        . ' min="' . $parameter['min'] . '" max="' . $parameter['max'] . '" step="' . $parameter['step'] . '" inputmode="decimal">'
        . '<span class="input-group-text">' . html_escape($parameter['satuan']) . '</span>'
        . '</div>';
};

$select_pilihan = function ($field) use ($rules, $value) {
    $pilihan = $rules['pilihan'][$field];
    $html = '<label class="form-label" for="' . $field . '">' . html_escape($pilihan['label']) . '</label>'
        . '<select class="form-select" id="' . $field . '" name="' . $field . '">'
        . '<option value="">— Pilih —</option>';

    foreach ($pilihan['opsi'] as $kode => $label) {
        $html .= '<option value="' . html_escape($kode) . '"' . ($value($field) === $kode ? ' selected' : '') . '>'
            . html_escape($label) . '</option>';
    }

    return $html . '</select>';
};

$kelompok_angka = function ($kelompok) use ($rules) {
    return array_keys(array_filter($rules['angka'], function ($parameter) use ($kelompok) {
        return $parameter['kelompok'] === $kelompok;
    }));
};

$penyerta_terpilih = isset($values['tindakan_penyerta']) && is_array($values['tindakan_penyerta'])
    ? $values['tindakan_penyerta']
    : [];

$waktu_lahir_input = $patient['waktu_lahir'] ? date('Y-m-d\TH:i', strtotime($patient['waktu_lahir'])) : '';
?>
<div class="card-body p-4">
    <h2 class="h5 mb-1">Riwayat persalinan &amp; antropometri</h2>
    <p class="text-secondary small mb-0">
        Data kehamilan ibu, proses persalinan, dan ukuran bayi saat lahir. Semua isian opsional;
        isian yang dikosongkan akan terhapus saat disimpan.
    </p>
</div>

<?= form_open('web/rm/' . $id . '/save_persalinan', [
    'id' => 'persalinanForm',
    'data-dirty-guard' => '1',
    'data-waktu-lahir' => $waktu_lahir_input,
    'data-ketuban-lama' => (int) $rules['ketuban_pecah_lama_jam']
]) ?>
    <div class="card-body px-4 pt-0 pb-4">
        <section class="mb-4" aria-labelledby="judul-kehamilan-bayi">
            <h3 class="h6 border-bottom pb-2 mb-3" id="judul-kehamilan-bayi">Ibu &amp; kehamilan</h3>
            <div class="row g-3">
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="gravida_ibu">Status gravida ibu</label>
                    <input class="form-control" type="text" id="gravida_ibu" name="gravida_ibu" value="<?= html_escape($value('gravida_ibu')) ?>" maxlength="20" placeholder="Contoh: P1A0 atau G2P1A0" autocomplete="off">
                    <?php if ($kode_gpa_ibu && !$persalinan_bayi): ?>
                        <div class="form-text">Diisi dari rekam medis ibu.</div>
                    <?php endif; ?>
                </div>
                <div class="col-sm-6 col-lg-3"><?= $input_angka('usia_gestasi_minggu') ?></div>
                <div class="col-sm-6 col-lg-3"><?= $select_pilihan('penolong') ?></div>
                <div class="col-sm-6 col-lg-3"><?= $select_pilihan('steroid_antepartum') ?></div>
            </div>

            <div class="neo-skrining mt-3">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                    <span class="fw-semibold small text-uppercase">Skrining triple eliminasi ibu</span>
                    <span class="small text-danger">Hasil reaktif memunculkan peringatan dan tindak lanjut bayi</span>
                </div>
                <div class="row g-3">
                    <?php foreach ($rules['skrining'] as $field => $skrining): ?>
                        <div class="col-md-4">
                            <label class="form-label" for="<?= $field ?>"><?= html_escape($skrining['label']) ?></label>
                            <select class="form-select" id="<?= $field ?>" name="<?= $field ?>" data-skrining>
                                <option value="">— Pilih —</option>
                                <?php foreach ($rules['skrining_hasil'] as $kode => $label): ?>
                                    <option value="<?= $kode ?>" <?= $value($field) === $kode ? 'selected' : '' ?>><?= html_escape($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="mb-4" aria-labelledby="judul-proses-persalinan">
            <h3 class="h6 border-bottom pb-2 mb-3" id="judul-proses-persalinan">Proses persalinan</h3>
            <div class="row g-3">
                <div class="col-lg-4"><?= $select_pilihan('cara_persalinan') ?></div>
                <div class="col-lg-8">
                    <fieldset data-kelompok="tindakan_penyerta">
                        <legend class="form-label fs-6 mb-2">Tindakan / intervensi penyerta <span class="text-secondary fw-normal small">(boleh lebih dari satu)</span></legend>
                        <div class="row g-2">
                            <?php foreach ($rules['tindakan_penyerta'] as $kode => $label): ?>
                                <div class="col-sm-6 col-xl-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="penyerta_<?= $kode ?>" name="tindakan_penyerta[]" value="<?= $kode ?>" <?= in_array($kode, $penyerta_terpilih, true) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="penyerta_<?= $kode ?>"><?= html_escape($label) ?></label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <input class="form-control form-control-sm mt-2" type="text" name="tindakan_penyerta_lain" value="<?= html_escape($value('tindakan_penyerta_lain')) ?>" maxlength="<?= (int) $rules['tindakan_penyerta_lain_maks'] ?>" placeholder="Tindakan penyerta lainnya…" aria-label="Tindakan penyerta lainnya" data-centang="penyerta_lainnya">
                    </fieldset>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="waktu_ketuban_pecah">Waktu ketuban pecah</label>
                    <input class="form-control" type="datetime-local" id="waktu_ketuban_pecah" name="waktu_ketuban_pecah" value="<?= html_escape($value('waktu_ketuban_pecah')) ?>" max="<?= html_escape($waktu_lahir_input ?: date('Y-m-d\TH:i')) ?>">
                </div>
                <div class="col-sm-6 col-lg-3">
                    <span class="form-label d-block">Lama ketuban pecah</span>
                    <div class="neo-durasi" id="lamaKetuban" data-zona="">
                        <strong data-lama-ketuban>–</strong>
                        <small>sebelum lahir</small>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3"><?= $select_pilihan('warna_ketuban') ?></div>
                <div class="col-sm-6 col-lg-3"><?= $select_pilihan('penyulit_utama') ?></div>
            </div>
        </section>

        <section class="mb-4" aria-labelledby="judul-kala">
            <h3 class="h6 border-bottom pb-2 mb-3" id="judul-kala">Lama kala persalinan</h3>
            <div class="row g-3">
                <?php foreach ($kelompok_angka('kala') as $field): ?>
                    <div class="col-sm-6 col-lg-3"><?= $input_angka($field) ?></div>
                <?php endforeach; ?>
            </div>
        </section>

        <section aria-labelledby="judul-antropometri">
            <h3 class="h6 border-bottom pb-2 mb-3" id="judul-antropometri">Antropometri saat lahir</h3>
            <div class="row g-3">
                <?php foreach ($kelompok_angka('antropometri') as $field): ?>
                    <div class="col-sm-6 col-lg-3"><?= $input_angka($field) ?></div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
    <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 p-4">
        <small class="text-secondary">
            <?php if ($persalinan_bayi): ?>
                Terakhir disimpan <?= html_escape($format_waktu($persalinan_bayi['updated_at'])) ?>
            <?php endif; ?>
        </small>
        <button type="submit" class="btn btn-primary px-4">Simpan</button>
    </div>
<?= form_close() ?>
