'use strict';

(() => {
    const list = document.querySelector('[data-auto-refresh]');
    const detik = Number(list?.dataset.autoRefresh || 0);

    if (!detik) {
        return;
    }

    // Muat ulang hanya saat tab terlihat, agar rujukan baru segera tampil tanpa membebani server.
    // Ditunda selama popup rujukan baru terbuka supaya alarmnya tidak terputus.
    window.setInterval(() => {
        const popupTerbuka = document.getElementById('notifRujukan')?.open;

        if (document.visibilityState === 'visible' && !popupTerbuka) {
            window.location.reload();
        }
    }, detik * 1000);
})();
