<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= html_escape($page_title) ?> · EMNIRA</title>
    <?php if (!empty($content_view)): ?>
        <?php // Tema dipasang sebelum CSS dimuat agar halaman tidak berkedip terang saat mode gelap. ?>
        <script>
            (() => {
                let tema = null;

                try {
                    tema = localStorage.getItem('emnira-tema');
                } catch (error) {
                    // Penyimpanan diblokir browser: ikuti pengaturan sistem.
                }

                if (tema !== 'dark' && tema !== 'light') {
                    tema = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                }

                document.documentElement.setAttribute('data-bs-theme', tema);
            })();
        </script>
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link href="<?= html_escape(asset_url('assets/web/app.css')) ?>" rel="stylesheet">
    <?php foreach (isset($page_styles) ? $page_styles : [] as $style): ?>
        <link href="<?= html_escape(asset_url($style)) ?>" rel="stylesheet">
    <?php endforeach; ?>
</head>
