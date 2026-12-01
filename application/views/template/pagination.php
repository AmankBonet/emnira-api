<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Navigasi halaman bernomor.
 *
 * Variabel:
 *   $pg_page  : halaman aktif (int)
 *   $pg_pages : jumlah halaman (int)
 *   $pg_url   : callable(int $page): string, URL untuk halaman tertentu
 *   $pg_label : label aksesibilitas, contoh "Halaman pasien"
 *
 * Nama variabel diberi awalan pg_ karena CodeIgniter menyimpan variabel view
 * untuk view berikutnya, sehingga tidak boleh menimpa $page milik halaman.
 */
$pg_page = (int) $pg_page;
$pg_pages = (int) $pg_pages;

if ($pg_pages <= 1) {
    return;
}

// Halaman pertama, terakhir, dan dua di sekitar halaman aktif; sisanya diringkas dengan "…".
$pg_nomor = [];
for ($pg_i = 1; $pg_i <= $pg_pages; $pg_i++) {
    if ($pg_i === 1 || $pg_i === $pg_pages || abs($pg_i - $pg_page) <= 1) {
        $pg_nomor[] = $pg_i;
    }
}

// Celah satu halaman lebih baik ditampilkan nomornya daripada tanda "…".
$pg_daftar = [];
$pg_sebelumnya = 0;
foreach ($pg_nomor as $pg_i) {
    if ($pg_i - $pg_sebelumnya === 2) {
        $pg_daftar[] = $pg_i - 1;
    } elseif ($pg_i - $pg_sebelumnya > 2) {
        $pg_daftar[] = null;
    }

    $pg_daftar[] = $pg_i;
    $pg_sebelumnya = $pg_i;
}
?>
<nav class="data-pagination" aria-label="<?= html_escape($pg_label) ?>">
    <?php if ($pg_page > 1): ?>
        <a class="data-page data-page-nav" href="<?= html_escape($pg_url($pg_page - 1)) ?>" aria-label="Halaman sebelumnya">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        </a>
    <?php else: ?>
        <span class="data-page data-page-nav is-disabled" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
        </span>
    <?php endif; ?>

    <?php foreach ($pg_daftar as $pg_i): ?>
        <?php if ($pg_i === null): ?>
            <span class="data-page-gap" aria-hidden="true">…</span>
        <?php elseif ($pg_i === $pg_page): ?>
            <span class="data-page active" aria-current="page"><?= $pg_i ?></span>
        <?php else: ?>
            <a class="data-page" href="<?= html_escape($pg_url($pg_i)) ?>" aria-label="Halaman <?= $pg_i ?>"><?= $pg_i ?></a>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php if ($pg_page < $pg_pages): ?>
        <a class="data-page data-page-nav" href="<?= html_escape($pg_url($pg_page + 1)) ?>" aria-label="Halaman berikutnya">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
        </a>
    <?php else: ?>
        <span class="data-page data-page-nav is-disabled" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
        </span>
    <?php endif; ?>
</nav>
