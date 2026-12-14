<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$values = $state_data ? $state_data['kondisi'] : $kondisi_ibu;
$status_bagian = $state_data ? $state_data['status'] : $status_kondisi_ibu;

$bagian_options = [
    'penyakit' => [
        'judul' => 'Penyakit penyerta',
        'bantuan' => 'Penyakit kronis, infeksi, gangguan darah & gizi, serta kesehatan mental.'
    ],
    'alergi' => [
        'judul' => 'Alergi obat / makanan',
        'bantuan' => 'Tanyakan tersendiri kepada ibu atau keluarga sebelum memilih Tidak ada.'
    ]
];

$status_options = [
    'belum' => ['label' => 'Belum dikaji', 'warna' => 'secondary'],
    'tidak_ada' => ['label' => 'Tidak ada', 'warna' => 'success'],
    'ada' => ['label' => 'Ada, pilih kondisi', 'warna' => 'warning']
];

// Kelompokkan pilihan per kategori klinis; urutan mengikuti kolom urutan di master.
$groups = [];
foreach ($pilihan_kondisi_ibu as $choice) {
    $kategori = $choice['kategori_klinis'] ?: 'Lainnya';
    $groups[$kategori][] = $choice;
}

// Nomor dihitung sebelum alergi dipisahkan agar tetap sama dengan nomor pada spesifikasi (4.2, 4.3).
$daftar = [
    'penyakit' => [],
    'alergi' => []
];
$nomor_kategori = 0;
foreach ($groups as $kategori => $choices) {
    $nomor_kategori++;

    foreach ($choices as $index => $choice) {
        $choice['nomor'] = $nomor_kategori . '.' . ($index + 1);
        $bagian = $this->obstetri->bagian_kondisi($choice['kode']);
        $daftar[$bagian][$nomor_kategori . '. ' . $kategori][] = $choice;
    }
}
?>
<?php if (!$pilihan_kondisi_ibu): ?>
    <div class="card-body p-5 text-center">
        <h2 class="h5">Belum ada pilihan kondisi medis ibu</h2>
        <p class="text-secondary mb-0">Jalankan <code>database/obstetri_kondisi_ibu.sql</code> untuk mengisi master kondisi ibu.</p>
    </div>
<?php else: ?>
    <?= form_open('web/rm/' . $id . '/save_kondisi', [
        'id' => 'kondisiForm',
        'data-dirty-guard' => '1'
    ]) ?>
        <div class="card-body p-4">
            <h2 class="h5 mb-1">Riwayat penyakit &amp; kondisi medis ibu</h2>
            <p class="text-secondary small mb-4">Pilih Tidak ada bila sudah ditanyakan dan hasilnya tidak ada. Daftar kondisi terbuka saat memilih Ada.</p>

            <div class="d-flex flex-column gap-3">
                <?php foreach ($bagian_options as $bagian => $option): ?>
                    <?php $terbuka = $status_bagian[$bagian] === 'ada'; ?>
                    <section class="kondisi-bagian" data-kondisi-bagian>
                        <div class="kondisi-bagian-head">
                            <div>
                                <h3 class="h6 mb-0" id="judul_kondisi_<?= $bagian ?>"><?= html_escape($option['judul']) ?></h3>
                                <div class="text-secondary small"><?= html_escape($option['bantuan']) ?></div>
                            </div>
                            <div class="d-flex flex-wrap gap-2" role="radiogroup" aria-labelledby="judul_kondisi_<?= $bagian ?>">
                                <?php foreach ($status_options as $status => $status_option): ?>
                                    <?php $status_id = 'status_' . $bagian . '_' . $status; ?>
                                    <input type="radio" class="btn-check" name="status_kondisi[<?= $bagian ?>]" id="<?= $status_id ?>" value="<?= $status ?>" <?= $status_bagian[$bagian] === $status ? 'checked' : '' ?> autocomplete="off" data-kondisi-status>
                                    <label class="btn btn-outline-<?= $status_option['warna'] ?>" for="<?= $status_id ?>"><?= html_escape($status_option['label']) ?></label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <?php // Fieldset nonaktif tidak ikut terkirim, tetapi centangnya tetap ada bila petugas kembali memilih Ada. ?>
                        <fieldset class="kondisi-daftar" data-kondisi-daftar aria-label="Daftar <?= html_escape($option['judul']) ?>" <?= $terbuka ? '' : 'hidden disabled' ?>>
                            <div class="kondisi-summary mt-3" aria-live="polite">
                                <span class="fw-semibold" data-kondisi-count>0 kondisi terpilih</span>
                                <span class="text-secondary" data-kondisi-list></span>
                            </div>

                            <?php foreach ($daftar[$bagian] as $kategori => $choices): ?>
                                <?php if ($bagian === 'penyakit'): ?>
                                    <h4 class="h6 text-secondary mt-4 mb-2"><?= html_escape($kategori) ?></h4>
                                <?php endif; ?>
                                <div class="d-flex flex-column gap-2 <?= $bagian === 'alergi' ? 'mt-3' : '' ?>">
                                    <?php foreach ($choices as $choice): ?>
                                        <?php
                                        $kode = $choice['kode'];
                                        $nomor = $choice['nomor'];
                                        $checked = array_key_exists($kode, $values);
                                        $field_id = 'kondisi_' . $kode;
                                        $wajib = (int) $choice['wajib_catatan'] === 1;
                                        ?>
                                        <div class="kondisi-item <?= $checked ? 'is-checked' : '' ?>" data-kondisi-row>
                                            <div class="kondisi-row">
                                                <div class="form-check mb-0">
                                                    <input class="form-check-input" type="checkbox" id="<?= html_escape($field_id) ?>" name="kondisi[]" value="<?= html_escape($kode) ?>" data-label="<?= html_escape($nomor . ' ' . $choice['label']) ?>" <?= $checked ? 'checked' : '' ?>>
                                                    <label class="form-check-label" for="<?= html_escape($field_id) ?>">
                                                        <span class="text-secondary me-1"><?= $nomor ?></span>
                                                        <?= html_escape($choice['label']) ?>
                                                        <?php if ($choice['tingkat_risiko'] === 'bahaya'): ?>
                                                            <span class="badge text-bg-danger ms-1">Bahaya</span>
                                                        <?php endif; ?>
                                                    </label>
                                                </div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <?php if ($choice['kode_icd10']): ?>
                                                        <span class="badge text-bg-light border font-monospace" title="Kode ICD-10"><?= html_escape($choice['kode_icd10']) ?></span>
                                                    <?php endif; ?>
                                                    <input class="form-control form-control-sm" name="catatan[<?= html_escape($kode) ?>]" value="<?= html_escape($checked ? (string) $values[$kode] : '') ?>" maxlength="255" placeholder="<?= $wajib ? 'Wajib: nama obat / keterangan' : 'Catatan (opsional)' ?>" aria-label="Catatan <?= html_escape($choice['label']) ?>" data-wajib="<?= $wajib ? '1' : '0' ?>" <?= $checked ? '' : 'disabled' ?> <?= $checked && $wajib ? 'required' : '' ?>>
                                                </div>
                                            </div>
                                            <?php if ($choice['dampak_risiko'] || $choice['rekomendasi']): ?>
                                                <dl class="kondisi-detail small mb-0">
                                                    <?php if ($choice['dampak_risiko']): ?>
                                                        <dt>Dampak &amp; risiko</dt>
                                                        <dd><?= html_escape($choice['dampak_risiko']) ?></dd>
                                                    <?php endif; ?>
                                                    <?php if ($choice['rekomendasi']): ?>
                                                        <dt>Tindakan / skrining PPK I</dt>
                                                        <dd><?= html_escape($choice['rekomendasi']) ?></dd>
                                                    <?php endif; ?>
                                                </dl>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </fieldset>
                    </section>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="card-footer bg-white d-flex justify-content-end p-4">
            <button type="submit" class="btn btn-primary px-4">Simpan kondisi medis ibu</button>
        </div>
    <?= form_close() ?>
<?php endif; ?>
