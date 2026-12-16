@extends('layouts.app')

@section('title', 'Kategori | SimplePOS')
@section('page-heading', 'Kategori')

@push('styles')
    @include('partials.datatable-styles')
@endpush

@section('content')
    <div class="space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold text-[#53677d]">Master data</p>
                <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.035em] text-[#173653] sm:text-[30px]">Kategori</h1>
                <p class="mt-1 text-sm text-[#53677d]">Kelola kelompok kategori untuk mengorganisasi produk toko.</p>
            </div>

            <button
                type="button"
                id="btn-open-create-category"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md bg-[#163a63] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#1e4a7d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
            >
                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14" />
                    <path d="M12 5v14" />
                </svg>
                <span>Tambah Kategori</span>
            </button>
        </section>

        <section class="simplepos-dt-wrap rounded-lg border border-[#dbe3ec] bg-white p-5 sm:p-6">
            <div class="mb-3 border-b border-[#e7edf3] pb-3">
                <h2 class="text-[15px] font-semibold text-[#263e56]">Daftar Kategori</h2>
            </div>

            <div class="overflow-x-auto">
                <table id="categories-table" class="w-full">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Kategori</th>
                            <th>Jumlah Produk</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Modal Tambah / Edit Kategori -->
    <div id="category-form-modal" class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="category-modal-title">
        <div class="fixed inset-0 bg-slate-900/45" data-close-modal="category-form-modal"></div>

        <div class="relative z-10 my-auto max-h-[calc(100dvh-1.5rem)] w-full max-w-lg overflow-y-auto rounded-lg border border-[#dbe3ec] bg-white shadow-xl sm:max-h-[calc(100dvh-2rem)]">
            <div class="sticky top-0 flex items-center justify-between border-b border-[#e7edf3] bg-white px-5 py-4 sm:px-6">
                <h2 id="category-modal-title" class="text-base font-semibold text-[#263e56]">Tambah Kategori</h2>
                <button type="button" data-close-modal="category-form-modal" aria-label="Tutup modal" class="inline-flex h-11 w-11 items-center justify-center rounded-md text-lg text-[#53677d] transition-colors hover:bg-[#f3f7fb] active:bg-[#e9f1f9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                    &times;
                </button>
            </div>

            <form id="category-form" action="{{ route('categories.store') }}" method="POST" class="space-y-5 p-5 sm:p-6">
                @csrf
                <input type="hidden" name="_method" id="category-form-method" value="POST">
                <input type="hidden" name="_edit_id" id="category-edit-id" value="{{ old('_edit_id') }}">

                <div>
                    <label for="category-name" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                        Nama Kategori <span class="text-[#b91c1c]">*</span>
                    </label>
                    <input
                        id="category-name"
                        name="name"
                        type="text"
                        required
                        value="{{ old('name') }}"
                        placeholder="Contoh: Makanan"
                        class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                    >
                </div>

                <div class="flex flex-col gap-2 border-t border-[#e7edf3] pt-5 sm:flex-row sm:justify-end">
                    <button type="button" data-close-modal="category-form-modal" class="inline-flex min-h-11 items-center justify-center rounded-md border border-[#cbd7e3] bg-white px-4 text-xs font-semibold text-[#53677d] transition-colors hover:bg-[#f3f7fb] active:bg-[#e9f1f9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                        Batal
                    </button>
                    <button type="submit" id="category-submit-btn" class="inline-flex min-h-11 items-center justify-center rounded-md bg-[#163a63] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#1e4a7d] active:bg-[#102d4d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus Kategori -->
    <div id="category-delete-modal" class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="category-delete-title">
        <div class="fixed inset-0 bg-slate-900/45" data-close-modal="category-delete-modal"></div>

        <div class="relative z-10 my-auto w-full max-w-lg rounded-lg border border-[#dbe3ec] bg-white p-5 shadow-xl sm:p-6">
            <h2 id="category-delete-title" class="text-base font-semibold text-[#263e56]">Hapus Kategori</h2>
            <p class="mt-3 text-sm leading-6 text-[#53677d]">
                Apakah kamu yakin ingin menghapus kategori <strong id="delete-category-name" class="text-[#20354a]"></strong>?
            </p>

            <form id="category-delete-form" action="#" method="POST" class="mt-6 flex flex-col gap-2 border-t border-[#e7edf3] pt-5 sm:flex-row sm:justify-end">
                @csrf
                @method('DELETE')
                <button type="button" data-close-modal="category-delete-modal" class="inline-flex min-h-11 items-center justify-center rounded-md border border-[#cbd7e3] bg-white px-4 text-xs font-semibold text-[#53677d] transition-colors hover:bg-[#f3f7fb] active:bg-[#e9f1f9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                    Batal
                </button>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-md bg-[#b91c1c] px-4 text-xs font-semibold text-white transition-colors hover:bg-red-800 active:bg-red-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700">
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
            const storeUrl = @json(route('categories.store'));
            const updateUrlTpl = @json(route('categories.update', ':id'));
            const destroyUrlTpl = @json(route('categories.destroy', ':id'));

            function esc(value) {
                return String(value ?? '').replace(/[&<>"']/g, (c) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
                }[c]));
            }

            new DataTable('#categories-table', {
                processing: true,
                serverSide: true,
                ajax: {
                    url: @json(route('categories.index')),
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                },
                order: [],
                layout: {
                    topStart: 'pageLength',
                    topEnd: 'search',
                    bottomStart: 'info',
                    bottomEnd: 'paging'
                },
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    {
                        data: 'name',
                        name: 'name',
                        render: (data) => `<span class="font-semibold text-[#20354a]">${esc(data)}</span>`
                    },
                    {
                        data: 'products_count',
                        name: 'products_count',
                        searchable: false,
                        render: (data) => `<span class="text-[#53677d]">${esc(data)} produk</span>`
                    },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: 'text-end',
                        render: (data, type, row) => `
                            <div class="inline-flex gap-2">
                                <button type="button"
                                    class="btn-edit-category rounded-md border border-[#cbd7e3] px-3 py-1 text-xs font-semibold text-[#53677d] hover:bg-[#f3f7fb]"
                                    data-id="${esc(row.id)}" data-name="${esc(row.name)}">Edit</button>
                                <button type="button"
                                    class="btn-delete-category rounded-md border border-red-300 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50"
                                    data-id="${esc(row.id)}" data-name="${esc(row.name)}">Hapus</button>
                            </div>
                        `
                    }
                ],
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                    infoEmpty: 'Tidak ada data',
                    infoFiltered: '(disaring dari _MAX_ data)',
                    zeroRecords: 'Data tidak ditemukan',
                    emptyTable: 'Belum ada kategori',
                    processing: 'Memuat...',
                    paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
                }
            });

            const formModal = document.getElementById('category-form-modal');
            const deleteModal = document.getElementById('category-delete-modal');
            const form = document.getElementById('category-form');
            const deleteForm = document.getElementById('category-delete-form');
            const modalTitle = document.getElementById('category-modal-title');
            const submitBtn = document.getElementById('category-submit-btn');
            const methodInput = document.getElementById('category-form-method');
            const editIdInput = document.getElementById('category-edit-id');
            const nameInput = document.getElementById('category-name');
            const deleteNameText = document.getElementById('delete-category-name');

            function openModal(modal) {
                modal?.classList.remove('hidden');
                modal?.classList.add('flex');
            }

            function closeModal(modal) {
                modal?.classList.add('hidden');
                modal?.classList.remove('flex');
            }

            function setCreateMode() {
                modalTitle.textContent = 'Tambah Kategori';
                submitBtn.textContent = 'Simpan';
                form.action = storeUrl;
                methodInput.value = 'POST';
                editIdInput.value = '';
            }

            function setEditMode(id) {
                modalTitle.textContent = 'Edit Kategori';
                submitBtn.textContent = 'Simpan Perubahan';
                form.action = updateUrlTpl.replace(':id', id);
                methodInput.value = 'PUT';
                editIdInput.value = id;
            }

            document.querySelectorAll('[data-close-modal]').forEach((el) => {
                el.addEventListener('click', () => closeModal(document.getElementById(el.dataset.closeModal)));
            });

            document.getElementById('btn-open-create-category')?.addEventListener('click', () => {
                setCreateMode();
                nameInput.value = '';
                openModal(formModal);
                nameInput.focus();
            });

            document.querySelector('#categories-table tbody')?.addEventListener('click', (e) => {
                const editBtn = e.target.closest('.btn-edit-category');
                if (editBtn) {
                    setEditMode(editBtn.dataset.id);
                    nameInput.value = editBtn.dataset.name || '';
                    openModal(formModal);
                    nameInput.focus();
                    return;
                }

                const deleteBtn = e.target.closest('.btn-delete-category');
                if (deleteBtn) {
                    deleteForm.action = destroyUrlTpl.replace(':id', deleteBtn.dataset.id);
                    deleteNameText.textContent = deleteBtn.dataset.name || '';
                    openModal(deleteModal);
                }
            });

            // Jika validasi gagal, buka lagi modal dengan isian lama
            @if ($errors->any())
                const oldEditId = @json(old('_edit_id'));
                oldEditId ? setEditMode(oldEditId) : setCreateMode();
                openModal(formModal);
            @endif
        });
    </script>
@endpush