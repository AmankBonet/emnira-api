<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
// ID elemen modal dan form mengikuti assets/web/master.js yang dipakai bersama master data.
$url_dokter = site_url('web/dokter');
$ada_filter = $search !== '' || $filter !== null;
$query = function (array $tambahan) use ($search, $filter) {
    return http_build_query(array_filter(
        array_merge(['q' => $search, 'f' => (string) $filter], $tambahan),
        'strlen'
    ));
};
?>
<div class="page-head">
    <div>
        <h1 class="page-head-title">Dokter pemberi arahan</h1>
        <p class="page-head-desc">
            <?= $is_admin
                ? 'Daftar dokter setiap rumah sakit yang dapat dipilih saat menerima rujukan.'
                : 'Daftar dokter di faskes Anda yang dapat dipilih saat menerima rujukan.' ?>
        </p>
    </div>
    <button type="button" class="btn btn-primary px-4" data-bs-toggle="modal" data-bs-target="#masterModal">+ Tambah dokter</button>
</div>

<section class="card shadow-sm" aria-label="Daftar dokter">
    <div class="data-toolbar">
        <div class="data-toolbar-title">
            Daftar dokter
            <span class="data-tab-count"><?= (int) $total ?></span>
        </div>
        <form method="get" action="<?= html_escape($url_dokter) ?>" class="d-flex flex-wrap align-items-center gap-2" role="search">
            <?php if ($is_admin): ?>
                <select class="form-select data-filter" name="f" aria-label="Filter rumah sakit" onchange="this.form.submit()">
                    <option value="">Semua rumah sakit</option>
                    <?php foreach ($faskes_options as $id_faskes => $nama_faskes): ?>
                        <option value="<?= (int) $id_faskes ?>" <?= $filter === (int) $id_faskes ? 'selected' : '' ?>><?= html_escape($nama_faskes) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <div class="data-search">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" class="form-control" name="q" value="<?= html_escape($search) ?>" placeholder="Cari dokter…" aria-label="Cari dokter" maxlength="255">
            </div>
            <?php if ($ada_filter): ?>
                <a class="btn btn-sm btn-link text-secondary text-decoration-none" href="<?= html_escape($url_dokter) ?>">Reset filter</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table data-table align-middle mb-0 master-table">
            <thead>
                <tr>
                    <th scope="col">Nama dokter</th>
                    <th scope="col">Spesialisasi</th>
                    <?php if ($is_admin): ?>
                        <th scope="col">Rumah sakit</th>
                    <?php endif; ?>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-end"><span class="visually-hidden">Tindakan</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php $aktif = (int) $row['id_active'] === 1; ?>
                    <tr>
                        <td class="fw-semibold"><?= html_escape($row['nama']) ?></td>
                        <td><?= html_escape($row['spesialisasi'] ?: '—') ?></td>
                        <?php if ($is_admin): ?>
                            <td><?= html_escape($row['nama_faskes']) ?></td>
                        <?php endif; ?>
                        <td><span class="data-status <?= $aktif ? 'is-on' : 'is-off' ?>"><?= $aktif ? 'Aktif' : 'Nonaktif' ?></span></td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#masterModal" data-row="<?= html_escape(json_encode($row, JSON_INVALID_UTF8_SUBSTITUTE)) ?>">Edit</button>
                            <div class="dropdown d-inline-block">
                                <button class="btn btn-sm data-more" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Tindakan lain untuk <?= html_escape($row['nama']) ?>">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>
                                </button>
                                <div class="dropdown-menu dropdown-menu-end data-menu">
                                    <?= form_open('web/dokter/delete/' . (int) $row['id_dokter'], [
                                        'data-confirm-title' => 'Hapus dokter?',
                                        'data-confirm' => 'Dokter hilang dari pilihan. Nama pada rujukan yang sudah diterima tidak berubah.'
                                    ]) ?>
                                        <button class="dropdown-item text-danger" type="submit">Hapus dokter</button>
                                    <?= form_close() ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="<?= $is_admin ? 5 : 4 ?>" class="text-center py-5">
                            <h2 class="h5">Belum ada dokter<?= $ada_filter ? ' yang sesuai' : '' ?></h2>
                            <p class="text-secondary mb-0"><?= $ada_filter ? 'Coba kata pencarian atau filter lain.' : 'Klik Tambah dokter agar dapat dipilih saat menerima rujukan.' ?></p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="data-footer">
        <small class="text-secondary">
            Menampilkan <?= $total ? (($page - 1) * $per_page + 1) : 0 ?>–<?= min($page * $per_page, $total) ?> dari <?= (int) $total ?> dokter
        </small>
        <?php $this->load->view('template/pagination', [
            'pg_page' => $page,
            'pg_pages' => $pages,
            'pg_url' => function ($nomor) use ($url_dokter, $query) {
                return $url_dokter . '?' . $query(['page' => $nomor]);
            },
            'pg_label' => 'Halaman dokter'
        ]); ?>
    </div>
</section>

<div class="modal fade" id="masterModal" tabindex="-1" aria-labelledby="masterModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <?= form_open('web/dokter/save', [
            'class' => 'modal-content master-form',
            'id' => 'masterForm',
            'data-pk' => 'id_dokter',
            'data-pk-manual' => '0',
            'data-judul' => 'Dokter'
        ]) ?>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="masterModalTitle">Tambah dokter</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-danger d-none" id="masterErrors" role="alert"></div>
                <input type="hidden" name="pk_lama" value="">
                <?php if ($is_admin): ?>
                    <div class="mb-3">
                        <label class="form-label" for="dokter_id_faskes">Rumah sakit <span class="text-danger">*</span></label>
                        <select class="form-select" id="dokter_id_faskes" name="id_faskes" data-bawaan="<?= html_escape((string) $filter) ?>" required>
                            <option value="">— Pilih —</option>
                            <?php foreach ($faskes_options as $id_faskes => $nama_faskes): ?>
                                <option value="<?= (int) $id_faskes ?>"><?= html_escape($nama_faskes) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label" for="dokter_nama">Nama dokter <span class="text-danger">*</span></label>
                    <input class="form-control" id="dokter_nama" name="nama" maxlength="<?= (int) $maks_nama ?>" placeholder="Contoh: dr. A, Sp.OG" autocomplete="off" required aria-describedby="dokterNamaHelp">
                    <div class="form-text" id="dokterNamaHelp">Tulis lengkap dengan gelar; tampil persis seperti ini di PDF rujukan.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="dokter_spesialisasi">Spesialisasi</label>
                    <input class="form-control" id="dokter_spesialisasi" name="spesialisasi" maxlength="<?= (int) $maks_spesialisasi ?>" placeholder="Contoh: Obstetri & ginekologi" autocomplete="off">
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="dokter_id_active" name="id_active" value="1" data-bawaan="1">
                    <label class="form-check-label" for="dokter_id_active">Aktif (dapat dipilih saat menerima rujukan)</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        <?= form_close() ?>
    </div>
</div>

<?php if ($form_state): ?>
    <script type="application/json" id="masterFormState"><?= json_encode($form_state, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<?php endif; ?>
