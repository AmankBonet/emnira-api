<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
/**
 * Isian filter satu hari di dalam form daftar; dikirim otomatis oleh layout.js.
 *
 * @var string|null $ft_tanggal tanggal aktif (Y-m-d)
 * @var string      $ft_label   keterangan tanggal yang difilter
 * @var callable    $ft_url     pembuat URL daftar dengan filter yang sedang aktif
 */
?>
<input type="date" class="form-control data-filter" name="tanggal" value="<?= html_escape((string) $ft_tanggal) ?>" min="2000-01-01" max="2099-12-31" title="<?= html_escape($ft_label) ?>" aria-label="<?= html_escape($ft_label) ?>" data-filter-tanggal>
<?php if ($ft_tanggal !== null): ?>
    <a class="btn btn-sm btn-light border" href="<?= html_escape($ft_url(['tanggal' => '', 'page' => null])) ?>">Semua tanggal</a>
<?php else: ?>
    <a class="btn btn-sm btn-light border" href="<?= html_escape($ft_url(['tanggal' => date('Y-m-d'), 'page' => null])) ?>">Hari ini</a>
<?php endif; ?>
