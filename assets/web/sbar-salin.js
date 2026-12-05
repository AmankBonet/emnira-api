'use strict';

(() => {
    // Tombol "Salin teks SBAR": menyalin teks polos dari textarea tersembunyi untuk WhatsApp / SISRUTE.
    document.querySelectorAll('[data-salin-sbar]').forEach((tombol) => {
        const sumber = document.querySelector(tombol.dataset.salinSbar);
        const status = tombol.closest('section')?.querySelector('[data-salin-status]');
        if (!sumber) {
            return;
        }

        const tandai = () => {
            if (status) {
                status.classList.remove('d-none');
                window.setTimeout(() => status.classList.add('d-none'), 4000);
            }
        };

        tombol.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(sumber.value);
                tandai();
            } catch (error) {
                // Clipboard API butuh HTTPS; di HTTP biasa pakai cara lama lewat seleksi teks.
                sumber.classList.remove('visually-hidden');
                sumber.select();
                document.execCommand('copy');
                sumber.classList.add('visually-hidden');
                tandai();
            }
        });
    });
})();
