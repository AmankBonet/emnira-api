'use strict';

(() => {
    const modal = document.getElementById('patientModal');
    const form = document.getElementById('patientForm');
    const errorBox = document.getElementById('patientErrors');
    const stateElement = document.getElementById('patientFormState');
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
        'id_faskes_tujuan'
    ];
    let pendingState = stateElement ? JSON.parse(stateElement.textContent) : null;

    const today = () => {
        const now = new Date();

        // Tanggal lokal dibaca lewat UTC agar tidak bergeser karena zona waktu.
        return new Date(Date.UTC(now.getFullYear(), now.getMonth(), now.getDate()))
            .toISOString()
            .slice(0, 10);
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

        togglePenjamin();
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
