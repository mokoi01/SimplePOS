@extends('layouts.app')

@section('title', 'Diskon | SimplePOS')
@section('page-heading', 'Diskon')

@push('styles')
    @include('partials.datatable-styles')
@endpush

@section('content')
    <div class="space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold text-[#53677d]">Master data</p>
                <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.035em] text-[#173653] sm:text-[30px]">Diskon</h1>
                <p class="mt-1 text-sm text-[#53677d]">Kelola kode promo, tipe potongan, kuota, dan status aktif diskon.</p>
            </div>

            <button
                type="button"
                id="btn-open-create-discount"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md bg-[#163a63] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#1e4a7d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
            >
                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14" />
                    <path d="M12 5v14" />
                </svg>
                <span>Tambah Diskon</span>
            </button>
        </section>

        <div id="discount-feedback" class="hidden rounded-lg border px-4 py-3 text-sm font-medium" role="status"></div>

        <section class="simplepos-dt-wrap rounded-lg border border-[#dbe3ec] bg-white p-5 sm:p-6">
            <div class="mb-3 flex flex-col gap-3 border-b border-[#e7edf3] pb-3 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-[15px] font-semibold text-[#263e56]">Daftar Diskon</h2>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <div>
                        <label for="filter-discount-type" class="sr-only">Filter tipe</label>
                        <select id="filter-discount-type" class="h-11 rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                            <option value="">Semua Tipe</option>
                            <option value="percentage">Persentase (%)</option>
                            <option value="fixed">Harga (Rp)</option>
                        </select>
                    </div>

                    <div>
                        <label for="filter-discount-status" class="sr-only">Filter status</label>
                        <select id="filter-discount-status" class="h-11 rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                            <option value="">Semua Status</option>
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table id="discounts-table" class="w-full">
                    <thead>
                        <tr>
                            <th>Nama Diskon</th>
                            <th>Kode</th>
                            <th>Tipe</th>
                            <th class="text-end">Jumlah</th>
                            <th class="text-center">Quota</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Modal Tambah / Edit Diskon -->
    <div id="discount-form-modal" class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="discount-modal-title">
        <div class="fixed inset-0 bg-slate-900/45" data-close-modal="discount-form-modal"></div>

        <div class="relative z-10 my-auto max-h-[calc(100dvh-1.5rem)] w-full max-w-xl overflow-y-auto rounded-lg border border-[#dbe3ec] bg-white shadow-xl sm:max-h-[calc(100dvh-2rem)]">
            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-[#e7edf3] bg-white px-5 py-4 sm:px-6">
                <h2 id="discount-modal-title" class="text-base font-semibold text-[#263e56]">Tambah Diskon</h2>
                <button
                    type="button"
                    data-close-modal="discount-form-modal"
                    aria-label="Tutup modal"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-md text-lg text-[#53677d] transition-colors hover:bg-[#f3f7fb] active:bg-[#e9f1f9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                >
                    &times;
                </button>
            </div>

            <form id="discount-form" action="{{ route('discounts.store') }}" method="POST" class="space-y-5 p-5 sm:p-6">
                @csrf
                <input type="hidden" name="_method" id="discount-form-method" value="POST">
                <input type="hidden" name="_edit_id" id="discount-edit-id" value="{{ old('_edit_id') }}">

                <div id="discount-form-errors" class="hidden rounded-md border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700"></div>

                <div>
                    <label for="discount-name" class="mb-1.5 block text-xs font-semibold text-[#344d65]">Nama Diskon</label>
                    <input
                        id="discount-name"
                        name="name"
                        type="text"
                        required
                        value="{{ old('name') }}"
                        placeholder="Contoh: Promo Akhir Tahun"
                        class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                    >
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="discount-code" class="mb-1.5 block text-xs font-semibold text-[#344d65]">Kode Diskon</label>
                        <input
                            id="discount-code"
                            name="code"
                            type="text"
                            required
                            value="{{ old('code') }}"
                            placeholder="Contoh: HEMAT10"
                            class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 font-mono text-sm uppercase text-[#20354a] placeholder:font-sans placeholder:normal-case placeholder:text-[#7c90a5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                        >
                    </div>

                    <div>
                        <label for="discount-type" class="mb-1.5 block text-xs font-semibold text-[#344d65]">Tipe Diskon</label>
                        <select
                            id="discount-type"
                            name="type"
                            required
                            class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                        >
                            <option value="percentage" @selected(old('type', 'percentage') === 'percentage')>Persentase (%)</option>
                            <option value="fixed" @selected(old('type') === 'fixed')>Harga (Rp)</option>
                        </select>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="discount-value" class="mb-1.5 block text-xs font-semibold text-[#344d65]">Jumlah</label>
                        <div class="flex h-11 w-full overflow-hidden rounded-md border border-[#cbd7e3] bg-white focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-[#2b6da8]">
                            <span id="discount-value-prefix" class="inline-flex select-none items-center border-r border-[#cbd7e3] bg-[#f7f9fc] px-3 text-xs font-semibold text-[#53677d]">%</span>
                            <input
                                id="discount-value"
                                name="value"
                                type="text"
                                inputmode="numeric"
                                autocomplete="off"
                                required
                                value="{{ old('value') }}"
                                placeholder="0"
                                class="h-full w-full border-0 bg-transparent px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus:outline-none"
                            >
                        </div>
                        <p id="discount-value-hint" class="mt-1 text-[11px] text-[#7c90a5]">Maksimal 100 untuk persentase.</p>
                    </div>

                    <div>
                        <label for="discount-quota" class="mb-1.5 block text-xs font-semibold text-[#344d65]">Quota</label>
                        <input
                            id="discount-quota"
                            name="quota"
                            type="number"
                            min="0"
                            step="1"
                            required
                            value="{{ old('quota', 0) }}"
                            placeholder="0"
                            class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                        >
                    </div>

                    <div>
                        <label for="discount-status" class="mb-1.5 block text-xs font-semibold text-[#344d65]">Status</label>
                        <select
                            id="discount-status"
                            name="status"
                            required
                            class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                        >
                            <option value="active" @selected(old('status', 'active') === 'active')>Aktif</option>
                            <option value="inactive" @selected(old('status') === 'inactive')>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-col gap-2 border-t border-[#e7edf3] pt-5 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        data-close-modal="discount-form-modal"
                        class="inline-flex min-h-11 items-center justify-center rounded-md border border-[#cbd7e3] bg-white px-4 text-xs font-semibold text-[#53677d] transition-colors hover:bg-[#f3f7fb] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        id="discount-submit-btn"
                        class="inline-flex min-h-11 items-center justify-center rounded-md bg-[#163a63] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#1e4a7d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                    >
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus Diskon -->
    <div id="discount-delete-modal" class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="discount-delete-title">
        <div class="fixed inset-0 bg-slate-900/45" data-close-modal="discount-delete-modal"></div>

        <div class="relative z-10 my-auto w-full max-w-lg rounded-lg border border-[#dbe3ec] bg-white p-5 shadow-xl sm:p-6">
            <h2 id="discount-delete-title" class="text-base font-semibold text-[#263e56]">Hapus Diskon</h2>
            <p class="mt-3 text-sm leading-6 text-[#53677d]">
                Apakah kamu yakin ingin menghapus diskon <strong id="delete-discount-name" class="text-[#20354a]"></strong>?
            </p>

            <form id="discount-delete-form" action="#" method="POST" class="mt-6 flex flex-col gap-2 border-t border-[#e7edf3] pt-5 sm:flex-row sm:justify-end">
                @csrf
                @method('DELETE')
                <button
                    type="button"
                    data-close-modal="discount-delete-modal"
                    class="inline-flex min-h-11 items-center justify-center rounded-md border border-[#cbd7e3] bg-white px-4 text-xs font-semibold text-[#53677d] transition-colors hover:bg-[#f3f7fb] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="inline-flex min-h-11 items-center justify-center rounded-md bg-[#b91c1c] px-4 text-xs font-semibold text-white transition-colors hover:bg-red-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700"
                >
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const indexUrl = @json(route('discounts.index'));
            const storeUrl = @json(route('discounts.store'));
            const updateUrlTpl = @json(route('discounts.update', ':id'));
            const destroyUrlTpl = @json(route('discounts.destroy', ':id'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
                || @json(csrf_token());

            const feedbackEl = document.getElementById('discount-feedback');
            const formErrorsEl = document.getElementById('discount-form-errors');
            const typeFilter = document.getElementById('filter-discount-type');
            const statusFilter = document.getElementById('filter-discount-status');

            const formModal = document.getElementById('discount-form-modal');
            const deleteModal = document.getElementById('discount-delete-modal');
            const form = document.getElementById('discount-form');
            const deleteForm = document.getElementById('discount-delete-form');
            const modalTitle = document.getElementById('discount-modal-title');
            const submitBtn = document.getElementById('discount-submit-btn');
            const methodInput = document.getElementById('discount-form-method');
            const editIdInput = document.getElementById('discount-edit-id');

            const nameInput = document.getElementById('discount-name');
            const codeInput = document.getElementById('discount-code');
            const typeInput = document.getElementById('discount-type');
            const valueInput = document.getElementById('discount-value');
            const valuePrefix = document.getElementById('discount-value-prefix');
            const valueHint = document.getElementById('discount-value-hint');
            const quotaInput = document.getElementById('discount-quota');
            const statusInput = document.getElementById('discount-status');
            const deleteNameText = document.getElementById('delete-discount-name');

            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
            }[c]));

            const digitsOnly = (v) => String(v ?? '').replace(/\D+/g, '');

            function formatRupiahInput(raw) {
                const clean = digitsOnly(raw);
                if (!clean) return '';
                return Number(clean).toLocaleString('id-ID');
            }

            function showFeedback(message, isError = false) {
                feedbackEl.textContent = message;
                feedbackEl.className = isError
                    ? 'rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700'
                    : 'rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800';
            }

            function clearFormErrors() {
                formErrorsEl.innerHTML = '';
                formErrorsEl.classList.add('hidden');
            }

            function showFormErrors(errors) {
                const messages = Object.values(errors || {}).flat();
                if (!messages.length) return;
                formErrorsEl.innerHTML = messages.map((m) => `<div>${esc(m)}</div>`).join('');
                formErrorsEl.classList.remove('hidden');
            }

            function syncValueField() {
                const isPct = typeInput.value === 'percentage';
                valuePrefix.textContent = isPct ? '%' : 'Rp';
                valueHint.textContent = isPct ? 'Maksimal 100 untuk persentase.' : 'Nominal potongan dalam Rupiah.';

                if (isPct) {
                    const num = digitsOnly(valueInput.value);
                    valueInput.value = num ? String(Math.min(Number(num), 100)) : '';
                } else {
                    valueInput.value = formatRupiahInput(valueInput.value);
                }
            }

            valueInput.addEventListener('input', () => {
                if (typeInput.value === 'fixed') {
                    valueInput.value = formatRupiahInput(valueInput.value);
                } else {
                    const num = digitsOnly(valueInput.value);
                    valueInput.value = num ? String(Math.min(Number(num), 100)) : '';
                }
            });

            typeInput.addEventListener('change', syncValueField);
            codeInput.addEventListener('input', () => {
                codeInput.value = codeInput.value.toUpperCase();
            });

            const table = new DataTable('#discounts-table', {
                processing: true,
                serverSide: true,
                order: [],
                ajax: {
                    url: indexUrl,
                    data: (d) => {
                        d.type = typeFilter.value;
                        d.status = statusFilter.value;
                    },
                },
                layout: {
                    topStart: 'pageLength',
                    topEnd: 'search',
                    bottomStart: 'info',
                    bottomEnd: 'paging',
                },
                columns: [
                    { data: 'name', render: (d) => `<span class="font-semibold text-[#20354a]">${esc(d)}</span>` },
                    { data: 'code', render: (d) => `<span class="rounded bg-[#f3f7fb] px-2 py-0.5 font-mono text-[11px] font-semibold text-[#163a63]">${esc(d)}</span>` },
                    {
                        data: 'type',
                        render: (d) => d === 'percentage'
                            ? '<span class="rounded bg-[#eef4fa] px-2 py-0.5 text-[11px] font-medium text-[#163a63]">Persentase</span>'
                            : '<span class="rounded bg-[#f3f6fa] px-2 py-0.5 text-[11px] font-medium text-[#344d65]">Harga</span>',
                    },
                    { data: 'value', className: 'text-end font-medium' },
                    {
                        data: 'quota',
                        className: 'text-center',
                        render: (d) => Number(d) <= 0
                            ? '<span class="rounded border border-amber-300 bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-800">Habis</span>'
                            : `<span class="font-medium text-[#20354a]">${esc(d)}</span>`,
                    },
                    {
                        data: 'status',
                        className: 'text-center',
                        render: (d) => d === 'active'
                            ? '<span class="rounded bg-green-50 px-2 py-0.5 text-[11px] font-semibold text-green-700">Aktif</span>'
                            : '<span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-[#53677d]">Nonaktif</span>',
                    },
                    {
                        data: 'action',
                        orderable: false,
                        searchable: false,
                        className: 'text-end',
                        render: (_, __, r) => `
                            <div class="inline-flex gap-2">
                                <button type="button"
                                    class="btn-edit-discount rounded-md border border-[#cbd7e3] px-3 py-1 text-xs font-semibold text-[#53677d] hover:bg-[#f3f7fb]"
                                    data-id="${esc(r.id)}"
                                    data-name="${esc(r.name)}"
                                    data-code="${esc(r.code)}"
                                    data-type="${esc(r.type)}"
                                    data-raw-value="${esc(r.raw_value)}"
                                    data-quota="${esc(r.quota)}"
                                    data-status="${esc(r.status)}">Edit</button>
                                <button type="button"
                                    class="btn-delete-discount rounded-md border border-red-300 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50"
                                    data-id="${esc(r.id)}"
                                    data-name="${esc(r.name)}">Hapus</button>
                            </div>`,
                    },
                ],
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                    infoEmpty: 'Tidak ada data',
                    infoFiltered: '(disaring dari _MAX_ data)',
                    zeroRecords: 'Data tidak ditemukan',
                    emptyTable: 'Belum ada diskon',
                    paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' },
                },
            });

            typeFilter?.addEventListener('change', () => table.ajax.reload());
            statusFilter?.addEventListener('change', () => table.ajax.reload());

            function openModal(modal) {
                modal?.classList.remove('hidden');
                modal?.classList.add('flex');
            }

            function closeModal(modal) {
                modal?.classList.add('hidden');
                modal?.classList.remove('flex');
            }

            function setCreateMode() {
                clearFormErrors();
                modalTitle.textContent = 'Tambah Diskon';
                submitBtn.textContent = 'Simpan';
                form.action = storeUrl;
                methodInput.value = 'POST';
                editIdInput.value = '';
            }

            function setEditMode(id) {
                clearFormErrors();
                modalTitle.textContent = 'Edit Diskon';
                submitBtn.textContent = 'Simpan Perubahan';
                form.action = updateUrlTpl.replace(':id', id);
                methodInput.value = 'PUT';
                editIdInput.value = id;
            }

            document.querySelectorAll('[data-close-modal]').forEach((el) => {
                el.addEventListener('click', () => closeModal(document.getElementById(el.dataset.closeModal)));
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeModal(formModal);
                    closeModal(deleteModal);
                }
            });

            document.getElementById('btn-open-create-discount')?.addEventListener('click', () => {
                setCreateMode();
                form.reset();
                typeInput.value = 'percentage';
                statusInput.value = 'active';
                quotaInput.value = '0';
                valueInput.value = '';
                syncValueField();
                openModal(formModal);
                nameInput.focus();
            });

            document.querySelector('#discounts-table tbody')?.addEventListener('click', (e) => {
                const editBtn = e.target.closest('.btn-edit-discount');
                if (editBtn) {
                    setEditMode(editBtn.dataset.id);
                    nameInput.value = editBtn.dataset.name || '';
                    codeInput.value = (editBtn.dataset.code || '').toUpperCase();
                    typeInput.value = editBtn.dataset.type || 'percentage';
                    const rawVal = editBtn.dataset.rawValue ?? '';
                    valueInput.value = typeInput.value === 'fixed'
                        ? formatRupiahInput(rawVal)
                        : rawVal;
                    quotaInput.value = editBtn.dataset.quota || '0';
                    statusInput.value = editBtn.dataset.status || 'active';
                    syncValueField();
                    openModal(formModal);
                    nameInput.focus();
                    return;
                }

                const deleteBtn = e.target.closest('.btn-delete-discount');
                if (deleteBtn) {
                    deleteForm.action = destroyUrlTpl.replace(':id', deleteBtn.dataset.id);
                    deleteNameText.textContent = deleteBtn.dataset.name || '';
                    openModal(deleteModal);
                }
            });

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                clearFormErrors();
                submitBtn.disabled = true;

                const formData = new FormData(form);
                if (typeInput.value === 'fixed') {
                    formData.set('value', digitsOnly(valueInput.value));
                }

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });

                    const data = await response.json();
                    if (response.status === 422) {
                        showFormErrors(data.errors);
                        return;
                    }
                    if (!response.ok) {
                        showFeedback(data.message || 'Gagal menyimpan diskon.', true);
                        return;
                    }

                    closeModal(formModal);
                    table.ajax.reload(null, false);
                    showFeedback(data.message || 'Data diskon tersimpan.');
                } catch {
                    showFeedback('Terjadi kesalahan jaringan saat menyimpan diskon.', true);
                } finally {
                    submitBtn.disabled = false;
                }
            });

            deleteForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = deleteForm.querySelector('button[type="submit"]');
                btn.disabled = true;

                try {
                    const response = await fetch(deleteForm.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: new FormData(deleteForm),
                    });

                    const data = await response.json();
                    closeModal(deleteModal);

                    if (!response.ok) {
                        showFeedback(data.message || 'Gagal menghapus diskon.', true);
                        return;
                    }

                    table.ajax.reload(null, false);
                    showFeedback(data.message || 'Diskon berhasil dihapus.');
                } catch {
                    closeModal(deleteModal);
                    showFeedback('Terjadi kesalahan jaringan saat menghapus diskon.', true);
                } finally {
                    btn.disabled = false;
                }
            });

            syncValueField();

            @if ($errors->any())
                const oldEditId = @json(old('_edit_id'));
                oldEditId ? setEditMode(oldEditId) : setCreateMode();
                showFormErrors(@json($errors->toArray()));
                syncValueField();
                openModal(formModal);
            @endif
        });
    </script>
@endpush