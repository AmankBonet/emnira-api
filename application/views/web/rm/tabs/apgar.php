<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$rules = $persalinan_rules;

// Isian gagal validasi diutamakan; selain itu form diisi dari data tersimpan.
if ($state_data) {
    $values = $state_data;
} else {
    $values = [
        'apgar' => [],
        'resusitasi' => $persalinan_bayi && $persalinan_bayi['resusitasi'] ? explode(',', $persalinan_bayi['resusitasi']) : []
    ];

    foreach ($apgar_bayi as $menit => $row) {
        foreach (array_keys($rules['apgar']) as $field) {
            $values['apgar'][$menit][$field] = (string) $row[$field];
        }
    }
}

$skor_value = function ($menit, $field) use ($values) {
    return isset($values['apgar'][$menit][$field]) ? (string) $values['apgar'][$menit][$field] : '';
};

$resusitasi_terpilih = isset($values['resusitasi']) && is_array($values['resusitasi']) ? $values['resusitasi'] : [];

// Data untuk pratinjau skor APGAR di assets/web/rm-persalinan.js.
$apgar_js = [
    'kriteria' => array_keys($rules['apgar']),
    'kategori' => $rules['apgar_kategori']
];
?>
<div class="card-body p-4">
    <h2 class="h5 mb-1">APGAR &amp; resusitasi saat lahir</h2>
    <p class="text-secondary small mb-0">
        Pilih skor 0, 1, atau 2 per kriteria. Menit ke-10 sampai ke-25 diisi bila resusitasi berlanjut.
        Setiap menit diisi lengkap atau dikosongkan; menit yang dikosongkan akan terhapus saat disimpan.
    </p>
</div>

<?= form_open('web/rm/' . $id . '/save_apgar', [
    'id' => 'apgarForm',
    'data-dirty-guard' => '1',
    // form_open tidak meng-escape atribut, sehingga JSON harus di-escape manual.
    'data-apgar' => html_escape(json_encode($apgar_js, JSON_UNESCAPED_UNICODE))
]) ?>
    <div class="card-body px-4 pt-0 pb-4">
        <section class="mb-4" aria-labelledby="judul-apgar">
            <h3 class="h6 border-bottom pb-2 mb-3" id="judul-apgar">Tabel skor APGAR</h3>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0 neo-apgar">
                    <thead>
                        <tr>
                            <th scope="col">Kriteria APGAR (0 / 1 / 2)</th>
                            <?php foreach ($rules['apgar_menit'] as $menit): ?>
                                <th scope="col" class="text-center">Menit ke-<?= (int) $menit ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rules['apgar'] as $field => $kriteria): ?>
                            <tr>
                                <th scope="row" class="fw-semibold"><?= html_escape($kriteria['label']) ?></th>
                                <?php foreach ($rules['apgar_menit'] as $menit): ?>
                                    <td>
                                        <select class="form-select form-select-sm" name="apgar[<?= (int) $menit ?>][<?= $field ?>]" data-apgar-menit="<?= (int) $menit ?>" aria-label="<?= html_escape($kriteria['label'] . ' menit ke-' . $menit) ?>">
                                            <option value="">–</option>
                                            <?php foreach ($kriteria['skor'] as $skor => $label): ?>
                                                <option value="<?= $skor ?>" <?= $skor_value($menit, $field) === (string) $skor ? 'selected' : '' ?>><?= $skor ?> – <?= html_escape($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th scope="row">Total skor APGAR (0–10)</th>
                            <?php foreach ($rules['apgar_menit'] as $menit): ?>
                                <td class="text-center fw-bold" data-apgar-total="<?= (int) $menit ?>">–</td>
                            <?php endforeach; ?>
                        </tr>
                        <tr>
                            <th scope="row" class="small fw-normal">Interpretasi klinis</th>
                            <?php foreach ($rules['apgar_menit'] as $menit): ?>
                                <td class="text-center small" data-apgar-label="<?= (int) $menit ?>">–</td>
                            <?php endforeach; ?>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="small text-secondary mt-2 mb-0">
                Aturan <?= html_escape($rules['versi']) ?>.
                <?php foreach ($rules['apgar_kategori'] as $index => $kategori): ?>
                    <?php $bawah = $index === 0 ? 0 : $rules['apgar_kategori'][$index - 1]['maks'] + 1; ?>
                    <?= $index > 0 ? '·' : '' ?> <?= $bawah ?>–<?= (int) $kategori['maks'] ?> <?= html_escape(mb_strtolower($kategori['label'])) ?>
                <?php endforeach; ?>
            </p>
        </section>

        <section aria-labelledby="judul-resusitasi">
            <h3 class="h6 border-bottom pb-2 mb-1" id="judul-resusitasi">Riwayat resusitasi saat lahir</h3>
            <p class="small text-secondary mb-3">
                Alur resusitasi neonatus IDAI 2022. Pilih poin 1, atau centang tahapan 2–9 yang dilakukan.
            </p>
            <div class="row g-2" data-kelompok="resusitasi">
                <?php $nomor = 0; ?>
                <?php foreach ($rules['resusitasi'] as $kode => $tahapan): ?>
                    <?php $nomor++; ?>
                    <div class="col-md-6 col-xl-4">
                        <label class="neo-pilihan h-100" for="resusitasi_<?= $kode ?>">
                            <input class="form-check-input mt-0" type="checkbox" id="resusitasi_<?= $kode ?>" name="resusitasi[]" value="<?= $kode ?>" <?= in_array($kode, $resusitasi_terpilih, true) ? 'checked' : '' ?> <?= $kode === $rules['resusitasi_tunggal'] ? 'data-tunggal' : '' ?>>
                            <span><strong><?= $nomor ?>.</strong> <?= html_escape($tahapan['label']) ?></span>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end p-4">
        <button type="submit" class="btn btn-primary px-4">Simpan</button>
    </div>
<?= form_close() ?>
