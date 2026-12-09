'use strict';

(() => {
    const form = document.getElementById('matneoChecklist');
    if (!form) {
        return;
    }

    const tindakan = Array.from(form.querySelectorAll('[data-tindakan]'));
    const jumlah = document.getElementById('matneoJumlah');
    const batang = document.getElementById('matneoBatang');

    const perbarui = () => {
        const selesai = tindakan.filter((input) => input.checked).length;

        jumlah.textContent = `${selesai} dari ${tindakan.length} tindakan dicentang`;
        batang.max = tindakan.length;
        batang.value = selesai;
    };

    form.addEventListener('change', perbarui);
    form.addEventListener('submit', (event) => event.preventDefault());
    form.addEventListener('reset', () => {
        // Centang baru kosong setelah event reset selesai.
        setTimeout(perbarui, 0);
    });

    perbarui();
})();
