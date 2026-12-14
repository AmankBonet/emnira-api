'use strict';

(() => {
    const pilihan = document.querySelector('[data-dokter-pilihan]');
    const dokterLain = document.getElementById('dokter_arahan');

    if (!pilihan) {
        return;
    }

    // Isian ketik hanya dipakai untuk dokter yang belum ada di daftar.
    const update = () => {
        const lain = pilihan.value === 'lain';
        dokterLain.hidden = !lain;
        dokterLain.disabled = !lain;
    };

    pilihan.addEventListener('change', () => {
        update();

        if (!dokterLain.hidden) {
            dokterLain.focus();
        }
    });

    // Browser dapat memulihkan pilihan lama saat kembali ke halaman ini.
    update();
})();

(() => {
    const list = document.querySelector('[data-auto-refresh]');
    const detik = Number(list?.dataset.autoRefresh || 0);

    if (!detik) {
        return;
    }

    // Muat ulang hanya saat tab terlihat, agar rujukan baru segera tampil tanpa membebani server.
    // Ditunda selama popup rujukan baru terbuka supaya alarmnya tidak terputus,
    // dan selama kata pencarian belum dikirim supaya ketikan petugas tidak hilang.
    window.setInterval(() => {
        const popupTerbuka = document.getElementById('notifRujukan')?.open;
        const cari = list.querySelector('input[type="search"]');
        const sedangMengetik = cari && cari.value !== cari.defaultValue;

        if (document.visibilityState === 'visible' && !popupTerbuka && !sedangMengetik) {
            window.location.reload();
        }
    }, detik * 1000);
})();
