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

                <div>
                    <label for="discount-name" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                        Nama Diskon
                    </label>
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
                        <label for="discount-code" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                            Kode Diskon
                        </label>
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
                        <label for="discount-type" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                            Tipe Diskon
                        </label>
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
                        <label for="discount-amount" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                            Jumlah
                        </label>
                        <div class="flex h-11 w-full overflow-hidden rounded-md border border-[#cbd7e3] bg-white focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-[#2b6da8]">
                            <span
                                id="discount-amount-prefix"
                                class="inline-flex select-none items-center border-r border-[#cbd7e3] bg-[#f7f9fc] px-3 text-xs font-semibold text-[#53677d]"
                            >
                                %
                            </span>
                            <input
                                id="discount-amount"
                                name="amount"
                                type="number"
                                min="0"
                                step="1"
                                required
                                value="{{ old('amount') }}"
                                placeholder="0"
                                class="h-full w-full border-0 bg-transparent px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus:outline-none"
                            >
                        </div>
                        <p id="discount-amount-hint" class="mt-1 text-[11px] text-[#7c90a5]">Maksimal 100 untuk persentase.</p>
                    </div>

                    <div>
                        <label for="discount-quota" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                            Quota
                        </label>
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
                        <label for="discount-status" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                            Status
                        </label>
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
                        class="inline-flex min-h-11 items-center justify-center rounded-md border border-[#cbd7e3] bg-white px-4 text-xs font-semibold text-[#53677d] transition-colors hover:bg-[#f3f7fb] active:bg-[#e9f1f9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        id="discount-submit-btn"
                        class="inline-flex min-h-11 items-center justify-center rounded-md bg-[#163a63] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#1e4a7d] active:bg-[#102d4d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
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
                    class="inline-flex min-h-11 items-center justify-center rounded-md border border-[#cbd7e3] bg-white px-4 text-xs font-semibold text-[#53677d] transition-colors hover:bg-[#f3f7fb] active:bg-[#e9f1f9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="inline-flex min-h-11 items-center justify-center rounded-md bg-[#b91c1c] px-4 text-xs font-semibold text-white transition-colors hover:bg-red-800 active:bg-red-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700"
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
            const storeUrl = @json(route('discounts.store'));
            const updateUrlTpl = @json(route('discounts.update', ':id'));
            const destroyUrlTpl = @json(route('discounts.destroy', ':id'));
            const useBackendApi = false; // Ubah ke true saat backend CRUD siap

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
            const amountInput = document.getElementById('discount-amount');
            const amountPrefix = document.getElementById('discount-amount-prefix');
            const amountHint = document.getElementById('discount-amount-hint');
            const quotaInput = document.getElementById('discount-quota');
            const statusInput = document.getElementById('discount-status');
            const deleteNameText = document.getElementById('delete-discount-name');

            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
            }[c]));

            const formatAmount = (type, amount) => type === 'percentage'
                ? `${esc(amount)}%`
                : 'Rp ' + Number(amount || 0).toLocaleString('id-ID');

            let dummyRows = [
                { id: 1, name: 'Promo Awal Tahun', code: 'NEWYEAR26', type: 'percentage', amount: 10, quota: 25, status: 'active' },
                { id: 2, name: 'Potongan Belanja', code: 'HEMAT15K', type: 'fixed', amount: 15000, quota: 0, status: 'inactive' },
            ];
            let pendingDeleteId = null;

            function syncAmountField() {
                const isPct = typeInput.value === 'percentage';
                amountPrefix.textContent = isPct ? '%' : 'Rp';
                amountInput.max = isPct ? '100' : '';
                amountHint.textContent = isPct ? 'Maksimal 100 untuk persentase.' : 'Nominal potongan dalam Rupiah.';
            }
            typeInput.addEventListener('change', syncAmountField);
            codeInput.addEventListener('input', () => {
                codeInput.value = codeInput.value.toUpperCase();
            });

            const table = new DataTable('#discounts-table', {
                data: useBackendApi ? [] : dummyRows,
                order: [],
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
                    { data: null, className: 'text-end font-medium', render: (r) => formatAmount(r.type, r.amount) },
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
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: 'text-end',
                        render: (r) => `
                            <div class="inline-flex gap-2">
                                <button type="button"
                                    class="btn-edit-discount rounded-md border border-[#cbd7e3] px-3 py-1 text-xs font-semibold text-[#53677d] hover:bg-[#f3f7fb]"
                                    data-id="${esc(r.id)}"
                                    data-name="${esc(r.name)}"
                                    data-code="${esc(r.code)}"
                                    data-type="${esc(r.type)}"
                                    data-amount="${esc(r.amount)}"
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

            function applyFilter() {
                if (useBackendApi) {
                    table.ajax.reload();
                    return;
                }
                const t = typeFilter.value;
                const s = statusFilter.value;
                const rows = dummyRows.filter((r) => (!t || r.type === t) && (!s || r.status === s));
                table.clear().rows.add(rows).draw();
            }

            typeFilter?.addEventListener('change', applyFilter);
            statusFilter?.addEventListener('change', applyFilter);

            function openModal(modal) {
                modal?.classList.remove('hidden');
                modal?.classList.add('flex');
            }

            function closeModal(modal) {
                modal?.classList.add('hidden');
                modal?.classList.remove('flex');
            }

            function setCreateMode() {
                modalTitle.textContent = 'Tambah Diskon';
                submitBtn.textContent = 'Simpan';
                form.action = storeUrl;
                methodInput.value = 'POST';
                editIdInput.value = '';
            }

            function setEditMode(id) {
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
                syncAmountField();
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
                    amountInput.value = editBtn.dataset.amount || '';
                    quotaInput.value = editBtn.dataset.quota || '0';
                    statusInput.value = editBtn.dataset.status || 'active';
                    syncAmountField();
                    openModal(formModal);
                    nameInput.focus();
                    return;
                }

                const deleteBtn = e.target.closest('.btn-delete-discount');
                if (deleteBtn) {
                    pendingDeleteId = Number(deleteBtn.dataset.id);
                    deleteForm.action = destroyUrlTpl.replace(':id', deleteBtn.dataset.id);
                    deleteNameText.textContent = deleteBtn.dataset.name || '';
                    openModal(deleteModal);
                }
            });

            // Simulasi submit UI saja selama backend belum aktif
            form.addEventListener('submit', (e) => {
                if (useBackendApi) return;
                e.preventDefault();

                const payload = {
                    name: nameInput.value.trim(),
                    code: codeInput.value.trim().toUpperCase(),
                    type: typeInput.value,
                    amount: Number(amountInput.value || 0),
                    quota: Number(quotaInput.value || 0),
                    status: statusInput.value,
                };

                if (editIdInput.value) {
                    const id = Number(editIdInput.value);
                    dummyRows = dummyRows.map((r) => (r.id === id ? { ...r, ...payload } : r));
                } else {
                    const nextId = dummyRows.reduce((max, r) => Math.max(max, r.id), 0) + 1;
                    dummyRows.push({ id: nextId, ...payload });
                }

                applyFilter();
                closeModal(formModal);
            });

            deleteForm.addEventListener('submit', (e) => {
                if (useBackendApi) return;
                e.preventDefault();

                dummyRows = dummyRows.filter((r) => r.id !== pendingDeleteId);
                pendingDeleteId = null;
                applyFilter();
                closeModal(deleteModal);
            });

            @if ($errors->any())
                const oldEditId = @json(old('_edit_id'));
                oldEditId ? setEditMode(oldEditId) : setCreateMode();
                syncAmountField();
                openModal(formModal);
            @endif
        });
    </script>
@endpush