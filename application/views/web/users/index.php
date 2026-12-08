<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$format_waktu = function ($value) {
    $date = $value ? DateTime::createFromFormat('Y-m-d H:i:s', $value) : false;

    return $date ? $date->format('d/m/Y H:i') : null;
};

// URL daftar dengan filter yang sedang aktif; parameter kosong tidak ditulis.
$list_url = function (array $ubah = []) use ($search, $status_aktif) {
    $query = array_filter(array_merge([
        'q' => $search,
        'status' => $status_aktif
    ], $ubah), function ($value) {
        return $value !== null && $value !== '' && $value !== 1;
    });

    return site_url('web/users') . ($query ? '?' . http_build_query($query) : '');
};

$tabs = [
    '' => ['Semua', array_sum($jumlah_status)],
    'aktif' => ['Aktif', $jumlah_status[1]],
    'nonaktif' => ['Nonaktif', $jumlah_status[0]]
];
?>
<div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
    <div>
        <nav class="small text-secondary mb-1" aria-label="breadcrumb">Administrasi / Pengguna</nav>
        <h1 class="h3 fw-bold mb-1">Pengguna</h1>
        <p class="text-secondary mb-0">Kelola akun, faskes, role, dan status pengguna EMNIRA.</p>
    </div>
    <button type="button" class="btn btn-primary px-4" data-bs-toggle="modal" data-bs-target="#userModal">+ Tambah pengguna</button>
</div>

<section class="card shadow-sm" aria-label="Daftar pengguna">
    <div class="data-toolbar">
        <nav class="data-tabs" aria-label="Filter status pengguna">
            <?php foreach ($tabs as $key => list($label, $jumlah)): ?>
                <?php $aktif = (string) $status_aktif === (string) $key; ?>
                <a class="data-tab <?= $aktif ? 'active' : '' ?>" href="<?= html_escape($list_url(['status' => $key, 'page' => null])) ?>" <?= $aktif ? 'aria-current="page"' : '' ?>>
                    <?= html_escape($label) ?>
                    <span class="data-tab-count"><?= (int) $jumlah ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <form method="get" action="<?= html_escape(site_url('web/users')) ?>" class="data-search" role="search">
            <?php if ($status_aktif !== null): ?>
                <input type="hidden" name="status" value="<?= html_escape($status_aktif) ?>">
            <?php endif; ?>
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" class="form-control" name="q" value="<?= html_escape($search) ?>" placeholder="Cari nama atau username…" aria-label="Cari nama atau username" maxlength="255">
            <?php if ($search !== ''): ?>
                <a class="data-search-reset" href="<?= html_escape($list_url(['q' => null, 'page' => null])) ?>" aria-label="Hapus pencarian">×</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table data-table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">Pengguna</th>
                    <th scope="col">SIP / STR</th>
                    <th scope="col">Faskes</th>
                    <th scope="col">Role</th>
                    <th scope="col">Login terakhir</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-end"><span class="visually-hidden">Tindakan</span></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <?php
                // Hanya kolom form yang dikirim ke modal edit.
                $json = array_intersect_key($user, array_flip([
                    'id_user',
                    'nama',
                    'username',
                    'no_sip',
                    'no_str',
                    'id_faskes',
                    'id_role',
                    'id_active'
                ]));
                $aktif_user = (int) $user['id_active'] === 1;
                $login = $format_waktu($user['login_terakhir']);
                ?>
                <tr>
                    <td>
                        <div class="d-flex gap-3 align-items-center">
                            <span class="user-avatar data-avatar" aria-hidden="true"><?= html_escape(mb_strtoupper(mb_substr((string) $user['nama'], 0, 1))) ?></span>
                            <div class="min-w-0">
                                <div class="data-title"><?= html_escape($user['nama'] ?: '—') ?></div>
                                <div class="data-sub">@<?= html_escape($user['username'] ?: '—') ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <?php if ($user['no_sip'] || $user['no_str']): ?>
                            <div class="data-sub">SIP: <?= html_escape($user['no_sip'] ?: '—') ?></div>
                            <div class="data-sub">STR: <?= html_escape($user['no_str'] ?: '—') ?></div>
                        <?php else: ?>
                            <span class="data-sub">Belum diisi</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($user['nama_faskes']): ?>
                            <div class="data-text"><?= html_escape($user['nama_faskes']) ?></div>
                            <?php if ($user['kategori_faskes']): ?>
                                <div class="data-sub"><?= html_escape($user['kategori_faskes']) ?></div>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="data-sub">Tanpa faskes</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($user['nama_role']): ?>
                            <span class="data-chip"><?= html_escape($user['nama_role']) ?></span>
                        <?php else: ?>
                            <span class="data-sub">Tanpa role</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="<?= $login ? 'text-nowrap' : 'data-sub' ?>"><?= html_escape($login ?: 'Belum pernah') ?></span>
                    </td>
                    <td>
                        <span class="data-status <?= $aktif_user ? 'is-on' : 'is-off' ?>"><?= $aktif_user ? 'Aktif' : 'Nonaktif' ?></span>
                    </td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#userModal" data-user="<?= html_escape(json_encode($json, JSON_INVALID_UTF8_SUBSTITUTE)) ?>" aria-label="Edit <?= html_escape($user['nama'] ?? '') ?>">Edit</button>
                        <div class="dropdown d-inline-block">
                            <button class="btn btn-sm data-more" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Tindakan lain untuk <?= html_escape($user['nama'] ?? '') ?>">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end data-menu">
                                <?= form_open('web/users/delete/' . $user['id_user'], [
                                    'data-confirm-title' => 'Hapus pengguna?',
                                    'data-confirm' => html_escape('Pengguna ' . ($user['nama'] ?? '') . ' akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan.')
                                ]) ?>
                                    <button class="dropdown-item text-danger" type="submit">Hapus pengguna</button>
                                <?= form_close() ?>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?>
                <tr>
                    <td colspan="7" class="text-center py-5">
                        <h2 class="h5">Belum ada pengguna<?= $search !== '' || $status_aktif !== null ? ' yang sesuai' : '' ?></h2>
                        <p class="text-secondary mb-0">
                            <?= $search !== '' || $status_aktif !== null ? 'Coba kata pencarian atau filter status lain.' : 'Klik Tambah pengguna untuk membuat akun pertama.' ?>
                        </p>
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="data-footer">
        <small class="text-secondary">
            Menampilkan <?= $total ? (($page - 1) * $per_page + 1) : 0 ?>–<?= min($page * $per_page, $total) ?> dari <?= (int) $total ?> pengguna
        </small>
        <?php $this->load->view('template/pagination', [
            'pg_page' => $page,
            'pg_pages' => $pages,
            'pg_url' => function ($nomor) use ($list_url) {
                return $list_url(['page' => $nomor]);
            },
            'pg_label' => 'Halaman pengguna'
        ]); ?>
    </div>
</section>

<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <?= form_open('web/users/save', ['class' => 'modal-content', 'id' => 'userForm']) ?>
            <div class="modal-header"><h2 class="modal-title fs-5" id="userModalTitle">Tambah pengguna</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body p-4">
                <div class="alert alert-danger d-none" id="userErrors" role="alert"></div>
                <input type="hidden" name="id_user" value="0">
                <div class="row g-3">
                    <div class="col-md-6"><label for="nama" class="form-label">Nama <span class="text-danger">*</span></label><input class="form-control" id="nama" name="nama" maxlength="255" required autocomplete="name"></div>
                    <div class="col-md-6"><label for="username" class="form-label">Username <span class="text-danger">*</span></label><input class="form-control" id="username" name="username" maxlength="255" required autocomplete="off"></div>
                    <div class="col-12"><label for="password" class="form-label">Password <span id="passwordRequired" class="text-danger">*</span></label><input type="password" class="form-control" id="password" name="password" maxlength="72" autocomplete="new-password" aria-describedby="passwordHelp" required><div class="form-text" id="passwordHelp">Wajib untuk pengguna baru. Maksimal 72 byte.</div></div>
                    <div class="col-md-6">
                        <label for="no_sip" class="form-label">Nomor SIP</label>
                        <input class="form-control" id="no_sip" name="no_sip" maxlength="100" autocomplete="off" aria-describedby="sipStrHelp">
                    </div>
                    <div class="col-md-6">
                        <label for="no_str" class="form-label">Nomor STR</label>
                        <input class="form-control" id="no_str" name="no_str" maxlength="50" autocomplete="off" aria-describedby="sipStrHelp">
                    </div>
                    <div class="col-12 form-text mt-1" id="sipStrHelp">Opsional. Dipakai pada form catat pasien berangkat dan kolom tanda tangan lembar rujukan.</div>
                    <div class="col-md-6">
                        <label for="id_faskes" class="form-label">Fasilitas kesehatan</label>
                        <select class="form-select" id="id_faskes" name="id_faskes" aria-describedby="faskesHelp">
                            <option value="">Tanpa faskes</option>
                            <?php foreach ($faskes_options as $faskes): ?>
                                <option value="<?= (int) $faskes['id_faskes'] ?>"><?= html_escape(($faskes['nama_faskes'] ?: 'Faskes #' . $faskes['id_faskes']) . ($faskes['kategori'] ? ' (' . $faskes['kategori'] . ')' : '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text" id="faskesHelp"><?= $faskes_options ? 'Opsional. Pilih fasilitas kesehatan pengguna.' : 'Belum ada fasilitas kesehatan pada data master.' ?></div>
                    </div>
                    <div class="col-md-6">
                        <label for="id_role" class="form-label">Role</label>
                        <select class="form-select" id="id_role" name="id_role" aria-describedby="roleHelp">
                            <option value="">Tanpa role</option>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?= (int) $role['id_role'] ?>"><?= html_escape($role['nama_role'] ?: 'Role #' . $role['id_role']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text" id="roleHelp"><?= $roles ? 'Opsional. Pilih peran pengguna.' : 'Belum ada role pada data master.' ?></div>
                    </div>
                    <div class="col-md-6"><label for="id_active" class="form-label">Status <span class="text-danger">*</span></label><select class="form-select" id="id_active" name="id_active" required><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan pengguna</button></div>
        <?= form_close() ?>
    </div>
</div>

<?php if ($form_state): ?>
    <script type="application/json" id="userFormState"><?= json_encode($form_state, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<?php endif; ?>
