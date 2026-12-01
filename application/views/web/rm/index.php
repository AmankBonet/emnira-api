<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$format_date = function ($value) {
    if (!$value) {
        return '—';
    }

    $date = DateTime::createFromFormat('!Y-m-d', $value);

    return $date ? $date->format('d/m/Y') : $value;
};

$format_waktu = function ($value) {
    $date = $value ? DateTime::createFromFormat('Y-m-d H:i:s', $value) : false;

    return $date ? $date->format('d/m/Y H:i') : '—';
};

$umur = function ($tgl_lahir) {
    $lahir = $tgl_lahir ? DateTime::createFromFormat('!Y-m-d', $tgl_lahir) : false;

    return $lahir ? $lahir->diff(new DateTime('today'))->y . ' th' : null;
};

$faskes_label = function (array $faskes) {
    $label = $faskes['nama_faskes'] ?: 'Faskes #' . $faskes['id_faskes'];

    return $label . ($faskes['kategori'] ? ' (' . $faskes['kategori'] . ')' : '');
};

// URL daftar dengan filter yang sedang aktif; parameter kosong tidak ditulis.
$list_url = function (array $ubah = []) use ($search, $status_aktif) {
    $query = array_filter(array_merge([
        'q' => $search,
        'status' => $status_aktif
    ], $ubah), function ($value) {
        return $value !== null && $value !== '' && $value !== 1;
    });

    return site_url('web/rm') . ($query ? '?' . http_build_query($query) : '');
};

$zona_meows = [
    'merah' => ['label' => 'Merah', 'class' => 'meows-merah'],
    'kuning' => ['label' => 'Kuning', 'class' => 'meows-kuning'],
    'normal' => ['label' => 'Normal', 'class' => 'meows-normal']
];

$tabs = ['' => 'Semua'];
foreach ($status_rujukan as $key => $definisi) {
    $tabs[$key] = $definisi['label'];
}
?>
<div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
    <div>
        <nav class="small text-secondary mb-1" aria-label="breadcrumb">Rekam medis / Identitas pasien</nav>
        <h1 class="h3 fw-bold mb-1">Identitas pasien</h1>
        <p class="text-secondary mb-0">Kelola data identitas, kehamilan, dan status rujukan pasien.</p>
    </div>
    <button type="button" class="btn btn-primary px-4" data-bs-toggle="modal" data-bs-target="#patientModal">+ Tambah pasien</button>
</div>

<section class="card shadow-sm patient-list" aria-label="Daftar identitas pasien">
    <div class="data-toolbar">
        <nav class="data-tabs" aria-label="Filter status rujukan">
            <?php foreach ($tabs as $key => $label): ?>
                <?php
                $aktif = (string) $status_aktif === (string) $key;
                $jumlah = $key === ''
                    ? array_sum($jumlah_status)
                    : (isset($jumlah_status[$key]) ? $jumlah_status[$key] : 0);
                ?>
                <a class="data-tab <?= $aktif ? 'active' : '' ?>" href="<?= html_escape($list_url(['status' => $key, 'page' => null])) ?>" <?= $aktif ? 'aria-current="page"' : '' ?>>
                    <?= html_escape($label) ?>
                    <span class="data-tab-count"><?= (int) $jumlah ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <form method="get" action="<?= html_escape(site_url('web/rm')) ?>" class="data-search" role="search">
            <?php if ($status_aktif !== null): ?>
                <input type="hidden" name="status" value="<?= html_escape($status_aktif) ?>">
            <?php endif; ?>
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" class="form-control" name="q" value="<?= html_escape($search) ?>" placeholder="Cari no. RM atau nama pasien…" aria-label="Cari no. RM atau nama" maxlength="255">
            <?php if ($search !== ''): ?>
                <a class="data-search-reset" href="<?= html_escape($list_url(['q' => null, 'page' => null])) ?>" aria-label="Hapus pencarian">×</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table data-table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">Pasien</th>
                    <th scope="col">Kehamilan</th>
                    <th scope="col">MEOWS terakhir</th>
                    <th scope="col">Rujukan</th>
                    <th scope="col">Registrasi</th>
                    <th scope="col" class="text-end"><span class="visually-hidden">Tindakan</span></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($patients as $patient): ?>
                <?php
                $json = $patient;
                unset($json['nama_faskes_perujuk'], $json['nama_faskes_tujuan'], $json['meows'], $json['can_edit'], $json['penolakan']);

                $url_rm = site_url('web/rm/' . (int) $patient['id_kunjungan']);
                $status = $status_rujukan[$patient['status_rujukan']];
                $meows = $patient['meows'];
                $zona = $meows && isset($zona_meows[$meows['meows_zona']]) ? $zona_meows[$meows['meows_zona']] : null;
                $umur_pasien = $umur($patient['tgl_lahir']);
                ?>
                <tr>
                    <td>
                        <div class="d-flex gap-3 align-items-center">
                            <span class="user-avatar" aria-hidden="true"><?= html_escape(mb_strtoupper(mb_substr((string) $patient['nama'], 0, 1))) ?></span>
                            <div class="patient-identity">
                                <a class="patient-name" href="<?= html_escape($url_rm) ?>"><?= html_escape($patient['nama'] ?: '—') ?></a>
                                <div class="patient-meta">
                                    <span>RM <?= html_escape($patient['no_rm'] ?: '—') ?></span>
                                    <?php if ($umur_pasien): ?>
                                        <span title="Lahir <?= html_escape($format_date($patient['tgl_lahir'])) ?>"><?= html_escape($umur_pasien) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($patient['alamat']): ?>
                                    <div class="patient-address" title="<?= html_escape($patient['alamat']) ?>"><?= html_escape($patient['alamat']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?php if ($patient['status_obstetri']): ?>
                                <span class="patient-chip"><?= html_escape($patient['status_obstetri']) ?></span>
                            <?php endif; ?>
                            <?php if ($patient['usia_kehamilan']): ?>
                                <span class="fw-semibold text-nowrap"><?= html_escape($patient['usia_kehamilan']) ?></span>
                                <?php if ($patient['dasar_usia_kehamilan'] === 'usg'): ?>
                                    <span class="patient-chip patient-chip-muted" title="Usia kehamilan berdasarkan USG">USG</span>
                                <?php endif; ?>
                            <?php elseif (!$patient['status_obstetri']): ?>
                                <span class="text-secondary">—</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($patient['hpl']): ?>
                            <div class="data-sub">HPL <?= html_escape($format_date($patient['hpl'])) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($zona): ?>
                            <span class="meows-badge <?= $zona['class'] ?>">
                                <strong><?= (int) $meows['meows_skor'] ?></strong>
                                <?= html_escape($zona['label']) ?>
                            </span>
                            <div class="data-sub"><?= html_escape($format_waktu($meows['waktu_observasi'])) ?></div>
                        <?php else: ?>
                            <span class="data-sub">Belum ada observasi</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                            <span class="badge <?= $status['badge'] ?>"><?= html_escape($status['label']) ?></span>
                            <?php if ($patient['penolakan']): ?>
                                <span class="badge text-bg-danger"><?= $patient['penolakan'] === 'dialihkan' ? 'Dialihkan' : 'Ditolak' ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="patient-faskes" title="Faskes tujuan">
                            <?= $patient['nama_faskes_tujuan'] ? '→ ' . html_escape($patient['nama_faskes_tujuan']) : '<span class="text-secondary">Tujuan belum ditentukan</span>' ?>
                        </div>
                        <?php if ($menu_admin && $patient['nama_faskes_perujuk']): ?>
                            <div class="data-sub" title="Faskes perujuk">dari <?= html_escape($patient['nama_faskes_perujuk']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="text-nowrap"><?= html_escape($format_date($patient['tgl_reg'])) ?></div>
                        <div class="data-sub"><?= html_escape($patient['lokasi'] ?: '—') ?></div>
                    </td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="<?= html_escape($url_rm) ?>" aria-label="Buka rekam medis <?= html_escape($patient['nama'] ?? '') ?>">Rekam medis</a>
                        <?php if ($patient['can_edit']): ?>
                            <div class="dropdown d-inline-block">
                                <button class="btn btn-sm data-more" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Tindakan lain untuk <?= html_escape($patient['nama'] ?? '') ?>">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>
                                </button>
                                <div class="dropdown-menu dropdown-menu-end data-menu">
                                    <button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#patientModal" data-patient="<?= html_escape(json_encode($json, JSON_INVALID_UTF8_SUBSTITUTE)) ?>">Edit identitas</button>
                                    <?= form_open('web/rm/delete/' . $patient['id_kunjungan'], [
                                        'data-confirm-title' => 'Hapus identitas pasien?',
                                        'data-confirm' => html_escape('Data pasien ' . ($patient['nama'] ?? '') . ' akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan.')
                                    ]) ?>
                                        <button class="dropdown-item text-danger" type="submit">Hapus pasien</button>
                                    <?= form_close() ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <span class="data-more-spacer" aria-hidden="true"></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$patients): ?>
                <tr>
                    <td colspan="6" class="text-center py-5">
                        <h2 class="h5">Belum ada pasien<?= $search !== '' || $status_aktif !== null ? ' yang sesuai' : '' ?></h2>
                        <p class="text-secondary mb-0">
                            <?= $search !== '' || $status_aktif !== null ? 'Coba kata pencarian atau filter status lain.' : 'Klik Tambah pasien untuk menambahkan data pertama.' ?>
                        </p>
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="data-footer">
        <small class="text-secondary">
            Menampilkan <?= $total ? (($page - 1) * $per_page + 1) : 0 ?>–<?= min($page * $per_page, $total) ?> dari <?= (int) $total ?> pasien
        </small>
        <?php if ($pages > 1): ?>
            <nav class="d-flex align-items-center gap-2" aria-label="Halaman pasien">
                <?php if ($page > 1): ?>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= html_escape($list_url(['page' => $page - 1])) ?>">Sebelumnya</a>
                <?php endif; ?>
                <span class="small text-secondary">Halaman <?= (int) $page ?> / <?= (int) $pages ?></span>
                <?php if ($page < $pages): ?>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= html_escape($list_url(['page' => $page + 1])) ?>">Berikutnya</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</section>

<div class="modal fade" id="patientModal" tabindex="-1" aria-labelledby="patientModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <?= form_open('web/rm/save', [
            'class' => 'modal-content',
            'id' => 'patientForm',
            'data-durasi-kehamilan' => $durasi_kehamilan
        ]) ?>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="patientModalTitle">Tambah pasien</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-danger d-none" id="patientErrors" role="alert"></div>
                <input type="hidden" name="id_kunjungan" value="0">

                <h3 class="h6 text-secondary mb-3">Identitas</h3>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="no_rm" class="form-label">No. RM <span class="text-danger">*</span></label>
                        <input class="form-control" id="no_rm" name="no_rm" maxlength="255" required autocomplete="off">
                    </div>
                    <div class="col-md-8">
                        <label for="nama" class="form-label">Nama pasien <span class="text-danger">*</span></label>
                        <input class="form-control" id="nama" name="nama" maxlength="255" required autocomplete="off">
                    </div>
                    <div class="col-12">
                        <label for="alamat" class="form-label">Alamat</label>
                        <textarea class="form-control" id="alamat" name="alamat" rows="2"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label for="tgl_lahir" class="form-label">Tanggal lahir</label>
                        <input type="date" class="form-control" id="tgl_lahir" name="tgl_lahir" max="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="tgl_reg" class="form-label">Tanggal registrasi <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="tgl_reg" name="tgl_reg" required>
                    </div>
                    <div class="col-12">
                        <label for="lokasi" class="form-label">Lokasi</label>
                        <input class="form-control" id="lokasi" name="lokasi" maxlength="255" placeholder="Contoh: UGD PUSKES">
                        <div class="form-text">Status obstetri (GPA) diisi dari halaman rekam medis pasien.</div>
                    </div>
                </div>

                <h3 class="h6 text-secondary mt-4 mb-3">Kehamilan</h3>
                <div class="row g-3">
                    <div class="col-12">
                        <span class="form-label d-block">Dasar usia kehamilan</span>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="dasar_usia_kehamilan" id="dasar_hpht" value="hpht" checked>
                            <label class="form-check-label" for="dasar_hpht">HPHT</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="dasar_usia_kehamilan" id="dasar_usg" value="usg">
                            <label class="form-check-label" for="dasar_usg">USG (HPHT tidak pasti / dikoreksi)</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="hpht" class="form-label">HPHT</label>
                        <input type="date" class="form-control" id="hpht" name="hpht" max="<?= date('Y-m-d') ?>" aria-describedby="hphtHelp">
                        <div class="form-text" id="hphtHelp">Hari pertama haid terakhir.</div>
                    </div>
                    <div class="col-md-4">
                        <label for="hpl" class="form-label">HPL</label>
                        <input type="date" class="form-control bg-body-tertiary" id="hpl" name="hpl" readonly tabindex="-1" aria-describedby="hplHelp">
                        <div class="form-text" id="hplHelp">Otomatis: HPHT + 40 minggu.</div>
                    </div>
                    <div class="col-md-4">
                        <label for="usia_kehamilan" class="form-label">Usia kehamilan</label>
                        <input class="form-control bg-body-tertiary" id="usia_kehamilan" name="usia_kehamilan" readonly tabindex="-1" aria-describedby="usiaHelp">
                        <div class="form-text" id="usiaHelp" aria-live="polite">Otomatis per tanggal registrasi.</div>
                    </div>
                    <div class="col-md-4" data-usg-field>
                        <label for="tgl_usg" class="form-label">Tanggal USG</label>
                        <input type="date" class="form-control" id="tgl_usg" name="tgl_usg" max="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-8" data-usg-field>
                        <span class="form-label d-block">Usia kehamilan menurut USG</span>
                        <div class="input-group">
                            <input type="number" class="form-control" id="usg_minggu" name="usg_minggu" min="4" max="42" step="1" inputmode="numeric" aria-label="Minggu">
                            <span class="input-group-text">minggu</span>
                            <input type="number" class="form-control" id="usg_hari" name="usg_hari" min="0" max="6" step="1" inputmode="numeric" aria-label="Hari">
                            <span class="input-group-text">hari</span>
                        </div>
                        <div class="form-text">Usia kehamilan pada tanggal USG; dihitung maju ke tanggal registrasi.</div>
                    </div>
                </div>

                <h3 class="h6 text-secondary mt-4 mb-3">Faskes</h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="<?= $faskes_user === null ? 'id_faskes_perujuk' : 'faskes_perujuk_tampil' ?>" class="form-label">Faskes perujuk</label>
                        <?php if ($faskes_user === null): ?>
                            <select class="form-select" id="id_faskes_perujuk" name="id_faskes_perujuk">
                                <option value="">Tanpa faskes</option>
                                <?php foreach ($faskes_options as $faskes): ?>
                                    <option value="<?= (int) $faskes['id_faskes'] ?>"><?= html_escape($faskes_label($faskes)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <?php
                            // Perujuk selalu faskes user; server juga memaksa nilai ini.
                            $faskes_sendiri = array_values(array_filter($faskes_options, function ($faskes) use ($faskes_user) {
                                return (int) $faskes['id_faskes'] === $faskes_user;
                            }));
                            ?>
                            <input type="hidden" name="id_faskes_perujuk" value="<?= (int) $faskes_user ?>" data-locked="1">
                            <input class="form-control" id="faskes_perujuk_tampil" value="<?= html_escape($faskes_sendiri ? $faskes_label($faskes_sendiri[0]) : '—') ?>" aria-label="Faskes perujuk" disabled>
                            <div class="form-text">Otomatis sesuai faskes Anda.</div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label for="id_faskes_tujuan" class="form-label">Faskes tujuan</label>
                        <select class="form-select" id="id_faskes_tujuan" name="id_faskes_tujuan">
                            <option value="">Belum ditentukan</option>
                            <?php foreach ($faskes_options as $faskes): ?>
                                <?php if ((int) $faskes['id_faskes'] === $faskes_user) { continue; } ?>
                                <option value="<?= (int) $faskes['id_faskes'] ?>"><?= html_escape($faskes_label($faskes)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Wajib diisi sebelum rujukan dikirim.</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan pasien</button>
            </div>
        <?= form_close() ?>
    </div>
</div>

<?php if ($form_state): ?>
    <script type="application/json" id="patientFormState"><?= json_encode($form_state, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<?php endif; ?>
