<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$format_waktu = function ($value) {
    $date = $value ? DateTime::createFromFormat('Y-m-d H:i:s', $value) : false;

    return $date ? $date->format('d/m/Y H:i') : '—';
};

$menit_sejak = function ($value) {
    return $value ? (int) floor((time() - strtotime($value)) / 60) : null;
};

// Riwayat lama dapat berumur berhari-hari, jadi durasi panjang ditulis dalam hari.
$durasi = function ($menit) {
    if ($menit === null) {
        return '—';
    }

    if ($menit >= 2880) {
        return intdiv($menit, 1440) . ' hari';
    }

    return $menit >= 60 ? intdiv($menit, 60) . ' j ' . ($menit % 60) . ' mnt' : $menit . ' mnt';
};

// URL daftar dengan filter yang sedang aktif; nilai bawaan dan parameter kosong tidak ditulis.
$list_url = function (array $ubah = []) use ($filter) {
    $query = array_merge([
        'status' => $filter['tab'],
        'jenis' => $filter['jenis'],
        'zona' => $filter['zona'],
        'perujuk' => $filter['id_perujuk'],
        'tanggal' => (string) $filter['tanggal'],
        'q' => $filter['search']
    ], $ubah);

    if ($query['status'] === 'aktif') {
        $query['status'] = null;
    }

    // Hari ini adalah bawaan sehingga tidak ditulis; semua tanggal ditulis sebagai ?tanggal= kosong.
    if ($query['tanggal'] === date('Y-m-d')) {
        unset($query['tanggal']);
    }

    $query = array_filter($query, function ($value, $key) {
        return $key === 'tanggal' || ($value !== null && $value !== '');
    }, ARRAY_FILTER_USE_BOTH);

    return site_url('web/rujukan') . ($query ? '?' . http_build_query($query) : '');
};

// Zona hijau pemantauan bayi memakai tampilan yang sama dengan MEOWS normal.
$zona_label = [
    'merah' => 'Merah',
    'kuning' => 'Kuning',
    'normal' => 'Normal',
    'hijau' => 'Hijau'
];

$pilihan_zona = [
    'merah' => 'Merah',
    'kuning' => 'Kuning',
    'normal' => 'Normal / hijau',
    'belum' => 'Belum dinilai'
];

$jenis_tabs = [
    '' => ['Semua', array_sum($jumlah_jenis)],
    'maternal' => ['Ibu', $jumlah_jenis['maternal']],
    'neonatal' => ['Bayi', $jumlah_jenis['neonatal']]
];

$tabs = [
    'aktif' => 'Semua aktif',
    'dikirim' => 'Menunggu diterima',
    'diterima' => 'Diterima',
    'selesai' => 'Sudah tiba'
];

$is_selesai = $filter['tab'] === 'selesai';
$difilter = $filter['search'] !== ''
    || $filter['jenis'] !== null
    || $filter['zona'] !== null
    || $filter['id_perujuk'] !== null
    || $filter['tanggal'] !== date('Y-m-d');
?>
<div class="page-head">
    <div>
        <div class="page-head-path">Rujukan / Masuk</div>
        <h1 class="page-head-title">Rujukan masuk</h1>
        <p class="page-head-desc">
            <?php if ($is_selesai): ?>
                Riwayat pasien yang sudah tiba, diurutkan dari kedatangan terbaru.
            <?php else: ?>
                Yang belum diterima tampil paling atas, lalu diurutkan berdasarkan kegawatan.
            <?php endif; ?>
        </p>
    </div>
</div>

<section class="card shadow-sm" aria-label="Daftar rujukan masuk" data-auto-refresh="<?= $is_selesai ? '' : '60' ?>">
    <div class="data-toolbar">
        <nav class="data-tabs" aria-label="Filter status rujukan">
            <?php foreach ($tabs as $key => $label): ?>
                <?php $aktif = $filter['tab'] === $key; ?>
                <a class="data-tab <?= $aktif ? 'active' : '' ?>" href="<?= html_escape($list_url(['status' => $key])) ?>" <?= $aktif ? 'aria-current="page"' : '' ?>>
                    <?= html_escape($label) ?>
                    <span class="data-tab-count"><?= (int) $jumlah_tab[$key] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <nav class="data-segment" aria-label="Filter jenis pasien">
            <?php foreach ($jenis_tabs as $key => list($label, $jumlah)): ?>
                <?php $aktif = (string) $filter['jenis'] === (string) $key; ?>
                <a class="<?= $aktif ? 'active' : '' ?>" href="<?= html_escape($list_url(['jenis' => $key])) ?>" <?= $aktif ? 'aria-current="page"' : '' ?>>
                    <?= html_escape($label) ?> <span><?= (int) $jumlah ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <form method="get" action="<?= html_escape(site_url('web/rujukan')) ?>" class="rujukan-filter" role="search">
        <?php if ($filter['tab'] !== 'aktif'): ?>
            <input type="hidden" name="status" value="<?= html_escape($filter['tab']) ?>">
        <?php endif; ?>
        <?php if ($filter['jenis'] !== null): ?>
            <input type="hidden" name="jenis" value="<?= html_escape($filter['jenis']) ?>">
        <?php endif; ?>

        <div class="data-search">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" class="form-control" name="q" value="<?= html_escape($filter['search']) ?>" placeholder="Cari no. RM, nama, atau NIK…" aria-label="Cari no. RM, nama, atau NIK" maxlength="255">
        </div>

        <?php $this->load->view('template/filter_tanggal', [
            'ft_tanggal' => $filter['tanggal'],
            'ft_label' => $is_selesai ? 'Filter tanggal tiba' : 'Filter tanggal dikirim',
            'ft_url' => $list_url
        ]); ?>

        <select class="form-select data-filter" name="zona" aria-label="Filter zona kegawatan" onchange="this.form.submit()">
            <option value="">Semua zona</option>
            <?php foreach ($pilihan_zona as $key => $label): ?>
                <option value="<?= html_escape($key) ?>" <?= $filter['zona'] === $key ? 'selected' : '' ?>><?= html_escape($label) ?></option>
            <?php endforeach; ?>
        </select>

        <select class="form-select data-filter" name="perujuk" aria-label="Filter faskes perujuk" onchange="this.form.submit()">
            <option value="">Semua faskes perujuk</option>
            <?php foreach ($daftar_perujuk as $faskes): ?>
                <option value="<?= (int) $faskes['id_faskes'] ?>" <?= $filter['id_perujuk'] === (int) $faskes['id_faskes'] ? 'selected' : '' ?>><?= html_escape($faskes['nama_faskes'] ?: 'Faskes #' . $faskes['id_faskes']) ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
        <?php if ($difilter): ?>
            <a class="btn btn-sm btn-light border" href="<?= html_escape(site_url('web/rujukan') . ($filter['tab'] === 'aktif' ? '' : '?status=' . $filter['tab'])) ?>">Hapus filter</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="table data-table rujukan-table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">MEOWS / Downes</th>
                    <th scope="col">Pasien</th>
                    <th scope="col">Diagnosa kerja</th>
                    <th scope="col"><?= $semua_faskes ? 'Perujuk → tujuan' : 'Faskes perujuk' ?></th>
                    <th scope="col"><?= $is_selesai ? 'Tiba' : 'Dikirim' ?></th>
                    <th scope="col">Stabilisasi</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="rujukan-buka"><span class="visually-hidden">Tindakan</span></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <?php
                $url = site_url('web/rujukan/' . (int) $row['id_kunjungan']);
                $status = $status_rujukan[$row['status_rujukan']];
                $is_bayi = $row['jenis'] === 'neonatal';
                $is_tiba = $row['status_rujukan'] === 'tiba';

                // Bayi dinilai dengan skor Downes, ibu dengan MEOWS.
                $skor = null;
                $zona = null;
                $tren = '';

                if ($is_bayi && $row['downes']) {
                    $skor = $row['downes']['downes_skor'];
                    $zona = $row['downes']['zona'];
                } elseif (!$is_bayi && $row['observasi']) {
                    $skor = $row['observasi'][0]['meows_skor'];
                    $zona = $row['observasi'][0]['meows_zona'];
                }

                if (!$is_bayi && isset($row['observasi'][1])) {
                    $skor_lama = (int) $row['observasi'][1]['meows_skor'];
                    $selisih = (int) $skor - $skor_lama;
                    $tren = $selisih === 0 ? '→ tetap' : ($selisih > 0 ? '↑' : '↓') . ' dari ' . $skor_lama;
                }

                $zona_warna = $zona === 'hijau' ? 'normal' : $zona;

                // Rujukan yang masih di perjalanan dibandingkan dengan target tiba < 2 jam.
                $menit_perjalanan = $is_tiba
                    ? (int) floor((strtotime($row['waktu_tiba']) - strtotime($row['waktu_dikirim'])) / 60)
                    : $menit_sejak($row['waktu_dikirim']);
                $lewat_target = $menit_perjalanan !== null && $menit_perjalanan > $target_tiba_menit;
                $label_usia = Kunjungan_model::label_usia_kehamilan($row);
                ?>
                <tr class="<?= $zona_warna ? 'zona-' . html_escape($zona_warna) : '' ?> <?= $row['status_rujukan'] === 'dikirim' ? 'is-new' : '' ?>">
                    <td>
                        <?php if ($zona): ?>
                            <span class="meows-badge meows-<?= html_escape($zona_warna) ?>">
                                <strong><?= $skor !== null ? (int) $skor : '–' ?></strong>
                                <?= html_escape($zona_label[$zona]) ?>
                            </span>
                            <?php if ($is_bayi): ?>
                                <div class="data-sub">Downes</div>
                            <?php elseif ($tren): ?>
                                <div class="data-sub"><?= html_escape($tren) ?></div>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="data-sub">Belum dinilai</span>
                        <?php endif; ?>
                    </td>
                    <td class="rujukan-pasien">
                        <a class="patient-name stretched-link" href="<?= html_escape($url) ?>"><?= html_escape($row['nama'] ?: '—') ?></a>
                        <?php if ($is_bayi): ?>
                            <span class="patient-type">Bayi</span>
                        <?php endif; ?>
                        <?php if ($row['status_obstetri']): ?>
                            <span class="patient-chip"><?= html_escape($row['status_obstetri']) ?></span>
                        <?php endif; ?>
                        <div class="patient-meta">
                            <span>RM <?= html_escape($row['no_rm'] ?: '—') ?></span>
                            <?php if ($label_usia): ?>
                                <span><?= html_escape($label_usia) ?></span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="rujukan-diagnosis" data-label="Diagnosa kerja">
                        <?php if ($row['diagnosis']): ?>
                            <div class="data-text"><?= html_escape(implode(', ', $row['diagnosis'])) ?></div>
                        <?php else: ?>
                            <span class="data-sub">Belum dipilih</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="<?= $semua_faskes ? 'Perujuk → tujuan' : 'Faskes perujuk' ?>">
                        <div class="patient-faskes"><?= html_escape($row['nama_faskes_perujuk'] ?: '—') ?></div>
                        <?php if ($semua_faskes): ?>
                            <div class="data-sub">→ <?= html_escape($row['nama_faskes_tujuan'] ?: '—') ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-nowrap" data-label="<?= $is_selesai ? 'Tiba' : 'Dikirim' ?>">
                        <div class="data-text"><?= html_escape($format_waktu($is_selesai ? $row['waktu_tiba'] : $row['waktu_dikirim'])) ?></div>
                        <div class="data-sub <?= $lewat_target ? 'text-danger fw-semibold' : '' ?>" <?= $lewat_target ? 'title="Melewati target tiba ' . (int) $target_tiba_menit . ' menit"' : '' ?>>
                            <?= $is_tiba ? 'waktu tempuh' : 'sudah' ?> <?= html_escape($durasi($menit_perjalanan)) ?>
                        </div>
                    </td>
                    <td class="rujukan-persen" data-label="Stabilisasi">
                        <?php if ($row['kepatuhan'] !== null): ?>
                            <div class="rujukan-stabil">
                                <div class="progress" role="progressbar" aria-label="Tindakan stabilisasi" aria-valuenow="<?= (int) $row['kepatuhan'] ?>" aria-valuemin="0" aria-valuemax="100">
                                    <div class="progress-bar" style="width: <?= (int) $row['kepatuhan'] ?>%"></div>
                                </div>
                                <?= (int) $row['kepatuhan'] ?>%
                            </div>
                        <?php else: ?>
                            <span class="data-sub">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="rujukan-status">
                        <span class="badge <?= $status['badge'] ?>"><?= $row['status_rujukan'] === 'dikirim' ? 'Menunggu diterima' : html_escape($status['label']) ?></span>
                    </td>
                    <td class="rujukan-buka text-end">
                        <?php // Nama pasien sudah menjadi tautan untuk pembaca layar; tombol ini penanda visual. ?>
                        <span class="btn btn-sm btn-outline-primary" aria-hidden="true">Buka</span>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr>
                    <td colspan="8" class="text-center py-5">
                        <?php if ($filter['tanggal'] !== null): ?>
                            <h2 class="h5">Tidak ada rujukan pada tanggal ini</h2>
                            <p class="text-secondary mb-0"><a href="<?= html_escape($list_url(['tanggal' => ''])) ?>">Tampilkan semua tanggal</a></p>
                        <?php elseif ($difilter): ?>
                            <h2 class="h5">Tidak ada rujukan yang sesuai</h2>
                            <p class="text-secondary mb-0">Coba kata pencarian atau filter lain.</p>
                        <?php elseif ($is_selesai): ?>
                            <h2 class="h5">Belum ada rujukan yang tiba</h2>
                            <p class="text-secondary mb-0">Riwayat rujukan yang sudah tiba tampil di sini.</p>
                        <?php else: ?>
                            <h2 class="h5">Tidak ada rujukan pada daftar ini</h2>
                            <p class="text-secondary mb-0">Rujukan baru akan muncul di sini setelah faskes perujuk mengirimnya.</p>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="data-footer">
        <small class="text-secondary">
            Menampilkan <?= $total ? (($page - 1) * $per_page + 1) : 0 ?>–<?= min($page * $per_page, $total) ?> dari <?= (int) $total ?> rujukan<?= $is_selesai ? '' : ' · diperbarui otomatis setiap 60 detik' ?>
        </small>
        <?php $this->load->view('template/pagination', [
            'pg_page' => $page,
            'pg_pages' => $pages,
            'pg_url' => function ($nomor) use ($list_url) {
                return $list_url(['page' => $nomor > 1 ? $nomor : null]);
            },
            'pg_label' => 'Halaman rujukan'
        ]); ?>
    </div>
</section>
