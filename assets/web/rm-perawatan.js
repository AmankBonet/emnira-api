'use strict';

(() => {
    // Tab imunisasi, stabilisasi & NIPS bayi. Skor NIPS di sini hanya pratinjau;
    // nilai yang disimpan dihitung ulang oleh server (Neonatus_perawatan_model::hitung_nips).
    const form = document.getElementById('perawatanForm');
    if (!form) {
        return;
    }

    const nips = JSON.parse(form.dataset.nips);
    const nipsBox = document.getElementById('nipsHasil');

    // Checkbox pilihan tunggal ditangani assets/web/rm-persalinan.js untuk semua form bayi.

    // Jam pemberian hanya berarti bila tindakan diberikan.
    const syncTindakan = (row) => {
        const status = row.querySelector('[data-tindakan-status]').value;
        const waktu = row.querySelector('[data-tindakan-waktu]');

        waktu.disabled = status !== 'ya';
        if (waktu.disabled) {
            waktu.value = '';
        }
    };

    form.querySelectorAll('[data-tindakan]').forEach((row) => {
        row.querySelector('[data-tindakan-status]').addEventListener('change', () => syncTindakan(row));
        syncTindakan(row);
    });

    const renderNips = () => {
        const isian = nips.items.map((field) => form.elements[field].value);
        const lengkap = isian.every((nilai) => nilai !== '');
        const skor = lengkap ? isian.reduce((total, nilai) => total + Number(nilai), 0) : null;
        const kategori = lengkap
            ? nips.kategori.find((calon) => skor <= calon.maks) ?? nips.kategori[nips.kategori.length - 1]
            : null;

        nipsBox.dataset.zona = kategori ? kategori.zona : '';
        nipsBox.querySelector('[data-nips-skor]').textContent = lengkap ? skor : '–';
        nipsBox.querySelector('[data-nips-label]').textContent = kategori ? kategori.label : 'Lengkapi keenam item';
        nipsBox.querySelector('[data-nips-tindakan]').textContent = kategori ? kategori.tindakan : '';
    };

    form.querySelectorAll('[data-nips]').forEach((select) => select.addEventListener('change', renderNips));
    renderNips();
})();
