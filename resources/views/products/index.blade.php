@extends('layouts.app')

@section('title', 'Produk | SimplePOS')
@section('page-heading', 'Produk')

@push('styles')
    @include('partials.datatable-styles')
@endpush

@section('content')
    <div class="space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold text-[#53677d]">Master data</p>
                <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.035em] text-[#173653] sm:text-[30px]">Produk</h1>
                <p class="mt-1 text-sm text-[#53677d]">Kelola daftar barang, harga jual, kategori, dan jumlah stok.</p>
            </div>

            <button
                type="button"
                id="btn-open-create-product"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md bg-[#163a63] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#1e4a7d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
            >
                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14" />
                    <path d="M12 5v14" />
                </svg>
                <span>Tambah Produk</span>
            </button>
        </section>

        <section class="simplepos-dt-wrap rounded-lg border border-[#dbe3ec] bg-white p-5 sm:p-6">
            <div class="mb-3 flex flex-col gap-3 border-b border-[#e7edf3] pb-3 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-[15px] font-semibold text-[#263e56]">Daftar Produk</h2>

                <div class="w-full sm:w-64 lg:w-72">
                    <label for="filter-product-category" class="sr-only">Filter kategori</label>
                    <select
                        id="filter-product-category"
                        class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                    >
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table id="products-table" class="w-full">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Produk</th>
                            <th>Kategori</th>
                            <th class="text-end">Harga</th>
                            <th class="text-center">Stok</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Modal Tambah / Edit Produk -->
    <div id="product-form-modal" class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="product-modal-title">
        <div class="fixed inset-0 bg-slate-900/45" data-close-modal="product-form-modal"></div>

        <div class="relative z-10 my-auto max-h-[calc(100dvh-1.5rem)] w-full max-w-2xl overflow-y-auto rounded-lg border border-[#dbe3ec] bg-white shadow-xl sm:max-h-[calc(100dvh-2rem)]">
            <div class="sticky top-0 flex items-center justify-between border-b border-[#e7edf3] bg-white px-5 py-4 sm:px-6">
                <h2 id="product-modal-title" class="text-base font-semibold text-[#263e56]">Tambah Produk</h2>
                <button type="button" data-close-modal="product-form-modal" aria-label="Tutup modal" class="inline-flex h-11 w-11 items-center justify-center rounded-md text-lg text-[#53677d] transition-colors hover:bg-[#f3f7fb] active:bg-[#e9f1f9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                    &times;
                </button>
            </div>

            <form id="product-form" action="{{ route('products.store') }}" method="POST" class="space-y-5 p-5 sm:p-6">
                @csrf
                <input type="hidden" name="_method" id="product-form-method" value="POST">
                <input type="hidden" name="_edit_id" id="product-edit-id" value="{{ old('_edit_id') }}">

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="product-code" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                            Kode Produk <span class="text-[#b91c1c]">*</span>
                        </label>
                        <input id="product-code" name="product_code" type="text" required
                            value="{{ old('product_code') }}" placeholder="Contoh: PRD-006"
                            class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                    </div>

                    <div>
                        <label for="product-category-id" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                            Kategori <span class="text-[#b91c1c]">*</span>
                        </label>
                        <select id="product-category-id" name="category_id" required
                            class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="product-name" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                        Nama Produk <span class="text-[#b91c1c]">*</span>
                    </label>
                    <input id="product-name" name="product_name" type="text" required
                        value="{{ old('product_name') }}" placeholder="Contoh: Kopi Kapal Api 165g"
                        class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="product-price" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                            Harga (Rp) <span class="text-[#b91c1c]">*</span>
                        </label>
                        <input id="product-price" name="price" type="number" min="0" step="1" required
                            value="{{ old('price') }}" placeholder="0"
                            class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                    </div>

                    <div>
                        <label for="product-stock" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                            Stok <span class="text-[#b91c1c]">*</span>
                        </label>
                        <input id="product-stock" name="stock" type="number" min="0" step="1" required
                            value="{{ old('stock') }}" placeholder="0"
                            class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                    </div>
                </div>

                <div>
                    <label for="product-description" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                        Deskripsi <span class="font-normal text-[#7c90a5]">(opsional)</span>
                    </label>
                    <textarea id="product-description" name="description" rows="3"
                        placeholder="Catatan singkat ukuran, varian, atau kemasan produk..."
                        class="w-full rounded-md border border-[#cbd7e3] bg-white p-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">{{ old('description') }}</textarea>
                </div>

                <div class="flex flex-col gap-2 border-t border-[#e7edf3] pt-5 sm:flex-row sm:justify-end">
                    <button type="button" data-close-modal="product-form-modal" class="inline-flex min-h-11 items-center justify-center rounded-md border border-[#cbd7e3] bg-white px-4 text-xs font-semibold text-[#53677d] transition-colors hover:bg-[#f3f7fb] active:bg-[#e9f1f9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                        Batal
                    </button>
                    <button type="submit" id="product-submit-btn" class="inline-flex min-h-11 items-center justify-center rounded-md bg-[#163a63] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#1e4a7d] active:bg-[#102d4d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus Produk -->
    <div id="product-delete-modal" class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="product-delete-title">
        <div class="fixed inset-0 bg-slate-900/45" data-close-modal="product-delete-modal"></div>

        <div class="relative z-10 my-auto w-full max-w-lg rounded-lg border border-[#dbe3ec] bg-white p-5 shadow-xl sm:p-6">
            <h2 id="product-delete-title" class="text-base font-semibold text-[#263e56]">Hapus Produk</h2>
            <p class="mt-3 text-sm leading-6 text-[#53677d]">
                Apakah kamu yakin ingin menghapus produk <strong id="delete-product-name" class="text-[#20354a]"></strong>?
            </p>

            <form id="product-delete-form" action="#" method="POST" class="mt-6 flex flex-col gap-2 border-t border-[#e7edf3] pt-5 sm:flex-row sm:justify-end">
                @csrf
                @method('DELETE')
                <button type="button" data-close-modal="product-delete-modal" class="inline-flex min-h-11 items-center justify-center rounded-md border border-[#cbd7e3] bg-white px-4 text-xs font-semibold text-[#53677d] transition-colors hover:bg-[#f3f7fb] active:bg-[#e9f1f9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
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
            const storeUrl = @json(route('products.store'));
            const updateUrlTpl = @json(route('products.update', ':id'));
            const destroyUrlTpl = @json(route('products.destroy', ':id'));
            const categoryFilter = document.getElementById('filter-product-category');

            function formatRupiah(value) {
                return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
            }

            function esc(value) {
                return String(value ?? '').replace(/[&<>"']/g, (c) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
                }[c]));
            }

            const table = new DataTable('#products-table', {
                processing: true,
                serverSide: true,
                ajax: {
                    url: @json(route('products.index')),
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    data: (d) => { d.category_id = categoryFilter.value; }
                },
                order: [],
                layout: {
                    topStart: 'pageLength',
                    topEnd: 'search',
                    bottomStart: 'info',
                    bottomEnd: 'paging'
                },
                columns: [
                    {
                        data: 'product_code',
                        name: 'product_code',
                        render: (data) => `<span class="font-mono text-[11px] text-[#53677d]">${esc(data)}</span>`
                    },
                    {
                        data: 'product_name',
                        name: 'product_name',
                        render: (data, type, row) => `
                            <div>
                                <p class="mb-0 font-semibold text-[#20354a]">${esc(data)}</p>
                                ${row.description ? `<p class="mb-0 text-[11px] text-[#53677d]">${esc(row.description)}</p>` : ''}
                            </div>`
                    },
                    {
                        data: 'category.name',
                        name: 'category.name',
                        defaultContent: '-',
                        render: (data) => `<span class="inline-block rounded bg-[#eef4fa] px-2 py-0.5 text-[11px] font-medium text-[#163a63]">${esc(data)}</span>`
                    },
                    {
                        data: 'price',
                        name: 'price',
                        className: 'text-end font-medium',
                        render: (data) => formatRupiah(data)
                    },
                    {
                        data: 'stock',
                        name: 'stock',
                        className: 'text-center',
                        render: (data) => Number(data) <= 5
                            ? `<span class="inline-block rounded border border-amber-300 bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-800">${esc(data)} (Menipis)</span>`
                            : `<span class="font-medium text-[#20354a]">${esc(data)}</span>`
                    },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: 'text-end',
                        render: (data, type, row) => `
                            <div class="inline-flex gap-2">
                                <button type="button"
                                    class="btn-edit-product rounded-md border border-[#cbd7e3] px-3 py-1 text-xs font-semibold text-[#53677d] hover:bg-[#f3f7fb]"
                                    data-id="${esc(row.id)}"
                                    data-product_code="${esc(row.product_code)}"
                                    data-category_id="${esc(row.category_id)}"
                                    data-product_name="${esc(row.product_name)}"
                                    data-price="${esc(row.price)}"
                                    data-stock="${esc(row.stock)}"
                                    data-description="${esc(row.description || '')}">Edit</button>
                                <button type="button"
                                    class="btn-delete-product rounded-md border border-red-300 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50"
                                    data-id="${esc(row.id)}"
                                    data-product_name="${esc(row.product_name)}">Hapus</button>
                            </div>`
                    }
                ],
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                    infoEmpty: 'Tidak ada data',
                    infoFiltered: '(disaring dari _MAX_ data)',
                    zeroRecords: 'Data tidak ditemukan',
                    emptyTable: 'Belum ada produk',
                    processing: 'Memuat...',
                    paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
                }
            });

            categoryFilter?.addEventListener('change', () => table.ajax.reload());

            // Modal & form
            const formModal = document.getElementById('product-form-modal');
            const deleteModal = document.getElementById('product-delete-modal');
            const form = document.getElementById('product-form');
            const deleteForm = document.getElementById('product-delete-form');
            const modalTitle = document.getElementById('product-modal-title');
            const submitBtn = document.getElementById('product-submit-btn');
            const methodInput = document.getElementById('product-form-method');
            const editIdInput = document.getElementById('product-edit-id');

            const codeInput = document.getElementById('product-code');
            const categoryInput = document.getElementById('product-category-id');
            const nameInput = document.getElementById('product-name');
            const priceInput = document.getElementById('product-price');
            const stockInput = document.getElementById('product-stock');
            const descInput = document.getElementById('product-description');
            const deleteNameText = document.getElementById('delete-product-name');

            function openModal(modal) {
                modal?.classList.remove('hidden');
                modal?.classList.add('flex');
            }

            function closeModal(modal) {
                modal?.classList.add('hidden');
                modal?.classList.remove('flex');
            }

            function setCreateMode() {
                modalTitle.textContent = 'Tambah Produk';
                submitBtn.textContent = 'Simpan';
                form.action = storeUrl;
                methodInput.value = 'POST';
                editIdInput.value = '';
            }

            function setEditMode(id) {
                modalTitle.textContent = 'Edit Produk';
                submitBtn.textContent = 'Simpan Perubahan';
                form.action = updateUrlTpl.replace(':id', id);
                methodInput.value = 'PUT';
                editIdInput.value = id;
            }

            document.querySelectorAll('[data-close-modal]').forEach((el) => {
                el.addEventListener('click', () => closeModal(document.getElementById(el.dataset.closeModal)));
            });

            document.getElementById('btn-open-create-product')?.addEventListener('click', () => {
                setCreateMode();
                form.reset();
                [codeInput, nameInput, priceInput, stockInput, descInput].forEach((el) => { el.value = ''; });
                categoryInput.value = '';
                openModal(formModal);
                codeInput.focus();
            });

            document.querySelector('#products-table tbody')?.addEventListener('click', (e) => {
                const editBtn = e.target.closest('.btn-edit-product');
                if (editBtn) {
                    setEditMode(editBtn.dataset.id);
                    codeInput.value = editBtn.dataset.product_code || '';
                    categoryInput.value = editBtn.dataset.category_id || '';
                    nameInput.value = editBtn.dataset.product_name || '';
                    priceInput.value = editBtn.dataset.price || '';
                    stockInput.value = editBtn.dataset.stock || '';
                    descInput.value = editBtn.dataset.description || '';
                    openModal(formModal);
                    nameInput.focus();
                    return;
                }

                const deleteBtn = e.target.closest('.btn-delete-product');
                if (deleteBtn) {
                    deleteForm.action = destroyUrlTpl.replace(':id', deleteBtn.dataset.id);
                    deleteNameText.textContent = deleteBtn.dataset.product_name || '';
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