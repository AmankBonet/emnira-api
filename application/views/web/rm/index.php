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

// Usia bayi dihitung dari jam lahir: jam untuk 2 hari pertama, selebihnya hari.
$usia_bayi = function ($waktu_lahir) {
    $lahir = $waktu_lahir ? DateTime::createFromFormat('Y-m-d H:i:s', $waktu_lahir) : false;

    if (!$lahir) {
        return null;
    }

    $jam = (int) floor((time() - $lahir->getTimestamp()) / 3600);

    if ($jam < 0) {
        return null;
    }

    return $jam < 48 ? $jam . ' jam' : intdiv($jam, 24) . ' hari';
};

$faskes_label = function (array $faskes) {
    $label = $faskes['nama_faskes'] ?: 'Faskes #' . $faskes['id_faskes'];

    return $label . ($faskes['kategori'] ? ' (' . $faskes['kategori'] . ')' : '');
};

// URL daftar dengan filter yang sedang aktif; parameter kosong tidak ditulis.
$list_url = function (array $ubah = []) use ($search, $tanggal, $status_aktif, $jenis_aktif) {
    $query = array_merge([
        'q' => $search,
        'tanggal' => (string) $tanggal,
        'jenis' => $jenis_aktif,
        'status' => $status_aktif
    ], $ubah);

    // Hari ini adalah bawaan sehingga tidak ditulis; semua tanggal ditulis sebagai ?tanggal= kosong.
    if ($query['tanggal'] === date('Y-m-d')) {
        unset($query['tanggal']);
    }

    $query = array_filter($query, function ($value, $key) {
        return $key === 'tanggal' || ($value !== null && $value !== '' && $value !== 1);
    }, ARRAY_FILTER_USE_BOTH);

    return site_url('web/rm') . ($query ? '?' . http_build_query($query) : '');
};

// Zona akhir pemantauan bayi memakai warna yang sama dengan MEOWS.
$zona_downes = [
    'merah' => ['label' => 'Merah', 'class' => 'meows-merah'],
    'kuning' => ['label' => 'Kuning', 'class' => 'meows-kuning'],
    'hijau' => ['label' => 'Hijau', 'class' => 'meows-normal']
];

$zona_meows = [
    'merah' => ['label' => 'Merah', 'class' => 'meows-merah'],
    'kuning' => ['label' => 'Kuning', 'class' => 'meows-kuning'],
    'normal' => ['label' => 'Normal', 'class' => 'meows-normal']
];

$jenis_tabs = [
    '' => ['Semua', array_sum($jumlah_jenis)],
    'maternal' => ['Ibu', $jumlah_jenis['maternal']],
    'neonatal' => ['Bayi', $jumlah_jenis['neonatal']]
];

$tabs = ['' => 'Semua'];
foreach ($status_rujukan as $key => $definisi) {
    $tabs[$key] = $definisi['label'];
}
?>
<div class="page-head">
    <div>
        <div class="page-head-path">Rekam medis / Identitas pasien</div>
        <h1 class="page-head-title">Identitas pasien</h1>
        <p class="page-head-desc">Kelola identitas ibu dan bayi baru lahir beserta status rujukannya.</p>
    </div>
    <div class="dropdown">
        <button type="button" class="btn btn-primary px-4 dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">+ Tambah pasien</button>
        <div class="dropdown-menu dropdown-menu-end data-menu">
            <button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#patientModal">
                <strong class="d-block">Ibu</strong>
                <small class="text-secondary">Hamil, bersalin, atau nifas</small>
            </button>
            <button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#bayiModal">
                <strong class="d-block">Bayi baru lahir</strong>
                <small class="text-secondary">Neonatus, dapat ditautkan ke ibu</small>
            </button>
        </div>
    </div>
</div>

<section class="card shadow-sm patient-list" aria-label="Daftar identitas pasien">
    <div class="data-toolbar">
        <div class="d-flex flex-wrap align-items-center gap-3">
        <nav class="data-segment" aria-label="Filter jenis pasien">
            <?php foreach ($jenis_tabs as $key => list($label, $jumlah)): ?>
                <?php $aktif = (string) $jenis_aktif === (string) $key; ?>
                <a class="<?= $aktif ? 'active' : '' ?>" href="<?= html_escape($list_url(['jenis' => $key, 'status' => null, 'page' => null])) ?>" <?= $aktif ? 'aria-current="page"' : '' ?>>
                    <?= html_escape($label) ?> <span><?= (int) $jumlah ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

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
            <?php if ($is_admin): ?>
                <?php $aktif = $status_aktif === 'nonaktif'; ?>
                <a class="data-tab <?= $aktif ? 'active' : '' ?>" href="<?= html_escape($list_url(['status' => 'nonaktif', 'page' => null])) ?>" <?= $aktif ? 'aria-current="page"' : '' ?> title="Data pasien yang dinonaktifkan administrator">
                    Nonaktif
                    <span class="data-tab-count"><?= (int) $jumlah_nonaktif ?></span>
                </a>
            <?php endif; ?>
        </nav>
        </div>

        <form method="get" action="<?= html_escape(site_url('web/rm')) ?>" class="data-search-form" role="search">
            <?php if ($jenis_aktif !== null): ?>
                <input type="hidden" name="jenis" value="<?= html_escape($jenis_aktif) ?>">
            <?php endif; ?>
            <?php if ($status_aktif !== null): ?>
                <input type="hidden" name="status" value="<?= html_escape($status_aktif) ?>">
            <?php endif; ?>

            <?php $this->load->view('template/filter_tanggal', [
                'ft_tanggal' => $tanggal,
                'ft_label' => 'Filter tanggal registrasi',
                'ft_url' => $list_url
            ]); ?>

            <div class="data-search">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" class="form-control" name="q" value="<?= html_escape($search) ?>" placeholder="Cari no. RM, nama, atau NIK…" aria-label="Cari no. RM, nama, atau NIK" maxlength="255">
                <?php if ($search !== ''): ?>
                    <a class="data-search-reset" href="<?= html_escape($list_url(['q' => null, 'page' => null])) ?>" aria-label="Hapus pencarian">×</a>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table data-table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">Pasien</th>
                    <th scope="col">Kehamilan / kelahiran</th>
                    <th scope="col">MEOWS / Downes</th>
                    <th scope="col">Rujukan</th>
                    <th scope="col">Registrasi</th>
                    <th scope="col" class="text-end"><span class="visually-hidden">Tindakan</span></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($patients as $patient): ?>
                <?php
                $json = $patient;
                unset(
                    $json['nama_faskes_perujuk'],
                    $json['nama_faskes_tujuan'],
                    $json['meows'],
                    $json['downes'],
                    $json['can_edit'],
                    $json['can_deactivate'],
                    $json['can_restore'],
                    $json['penolakan'],
                    $json['nonaktif_alasan']
                );

                $url_rm = site_url('web/rm/' . (int) $patient['id_kunjungan']);
                $is_bayi = $patient['jenis'] === 'neonatal';

                // Data untuk modal edit bayi: jam lahir dalam format input datetime-local.
                $json_bayi = null;
                if ($is_bayi) {
                    $json_bayi = [
                        'id_kunjungan' => $patient['id_kunjungan'],
                        'no_rm' => $patient['no_rm'],
                        'nama' => $patient['nama'],
                        'nik' => $patient['nik'],
                        'penjamin' => $patient['penjamin'],
                        'penjamin_keterangan' => $patient['penjamin_keterangan'],
                        'jenis_kelamin' => $patient['jenis_kelamin'],
                        'waktu_lahir' => $patient['waktu_lahir'] ? str_replace(' ', 'T', substr($patient['waktu_lahir'], 0, 16)) : '',
                        'alamat' => $patient['alamat'],
                        'tgl_reg' => $patient['tgl_reg'],
                        'lokasi' => $patient['lokasi'],
                        'id_faskes_perujuk' => $patient['id_faskes_perujuk'],
                        'id_faskes_tujuan' => $patient['id_faskes_tujuan'],
                        'id_kunjungan_ibu' => $patient['id_kunjungan_ibu'],
                        'nama_ibu' => $patient['nama_ibu'],
                        'nik_ibu' => $patient['nik_ibu'],
                        'nama_ayah' => $patient['nama_ayah'],
                        'bayi_ke' => $patient['bayi_ke'],
                        'jumlah_bayi' => $patient['jumlah_bayi']
                    ];
                }
                $status = $status_rujukan[$patient['status_rujukan']];
                $meows = $patient['meows'];
                $zona = $meows && isset($zona_meows[$meows['meows_zona']]) ? $zona_meows[$meows['meows_zona']] : null;
                $umur_pasien = $is_bayi ? $usia_bayi($patient['waktu_lahir']) : $umur($patient['tgl_lahir']);
                ?>
                <tr>
                    <td>
                        <div class="d-flex gap-3 align-items-center">
                            <span class="user-avatar <?= $is_bayi ? 'is-bayi' : '' ?>" aria-hidden="true"><?= html_escape(mb_strtoupper(mb_substr((string) $patient['nama'], 0, 1))) ?></span>
                            <div class="patient-identity">
                                <a class="patient-name" href="<?= html_escape($url_rm) ?>"><?= html_escape($patient['nama'] ?: '—') ?></a>
                                <?php if ($is_bayi): ?>
                                    <span class="patient-type">Bayi</span>
                                <?php endif; ?>
                                <div class="patient-meta">
                                    <span>RM <?= html_escape($patient['no_rm'] ?: '—') ?></span>
                                    <?php if ($is_bayi && $patient['jenis_kelamin']): ?>
                                        <span><?= html_escape($patient['jenis_kelamin'] === 'ambigu' ? 'JK belum pasti' : $patient['jenis_kelamin']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($umur_pasien): ?>
                                        <span title="Lahir <?= html_escape($format_date($patient['tgl_lahir'])) ?>"><?= html_escape($umur_pasien) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($patient['alamat']): ?>
                                    <div class="patient-address" title="<?= html_escape($patient['alamat']) ?>"><?= html_escape($patient['alamat']) ?></div>
                                <?php endif; ?>
                                <?php if (!(int) $patient['id_active']): ?>
                                    <div class="data-sub text-danger">
                                        <span class="badge text-bg-danger">Nonaktif</span>
                                        <?= html_escape($format_waktu($patient['waktu_nonaktif'])) ?> · <?= html_escape($patient['nonaktif_alasan'] ?: '—') ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <?php if ($is_bayi): ?>
                    <td>
                        <div class="fw-semibold text-nowrap">Lahir <?= html_escape($format_waktu($patient['waktu_lahir'])) ?></div>
                        <div class="data-sub">
                            Ibu:
                            <?php if ($patient['id_kunjungan_ibu']): ?>
                                <a href="<?= html_escape(site_url('web/rm/' . (int) $patient['id_kunjungan_ibu'])) ?>"><?= html_escape($patient['nama_ibu_tertaut'] ?: $patient['nama_ibu']) ?></a>
                            <?php else: ?>
                                <?= html_escape($patient['nama_ibu'] ?: '—') ?>
                            <?php endif; ?>
                            <?php if ((int) $patient['jumlah_bayi'] > 1): ?>
                                · bayi ke-<?= (int) $patient['bayi_ke'] ?> dari <?= (int) $patient['jumlah_bayi'] ?>
                            <?php endif; ?>
                        </div>
                    </td>
                    <?php else: ?>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?php if ($patient['status_obstetri']): ?>
                                <span class="patient-chip"><?= html_escape($patient['status_obstetri']) ?></span>
                            <?php endif; ?>
                            <?php
                            $masih_hamil = Kunjungan_model::masih_hamil($patient);
                            $label_usia = Kunjungan_model::label_usia_kehamilan($patient);
                            ?>
                            <?php if ($label_usia): ?>
                                <span class="fw-semibold text-nowrap"><?= html_escape($label_usia) ?></span>
                                <?php if ($masih_hamil && $patient['dasar_usia_kehamilan'] === 'usg'): ?>
                                    <span class="patient-chip patient-chip-muted" title="Usia kehamilan berdasarkan USG">USG</span>
                                <?php endif; ?>
                            <?php elseif (!$patient['status_obstetri']): ?>
                                <span class="text-secondary">—</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($masih_hamil && $patient['hpl']): ?>
                            <div class="data-sub">HPL <?= html_escape($format_date($patient['hpl'])) ?></div>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                    <td>
                        <?php if ($is_bayi && $patient['downes']): ?>
                            <?php $zona_bayi = $zona_downes[$patient['downes']['zona']]; ?>
                            <span class="meows-badge <?= $zona_bayi['class'] ?>">
                                <strong><?= $patient['downes']['downes_skor'] !== null ? (int) $patient['downes']['downes_skor'] : '–' ?></strong>
                                Downes · <?= html_escape($zona_bayi['label']) ?>
                            </span>
                            <div class="data-sub"><?= html_escape($format_waktu($patient['downes']['waktu_monitoring'])) ?></div>
                        <?php elseif ($is_bayi): ?>
                            <span class="data-sub">Belum ada pemantauan</span>
                        <?php elseif ($zona): ?>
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
                        <?php if ($patient['can_edit'] || $patient['can_deactivate'] || $patient['can_restore']): ?>
                            <div class="dropdown d-inline-block">
                                <button class="btn btn-sm data-more" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Tindakan lain untuk <?= html_escape($patient['nama'] ?? '') ?>">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>
                                </button>
                                <div class="dropdown-menu dropdown-menu-end data-menu">
                                    <?php if ($patient['can_edit'] && $is_bayi): ?>
                                        <button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#bayiModal" data-bayi="<?= html_escape(json_encode($json_bayi, JSON_INVALID_UTF8_SUBSTITUTE)) ?>">Edit identitas bayi</button>
                                    <?php elseif ($patient['can_edit']): ?>
                                        <button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#patientModal" data-patient="<?= html_escape(json_encode($json, JSON_INVALID_UTF8_SUBSTITUTE)) ?>">Edit identitas</button>
                                    <?php endif; ?>
                                    <?php if ($patient['can_deactivate']): ?>
                                        <button
                                            class="dropdown-item text-danger"
                                            type="button"
                                            data-bs-toggle="modal"
                                            data-bs-target="#nonaktifModal"
                                            data-action="<?= html_escape(site_url('web/rm/nonaktif/' . (int) $patient['id_kunjungan'])) ?>"
                                            data-nama="<?= html_escape(($patient['nama'] ?: '—') . ' · RM ' . ($patient['no_rm'] ?: '—')) ?>"
                                            data-status="<?= html_escape($status['label']) ?>"
                                        >Nonaktifkan pasien</button>
                                    <?php endif; ?>
                                    <?php if ($patient['can_restore']): ?>
                                        <?= form_open('web/rm/pulihkan/' . (int) $patient['id_kunjungan'], [
                                            'data-confirm-title' => 'Pulihkan data pasien?',
                                            'data-confirm' => html_escape('Data pasien ' . ($patient['nama'] ?? '') . ' akan tampil kembali di daftar, rujukan masuk, dan dapat diubah sesuai statusnya.')
                                        ]) ?>
                                            <button class="dropdown-item" type="submit">Pulihkan pasien</button>
                                        <?= form_close() ?>
                                    <?php endif; ?>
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
                        <?php $difilter = $search !== '' || $status_aktif !== null || $jenis_aktif !== null; ?>
                        <?php if ($tanggal !== null): ?>
                            <h2 class="h5">Tidak ada pasien pada tanggal ini</h2>
                            <p class="text-secondary mb-0"><a href="<?= html_escape($list_url(['tanggal' => ''])) ?>">Tampilkan semua tanggal</a></p>
                        <?php else: ?>
                            <h2 class="h5">Belum ada pasien<?= $difilter ? ' yang sesuai' : '' ?></h2>
                            <p class="text-secondary mb-0">
                                <?= $difilter ? 'Coba kata pencarian atau filter lain.' : 'Klik Tambah pasien untuk menambahkan data pertama.' ?>
                            </p>
                        <?php endif; ?>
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
        <?php $this->load->view('template/pagination', [
            'pg_page' => $page,
            'pg_pages' => $pages,
            'pg_url' => function ($nomor) use ($list_url) {
                return $list_url(['page' => $nomor]);
            },
            'pg_label' => 'Halaman pasien'
        ]); ?>
    </div>
</section>

<?php if ($is_admin): ?>
    <?php // Action form diisi JS dari tombol yang membuka modal (assets/web/rm.js). ?>
    <div class="modal fade" id="nonaktifModal" tabindex="-1" aria-labelledby="nonaktifModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <?= form_open('web/rm', ['class' => 'modal-content', 'id' => 'nonaktifForm']) ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="nonaktifModalTitle">Nonaktifkan data pasien?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-1 fw-semibold" data-nonaktif-nama>—</p>
                    <p class="small text-secondary mb-3">Status rujukan: <span data-nonaktif-status>—</span></p>
                    <p class="small mb-3">
                        Pasien beserta rekam medis dan rujukannya disembunyikan dari daftar, rujukan masuk RS tujuan,
                        notifikasi, dan aplikasi Android. Data <strong>tidak dihapus</strong> dan dapat dipulihkan dari tab Nonaktif.
                    </p>
                    <label class="form-label" for="alasan_nonaktif">Alasan <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="alasan_nonaktif" name="alasan" rows="3" maxlength="<?= (int) $maks_alasan_nonaktif ?>" required placeholder="Contoh: Data ganda dengan RM 00123; salah input pasien."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Nonaktifkan</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>
<?php endif; ?>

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
                    <div class="col-md-4">
                        <label for="nik" class="form-label">NIK</label>
                        <input class="form-control" id="nik" name="nik" maxlength="16" inputmode="numeric" pattern="[0-9]{16}" autocomplete="off" placeholder="16 digit">
                    </div>
                    <div class="col-md-4">
                        <label for="penjamin" class="form-label">Penjamin <span class="text-danger">*</span></label>
                        <select class="form-select" id="penjamin" name="penjamin" required>
                            <option value="">Pilih penjamin</option>
                            <?php foreach ($penjamin_options as $kode => $label): ?>
                                <option value="<?= html_escape($kode) ?>"><?= html_escape($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 d-none" id="penjaminKeteranganGroup">
                        <label for="penjamin_keterangan" class="form-label">Nama penjamin <span class="text-danger">*</span></label>
                        <input class="form-control" id="penjamin_keterangan" name="penjamin_keterangan" maxlength="100" autocomplete="off" placeholder="Contoh: Jampersal">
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
                                    <?php
                                    // Perujuk hanya FKTP; server juga memvalidasi aturan ini.
                                    if ($faskes['kategori'] !== 'FKTP') {
                                        continue;
                                    }
                                    ?>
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
                                <?php
                                // Rujukan ibu hanya ke rumah sakit (FKRTL); server juga memvalidasi aturan ini.
                                if (
                                    (int) $faskes['id_faskes'] === $faskes_user
                                    || $faskes['kategori'] !== 'FKRTL'
                                ) {
                                    continue;
                                }
                                $nonaktif = !(int) $faskes['id_active'];
                                ?>
                                <option value="<?= (int) $faskes['id_faskes'] ?>"<?= $nonaktif ? ' disabled' : '' ?>>
                                    <?= html_escape($faskes_label($faskes)) ?><?= $nonaktif ? ' — tidak aktif' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Hanya rumah sakit. Wajib diisi sebelum rujukan dikirim.</div>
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

<div class="modal fade" id="bayiModal" tabindex="-1" aria-labelledby="bayiModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <?= form_open('web/rm/save_bayi', [
            'class' => 'modal-content',
            'id' => 'bayiForm'
        ]) ?>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="bayiModalTitle">Tambah bayi baru lahir</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-danger d-none" id="bayiErrors" role="alert"></div>
                <input type="hidden" name="id_kunjungan" value="0">

                <h3 class="h6 text-secondary mb-3">Ibu</h3>
                <div class="row g-3">
                    <div class="col-12">
                        <label for="bayi_id_kunjungan_ibu" class="form-label">Tautkan ke pasien ibu di EMNIRA</label>
                        <select class="form-select" id="bayi_id_kunjungan_ibu" name="id_kunjungan_ibu" aria-describedby="bayiIbuHelp">
                            <option value="">— Ibu tidak tercatat di EMNIRA (isi manual) —</option>
                            <?php foreach ($ibu_options as $ibu): ?>
                                <option value="<?= (int) $ibu['id_kunjungan'] ?>" data-nama="<?= html_escape($ibu['nama']) ?>" data-alamat="<?= html_escape((string) $ibu['alamat']) ?>" data-nik="<?= html_escape((string) $ibu['nik']) ?>" data-penjamin="<?= html_escape((string) $ibu['penjamin']) ?>" data-penjamin-keterangan="<?= html_escape((string) $ibu['penjamin_keterangan']) ?>">
                                    <?= html_escape($ibu['nama'] . ' · RM ' . $ibu['no_rm'] . ' · reg ' . $format_date($ibu['tgl_reg'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text" id="bayiIbuHelp">Bila ditautkan, nama ibu diambil dari rekam medis ibu dan data ibu dapat dipakai ulang di rekam medis bayi.</div>
                    </div>
                    <div class="col-md-6">
                        <label for="bayi_nama_ibu" class="form-label">Nama ibu <span class="text-danger" data-wajib-manual>*</span></label>
                        <input class="form-control" id="bayi_nama_ibu" name="nama_ibu" maxlength="255" autocomplete="off" placeholder="Contoh: Ny. Sari">
                    </div>
                    <div class="col-md-6">
                        <label for="bayi_nik_ibu" class="form-label">NIK ibu</label>
                        <input class="form-control" id="bayi_nik_ibu" name="nik_ibu" maxlength="16" inputmode="numeric" pattern="[0-9]{16}" autocomplete="off" placeholder="16 digit">
                    </div>
                    <div class="col-md-6">
                        <label for="bayi_nama_ayah" class="form-label">Nama ayah</label>
                        <input class="form-control" id="bayi_nama_ayah" name="nama_ayah" maxlength="255" autocomplete="off" placeholder="Contoh: Tn. Budi">
                    </div>
                </div>

                <h3 class="h6 text-secondary mt-4 mb-3">Identitas bayi</h3>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="bayi_no_rm" class="form-label">No. RM bayi <span class="text-danger">*</span></label>
                        <input class="form-control" id="bayi_no_rm" name="no_rm" maxlength="255" required autocomplete="off">
                    </div>
                    <div class="col-md-8">
                        <label for="bayi_nama" class="form-label">Nama bayi <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input class="form-control" id="bayi_nama" name="nama" maxlength="255" required autocomplete="off" placeholder="By. Ny. … atau nama bayi" aria-describedby="bayiNamaHelp">
                            <button class="btn btn-outline-secondary" type="button" id="bayiNamaIbu" title="Isi nama bayi dari nama ibu">By. Ny. …</button>
                        </div>
                        <div class="form-text" id="bayiNamaHelp">Gunakan nama bayi bila sudah ada; bila belum, tekan <strong>By. Ny. …</strong> untuk memakai nama ibu.</div>
                    </div>
                    <div class="col-md-4">
                        <label for="bayi_waktu_lahir" class="form-label">Tanggal &amp; jam lahir <span class="text-danger">*</span></label>
                        <input type="datetime-local" class="form-control" id="bayi_waktu_lahir" name="waktu_lahir" required max="<?= date('Y-m-d\TH:i', time() + 300) ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="bayi_jenis_kelamin" class="form-label">Jenis kelamin</label>
                        <select class="form-select" id="bayi_jenis_kelamin" name="jenis_kelamin">
                            <option value="">— Pilih —</option>
                            <?php foreach ($jenis_kelamin_options as $key => $label): ?>
                                <option value="<?= html_escape($key) ?>"><?= html_escape($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <span class="form-label d-block">Kelahiran ganda</span>
                        <div class="input-group">
                            <span class="input-group-text">Bayi ke</span>
                            <input type="number" class="form-control" id="bayi_bayi_ke" name="bayi_ke" min="1" max="<?= (int) $maks_bayi ?>" step="1" inputmode="numeric" aria-label="Bayi ke">
                            <span class="input-group-text">dari</span>
                            <input type="number" class="form-control" id="bayi_jumlah_bayi" name="jumlah_bayi" min="1" max="<?= (int) $maks_bayi ?>" step="1" inputmode="numeric" aria-label="Jumlah bayi">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="bayi_nik" class="form-label">NIK bayi</label>
                        <input class="form-control" id="bayi_nik" name="nik" maxlength="16" inputmode="numeric" pattern="[0-9]{16}" autocomplete="off" placeholder="Kosongkan bila belum ada">
                    </div>
                    <div class="col-md-4">
                        <label for="bayi_penjamin" class="form-label">Penjamin <span class="text-danger">*</span></label>
                        <select class="form-select" id="bayi_penjamin" name="penjamin" required aria-describedby="bayiPenjaminHelp">
                            <option value="">Pilih penjamin</option>
                            <?php foreach ($penjamin_options as $kode => $label): ?>
                                <option value="<?= html_escape($kode) ?>"><?= html_escape($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text" id="bayiPenjaminHelp">Terisi dari penjamin ibu bila ibu ditautkan.</div>
                    </div>
                    <div class="col-md-4 d-none" id="bayiPenjaminKeteranganGroup">
                        <label for="bayi_penjamin_keterangan" class="form-label">Nama penjamin <span class="text-danger">*</span></label>
                        <input class="form-control" id="bayi_penjamin_keterangan" name="penjamin_keterangan" maxlength="100" autocomplete="off" placeholder="Contoh: Jampersal">
                    </div>
                    <div class="col-12">
                        <label for="bayi_alamat" class="form-label">Alamat</label>
                        <textarea class="form-control" id="bayi_alamat" name="alamat" rows="2"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label for="bayi_tgl_reg" class="form-label">Tanggal registrasi <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="bayi_tgl_reg" name="tgl_reg" required>
                    </div>
                    <div class="col-md-6">
                        <label for="bayi_lokasi" class="form-label">Lokasi</label>
                        <input class="form-control" id="bayi_lokasi" name="lokasi" maxlength="255" placeholder="Contoh: Ruang bersalin">
                    </div>
                </div>

                <h3 class="h6 text-secondary mt-4 mb-3">Faskes</h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="<?= $faskes_user === null ? 'bayi_id_faskes_perujuk' : 'bayi_faskes_perujuk_tampil' ?>" class="form-label">Faskes perujuk</label>
                        <?php if ($faskes_user === null): ?>
                            <select class="form-select" id="bayi_id_faskes_perujuk" name="id_faskes_perujuk">
                                <option value="">Tanpa faskes</option>
                                <?php foreach ($faskes_options as $faskes): ?>
                                    <?php
                                    // Perujuk hanya FKTP; server juga memvalidasi aturan ini.
                                    if ($faskes['kategori'] !== 'FKTP') {
                                        continue;
                                    }
                                    ?>
                                    <option value="<?= (int) $faskes['id_faskes'] ?>"><?= html_escape($faskes_label($faskes)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <?php
                            // Perujuk selalu faskes user; server juga memaksa nilai ini.
                            $faskes_sendiri_bayi = array_values(array_filter($faskes_options, function ($faskes) use ($faskes_user) {
                                return (int) $faskes['id_faskes'] === $faskes_user;
                            }));
                            ?>
                            <input type="hidden" name="id_faskes_perujuk" value="<?= (int) $faskes_user ?>" data-locked="1">
                            <input class="form-control" id="bayi_faskes_perujuk_tampil" value="<?= html_escape($faskes_sendiri_bayi ? $faskes_label($faskes_sendiri_bayi[0]) : '—') ?>" aria-label="Faskes perujuk" disabled>
                            <div class="form-text">Otomatis sesuai faskes Anda.</div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label for="bayi_id_faskes_tujuan" class="form-label">Faskes tujuan</label>
                        <select class="form-select" id="bayi_id_faskes_tujuan" name="id_faskes_tujuan">
                            <option value="">Belum ditentukan</option>
                            <?php foreach ($faskes_options as $faskes): ?>
                                <?php
                                // Rujukan bayi hanya ke rumah sakit (FKRTL); server juga memvalidasi aturan ini.
                                if (
                                    (int) $faskes['id_faskes'] === $faskes_user
                                    || $faskes['kategori'] !== 'FKRTL'
                                ) {
                                    continue;
                                }
                                $nonaktif = !(int) $faskes['id_active'];
                                ?>
                                <option value="<?= (int) $faskes['id_faskes'] ?>"<?= $nonaktif ? ' disabled' : '' ?>>
                                    <?= html_escape($faskes_label($faskes)) ?><?= $nonaktif ? ' — tidak aktif' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Hanya rumah sakit.</div>
                    </div>
                </div>

                <div class="alert alert-info small mt-4 mb-0">
                    Data klinis bayi (persalinan, APGAR, penyulit, diagnosis, imunisasi, stabilisasi, NIPS, skor Downes)
                    diisi di rekam medis bayi setelah bayi disimpan. Rujukan dapat dikirim setelah diagnosis utama diisi.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan bayi</button>
            </div>
        <?= form_close() ?>
    </div>
</div>

<?php if ($bayi_state): ?>
    <script type="application/json" id="bayiFormState"><?= json_encode($bayi_state, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<?php endif; ?>
