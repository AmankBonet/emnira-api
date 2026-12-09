'use strict';

(() => {
    const modal = document.getElementById('bayiModal');
    if (!modal) {
        return;
    }

    const form = document.getElementById('bayiForm');
    const errorBox = document.getElementById('bayiErrors');
    const stateElement = document.getElementById('bayiFormState');
    const ibuSelect = form.elements.id_kunjungan_ibu;
    const namaIbu = form.elements.nama_ibu;
    const wajibManual = form.querySelector('[data-wajib-manual]');
    const fields = [
        'id_kunjungan',
        'no_rm',
        'nama',
        'nik',
        'penjamin',
        'penjamin_keterangan',
        'jenis_kelamin',
        'waktu_lahir',
        'alamat',
        'tgl_reg',
        'lokasi',
        'id_faskes_perujuk',
        'id_faskes_tujuan',
        'id_kunjungan_ibu',
        'nama_ibu',
        'nik_ibu',
        'nama_ayah',
        'bayi_ke',
        'jumlah_bayi'
    ];
    const romawi = ['I', 'II', 'III', 'IV', 'V'];
    let pendingState = stateElement ? JSON.parse(stateElement.textContent) : null;

    const today = () => {
        const now = new Date();
        const pad = (angka) => String(angka).padStart(2, '0');

        return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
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
    const keteranganGroup = document.getElementById('bayiPenjaminKeteranganGroup');

    const togglePenjamin = () => {
        const lainnya = form.elements.penjamin.value === 'lainnya';

        keteranganGroup.classList.toggle('d-none', !lainnya);
        form.elements.penjamin_keterangan.required = lainnya;
    };

    form.elements.penjamin.addEventListener('change', togglePenjamin);

    // NIK hanya angka; karakter lain (spasi, titik dari salinan) dibuang saat diketik.
    [form.elements.nik, form.elements.nik_ibu].forEach((input) => {
        input.addEventListener('input', () => {
            input.value = input.value.replace(/\D/g, '').slice(0, 16);
        });
    });

    // Ibu tertaut: nama ibu dikunci mengikuti rekam medis ibu; alamat diisi bila masih kosong.
    const syncIbu = (isiAlamat) => {
        const option = ibuSelect.selectedOptions[0];
        const tertaut = ibuSelect.value !== '' && option;

        namaIbu.readOnly = Boolean(tertaut);
        namaIbu.required = !tertaut;
        wajibManual.hidden = Boolean(tertaut);

        if (!tertaut) {
            return;
        }

        namaIbu.value = option.dataset.nama || '';

        if (!isiAlamat) {
            return;
        }

        if (form.elements.alamat.value.trim() === '') {
            form.elements.alamat.value = option.dataset.alamat || '';
        }

        if (form.elements.nik_ibu.value.trim() === '') {
            form.elements.nik_ibu.value = option.dataset.nik || '';
        }

        // Bayi baru lahir umumnya masih ditanggung penjamin ibu; petugas tetap dapat mengubahnya.
        if (form.elements.penjamin.value === '' && option.dataset.penjamin) {
            form.elements.penjamin.value = option.dataset.penjamin;
            form.elements.penjamin_keterangan.value = option.dataset.penjaminKeterangan || '';
            togglePenjamin();
        }
    };

    ibuSelect.addEventListener('change', () => syncIbu(true));

    // "By. Ny. Sari" dari nama ibu; awalan "Ny." pada nama ibu tidak diulang. Bayi kembar diberi I, II, dst.
    document.getElementById('bayiNamaIbu').addEventListener('click', () => {
        const nama = namaIbu.value.trim().replace(/^(ny\.?|nyonya)\s+/i, '');

        if (nama === '') {
            namaIbu.focus();
            showErrors(['Isi atau tautkan nama ibu terlebih dahulu.']);

            return;
        }

        const jumlah = parseInt(form.elements.jumlah_bayi.value, 10) || 1;
        const urutan = parseInt(form.elements.bayi_ke.value, 10) || 1;
        const akhiran = jumlah > 1 && romawi[urutan - 1] ? ` ${romawi[urutan - 1]}` : '';

        form.elements.nama.value = `By. Ny. ${nama}${akhiran}`;
        showErrors([]);
    });

    modal.addEventListener('show.bs.modal', (event) => {
        form.reset();

        const state = pendingState;
        pendingState = null;

        const source = event.relatedTarget?.dataset.bayi;
        const data = state ? state.data : (source ? JSON.parse(source) : {});
        const editing = Number(data.id_kunjungan || 0) > 0;

        fields.forEach((field) => {
            const element = form.elements[field];

            // Faskes perujuk untuk user non-admin dikunci pada faskes user.
            if (!element || element.dataset?.locked === '1') {
                return;
            }

            element.value = data[field] ?? (field === 'id_kunjungan' ? '0' : '');
        });

        if (!editing && !state) {
            form.elements.tgl_reg.value = today();
            form.elements.bayi_ke.value = '1';
            form.elements.jumlah_bayi.value = '1';
        }

        syncIbu(false);
        togglePenjamin();
        document.getElementById('bayiModalTitle').textContent = editing ? 'Edit identitas bayi' : 'Tambah bayi baru lahir';
        showErrors(state?.errors ?? []);
    });

    modal.addEventListener('shown.bs.modal', () => {
        (ibuSelect.value === '' ? ibuSelect : form.elements.no_rm).focus();
    });

    if (pendingState) {
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }
})();
