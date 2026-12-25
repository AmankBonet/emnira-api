<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$format_waktu = function ($value) {
    $date = DateTime::createFromFormat('Y-m-d H:i:s', $value);

    return $date ? $date->format('d/m/Y H:i') : $value;
};

// Isian form: data yang gagal divalidasi, atau triase baru dengan saran dari observasi terakhir.
// Saran hanya dicentang lebih dulu; petugas tetap harus menilai dan dapat menghapus centangnya.
if ($state_data) {
    $values = $state_data;
} else {
    $values = [
        'waktu_triase' => date('Y-m-d\TH:i'),
        'naik_d' => 0,
        'level_akhir' => '',
        'alasan_ubah' => ''
    ];

    foreach (array_keys($triase_rules['titik']) as $titik) {
        $values['kriteria_' . $titik] = implode(',', array_intersect(
            array_keys($triase_rules['titik'][$titik]['kriteria']),
            array_keys($triase_saran)
        ));
    }
}

$terpilih = function ($titik) use ($values) {
    return $this->triase->kriteria($titik, $values['kriteria_' . $titik] ?? '');
};

$warna_titik = [
    'a' => 'danger',
    'b' => 'warning',
    'c' => 'primary'
];
?>
<?= form_open('web/rm/' . $id . '/save_triase', [
    'id' => 'triaseForm',
    'data-dirty-guard' => '1',
    // form_open tidak meng-escape atribut, sehingga JSON harus di-escape manual.
    'data-triase' => html_escape(json_encode($triase_rules)),
    'data-zona-bahaya' => html_escape(json_encode($triase_zona_bahaya))
]) ?>
    <div class="card-body p-4">
        <div class="mb-3">
            <h2 class="h5 mb-1">Triase ESI maternal</h2>
            <p class="text-secondary small mb-0">
                Dilakukan petugas IGD Puskesmas saat pasien datang. Level hanya usulan algoritma;
                penetapan akhir tetap keputusan klinis petugas.
            </p>
        </div>

        <?php
        // Disposisi per protokol stabilisasi melengkapi triase saat datang; ditampilkan sebagai
        // pembanding agar perbedaan level terlihat sebelum triase ulang disimpan.
        $level_protokol = $disposisi_esi ? (int) $disposisi_esi['esi_level'] : $esi_saran['level'];
        $beda_protokol = $triase_terakhir
            && $level_protokol !== null
            && (int) $triase_terakhir['level_akhir'] !== $level_protokol;
        ?>
        <?php if ($ada_disposisi && $level_protokol !== null): ?>
            <div class="alert <?= $beda_protokol ? 'alert-warning' : 'alert-light border' ?> small" role="note">
                <?= $disposisi_esi ? 'Disposisi' : 'Saran disposisi' ?> protokol stabilisasi:
                <strong><?= html_escape(isset($esi_levels[$level_protokol]) ? $esi_levels[$level_protokol]['label'] : 'ESI ' . $level_protokol) ?></strong>
                <?php if (isset($esi_levels[$level_protokol])): ?>
                    (<?= html_escape($esi_levels[$level_protokol]['target']) ?>)
                <?php endif; ?>.
                <?php if ($beda_protokol): ?>
                    Berbeda dari triase terakhir (ESI <?= (int) $triase_terakhir['level_akhir'] ?>); periksa kembali keduanya.
                <?php endif; ?>
                <a href="<?= html_escape(site_url('web/rm/' . $id) . '?tab=stabilisasi') ?>">Buka tab Stabilisasi &amp; disposisi ESI</a>
            </div>
        <?php endif; ?>

        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-lg-4">
                <label class="form-label" for="waktu_triase">Waktu triase <span class="text-danger">*</span></label>
                <input class="form-control" type="datetime-local" id="waktu_triase" name="waktu_triase" value="<?= html_escape($values['waktu_triase']) ?>" max="<?= date('Y-m-d\TH:i', time() + 300) ?>" required>
            </div>
        </div>

        <?php if ($triase_saran && !$state_data): ?>
            <div class="alert alert-info small">
                Beberapa kriteria dicentang dari observasi terakhir
                (<?= html_escape(implode(', ', $triase_saran)) ?>). Periksa kembali sebelum menyimpan.
            </div>
        <?php endif; ?>

        <?php if ($triase_saran_tanda): ?>
            <div class="alert alert-warning small" role="note">
                Observasi MEOWS terakhir (<?= html_escape($format_waktu($observasi_terakhir['waktu_observasi'])) ?>) mencatat tanda bahaya.
                Kriteria yang sepadan diberi label dan <strong>tidak dicentang otomatis</strong>; centang bila masih ditemukan.
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-8">
                <?php foreach ($triase_rules['titik'] as $titik => $definisi): ?>
                    <section class="border rounded-3 p-3 mb-3" data-titik="<?= $titik ?>">
                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                            <div>
                                <h3 class="h6 mb-0"><?= html_escape($definisi['judul']) ?></h3>
                                <div class="small text-secondary"><?= html_escape($definisi['keterangan']) ?></div>
                            </div>
                            <?php if (isset($definisi['level'])): ?>
                                <span class="badge text-bg-<?= $warna_titik[$titik] ?> align-self-start">ESI <?= (int) $definisi['level'] ?></span>
                            <?php else: ?>
                                <span class="badge text-bg-light border align-self-start" data-jumlah-sumber-daya>0 sumber daya</span>
                            <?php endif; ?>
                        </div>
                        <div class="row g-2">
                            <?php foreach ($definisi['kriteria'] as $kode => $label): ?>
                                <div class="col-md-6">
                                    <div class="form-check border rounded-3 px-5 py-2 h-100">
                                        <input class="form-check-input" type="checkbox" name="kriteria_<?= $titik ?>[]" id="kriteria_<?= $kode ?>" value="<?= $kode ?>" <?= in_array($kode, $terpilih($titik), true) ? 'checked' : '' ?>>
                                        <label class="form-check-label small" for="kriteria_<?= $kode ?>">
                                            <?= html_escape($label) ?>
                                            <?php if (isset($triase_saran[$kode])): ?>
                                                <span class="badge text-bg-info">observasi: <?= html_escape($triase_saran[$kode]) ?></span>
                                            <?php endif; ?>
                                            <?php if (isset($triase_saran_tanda[$kode])): ?>
                                                <span class="d-block mt-1 text-warning-emphasis">Tanda bahaya MEOWS: <?= html_escape(implode('; ', $triase_saran_tanda[$kode])) ?></span>
                                            <?php endif; ?>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>

                <section class="border border-warning rounded-3 p-3 mb-3 bg-warning-subtle" id="triaseTitikD" hidden>
                    <h3 class="h6 mb-1">D. Tanda vital zona bahaya</h3>
                    <p class="small mb-2">
                        Kandidat ESI 3 dengan tanda vital zona bahaya dari observasi terakhir:
                        <strong><?= html_escape(implode(', ', $triase_zona_bahaya)) ?></strong>.
                        Pertimbangkan menaikkan ke ESI 2 untuk evaluasi cepat.
                    </p>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="naik_d" id="naik_d" value="1" <?= (int) $values['naik_d'] === 1 ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-semibold" for="naik_d">Naikkan ke ESI 2 (emergent — ≤ 10 menit)</label>
                    </div>
                </section>
                <?php if (!$triase_zona_bahaya): ?>
                    <p class="small text-secondary">
                        Titik D memakai observasi MEOWS terakhir; belum ada parameter zona bahaya
                        <?= $observasi_terakhir ? '' : '(belum ada observasi)' ?>.
                    </p>
                <?php endif; ?>
            </div>

            <div class="col-lg-4">
                <div class="border rounded-3 p-3 position-sticky" style="top: 1rem;" aria-live="polite">
                    <div class="small text-secondary fw-semibold text-uppercase">Usulan algoritma</div>
                    <?php // Hasil triase sengaja jauh lebih besar dari isian kriteria agar terbaca sekilas. ?>
                    <div class="rounded-3 text-center p-3 my-2 text-bg-primary" id="triaseHasil">
                        <div class="display-5 fw-bold lh-1" id="triaseLevel">ESI 5</div>
                        <div class="fs-5 fw-semibold mt-1" id="triaseLabel">—</div>
                    </div>
                    <dl class="small mb-3">
                        <dt class="text-secondary fw-normal">Target waktu respons</dt>
                        <dd class="fs-5 fw-bold" id="triaseTarget">—</dd>
                        <dt class="text-secondary fw-normal">Tindak lanjut</dt>
                        <dd id="triaseTindak">—</dd>
                        <dt class="text-secondary fw-normal">Rasional</dt>
                        <dd class="mb-0" id="triaseRasional">—</dd>
                    </dl>

                    <label class="form-label small" for="level_akhir">Level yang ditetapkan petugas</label>
                    <select class="form-select form-select-sm mb-2" id="level_akhir" name="level_akhir">
                        <option value="">Ikuti usulan algoritma</option>
                        <?php foreach ($triase_rules['level'] as $level => $definisi): ?>
                            <option value="<?= (int) $level ?>" <?= (string) $values['level_akhir'] === (string) $level ? 'selected' : '' ?>><?= html_escape($definisi['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div id="triaseAlasan" hidden>
                        <label class="form-label small" for="alasan_ubah">Alasan berbeda dari usulan <span class="text-danger">*</span></label>
                        <textarea class="form-control form-control-sm" id="alasan_ubah" name="alasan_ubah" rows="2" maxlength="500"><?= html_escape($values['alasan_ubah']) ?></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-3 p-4">
        <span class="small text-secondary">Aturan triase: <code><?= html_escape($triase_rules['versi']) ?></code> · warna hanya alat bantu visual.</span>
        <button type="submit" class="btn btn-primary px-4">Simpan triase</button>
    </div>
<?= form_close() ?>

<div class="card-body border-top p-4">
    <h2 class="h5 mb-3">Riwayat triase <span class="badge text-bg-light border ms-1"><?= count($triase) ?></span></h2>
    <?php if (!$triase): ?>
        <p class="text-secondary mb-0">Belum ada triase untuk kunjungan ini.</p>
    <?php else: ?>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($triase as $row): ?>
                <?php
                $level = $triase_rules['level'][(int) $row['level_akhir']] ?? null;
                $diubah = (int) $row['level_akhir'] !== (int) $row['level_usulan'];
                ?>
                <article class="border rounded-3 p-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <span class="badge text-bg-<?= $level ? $level['warna'] : 'secondary' ?>"><?= html_escape($level ? $level['label'] : 'ESI ' . (int) $row['level_akhir']) ?></span>
                            <span class="fw-semibold ms-1"><?= html_escape($format_waktu($row['waktu_triase'])) ?></span>
                            <span class="small text-secondary">· <?= html_escape($row['nama_petugas'] ?: '—') ?></span>
                            <?php if ($diubah): ?>
                                <div class="small text-warning-emphasis mt-1">
                                    Usulan algoritma ESI <?= (int) $row['level_usulan'] ?>; ditetapkan berbeda: <?= html_escape($row['alasan_ubah']) ?>
                                </div>
                            <?php endif; ?>
                            <div class="small text-secondary mt-1"><?= html_escape($row['rasional']) ?></div>
                        </div>
                        <?php if ($boleh_edit): ?>
                            <?= form_open('web/rm/' . $id . '/delete_triase/' . (int) $row['id_triase'], [
                                'class' => 'd-inline',
                                'data-confirm-title' => 'Hapus triase?',
                                'data-confirm' => html_escape('Triase ' . $format_waktu($row['waktu_triase']) . ' akan dihapus permanen.')
                            ]) ?>
                                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                            <?= form_close() ?>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
