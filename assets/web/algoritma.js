'use strict';

(() => {
    const area = document.getElementById('baganArea');
    if (!area) {
        return;
    }

    const gambar = document.getElementById('baganGambar');
    const ukuran = document.getElementById('baganUkuran');
    const tombol = document.querySelectorAll('[data-zoom]');
    const rasio = gambar.getAttribute('height') / gambar.getAttribute('width');
    const ZOOM_MAKS = 4;
    const LANGKAH = 1.25;
    let zoom = 1;

    // Zoom 1 = selebar area; batas bawah = seluruh halaman terlihat tanpa digulir.
    const zoomUtuh = () => Math.min(1, area.clientHeight / (area.clientWidth * rasio));

    const aturZoom = (nilai) => {
        const min = zoomUtuh();
        const lebarLama = gambar.offsetWidth;

        // Titik tengah layar dipertahankan agar bagian yang sedang dibaca tidak hilang.
        const tengahX = area.scrollLeft + area.clientWidth / 2 - gambar.offsetLeft;
        const tengahY = area.scrollTop + area.clientHeight / 2;

        zoom = Math.min(ZOOM_MAKS, Math.max(min, nilai));
        gambar.style.width = `${zoom * 100}%`;

        const skala = gambar.offsetWidth / lebarLama;
        area.scrollLeft = tengahX * skala - area.clientWidth / 2;
        area.scrollTop = tengahY * skala - area.clientHeight / 2;

        ukuran.textContent = `${Math.round(zoom * 100)}%`;
        tombol.forEach((item) => {
            item.disabled = (item.dataset.zoom === 'kecil' && zoom <= min)
                || (item.dataset.zoom === 'besar' && zoom >= ZOOM_MAKS);
        });
    };

    const aksi = {
        kecil: () => aturZoom(zoom / LANGKAH),
        besar: () => aturZoom(zoom * LANGKAH),
        lebar: () => aturZoom(1),
        utuh: () => aturZoom(zoomUtuh())
    };

    tombol.forEach((item) => {
        item.addEventListener('click', aksi[item.dataset.zoom]);
    });

    // Geser dengan mouse; layar sentuh sudah dapat menggeser area secara bawaan.
    let awal = null;

    area.addEventListener('pointerdown', (event) => {
        if (event.pointerType !== 'mouse' || event.button !== 0 || event.target !== gambar) {
            return;
        }

        awal = {
            x: event.clientX + area.scrollLeft,
            y: event.clientY + area.scrollTop
        };
        area.setPointerCapture(event.pointerId);
        area.classList.add('is-geser');
    });

    area.addEventListener('pointermove', (event) => {
        if (awal) {
            area.scrollLeft = awal.x - event.clientX;
            area.scrollTop = awal.y - event.clientY;
        }
    });

    area.addEventListener('lostpointercapture', () => {
        awal = null;
        area.classList.remove('is-geser');
    });

    window.addEventListener('resize', () => aturZoom(zoom));

    aturZoom(1);
    area.scrollTo(0, 0);
})();
