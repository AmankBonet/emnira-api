<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
// Tab ini memiliki dua form (checklist dan disposisi ESI bayi); isian gagal validasi milik salah satunya.
$state_items = isset($state_data['item']) ? $state_data['item'] : null;
$state_disposisi = isset($state_data['disposisi']) ? $state_data['disposisi'] : null;

// Sumber penilaian otomatis berbeda: observasi MEOWS (ibu) atau data klinis bayi.
$sumber_otomatis = $is_bayi ? 'Data bayi' : 'Observasi terakhir';

// Saran protokol dari ICD-10 dicentang otomatis hanya selama belum ada protokol yang diterapkan.
$pakai_saran = $is_bayi && !$diagnosis_kunjungan && $saran_diagnosis;

$to_input_time = function ($value) {
    $date = $value ? DateTime::createFromFormat('Y-m-d H:i:s', $value) : false;

    return $date ? $date->format('Y-m-d\TH:i') : '';
};

$format_waktu = function ($value) {
    $date = $value ? DateTime::createFromFormat('Y-m-d H:i:s', $value) : false;

    return $date ? $date->format('d/m/Y H:i') : '—';
};

// Nilai form: isian yang gagal divalidasi, lalu data tersimpan, lalu saran otomatis dari observasi.
$values = [];
foreach ($stabilisasi_items as $id_item => $item) {
    if ($state_items && isset($state_items[$id_item])) {
        $values[$id_item] = $state_items[$id_item] + ['otomatis' => false];
    } elseif (isset($pelaksanaan[$id_item])) {
        $row = $pelaksanaan[$id_item];
        $values[$id_item] = [
            'status' => $row['status'],
            'detail_tindakan' => (string) $row['detail_tindakan'],
            'alasan' => (string) $row['alasan'],
            'waktu_pelaksanaan' => $to_input_time($row['waktu_pelaksanaan']),
            'otomatis' => false
        ];
    } else {
        $auto = $aturan_otomatis[$id_item];
        $saran = $item['jenis'] === 'kriteria' && $auto !== null;
        $values[$id_item] = [
            'status' => $saran ? ($auto['terpenuhi'] ? 'terpenuhi' : 'tidak_terpenuhi') : 'belum',
            'detail_tindakan' => '',
            'alasan' => '',
            'waktu_pelaksanaan' => '',
            'otomatis' => $saran
        ];
    }
}

// Kelompokkan butir per diagnosa lalu per komponen (red flag, A-E).
$groups = [];
foreach ($stabilisasi_items as $id_item => $item) {
    $groups[$item['id_diagnosis']][$item['komponen']][$id_item] = $item;
}

$sifat_badge = [
    'wajib' => ['Wajib', 'text-bg-secondary'],
    'kondisional' => ['Kondisional', 'text-bg-light border'],
    'alternatif' => ['Pilih salah satu', 'text-bg-light border']
];

$target_label = [
    'tercapai' => ['Target tercapai', 'success'],
    'terlambat' => ['Terlambat', 'danger'],
    'terlewat' => ['Target terlewat', 'danger'],
    'berjalan' => ['Berjalan', 'warning']
];

$persen = $stabilisasi_ringkasan['persen'];
$persen_class = $persen === null ? 'secondary' : ($persen >= 100 ? 'success' : ($persen >= 50 ? 'warning' : 'danger'));
?>
<div class="card-body p-4 border-bottom">
    <h2 class="h4 fw-bold border-bottom pb-3 mb-4">TINDAKAN STABILISASI PRA RUJUKAN</h2>
    <?php if ($is_bayi): ?>
        <h2 class="h5 mb-1">Protokol stabilisasi neonatal</h2>
        <p class="text-secondary small mb-3">Checklist mengikuti protokol yang dipilih. Boleh lebih dari satu (contoh: asfiksia dengan kejang).</p>
        <?php if ($pakai_saran): ?>
            <div class="alert alert-info small py-2" role="note">Protokol yang dicentang disarankan dari diagnosis ICD-10 bayi dan <strong>belum diterapkan</strong>. Periksa lalu klik Terapkan protokol.</div>
        <?php elseif (!$diagnosis_bayi): ?>
            <p class="small text-secondary">Isi diagnosis ICD-10 di tab Penyulit &amp; diagnosis untuk mendapatkan saran protokol.</p>
        <?php endif; ?>
    <?php else: ?>
        <h2 class="h5 mb-1">Diagnosa kerja</h2>
        <p class="text-secondary small mb-3">Panduan stabilisasi mengikuti diagnosa yang dipilih. Boleh lebih dari satu.</p>
    <?php endif; ?>
    <?= form_open('web/rm/' . $id . '/save_diagnosis', ['class' => 'd-flex flex-wrap align-items-center gap-2']) ?>
        <?php foreach ($diagnosis_options as $option): ?>
            <?php
            $id_option = (int) $option['id_diagnosis'];
            $pemicu = isset($saran_diagnosis[$id_option]) ? $saran_diagnosis[$id_option] : [];
            $checked = $pakai_saran ? (bool) $pemicu : isset($diagnosis_kunjungan[$id_option]);
            ?>
            <input type="checkbox" class="btn-check" id="diagnosis_<?= $id_option ?>" name="diagnosis[]" value="<?= $id_option ?>" <?= $checked ? 'checked' : '' ?> autocomplete="off">
            <label class="btn btn-sm btn-outline-primary text-start" for="diagnosis_<?= $id_option ?>">
                <span class="font-monospace"><?= html_escape($option['kode']) ?></span>
                <?= html_escape($option['nama']) ?>
                <span class="badge text-bg-light border ms-1"><?= (int) $option['jumlah_item'] ? (int) $option['jumlah_item'] . ' butir' : 'protokol belum ada' ?></span>
                <?php if ($pemicu): ?>
                    <span class="badge text-bg-info ms-1">Saran dari <?= html_escape(implode(', ', $pemicu)) ?></span>
                <?php endif; ?>
            </label>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-sm btn-primary ms-auto"><?= $is_bayi ? 'Terapkan protokol' : 'Terapkan diagnosa' ?></button>
    <?= form_close() ?>
</div>

<?php if (!$diagnosis_kunjungan): ?>
    <div class="card-body p-5 text-center">
        <h2 class="h5"><?= $is_bayi ? 'Belum ada protokol terpilih' : 'Belum ada diagnosa kerja' ?></h2>
        <p class="text-secondary mb-0">Pilih <?= $is_bayi ? 'protokol' : 'diagnosa' ?> di atas untuk menampilkan checklist stabilisasi pra-rujukan.</p>
    </div>
<?php elseif (!$stabilisasi_items): ?>
    <div class="card-body p-5 text-center">
        <h2 class="h5">Protokol belum tersedia</h2>
        <p class="text-secondary mb-0">Diagnosa terpilih belum memiliki butir pada <code>m_stabilisasi_item</code>.</p>
    </div>
<?php else: ?>
    <div class="card-body p-4 border-bottom">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="stab-stat">
                    <span>Kelengkapan tindakan stabilisasi</span>
                    <strong class="text-<?= $persen_class ?>"><?= $persen === null ? '—' : $persen . '%' ?></strong>
                    <div class="progress" role="progressbar" aria-label="Kelengkapan tindakan" aria-valuenow="<?= (int) $persen ?>" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar bg-<?= $persen_class ?>" style="width: <?= (int) $persen ?>%"></div>
                    </div>
                    <small><?= (int) $stabilisasi_ringkasan['selesai'] ?> dari <?= (int) $stabilisasi_ringkasan['total'] ?> tindakan wajib/terpilih sudah dilakukan<?= !empty($stabilisasi_ringkasan['proses']) ? ', ' . (int) $stabilisasi_ringkasan['proses'] . ' dalam proses' : '' ?></small>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stab-stat">
                    <span><?= $is_bayi ? 'Zona merah pemantauan bayi pertama' : 'Trigger merah MEOWS pertama' ?></span>
                    <strong class="<?= $trigger_merah ? 'text-danger' : '' ?>"><?= html_escape($format_waktu($trigger_merah)) ?></strong>
                    <small>
                        <?php if ($trigger_merah): ?>
                            Titik nol target waktu<?= $is_bayi ? '' : ' (contoh: evaluasi dokter < 10 menit)' ?>.
                        <?php else: ?>
                            Belum ada <?= $is_bayi ? 'pemantauan bayi' : 'observasi' ?> zona merah; target waktu belum berjalan.
                        <?php endif; ?>
                    </small>
                </div>
            </div>
        </div>
    </div>

    <?= form_open('web/rm/' . $id . '/save_stabilisasi', [
        'id' => 'stabilisasiForm',
        'data-dirty-guard' => '1'
    ]) ?>
        <div class="card-body p-4">
            <?php // Masukan Kesga: protokol tidak boleh terbaca sebagai instruksi yang berlaku untuk semua petugas. ?>
            <div class="alert alert-warning small mb-3" role="note">Panduan klinis, bukan perintah otomatis. Tindakan dan obat diberikan sesuai kompetensi petugas, kewenangan klinis, kemampuan fasilitas (PONED/non-PONED), ketersediaan obat dan alat, serta SOP setempat, atas keputusan klinisi penanggung jawab. Bila tidak dapat dilakukan, klik "Status lain", pilih status yang sesuai, dan tuliskan alasannya.</div>

            <?php foreach ($groups as $id_diagnosis => $komponen_list): ?>
                <?php if (count($groups) > 1): ?>
                    <h2 class="h5 mt-2 mb-3"><?= html_escape($diagnosis_kunjungan[$id_diagnosis]['kode'] . ' · ' . $diagnosis_kunjungan[$id_diagnosis]['nama']) ?></h2>
                <?php endif; ?>

                <?php foreach ($komponen_list as $komponen => $komponen_items): ?>
                    <?php if ($komponen === 'red_flag'): ?>
                        <?php
                        $peringatan_list = array_intersect_key($red_flag, $komponen_items);
                        $jumlah_aktif = count(array_filter(array_column($peringatan_list, 'aktif')));
                        ?>
                        <div class="alert <?= $jumlah_aktif ? 'alert-danger' : 'alert-light border' ?> mt-3 mb-0" role="note">
                            <h3 class="h6 mb-1">
                                <?= html_escape($stabilisasi_komponen[$komponen]) ?>
                                <?php if ($jumlah_aktif): ?>
                                    <span class="badge text-bg-danger ms-1"><?= $jumlah_aktif ?> ditemukan</span>
                                <?php endif; ?>
                            </h3>
                            <ul class="small mb-2 ps-3">
                                <?php foreach ($komponen_items as $id_item => $item): ?>
                                    <?php $peringatan = $peringatan_list[$id_item]; ?>
                                    <li class="mb-1 <?= $peringatan['aktif'] ? 'fw-semibold' : '' ?>">
                                        <?= html_escape($item['teks_standar']) ?>
                                        <?php if ($peringatan['aktif']): ?>
                                            <div class="text-danger-emphasis">→ <?= html_escape(ucfirst($peringatan['keterangan'])) ?></div>
                                        <?php endif; ?>
                                        <?php if (!$peringatan['terdeteksi'] && $item['id_active']): ?>
                                            <?php // Nilai tersembunyi menandai butir ini ditampilkan, sehingga centang yang dilepas ikut terkirim. ?>
                                            <input type="hidden" name="item[<?= $id_item ?>][status]" value="belum">
                                            <div class="form-check fw-normal">
                                                <input class="form-check-input" type="checkbox" id="red_flag_<?= $id_item ?>" name="item[<?= $id_item ?>][status]" value="terpenuhi" <?= $values[$id_item]['status'] === 'terpenuhi' ? 'checked' : '' ?> aria-label="Ditemukan: <?= html_escape($item['teks_standar']) ?>">
                                                <label class="form-check-label" for="red_flag_<?= $id_item ?>">Ditemukan</label>
                                            </div>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <div class="small">
                                Butir yang terbaca dari data ditandai otomatis. Yang lain <strong>bukan berarti tidak ada</strong>: periksa pasien,
                                centang "Ditemukan" bila ada, lalu klik Simpan tindakan.
                            </div>
                        </div>
                        <?php continue; ?>
                    <?php endif; ?>

                    <h3 class="h6 text-secondary mt-4 mb-2"><?= html_escape($stabilisasi_komponen[$komponen]) ?></h3>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($komponen_items as $id_item => $item): ?>
                            <?php
                            $value = $values[$id_item];
                            $name = 'item[' . $id_item . ']';
                            $field_id = 'item_' . $id_item;
                            $options = $stabilisasi_status[$item['jenis']];
                            if ($item['jenis'] === 'tindakan' && $item['sifat'] !== 'wajib') {
                                $options['tidak_diperlukan'] = $stabilisasi_status['tidak_diperlukan'];
                            }
                            // Checkbox mewakili status utama; status lain tetap lewat pilihan agar alasannya tercatat.
                            $status_centang = $item['jenis'] === 'kriteria' ? 'terpenuhi' : 'dilakukan';
                            $tercentang = $value['status'] === $status_centang;
                            $status_lain = !$tercentang && $value['status'] !== 'belum';
                            $auto = $aturan_otomatis[$id_item];
                            $target = isset($stabilisasi_ringkasan['target'][$id_item]) ? $stabilisasi_ringkasan['target'][$id_item] : null;
                            ?>
                            <div class="stab-row" data-stab-row data-status="<?= html_escape($value['status']) ?>">
                                <div>
                                    <label class="fw-semibold d-block" for="<?= $field_id ?>_centang"><?= html_escape($item['teks_standar']) ?></label>
                                    <div class="d-flex flex-wrap gap-1 mt-1 small">
                                        <?php if ($item['jenis'] === 'tindakan'): ?>
                                            <span class="badge <?= $sifat_badge[$item['sifat']][1] ?>"><?= $sifat_badge[$item['sifat']][0] ?></span>
                                        <?php endif; ?>
                                        <?php if ($item['esi_level'] !== null): ?>
                                            <span class="badge text-bg-<?= html_escape(isset($esi_levels[$item['esi_level']]) ? $esi_levels[$item['esi_level']]['warna'] : 'secondary') ?>">Bila terpenuhi → ESI <?= (int) $item['esi_level'] ?></span>
                                        <?php endif; ?>
                                        <?php if ($item['dosis_ke']): ?>
                                            <span class="badge text-bg-light border">Dosis ke-<?= (int) $item['dosis_ke'] ?><?= $item['jeda_menit'] ? ' · jeda ≥ ' . (int) $item['jeda_menit'] . ' mnt' : '' ?></span>
                                        <?php endif; ?>
                                        <?php if ($item['target_menit']): ?>
                                            <span class="badge text-bg-light border">Target ≤ <?= (int) $item['target_menit'] ?> mnt sejak trigger merah</span>
                                        <?php endif; ?>
                                        <?php if ($target): ?>
                                            <span class="badge text-bg-<?= $target_label[$target['status']][1] ?>" <?= $target['status'] === 'berjalan' ? 'data-deadline="' . (int) $target['deadline'] * 1000 . '"' : '' ?>><?= $target_label[$target['status']][0] ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($item['syarat']): ?>
                                        <div class="small text-secondary mt-1">Syarat: <?= html_escape($item['syarat']) ?></div>
                                    <?php endif; ?>
                                    <?php if ($auto !== null): ?>
                                        <?php
                                        // Kriteria: terpenuhi berarti red flag ada. Tindakan: terpenuhi berarti syarat pemberian ada.
                                        $auto_teks = $item['jenis'] === 'kriteria'
                                            ? ($auto['terpenuhi'] ? 'memenuhi kriteria' : 'tidak memenuhi kriteria')
                                            : ($auto['terpenuhi'] ? 'syarat pemberian terpenuhi' : 'syarat pemberian tidak terpenuhi');
                                        ?>
                                        <div class="small mt-1 text-<?= $auto['terpenuhi'] ? 'danger' : 'success' ?>">
                                            <?= $sumber_otomatis ?>: <?= html_escape($auto['teks']) ?> → <?= $auto_teks ?>
                                            <?php if ($value['otomatis']): ?>(status diisi otomatis, simpan untuk mencatat)<?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="stab-controls">
                                    <div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="<?= $field_id ?>_centang" value="<?= $status_centang ?>" <?= $tercentang ? 'checked' : '' ?> autocomplete="off" data-stab-centang>
                                            <label class="form-check-label" for="<?= $field_id ?>_centang"><?= html_escape($options[$status_centang]) ?></label>
                                        </div>
                                        <button type="button" class="btn btn-link btn-sm p-0" aria-controls="<?= $field_id ?>_status" <?= $status_lain ? 'hidden' : '' ?> data-stab-lain>Status lain</button>
                                        <select class="form-select form-select-sm mt-1" id="<?= $field_id ?>_status" name="<?= $name ?>[status]" aria-label="Status lain" autocomplete="off" <?= $status_lain ? '' : 'hidden' ?> data-stab-status>
                                            <?php foreach ($options as $key => $text): ?>
                                                <option value="<?= $key ?>" <?= $value['status'] === $key ? 'selected' : '' ?>><?= html_escape($text) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <input class="form-control form-control-sm" type="datetime-local" name="<?= $name ?>[waktu_pelaksanaan]" value="<?= html_escape($value['waktu_pelaksanaan']) ?>" max="<?= date('Y-m-d\TH:i', time() + 300) ?>" aria-label="Waktu pelaksanaan" data-stab-waktu>
                                    <input class="form-control form-control-sm stab-detail" name="<?= $name ?>[detail_tindakan]" value="<?= html_escape($value['detail_tindakan']) ?>" maxlength="500" placeholder="<?= $item['jenis'] === 'kriteria' ? 'Temuan / catatan' : 'Detail dosis / tindakan terlaksana' ?>" aria-label="Detail">
                                    <input class="form-control form-control-sm stab-detail" name="<?= $name ?>[alasan]" value="<?= html_escape($value['alasan']) ?>" maxlength="255" placeholder="Alasan (wajib)" aria-label="Alasan" data-stab-alasan>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-3 p-4">
            <span class="small text-secondary">Centang "Sudah dilakukan" mengisi waktu sekarang bila kosong; ubah bila tindakan dilakukan lebih awal.</span>
            <button type="submit" class="btn btn-primary px-4">Simpan tindakan</button>
        </div>
    <?= form_close() ?>

    <?php if ($ada_disposisi): ?>
        <?php
        // Nilai awal pilihan: isian gagal validasi, lalu level tersimpan, lalu saran.
        if ($state_disposisi) {
            $esi_pilih = $state_disposisi['esi_level'];
            $esi_alasan = $state_disposisi['alasan_beda'];
        } elseif ($disposisi_esi) {
            $esi_pilih = (string) $disposisi_esi['esi_level'];
            $esi_alasan = (string) $disposisi_esi['alasan_beda'];
        } else {
            $esi_pilih = $esi_saran['level'] !== null ? (string) $esi_saran['level'] : '';
            $esi_alasan = '';
        }
        ?>
        <div class="card-body border-top p-4" id="disposisi">
            <h2 class="h5 mb-1">Disposisi triase ESI</h2>
            <p class="small text-secondary mb-3">
                Saran dihitung dari kriteria disposisi pada checklist (status tersimpan, atau saran otomatis bila belum dinilai). Simpan checklist terlebih dahulu bila mengubah status kriteria.
                <?php if (!$is_bayi): ?>
                    Disposisi ini melengkapi tab Triase ESI (penilaian saat datang)<?= $triase_terakhir ? ', yang terakhir menetapkan ESI ' . (int) $triase_terakhir['level_akhir'] : '' ?>.
                <?php endif; ?>
            </p>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <div class="stab-stat">
                        <span>Saran disposisi</span>
                        <?php if ($esi_saran['level'] !== null): ?>
                            <?php $esi = $esi_levels[$esi_saran['level']]; ?>
                            <strong class="text-<?= html_escape($esi['warna']) ?>"><?= html_escape($esi['label']) ?></strong>
                            <small>
                                <?= html_escape($esi['target']) ?>. Dasar:
                                <?php foreach ($esi_saran['dasar'] as $id_item): ?>
                                    <br>• <?= html_escape($stabilisasi_items[$id_item]['teks_standar']) ?>
                                <?php endforeach; ?>
                            </small>
                        <?php else: ?>
                            <strong>—</strong>
                            <small>Belum ada kriteria disposisi yang terpenuhi.</small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="stab-stat">
                        <span>Disposisi tersimpan</span>
                        <?php if ($disposisi_esi): ?>
                            <?php $esi = $esi_levels[(int) $disposisi_esi['esi_level']]; ?>
                            <strong class="text-<?= html_escape($esi['warna']) ?>"><?= html_escape($esi['label']) ?></strong>
                            <small>
                                Ditetapkan <?= html_escape($format_waktu($disposisi_esi['updated_at'])) ?>
                                <?php if ($disposisi_esi['alasan_beda']): ?>
                                    <br>Alasan berbeda dari saran: <?= html_escape($disposisi_esi['alasan_beda']) ?>
                                <?php endif; ?>
                            </small>
                        <?php else: ?>
                            <strong>—</strong>
                            <small>Belum ditetapkan.</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?= form_open('web/rm/' . $id . '/save_disposisi_esi', ['data-dirty-guard' => '1']) ?>
                <fieldset>
                    <legend class="form-label fw-semibold fs-6">Level ESI yang ditetapkan</legend>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <?php foreach ($esi_levels as $level => $esi): ?>
                            <input type="radio" class="btn-check" name="esi_level" id="esi_level_<?= (int) $level ?>" value="<?= (int) $level ?>" <?= $esi_pilih === (string) $level ? 'checked' : '' ?> autocomplete="off" required>
                            <label class="btn btn-outline-<?= html_escape($esi['warna']) ?> text-start" for="esi_level_<?= (int) $level ?>">
                                <span class="fw-semibold d-block"><?= html_escape($esi['label']) ?></span>
                                <small><?= html_escape($esi['target']) ?></small>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <div class="mb-3">
                    <label class="form-label" for="alasan_beda">Alasan bila berbeda dari saran</label>
                    <input class="form-control" id="alasan_beda" name="alasan_beda" value="<?= html_escape($esi_alasan) ?>" maxlength="<?= (int) $this->config->item('stabilisasi_esi_alasan_maks') ?>" placeholder="Wajib bila level tidak sama dengan saran">
                </div>
                <button type="submit" class="btn btn-primary px-4">Simpan disposisi</button>
            <?= form_close() ?>
        </div>
    <?php endif; ?>

    <?php
    // Ringkasan SBAR hanya dari data tersimpan, bukan isian yang belum disimpan.
    $sbar_assessment = [];
    $sbar_tindakan = [];
    foreach ($stabilisasi_items as $id_item => $item) {
        if (isset($red_flag[$id_item])) {
            if ($red_flag[$id_item]['aktif'] && (int) $item['masuk_sbar']) {
                $sbar_assessment[] = '- ' . $item['teks_standar'] . ' (' . $red_flag[$id_item]['keterangan'] . ')';
            }

            continue;
        }

        $row = isset($pelaksanaan[$id_item]) ? $pelaksanaan[$id_item] : null;
        if (!$row || !(int) $item['masuk_sbar']) {
            continue;
        }

        if ($item['jenis'] === 'kriteria' && $row['status'] === 'terpenuhi') {
            $sbar_assessment[] = '- ' . $item['teks_standar'] . ($row['detail_tindakan'] ? ' (' . $this->stabilisasi->satuan_oksigen($row['detail_tindakan']) . ')' : '');
        } elseif (in_array($row['status'], ['dilakukan', 'dalam_proses'], true)) {
            $waktu = $row['waktu_pelaksanaan'] ? substr($row['waktu_pelaksanaan'], 11, 5) . ' ' : '';
            $sbar_tindakan[] = [
                // Tindakan tanpa waktu (dalam proses) diletakkan paling akhir.
                'urut' => $row['waktu_pelaksanaan'] ?: '9999',
                'teks' => '- ' . $waktu . ($row['detail_tindakan'] ? $this->stabilisasi->satuan_oksigen($row['detail_tindakan']) : $item['teks_standar'])
                    . ($row['status'] === 'dalam_proses' ? ' [dalam proses]' : '')
            ];
        }
    }

    // SBAR dibaca sebagai kronologi tindakan, bukan urutan protokol.
    usort($sbar_tindakan, function ($a, $b) {
        return strcmp($a['urut'], $b['urut']);
    });
    $sbar_tindakan = array_column($sbar_tindakan, 'teks');

    $sbar = "A (Assessment) - kriteria terpenuhi:\n"
        . ($sbar_assessment ? implode("\n", $sbar_assessment) : '- (belum ada)')
        . "\n\nR (Recommendation) - stabilisasi yang sudah dilakukan:\n"
        . ($sbar_tindakan ? implode("\n", $sbar_tindakan) : '- (belum ada)');

    // Disposisi ESI menentukan urgensi penerimaan di RS tujuan.
    if ($ada_disposisi) {
        $sbar .= "\n\nDisposisi triase ESI:\n- " . ($disposisi_esi
            ? $esi_levels[(int) $disposisi_esi['esi_level']]['label'] . ' (' . $esi_levels[(int) $disposisi_esi['esi_level']]['target'] . ')'
            : '(belum ditetapkan)');
    }
    ?>
    <div class="card-body border-top p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h2 class="h5 mb-0">Ringkasan untuk SBAR</h2>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-copy-target="sbarText">Salin teks</button>
        </div>
        <p class="small text-secondary">Dibentuk dari checklist yang sudah disimpan dan red flag yang terdeteksi.</p>
        <textarea class="form-control font-monospace small" id="sbarText" rows="8" readonly><?= html_escape($sbar) ?></textarea>
    </div>
<?php endif; ?>
