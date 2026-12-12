'use strict';

(() => {
    const DAY_MS = 24 * 60 * 60 * 1000;

    const modal = document.getElementById('patientModal');
    const form = document.getElementById('patientForm');
    const errorBox = document.getElementById('patientErrors');
    const stateElement = document.getElementById('patientFormState');
    const usiaHelp = document.getElementById('usiaHelp');
    const durasiKehamilan = Number(form.dataset.durasiKehamilan || 280);
    const fields = [
        'id_kunjungan',
        'no_rm',
        'nama',
        'nik',
        'penjamin',
        'penjamin_keterangan',
        'alamat',
        'tgl_lahir',
        'tgl_reg',
        'lokasi',
        'id_faskes_perujuk',
        'id_faskes_tujuan',
        'hpht',
        'tgl_usg',
        'usg_minggu',
        'usg_hari'
    ];
    let pendingState = stateElement ? JSON.parse(stateElement.textContent) : null;

    // Tanggal diolah dalam UTC agar selisih hari tidak bergeser karena zona waktu.
    const parseDate = (value) => {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value || '')) {
            return null;
        }

        const [year, month, day] = value.split('-').map(Number);
        const time = Date.UTC(year, month - 1, day);

        return Number.isNaN(time) ? null : time;
    };

    const formatDate = (time) => new Date(time).toISOString().slice(0, 10);

    const today = () => {
        const now = new Date();

        return formatDate(Date.UTC(now.getFullYear(), now.getMonth(), now.getDate()));
    };

    const dasarUsg = () => form.elements.dasar_usia_kehamilan.value === 'usg';

    // Perhitungan ini hanya pratinjau; nilai yang disimpan dihitung ulang oleh server
    // (Rm::calculate_pregnancy) dengan rumus yang sama.
    const updatePregnancy = () => {
        const reference = parseDate(form.elements.tgl_reg.value) ?? parseDate(today());

        form.elements.hpl.value = '';
        form.elements.usia_kehamilan.value = '';
        usiaHelp.textContent = 'Otomatis per tanggal registrasi.';
        usiaHelp.classList.remove('text-danger');

        // Hari kehamilan pada titik acuan: HPHT = hari ke-0, USG = usia menurut USG.
        let acuan = parseDate(form.elements.hpht.value);
        let hariAcuan = 0;

        if (dasarUsg()) {
            const minggu = parseInt(form.elements.usg_minggu.value, 10);
            acuan = parseDate(form.elements.tgl_usg.value);
            hariAcuan = Number.isNaN(minggu) ? NaN : minggu * 7 + (parseInt(form.elements.usg_hari.value, 10) || 0);

            if (acuan === null || Number.isNaN(hariAcuan)) {
                return;
            }
        }

        if (acuan === null) {
            return;
        }

        form.elements.hpl.value = formatDate(acuan + (durasiKehamilan - hariAcuan) * DAY_MS);

        const days = hariAcuan + Math.round((reference - acuan) / DAY_MS);
        if (reference < acuan) {
            usiaHelp.textContent = dasarUsg()
                ? 'Tanggal USG tidak boleh melebihi tanggal registrasi.'
                : 'HPHT tidak boleh melebihi tanggal registrasi.';
            usiaHelp.classList.add('text-danger');

            return;
        }

        form.elements.usia_kehamilan.value = `${Math.floor(days / 7)} minggu ${days % 7} hari`;

        const sisa = durasiKehamilan - days;
        usiaHelp.textContent = sisa >= 0
            ? `${sisa} hari menuju HPL.`
            : `Melewati HPL ${-sisa} hari.`;
    };

    const showErrors = (errors) => {
        errorBox.replaceChildren();
        errorBox.classList.toggle('d-none', !errors.length);

        if (!errors.length) {
            return;
        }

        const list = document.createElement('ul');
        list.className = 'mb-0';
        errors.forEach((message) => {
            const item = document.createElement('li');
            item.textContent = message;
            list.append(item);
        });
        errorBox.append(list);
    };

    // Isian USG hanya tampil bila USG dipilih sebagai dasar, agar form HPHT tetap ringkas.
    const toggleUsg = () => {
        form.querySelectorAll('[data-usg-field]').forEach((element) => {
            element.hidden = !dasarUsg();
        });
    };

    ['hpht', 'tgl_reg', 'tgl_usg', 'usg_minggu', 'usg_hari'].forEach((name) => {
        form.elements[name].addEventListener('input', updatePregnancy);
    });

    form.querySelectorAll('[name="dasar_usia_kehamilan"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            toggleUsg();
            updatePregnancy();
        });
    });

    // Nama penjamin hanya diminta bila penjamin "Lainnya".
    const keteranganGroup = document.getElementById('penjaminKeteranganGroup');

    const togglePenjamin = () => {
        const lainnya = form.elements.penjamin.value === 'lainnya';

        keteranganGroup.classList.toggle('d-none', !lainnya);
        form.elements.penjamin_keterangan.required = lainnya;
    };

    form.elements.penjamin.addEventListener('change', togglePenjamin);

    // NIK hanya angka; karakter lain (spasi, titik dari salinan) dibuang saat diketik.
    form.elements.nik.addEventListener('input', (event) => {
        event.target.value = event.target.value.replace(/\D/g, '').slice(0, 16);
    });

    modal.addEventListener('show.bs.modal', (event) => {
        form.reset();

        const state = pendingState;
        pendingState = null;

        const source = event.relatedTarget?.dataset.patient;
        const data = state ? state.data : (source ? JSON.parse(source) : {});
        const editing = Number(data.id_kunjungan || 0) > 0;

        fields.forEach((field) => {
            const element = form.elements[field];

            // Faskes perujuk non-admin dikunci ke faskes user dan tidak boleh ditimpa data lama.
            if (element.dataset && element.dataset.locked === '1') {
                return;
            }

            element.value = data[field] ?? (field === 'id_kunjungan' ? '0' : '');
        });

        // Pasien baru umumnya didaftarkan pada hari yang sama.
        if (!editing && !state) {
            form.elements.tgl_reg.value = today();
        }

        // RadioNodeList: mengisi value memilih radio yang cocok.
        form.elements.dasar_usia_kehamilan.value = data.dasar_usia_kehamilan || 'hpht';

        togglePenjamin();
        toggleUsg();
        updatePregnancy();
        document.getElementById('patientModalTitle').textContent = editing ? 'Edit pasien' : 'Tambah pasien';
        showErrors(state?.errors ?? []);
    });

    modal.addEventListener('shown.bs.modal', () => form.elements.no_rm.focus());

    if (pendingState) {
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }
})();

// Modal nonaktifkan pasien (khusus administrator): form diarahkan ke kunjungan dari tombol pemicu.
(() => {
    const modal = document.getElementById('nonaktifModal');
    if (!modal) {
        return;
    }

    const form = document.getElementById('nonaktifForm');

    modal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;
        if (!trigger) {
            return;
        }

        form.action = trigger.dataset.action;
        form.elements.alasan.value = '';
        modal.querySelector('[data-nonaktif-nama]').textContent = trigger.dataset.nama || '—';
        modal.querySelector('[data-nonaktif-status]').textContent = trigger.dataset.status || '—';
    });

    modal.addEventListener('shown.bs.modal', () => form.elements.alasan.focus());
})();
