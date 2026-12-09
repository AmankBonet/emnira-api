<?php
defined('BASEPATH') or exit('No direct script access allowed');

$daftar_ikon = [
    'hati' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8z"/>',
    'nadi' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
    'decision' => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/>',
    'maternal' => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M8 6h8"/><path d="M12 18s-4-2.3-4-5a2.2 2.2 0 0 1 4-1.2A2.2 2.2 0 0 1 16 13c0 2.7-4 5-4 5z"/>',
    'neonatal' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'
];
?>
<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?= $daftar_ikon[$ikon] ?></svg>
