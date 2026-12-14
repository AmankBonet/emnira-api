<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$id = (int) $patient['id_kunjungan'];
$state_data = $form_state ? $form_state['data'] : null;

$format_date = function ($value) {
    if (!$value) {
        return '—';
    }

    $date = DateTime::createFromFormat('!Y-m-d', $value);

    return $date ? $date->format('d/m/Y') : $value;
};

// Umur dihitung per tanggal registrasi agar sesuai kondisi saat kunjungan.
// Bayi: usia dalam jam/hari sejak lahir sampai sekarang.
$umur = '—';
if ($is_bayi && $patient['waktu_lahir']) {
    $jam_lahir = (int) floor((time() - strtotime($patient['waktu_lahir'])) / 3600);
    $umur = $jam_lahir < 48 ? max(0, $jam_lahir) . ' jam' : intdiv($jam_lahir, 24) . ' hari';
} elseif ($patient['tgl_lahir']) {
    $lahir = DateTime::createFromFormat('!Y-m-d', $patient['tgl_lahir']);
    $acuan = DateTime::createFromFormat('!Y-m-d', $patient['tgl_reg'] ?: date('Y-m-d'));
    if ($lahir && $acuan && $lahir <= $acuan) {
        $umur = $lahir->diff($acuan)->y . ' tahun';
    }
}

$riwayat_terisi = count(array_filter($riwayat, function ($row) {
    return $row['luaran'] !== null;
}));

$tab_status = [
    'identitas' => null,
    'triase' => $triase_terakhir ? 'ESI ' . (int) $triase_terakhir['level_akhir'] : null,
    'obstetri' => $gpa ? $gpa['kode_gpa'] : 'Belum',
    'riwayat' => $gpa ? ($jumlah_riwayat > 0 ? $riwayat_terisi . '/' . $jumlah_riwayat : '—') : null,
    'kondisi' => $this->obstetri->label_langkah_kondisi($status_kondisi_ibu, count($kondisi_ibu)),
    'vital' => $observasi_terakhir && $observasi_terakhir['meows_zona'] !== null
        ? 'MEOWS ' . (int) $observasi_terakhir['meows_skor']
        : null,
    // Langkah dianggap terisi bila ada pemeriksaan his/Leopold/VT atau hasil lab.
    'pemeriksaan' => $pemeriksaan || $lab
        ? trim(($pemeriksaan ? count($pemeriksaan) . ' kali' : '') . ($lab ? ($pemeriksaan ? ' · ' : '') . 'lab' : ''))
        : null,
    'stabilisasi' => $stabilisasi_ringkasan['persen'] !== null
        ? $stabilisasi_ringkasan['persen'] . '%'
        : null,
    // Langkah persalinan ditandai dengan berat lahir bila sudah ada; resusitasi saja belum dihitung.
    'persalinan' => $persalinan_bayi && $persalinan_bayi['bb_gram'] !== null
        ? (int) $persalinan_bayi['bb_gram'] . ' g'
        : ($persalinan_bayi && ($persalinan_bayi['cara_persalinan'] || $persalinan_bayi['usia_gestasi_minggu'] !== null) ? 'Terisi' : null),
    'apgar' => isset($apgar_bayi[1], $apgar_bayi[5])
        ? (int) $apgar_bayi[1]['skor'] . '/' . (int) $apgar_bayi[5]['skor']
        : ($apgar_bayi ? count($apgar_bayi) . ' menit' : null),
    // Langkah penyulit ditandai dengan kode diagnosis utama bila sudah ada.
    'penyulit' => isset($diagnosis_bayi[0])
        ? $diagnosis_bayi[0]
        : ($penyulit_bayi ? 'Terisi' : null),
    // Lembar rujukan siap bila syarat wajib kirim (faskes tujuan, diagnosis utama) terpenuhi.
    'lembar' => $patient['id_faskes_tujuan'] && isset($diagnosis_bayi[0]) ? 'Siap' : null,
    // Langkah bayi dianggap terisi bila ada checklist, tindakan, atau NIPS yang tersimpan.
    'perawatan' => $nips_hasil
        ? 'NIPS ' . (int) $nips_hasil['skor']
        : ($tindakan_bayi
            ? count($tindakan_bayi) . ' tindakan'
            : ($perawatan_bayi && ($perawatan_bayi['imunisasi'] || $perawatan_bayi['perawatan_awal']) ? 'Terisi' : null)),
    'monitoring' => $monitoring_terakhir
        ? ($monitoring_terakhir['downes_skor'] !== null ? 'Downes ' . (int) $monitoring_terakhir['downes_skor'] : count($monitoring_bayi) . ' kali')
        : null
];

$zona_bayi_badge = [
    'hijau' => 'success',
    'kuning' => 'warning',
    'merah' => 'danger'
];

$meows_badge = [
    'normal' => 'success',
    'kuning' => 'warning',
    'merah' => 'danger'
];

$flag_class = [
    'bahaya' => 'danger',
    'risiko' => 'warning',
    'data' => 'info'
];

// Penanda paling berbahaya ditampilkan lebih dulu; sisanya dilipat agar form tidak tertimbun.
$flag_order = [
    'bahaya' => 0,
    'risiko' => 1,
    'data' => 2
];
usort($flags, function ($a, $b) use ($flag_order) {
    return $flag_order[$a['level']] - $flag_order[$b['level']];
});
$flags_tampil = array_slice($flags, 0, 3);
$flags_lain = array_slice($flags, 3);
$jumlah_bahaya = count(array_filter($flags, function ($flag) {
    return $flag['level'] === 'bahaya';
}));

$jenis_kelamin_label = [
    'L' => 'Laki-laki',
    'P' => 'Perempuan',
    'ambigu' => 'Belum dapat ditentukan'
];

$fakta = $is_bayi
    ? [
        'Lahir' => $patient['waktu_lahir'] ? date('d/m/Y H:i', strtotime($patient['waktu_lahir'])) : '—',
        'Jenis kelamin' => $patient['jenis_kelamin'] ? $jenis_kelamin_label[$patient['jenis_kelamin']] : '—',
        // Berat lahir dan usia gestasi paling menentukan tujuan dan cara rujukan bayi.
        'BB lahir' => $persalinan_bayi && $persalinan_bayi['bb_gram'] !== null
            ? number_format((int) $persalinan_bayi['bb_gram'], 0, ',', '.') . ' g'
            : '—',
        'Usia gestasi' => $persalinan_bayi && $persalinan_bayi['usia_gestasi_minggu'] !== null
            ? (int) $persalinan_bayi['usia_gestasi_minggu'] . ' minggu'
            : '—',
        'Klasifikasi' => $this->diagnosis_bayi->label_klasifikasi($penyulit_bayi) ?: '—',
        'Diagnosis' => isset($diagnosis_bayi[0]) ? $diagnosis_bayi[0] : '—',
        'APGAR 1/5' => isset($apgar_bayi[1]) || isset($apgar_bayi[5])
            ? (isset($apgar_bayi[1]) ? (int) $apgar_bayi[1]['skor'] : '–') . ' / ' . (isset($apgar_bayi[5]) ? (int) $apgar_bayi[5]['skor'] : '–')
            : '—',
        'Ibu' => $patient['nama_ibu_tertaut'] ?: ($patient['nama_ibu'] ?: '—'),
        'Faskes perujuk' => $patient['nama_faskes_perujuk'] ?: '—',
        'Faskes tujuan' => $patient['nama_faskes_tujuan'] ?: '—'
    ]
    : [
        'Status obstetri' => $gpa ? $gpa['kode_gpa'] : ($patient['status_obstetri'] ?: '—'),
        'Usia kehamilan' => Kunjungan_model::label_usia_kehamilan($patient) ?: '—',
        'HPL' => Kunjungan_model::masih_hamil($patient) ? $format_date($patient['hpl']) : '—',
        'Faskes perujuk' => $patient['nama_faskes_perujuk'] ?: '—',
        'Faskes tujuan' => $patient['nama_faskes_tujuan'] ?: '—'
    ];
?>
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="<?= html_escape(site_url('web/rm')) ?>">Identitas pasien</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= html_escape($patient['nama'] ?: 'Pasien') ?></li>
    </ol>
</nav>

<div class="rm-layout">
    <aside class="rm-aside">
        <section class="card shadow-sm rm-patient" aria-label="Ringkasan pasien">
            <div class="card-body p-3">
                <div class="d-flex gap-3 align-items-center mb-3">
                    <span class="user-avatar" aria-hidden="true"><?= html_escape(mb_strtoupper(mb_substr((string) $patient['nama'], 0, 1))) ?></span>
                    <div class="min-w-0">
                        <h1 class="h6 fw-bold mb-0 text-truncate"><?= html_escape($patient['nama'] ?: '—') ?></h1>
                        <?php if ($is_bayi): ?>
                            <span class="patient-type">Bayi baru lahir</span>
                        <?php endif; ?>
                        <div class="text-secondary small">RM <?= html_escape($patient['no_rm'] ?: '—') ?> · <?= html_escape($umur) ?></div>
                    </div>
                </div>

                <?php if ($is_bayi && $monitoring_terakhir): ?>
                    <div class="rm-meows rm-meows-<?= $zona_bayi_badge[$monitoring_terakhir['zona']] ?>">
                        <span><?= $monitoring_terakhir['downes_skor'] !== null ? 'Downes terakhir' : 'Pemantauan terakhir' ?></span>
                        <strong><?= $monitoring_terakhir['downes_skor'] !== null ? (int) $monitoring_terakhir['downes_skor'] : '–' ?></strong>
                        <em>Zona <?= html_escape($monitoring_terakhir['zona']) ?></em>
                    </div>
                <?php endif; ?>

                <?php if ($observasi_terakhir && $observasi_terakhir['meows_zona'] !== null): ?>
                    <div class="rm-meows rm-meows-<?= $meows_badge[$observasi_terakhir['meows_zona']] ?>">
                        <span>MEOWS terakhir</span>
                        <strong><?= (int) $observasi_terakhir['meows_skor'] ?></strong>
                        <em><?= html_escape(ucfirst($observasi_terakhir['meows_zona'])) ?></em>
                    </div>
                <?php endif; ?>

                <dl class="rm-facts mb-0">
                    <?php foreach ($fakta as $label => $value): ?>
                        <dt><?= html_escape($label) ?></dt>
                        <dd><?= html_escape($value) ?></dd>
                    <?php endforeach; ?>
                </dl>
            </div>
        </section>

        <nav class="rm-steps" aria-label="Langkah rekam medis">
            <?php $nomor = 0; ?>
            <?php foreach ($tabs as $key => $label): ?>
                <?php
                $nomor++;
                $status = $tab_status[$key];
                $terisi = $key === 'identitas' || ($status !== null && $status !== 'Belum');
                ?>
                <a class="rm-step <?= $tab === $key ? 'active' : '' ?> <?= $terisi ? 'is-done' : '' ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?> href="<?= html_escape(site_url('web/rm/' . $id) . '?tab=' . $key) ?>">
                    <span class="rm-step-no" aria-hidden="true"><?= $terisi && $tab !== $key ? '✓' : $nomor ?></span>
                    <span class="rm-step-label"><?= html_escape($label) ?></span>
                    <?php if ($status !== null && $key !== 'identitas'): ?>
                        <span class="rm-step-status"><?= html_escape($status) ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <div class="rm-main">
        <?php
        $status = $status_rujukan[$patient['status_rujukan']];
        $format_waktu = function ($value) {
            $date = $value ? DateTime::createFromFormat('Y-m-d H:i:s', $value) : false;

            return $date ? $date->format('d/m/Y H:i') : '—';
        };

        // Isi peringatan pengiriman: data yang belum lengkap tetap boleh dikirim, tetapi harus disadari.
        $kurang = [];
        if (!$patient['id_faskes_tujuan']) {
            $kurang[] = 'faskes tujuan belum ditentukan';
        }
        if ($is_bayi) {
            // Diagnosis utama bayi diperiksa ulang di server saat kirim; sisanya hanya pengingat.
            if (!isset($diagnosis_bayi[0])) {
                $kurang[] = 'diagnosis utama bayi belum diisi (wajib)';
            }
            if (!$persalinan_bayi || $persalinan_bayi['bb_gram'] === null) {
                $kurang[] = 'berat lahir belum diisi';
            }
            if (!$monitoring_terakhir) {
                $kurang[] = 'belum ada pemantauan Downes';
            }
        } else {
            if (!$observasi_terakhir) {
                $kurang[] = 'belum ada observasi MEOWS';
            }
            if (!$diagnosis_kunjungan) {
                $kurang[] = 'diagnosa kerja belum dipilih';
            }
        }
        ?>
        <section class="rm-status mb-3" aria-label="Status rujukan">
            <div class="rm-status-main">
                <span class="badge <?= $status['badge'] ?>"><?= html_escape($status['label']) ?></span>
                <span class="small">
                    <?php if ($patient['status_rujukan'] === 'draf' && $is_bayi): ?>
                        <?= $akses_rm['edit']
                            ? 'Lengkapi data bayi, periksa tab Lembar rujukan, lalu kirim ke faskes tujuan.'
                            : 'Rujukan belum dikirim.' ?>
                    <?php elseif ($patient['status_rujukan'] === 'draf'): ?>
                        <?= $akses_rm['edit'] ? 'Lengkapi data lalu kirim rujukan ke faskes tujuan.' : 'Rujukan belum dikirim.' ?>
                    <?php else: ?>
                        Dikirim <?= html_escape($format_waktu($patient['waktu_dikirim'])) ?> oleh <?= html_escape($patient['nama_pengirim'] ?: '—') ?>
                        <?php if ($patient['waktu_diterima']): ?>
                            · diterima <?= html_escape($format_waktu($patient['waktu_diterima'])) ?> (<?= html_escape($patient['nama_penerima'] ?: '—') ?>)
                        <?php endif; ?>
                        <?php if ($patient['dokter_arahan']): ?>
                            · arahan: <?= html_escape($patient['dokter_arahan']) ?>
                        <?php endif; ?>
                        <?php if ($patient['waktu_berangkat']): ?>
                            · berangkat <?= html_escape($format_waktu($patient['waktu_berangkat'])) ?>
                            <?php if ($patient['pendamping_petugas']): ?>
                                (didampingi <?= html_escape($patient['pendamping_petugas']) ?>)
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($patient['waktu_tiba']): ?>
                            · tiba <?= html_escape($format_waktu($patient['waktu_tiba'])) ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($akses_berangkat): ?>
                    <button type="button" class="btn btn-sm btn-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#berangkatModal">Catat berangkat</button>
                <?php endif; ?>
                <?php if ($akses_rm['kirim']): ?>
                    <?= form_open('web/rm/' . $id . '/kirim', [
                        'data-confirm-title' => 'Kirim rujukan ke ' . html_escape($patient['nama_faskes_tujuan'] ?: 'faskes tujuan') . '?',
                        'data-confirm' => html_escape(
                            'Setelah dikirim, data terkunci dan hanya observasi yang dapat ditambahkan.'
                            . ($kurang ? ' Perhatian: ' . implode(', ', $kurang) . '.' : '')
                        ),
                        'data-confirm-button' => 'Ya, kirim'
                    ]) ?>
                        <button type="submit" class="btn btn-sm btn-primary">Kirim rujukan</button>
                    <?= form_close() ?>
                <?php endif; ?>
                <?php if ($akses_rm['batal_kirim']): ?>
                    <?= form_open('web/rm/' . $id . '/batal_kirim', [
                        'data-confirm-title' => 'Batalkan pengiriman?',
                        'data-confirm' => 'Rujukan ditarik dari faskes tujuan dan data dapat diubah kembali.',
                        'data-confirm-button' => 'Ya, batalkan'
                    ]) ?>
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Batalkan pengiriman</button>
                    <?= form_close() ?>
                <?php endif; ?>
                <?php if ($akses_rm['peran'] === 'tujuan'): ?>
                    <a class="btn btn-sm btn-outline-primary" href="<?= html_escape(site_url('web/rujukan/' . $id)) ?>">Ringkasan SBAR</a>
                <?php endif; ?>
                <a class="btn btn-sm btn-outline-secondary" href="<?= html_escape(site_url('web/rm/' . $id . '/pdf')) ?>" target="_blank" rel="noopener" title="Buka <?= $is_bayi ? 'lembar rujukan neonatus' : 'ringkasan rujukan' ?> dalam PDF">PDF</a>
            </div>
        </section>

        <?php if ($patient['waktu_diterima'] && $patient['siap_bed'] !== null): ?>
            <section class="d-flex flex-wrap align-items-center gap-2 mb-3" aria-label="Kesiapan rumah sakit">
                <span class="small fw-semibold">Kesiapan <?= html_escape($patient['nama_faskes_tujuan'] ?: 'RS') ?>:</span>
                <?php foreach ($kesiapan_rs as $field => $label): ?>
                    <span class="badge <?= (int) $patient[$field] === 1 ? 'text-bg-success' : 'text-bg-danger' ?>">
                        <?= html_escape($label) ?>: <?= (int) $patient[$field] === 1 ? 'tersedia' : 'tidak tersedia' ?>
                    </span>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php $this->load->view('web/rm/partials/nonaktif', ['patient' => $patient]); ?>

        <?php if ($penolakan && $patient['status_rujukan'] === 'draf'): ?>
            <div class="alert alert-danger mb-3" role="alert">
                <div class="fw-semibold">
                    Rujukan <?= $penolakan['jenis'] === 'dialihkan' ? 'dialihkan' : 'ditolak' ?>
                    oleh <?= html_escape($penolakan['nama_faskes'] ?: '—') ?>
                    · <?= html_escape($format_waktu($penolakan['waktu'])) ?>
                    <?php if ($penolakan['nama_user']): ?>(<?= html_escape($penolakan['nama_user']) ?>)<?php endif; ?>
                </div>
                <div>Alasan: <?= html_escape($penolakan['alasan']) ?></div>
                <?php if ($penolakan['nama_faskes_saran']): ?>
                    <div>Disarankan dirujuk ke: <strong><?= html_escape($penolakan['nama_faskes_saran']) ?></strong></div>
                <?php endif; ?>
                <div class="small mt-1">Ubah faskes tujuan di Identitas pasien bila perlu, lalu kirim ulang rujukan.</div>
            </div>
        <?php endif; ?>

        <?php if ($patient['umpan_balik']): ?>
            <div class="alert alert-info mb-3">
                <div class="fw-semibold">
                    Umpan balik dari <?= html_escape($patient['nama_faskes_tujuan'] ?: 'rumah sakit') ?>
                    · <?= html_escape($format_waktu($patient['waktu_umpan_balik'])) ?>
                    <?php if ($patient['nama_pengisi_umpan_balik']): ?>(<?= html_escape($patient['nama_pengisi_umpan_balik']) ?>)<?php endif; ?>
                </div>
                <div style="white-space: pre-line;"><?= html_escape($patient['umpan_balik']) ?></div>
            </div>
        <?php endif; ?>

        <?php if (!$akses_rm['edit']): ?>
            <div class="rm-readonly-note mb-3">
                <?php if ($akses_rm['peran'] === 'tujuan'): ?>
                    Mode baca: data diisi oleh <?= html_escape($patient['nama_faskes_perujuk'] ?: 'faskes perujuk') ?> dan tidak dapat diubah.
                <?php elseif ($akses_rm['observasi']): ?>
                    Rujukan sudah dikirim: data terkunci. Observasi tanda vital masih dapat ditambahkan selama pasien belum tiba.
                <?php else: ?>
                    Data terkunci dan hanya dapat dilihat.
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($flags): ?>
            <section class="rm-alerts mb-3" aria-label="Kewaspadaan medis">
                <div class="rm-alerts-head">
                    <span class="fw-semibold">Kewaspadaan</span>
                    <?php if ($jumlah_bahaya): ?>
                        <span class="badge text-bg-danger"><?= $jumlah_bahaya ?> bahaya</span>
                    <?php endif; ?>
                    <span class="badge text-bg-light border"><?= count($flags) ?> penanda</span>
                </div>
                <ul class="list-unstyled d-flex flex-column gap-1 mb-0">
                    <?php foreach ($flags_tampil as $flag): ?>
                        <li class="flag flag-<?= $flag_class[$flag['level']] ?>"><?= html_escape($flag['text']) ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($flags_lain): ?>
                    <details class="mt-1">
                        <summary class="small text-secondary">Tampilkan <?= count($flags_lain) ?> penanda lainnya</summary>
                        <ul class="list-unstyled d-flex flex-column gap-1 mt-1 mb-0">
                            <?php foreach ($flags_lain as $flag): ?>
                                <li class="flag flag-<?= $flag_class[$flag['level']] ?>"><?= html_escape($flag['text']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <div class="card shadow-sm rm-tab-card">
            <?php if ($form_state && $form_state['errors']): ?>
                <div class="alert alert-danger m-4 mb-0" role="alert">
                    <ul class="mb-0">
                        <?php foreach ($form_state['errors'] as $error): ?>
                            <li><?= html_escape($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php
            // Form dinonaktifkan untuk mode baca; tab vital dan pemeriksaan tetap aktif selama
            // observasi masih boleh ditambah (termasuk saat pasien dalam perjalanan rujukan).
            // Lembar rujukan tidak berisi form, dan tombol salin/PDF harus tetap aktif setelah dikirim.
            if ($tab === 'lembar') {
                $form_aktif = true;
            } else {
                $form_aktif = in_array($tab, ['triase', 'vital', 'pemeriksaan', 'monitoring'], true)
                    ? $akses_rm['observasi']
                    : $akses_rm['edit'];
            }
            ?>
            <fieldset class="rm-fieldset <?= $form_aktif ? '' : 'is-readonly' ?>" <?= $form_aktif ? '' : 'disabled' ?>>
                <?php $this->load->view('web/rm/tabs/' . $tab, [
                    'id' => $id,
                    'state_data' => $state_data,
                    'format_date' => $format_date,
                    'umur' => $umur,
                    'jumlah_riwayat' => $jumlah_riwayat,
                    'boleh_edit' => $akses_rm['edit'],
                    'format_waktu' => $format_waktu,
                    'jenis_kelamin_label' => $jenis_kelamin_label
                ]); ?>
            </fieldset>
        </div>

        <?php
        // Navigasi tahap selalu di posisi yang sama (bawah layar) agar mudah dijangkau ibu jari;
        // tombol Simpan pada kartu tetap menjadi aksi utama, sehingga Lanjut memakai gaya sekunder.
        $urutan_tab = array_keys($tabs);
        $posisi_tab = array_search($tab, $urutan_tab, true);
        $tab_sebelum = $posisi_tab > 0 ? $urutan_tab[$posisi_tab - 1] : null;
        $tab_berikut = isset($urutan_tab[$posisi_tab + 1]) ? $urutan_tab[$posisi_tab + 1] : null;
        ?>
        <nav class="rm-stepnav" aria-label="Navigasi tahap">
            <?php if ($tab_sebelum): ?>
                <a class="btn btn-outline-secondary" href="<?= html_escape(site_url('web/rm/' . $id) . '?tab=' . $tab_sebelum) ?>" title="<?= html_escape($tabs[$tab_sebelum]) ?>">
                    ‹ Kembali<span class="rm-stepnav-label">: <?= html_escape($tabs[$tab_sebelum]) ?></span>
                </a>
            <?php else: ?>
                <span class="btn btn-outline-secondary disabled" aria-disabled="true">‹ Kembali</span>
            <?php endif; ?>

            <a class="btn btn-light border" href="<?= html_escape(site_url($beranda)) ?>">Beranda</a>

            <?php if ($tab_berikut): ?>
                <a class="btn btn-outline-primary" href="<?= html_escape(site_url('web/rm/' . $id) . '?tab=' . $tab_berikut) ?>" title="<?= html_escape($tabs[$tab_berikut]) ?>">
                    Lanjut<span class="rm-stepnav-label">: <?= html_escape($tabs[$tab_berikut]) ?></span> ›
                </a>
            <?php else: ?>
                <span class="btn btn-outline-primary disabled" aria-disabled="true">Tahap terakhir</span>
            <?php endif; ?>
        </nav>
    </div>
</div>

<?php if ($akses_berangkat): ?>
    <div class="modal fade" id="berangkatModal" tabindex="-1" aria-labelledby="berangkatModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <?= form_open('web/rm/' . $id . '/berangkat', ['class' => 'modal-content']) ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="berangkatModalTitle">Catat pasien berangkat</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label" for="waktu_berangkat">Waktu berangkat <span class="text-danger">*</span></label>
                        <input class="form-control" type="datetime-local" id="waktu_berangkat" name="waktu_berangkat" value="<?= date('Y-m-d\TH:i') ?>" max="<?= date('Y-m-d\TH:i', time() + 300) ?>" required>
                    </div>

                    <h3 class="h6 text-secondary mt-4 mb-2">Petugas pendamping di ambulans</h3>
                    <div class="row g-3">
                        <?php if ($petugas_options): ?>
                            <div class="col-12">
                                <label class="form-label" for="pilih_pendamping">Pilih dari data pengguna</label>
                                <?php // Tanpa atribut name: pilihan hanya mengisi kolom di bawahnya. ?>
                                <select class="form-select" id="pilih_pendamping" autocomplete="off">
                                    <option value="">Isi manual</option>
                                    <?php foreach ($petugas_options as $petugas): ?>
                                        <option value="<?= (int) $petugas['id_user'] ?>" data-nama="<?= html_escape($petugas['nama'] ?? '') ?>" data-str="<?= html_escape($petugas['no_str'] ?? '') ?>" data-sip="<?= html_escape($petugas['no_sip'] ?? '') ?>"><?= html_escape($petugas['nama'] ?: 'Pengguna #' . $petugas['id_user']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">Nama, SIP, dan STR terisi otomatis dan tetap dapat diubah.</div>
                            </div>
                        <?php endif; ?>
                        <div class="col-12">
                            <label class="form-label" for="pendamping_petugas">Nama &amp; gelar</label>
                            <input class="form-control" id="pendamping_petugas" name="pendamping_petugas" maxlength="255" placeholder="Contoh: Siti, A.Md.Keb">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="pendamping_petugas_sip">No. SIP</label>
                            <input class="form-control" id="pendamping_petugas_sip" name="pendamping_petugas_sip" maxlength="100">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="pendamping_petugas_nip">NIP / No. STR</label>
                            <input class="form-control" id="pendamping_petugas_nip" name="pendamping_petugas_nip" maxlength="50">
                        </div>
                    </div>

                    <h3 class="h6 text-secondary mt-4 mb-2">Keluarga / wali pendamping</h3>
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label" for="pendamping_keluarga">Nama</label>
                            <input class="form-control" id="pendamping_keluarga" name="pendamping_keluarga" maxlength="255">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="pendamping_keluarga_hubungan">Hubungan</label>
                            <input class="form-control" id="pendamping_keluarga_hubungan" name="pendamping_keluarga_hubungan" maxlength="50" placeholder="Contoh: suami, ayah, nenek">
                        </div>
                    </div>
                    <p class="form-text mb-0 mt-3">Data pendamping tampil di ringkasan SBAR dan PDF untuk serah terima di RS tujuan.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Catat berangkat</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>
<?php endif; ?>
