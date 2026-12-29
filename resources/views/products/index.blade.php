@extends('layouts.app')

@section('title', 'Produk | SimplePOS')
@section('page-heading', 'Produk')

@push('styles')
    @include('partials.datatable-styles')
@endpush

@section('content')
    @php
        // Gambar default (SVG inline) untuk produk tanpa foto
        $noImageSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="8" fill="#eef4fa"/><circle cx="22" cy="24" r="5" fill="#b8d2ea"/><path d="M8 50l15-16 10 10 8-8 15 14z" fill="#b8d2ea"/></svg>';
        $noImage = 'data:image/svg+xml,' . rawurlencode($noImageSvg);
    @endphp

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
                        class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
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
            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-[#e7edf3] bg-white px-5 py-4 sm:px-6">
                <h2 id="product-modal-title" class="text-base font-semibold text-[#263e56]">Tambah Produk</h2>
                <button type="button" data-close-modal="product-form-modal" aria-label="Tutup modal" class="inline-flex h-11 w-11 items-center justify-center rounded-md text-lg text-[#53677d] transition-colors hover:bg-[#f3f7fb] active:bg-[#e9f1f9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                    &times;
                </button>
            </div>

            <form id="product-form" action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5 p-5 sm:p-6">
                @csrf
                <input type="hidden" name="_method" id="product-form-method" value="POST">
                <input type="hidden" name="_edit_id" id="product-edit-id" value="{{ old('_edit_id') }}">

                <!-- Foto produk (opsional) -->
                <div>
                    <span class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                        Foto Produk <span class="font-normal text-[#7c90a5]">(opsional)</span>
                    </span>

                    <input
                        id="product-image"
                        name="image"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="peer sr-only"
                    >
                    <label
                        for="product-image"
                        id="product-image-dropzone"
                        class="inline-flex w-fit max-w-full cursor-pointer items-center gap-3 rounded-md border border-dashed border-[#cbd7e3] bg-[#f7f9fc] p-2 transition-colors hover:border-[#8da9c3] hover:bg-[#f3f7fb] data-[dragging=true]:border-[#2b6da8] data-[dragging=true]:bg-[#eef4fa] peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[#2b6da8]"
                    >
                        <img
                            id="product-image-preview"
                            src="{{ $noImage }}"
                            alt="Pratinjau foto produk"
                            class="h-12 w-12 shrink-0 rounded-md border border-[#dbe3ec] bg-white object-cover"
                        >
                        <span class="min-w-0 text-[11px] leading-4 text-[#53677d]">
                            <span id="product-image-name" class="block truncate text-xs font-semibold text-[#20354a]">Pilih foto produk</span>
                            <span class="block">Klik area ini atau seret file ke sini. JPG, PNG, atau WEBP, maksimal 2 MB.</span>
                        </span>
                    </label>
                    <div>
                        <button type="button" id="product-image-clear" class="mt-2 hidden text-xs font-semibold text-[#b91c1c] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                            Batalkan pilihan foto
                        </button>
                        <p id="product-image-error" role="alert" class="mt-1.5 hidden text-xs text-[#b91c1c]"></p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="product-code" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                            Kode Produk <span class="font-normal text-[#7c90a5]">(otomatis)</span>
                        </label>
                        <input id="product-code" name="product_code" type="text" readonly
                            value="{{ old('product_code', $nextCode) }}"
                            class="h-11 w-full cursor-not-allowed rounded-md border border-[#cbd7e3] bg-[#f7f9fc] px-3 font-mono text-sm text-[#53677d]">
                    </div>

                    <div>
                        <label for="product-category-id" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                            Kategori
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

                <section class="rounded-lg border border-emerald-200 bg-emerald-50/60 p-4" aria-labelledby="product-promo-title">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h3 id="product-promo-title" class="text-sm font-semibold text-[#173653]">Promo Produk</h3>
                            <p class="mt-1 text-xs leading-5 text-[#53677d]">Atur harga khusus produk untuk periode promo. Pengaturan ini siap dihubungkan ke backend promo.</p>
                        </div>
                        <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-xs font-semibold text-[#344d65]">
                            <input type="hidden" name="is_promo" value="0">
                            <input id="product-promo-enabled" name="is_promo" type="checkbox" value="1" @checked(old('is_promo')) class="h-4 w-4 rounded border-[#9fb4c8] text-emerald-700 focus:ring-emerald-600">
                            Aktifkan promo
                        </label>
                    </div>

                    <div id="product-promo-fields" class="mt-4 hidden space-y-4 border-t border-emerald-200 pt-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="product-promo-name" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                                    Nama Promo
                                </label>
                                <input id="product-promo-name" name="promo_name" type="text" maxlength="100" value="{{ old('promo_name') }}"
                                    placeholder="Contoh: Promo Akhir Pekan"
                                    class="h-11 w-full rounded-md border border-[#b8d2c2] bg-white px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                            </div>

                            <div>
                                <label for="product-promo-type" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                                    Tipe Potongan
                                </label>
                                <select id="product-promo-type" name="promo_type"
                                    class="h-11 w-full rounded-md border border-[#b8d2c2] bg-white px-3 text-sm text-[#20354a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                                    <option value="percentage">Persentase (%)</option>
                                    <option value="fixed">Nominal (Rp)</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="product-promo-value" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                                    Nilai Potongan
                                </label>
                                <div class="flex h-11 w-full overflow-hidden rounded-md border border-[#b8d2c2] bg-white focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-emerald-700">
                                    <span id="product-promo-value-prefix" class="inline-flex min-w-10 select-none items-center justify-center border-r border-[#b8d2c2] bg-emerald-50 px-3 text-xs font-semibold text-emerald-800">%</span>
                                    <input id="product-promo-value" name="promo_value" type="text" inputmode="decimal"
                                        placeholder="Contoh: 15"
                                        class="h-full w-full border-0 bg-transparent px-3 text-sm tabular-nums text-[#20354a] placeholder:text-[#7c90a5] focus:outline-none">
                                </div>
                            </div>

                            <div>
                                <label for="product-promo-price" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                                    Harga Promo Hasil Hitung
                                </label>
                                <div class="flex h-11 w-full overflow-hidden rounded-md border border-[#b8d2c2] bg-[#f7fdf9]">
                                    <span class="inline-flex select-none items-center border-r border-[#b8d2c2] bg-emerald-50 px-3 text-xs font-semibold text-emerald-800">Rp</span>
                                    <input id="product-promo-price" name="promo_price" type="text" readonly
                                        placeholder="Otomatis"
                                        class="h-full w-full cursor-not-allowed border-0 bg-transparent px-3 text-sm font-semibold tabular-nums text-emerald-800 placeholder:text-[#7c90a5] focus:outline-none">
                                </div>
                                <p id="product-promo-price-help" class="mt-1 text-[11px] text-[#53677d]"></p>
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="product-promo-start" class="mb-1.5 block text-xs font-semibold text-[#344d65]">Mulai Promo</label>
                                <input id="product-promo-start" name="promo_start" type="date"
                                    class="h-11 w-full rounded-md border border-[#b8d2c2] bg-white px-3 text-sm text-[#20354a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                            </div>
                            <div>
                                <label for="product-promo-end" class="mb-1.5 block text-xs font-semibold text-[#344d65]">Berakhir Promo</label>
                                <input id="product-promo-end" name="promo_end" type="date"
                                    class="h-11 w-full rounded-md border border-[#b8d2c2] bg-white px-3 text-sm text-[#20354a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                            </div>
                        </div>
                    </div>
                </section>

                <div>
                    <label for="product-name" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                        Nama Produk
                    </label>
                    <input id="product-name" name="product_name" type="text" required
                        value="{{ old('product_name') }}" placeholder="Contoh: Kopi Kapal Api 165g"
                        class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="product-price" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                            Harga
                        </label>
                        <div class="flex h-11 w-full overflow-hidden rounded-md border border-[#cbd7e3] bg-white focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-[#2b6da8]">
                            <span class="inline-flex select-none items-center border-r border-[#cbd7e3] bg-[#f7f9fc] px-3 text-xs font-semibold text-[#53677d]">
                                Rp
                            </span>
                            <input
                                id="product-price"
                                name="price"
                                type="text"
                                inputmode="numeric"
                                required
                                value="{{ old('price') }}"
                                placeholder="0"
                                class="h-full w-full border-0 bg-transparent px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus:outline-none"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="product-stock" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                            Stok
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
            const noImage = @json($noImage);
            const nextCode = @json($nextCode);
            const categoryFilter = document.getElementById('filter-product-category');

            function formatRupiah(value) {
                return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
            }

            function esc(value) {
                return String(value ?? '').replace(/[&<>"']/g, (c) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
                }[c]));
            }

            function parsePromoNumber(value) {
                if (value === '' || value === null || value === undefined) return NaN;
                const normalized = String(value).trim().replace(/\./g, '').replace(',', '.');
                const parsed = Number(normalized);
                return Number.isFinite(parsed) ? parsed : NaN;
            }

            function formatPromoBadge(row = {}, normalPrice = 0, promoPrice = 0) {
                const savings = Math.max(0, normalPrice - promoPrice);
                const rawType = String(row.promo_type ?? row.promo_discount_type ?? '').toLowerCase();
                const rawValue = parsePromoNumber(row.promo_value ?? row.promo_discount_value);
                const rawLabel = String(row.promo_label ?? '').trim();

                if (rawType === 'fixed' || rawType === 'nominal' || rawType === 'rupiah') {
                    const amount = savings > 0 ? savings : (Number.isFinite(rawValue) ? rawValue : 0);
                    return amount > 0 ? `- ${formatRupiah(amount)}` : 'Promo';
                }

                if (rawType === 'percentage' || rawType === 'percent') {
                    if (rawLabel) {
                        const cleanLabel = rawLabel.replace(/^-+\s*/, '');
                        return `-${cleanLabel}`;
                    }
                    if (Number.isFinite(rawValue) && rawValue > 0) return `-${rawValue}%`;
                }

                if (rawLabel) {
                    if (/^-/.test(rawLabel)) return rawLabel;
                    if (/^rp\s/i.test(rawLabel)) return `- ${rawLabel}`;
                    return rawLabel;
                }

                return savings > 0 ? `- ${formatRupiah(savings)}` : (row.promo_name || 'Promo');
            }

            function productPromoView(row = {}) {
                const normalPrice = Number(row.price || 0);
                const promoPrice = Number(row.final_price ?? row.promo_price ?? 0);
                const active = (row.is_promo_active === true || row.promo_status === 'active' || row.promo_enabled === true)
                    && promoPrice > 0
                    && promoPrice < normalPrice;
                const savings = Math.max(0, normalPrice - promoPrice);

                return {
                    active,
                    normalPrice,
                    promoPrice,
                    savings,
                    name: row.promo_name || 'Promo',
                    discountLabel: formatPromoBadge(row, normalPrice, promoPrice),
                };
            }

            function renderProductPrice(row = {}) {
                const promo = productPromoView(row);
                if (!promo.active) {
                    return `<span class="font-medium tabular-nums text-[#20354a]">${formatRupiah(promo.normalPrice)}</span>`;
                }

                return `<div class="flex min-w-0 flex-col items-end gap-1">
                    <span class="inline-flex max-w-full rounded-md bg-emerald-100 px-2 py-1 text-[10px] font-bold text-emerald-900">${esc(promo.name)}</span>
                    <div class="flex flex-wrap items-baseline justify-end gap-x-2 gap-y-1">
                        <span class="text-[11px] tabular-nums text-[#7c90a5] line-through">${formatRupiah(promo.normalPrice)}</span>
                        <span class="font-semibold tabular-nums text-emerald-700">${formatRupiah(promo.promoPrice)}</span>
                        <span class="rounded-full bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold tabular-nums text-emerald-800">${esc(promo.discountLabel)}</span>
                    </div>
                </div>`;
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
                            <div class="flex items-center gap-3">
                                <img data-thumb src="${esc(row.image_url || noImage)}" alt="" loading="lazy"
                                    class="h-11 w-11 shrink-0 rounded-md border border-[#dbe3ec] bg-[#f7f9fc] object-cover">
                                <div class="min-w-0">
                                    <p class="mb-0 font-semibold text-[#20354a]">${esc(data)}</p>
                                    ${row.description ? `<p class="mb-0 text-[11px] text-[#53677d]">${esc(row.description)}</p>` : ''}
                                </div>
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
                        className: 'text-end',
                        render: (data, type, row) => renderProductPrice({ ...row, price: data })
                    },
                    {
                        data: 'stock',
                        name: 'stock',
                        className: 'text-center',
                        render: (data) => {
                            const stock = Number(data);
                            if (stock <= 0) {
                                return `<span class="inline-block rounded border border-red-300 bg-red-50 px-2 py-0.5 text-[11px] font-medium text-red-700">Habis</span>`;
                            }
                            if (stock <= 5) {
                                return `<span class="inline-block rounded border border-amber-300 bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-800">${esc(stock)} (Menipis)</span>`;
                            }
                            return `<span class="font-medium text-[#20354a]">${esc(stock)}</span>`;
                        },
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
                                    data-description="${esc(row.description || '')}"
                                    data-promo-enabled="${row.is_promo_active || row.promo_enabled || row.has_promo ? '1' : ''}"
                                    data-promo-name="${esc(row.promo_name || '')}"
                                    data-promo-type="${esc(row.promo_type || 'percentage')}"
                                    data-promo-value="${esc(row.promo_value || '')}"
                                    data-promo-price="${esc(row.promo_price || '')}"
                                    data-promo-start="${esc(row.promo_start_input || row.promo_start || '')}"
                                    data-promo-end="${esc(row.promo_end_input || row.promo_end || '')}"
                                    data-image="${esc(row.image_url || '')}">Edit</button>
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

            // Thumbnail di tabel: kalau file gambar gagal dimuat, pakai gambar default
            document.getElementById('products-table')?.addEventListener('error', (e) => {
                const img = e.target;
                if (img.tagName !== 'IMG' || img.dataset.thumb === undefined || img.dataset.fallback) return;
                img.dataset.fallback = '1';
                img.src = noImage;
            }, true);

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
            const promoEnabledInput = document.getElementById('product-promo-enabled');
            const promoFields = document.getElementById('product-promo-fields');
            const promoNameInput = document.getElementById('product-promo-name');
            const promoTypeInput = document.getElementById('product-promo-type');
            const promoValueInput = document.getElementById('product-promo-value');
            const promoValuePrefix = document.getElementById('product-promo-value-prefix');
            const promoPriceInput = document.getElementById('product-promo-price');
            const promoPriceHelp = document.getElementById('product-promo-price-help');
            const promoStartInput = document.getElementById('product-promo-start');
            const promoEndInput = document.getElementById('product-promo-end');
            const deleteNameText = document.getElementById('delete-product-name');

            function formatPriceValue(value) {
                if (value === '' || value === null || value === undefined) {
                    return '';
                }

                const amount = Number(value);
                return Number.isFinite(amount) ? Math.round(amount).toLocaleString('id-ID') : '';
            }

            function formatPriceInput() {
                const previousValue = priceInput.value;
                const cursorPosition = priceInput.selectionStart ?? previousValue.length;
                const digitsBeforeCursor = previousValue.slice(0, cursorPosition).replace(/\D/g, '').length;
                const digits = previousValue.replace(/\D/g, '');
                const formattedValue = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

                priceInput.value = formattedValue;

                let nextCursorPosition = 0;
                let digitsSeen = 0;

                while (nextCursorPosition < formattedValue.length && digitsSeen < digitsBeforeCursor) {
                    if (/\d/.test(formattedValue[nextCursorPosition])) {
                        digitsSeen++;
                    }

                    nextCursorPosition++;
                }

                priceInput.setSelectionRange(nextCursorPosition, nextCursorPosition);
            }

            function updatePromoPriceHelp() {
                const normalPrice = Number(priceInput.value.replace(/\D/g, '')) || 0;
                const rawValue = promoValueInput.value.replace(/\./g, '').replace(',', '.');
                const promoValue = Number(rawValue) || 0;
                if (!normalPrice || !promoValue) {
                    promoPriceInput.value = '';
                    promoPriceHelp.textContent = '';
                    return;
                }
                const savings = promoTypeInput.value === 'percentage'
                    ? Math.min(normalPrice, (normalPrice * Math.min(promoValue, 100)) / 100)
                    : Math.min(normalPrice, promoValue);
                const promoPrice = normalPrice - savings;
                const percent = normalPrice > 0 ? Math.round((savings / normalPrice) * 100) : 0;
                promoPriceInput.value = Math.round(promoPrice).toLocaleString('id-ID');
                if (promoTypeInput.value === 'percentage' && promoValue > 100) {
                    promoPriceHelp.textContent = 'Persentase maksimal 100%.';
                    promoPriceHelp.className = 'mt-1 text-[11px] text-[#b91c1c]';
                    return;
                }
                promoPriceHelp.textContent = `Hemat - ${formatRupiah(savings)} (${percent}%) per produk.`;
                promoPriceHelp.className = 'mt-1 text-[11px] text-emerald-700';
            }

            function syncPromoType() {
                const isPercentage = promoTypeInput.value === 'percentage';
                promoValuePrefix.textContent = isPercentage ? '%' : 'Rp';
                promoValueInput.placeholder = isPercentage ? 'Contoh: 15' : 'Contoh: 5.000';
                promoValueInput.inputMode = isPercentage ? 'decimal' : 'numeric';
                if (isPercentage) {
                    const percentage = Number(promoValueInput.value.replace(',', '.')) || 0;
                    if (percentage > 100) promoValueInput.value = '100';
                }
                if (!isPercentage) {
                    promoValueInput.value = promoValueInput.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                }
                updatePromoPriceHelp();
            }

            function syncPromoFields() {
                const enabled = promoEnabledInput.checked;
                promoFields.classList.toggle('hidden', !enabled);
                promoNameInput.required = enabled;
                promoValueInput.required = enabled;
                promoPriceInput.required = enabled;
                if (!enabled) {
                    promoPriceHelp.textContent = '';
                } else {
                    updatePromoPriceHelp();
                }
            }

            function resetPromoFields() {
                promoEnabledInput.checked = false;
                promoNameInput.value = '';
                promoTypeInput.value = 'percentage';
                promoValueInput.value = '';
                promoPriceInput.value = '';
                promoStartInput.value = '';
                promoEndInput.value = '';
                syncPromoFields();
            }

            priceInput.value = formatPriceValue(priceInput.value);
            priceInput.addEventListener('input', formatPriceInput);
            promoTypeInput.addEventListener('change', syncPromoType);
            promoValueInput.addEventListener('input', () => {
                if (promoTypeInput.value === 'fixed') {
                    promoValueInput.value = promoValueInput.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                } else {
                    promoValueInput.value = promoValueInput.value.replace(/[^\d,.]/g, '');
                    const percentage = Number(promoValueInput.value.replace(',', '.')) || 0;
                    if (percentage > 100) promoValueInput.value = '100';
                }
                updatePromoPriceHelp();
            });
            priceInput.addEventListener('input', updatePromoPriceHelp);
            promoEnabledInput.addEventListener('change', syncPromoFields);
            form.addEventListener('submit', () => {
                priceInput.value = priceInput.value.replace(/\D/g, '');
                promoValueInput.value = promoTypeInput.value === 'fixed'
                    ? promoValueInput.value.replace(/\D/g, '')
                    : promoValueInput.value.replace(',', '.');
                promoPriceInput.value = promoPriceInput.value.replace(/\D/g, '');
            });

            // Input foto
            const imageInput = document.getElementById('product-image');
            const imageDropzone = document.getElementById('product-image-dropzone');
            const imagePreview = document.getElementById('product-image-preview');
            const imageName = document.getElementById('product-image-name');
            const imageClear = document.getElementById('product-image-clear');
            const imageError = document.getElementById('product-image-error');
            const MAX_IMAGE_BYTES = 2 * 1024 * 1024;
            const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
            let savedImageUrl = '';      // foto yang sudah tersimpan (mode edit)
            let previewObjectUrl = null; // URL sementara untuk file yang baru dipilih

            function setPreview(url) {
                imagePreview.onerror = () => {
                    imagePreview.onerror = null;
                    imagePreview.src = noImage;
                };
                imagePreview.src = url || noImage;
            }

            function showImageError(message) {
                imageError.textContent = message;
                imageError.classList.toggle('hidden', !message);
            }

            function resetImage(existingUrl = '') {
                if (previewObjectUrl) {
                    URL.revokeObjectURL(previewObjectUrl);
                    previewObjectUrl = null;
                }
                imageInput.value = '';
                savedImageUrl = existingUrl;
                setPreview(existingUrl);
                imageName.textContent = existingUrl ? 'Klik untuk mengganti foto' : 'Pilih foto produk';
                imageClear.classList.add('hidden');
                showImageError('');
            }

            function handleImageFile(file) {
                if (!file) {
                    resetImage(savedImageUrl);
                    return;
                }
                if (!ALLOWED_TYPES.includes(file.type)) {
                    imageInput.value = '';
                    showImageError('Format foto harus JPG, PNG, atau WEBP.');
                    return;
                }
                if (file.size > MAX_IMAGE_BYTES) {
                    imageInput.value = '';
                    showImageError('Ukuran foto maksimal 2 MB.');
                    return;
                }
                showImageError('');
                if (previewObjectUrl) URL.revokeObjectURL(previewObjectUrl);
                previewObjectUrl = URL.createObjectURL(file);
                setPreview(previewObjectUrl);
                imageName.textContent = file.name;
                imageClear.classList.remove('hidden');
            }

            imageInput.addEventListener('change', () => handleImageFile(imageInput.files[0]));
            imageClear.addEventListener('click', () => resetImage(savedImageUrl));

            ['dragenter', 'dragover'].forEach((type) => {
                imageDropzone.addEventListener(type, (e) => {
                    e.preventDefault();
                    imageDropzone.dataset.dragging = 'true';
                });
            });
            ['dragleave', 'drop'].forEach((type) => {
                imageDropzone.addEventListener(type, (e) => {
                    e.preventDefault();
                    imageDropzone.dataset.dragging = 'false';
                });
            });
            imageDropzone.addEventListener('drop', (e) => {
                const file = e.dataTransfer?.files?.[0];
                if (!file) return;
                const transfer = new DataTransfer();
                transfer.items.add(file);
                imageInput.files = transfer.files;
                handleImageFile(file);
            });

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
                [nameInput, priceInput, stockInput, descInput].forEach((el) => { el.value = ''; });
                categoryInput.value = '';
                codeInput.value = nextCode;
                resetPromoFields();
                resetImage('');
                openModal(formModal);
                categoryInput.focus();
            });

            document.querySelector('#products-table tbody')?.addEventListener('click', (e) => {
                const editBtn = e.target.closest('.btn-edit-product');
                if (editBtn) {
                    setEditMode(editBtn.dataset.id);
                    codeInput.value = editBtn.dataset.product_code || '';
                    categoryInput.value = editBtn.dataset.category_id || '';
                    nameInput.value = editBtn.dataset.product_name || '';
                    priceInput.value = formatPriceValue(editBtn.dataset.price || '');
                    stockInput.value = editBtn.dataset.stock || '';
                    descInput.value = editBtn.dataset.description || '';
                    promoEnabledInput.checked = editBtn.dataset.promoEnabled === '1';
                    promoNameInput.value = editBtn.dataset.promoName || '';
                    promoTypeInput.value = editBtn.dataset.promoType || 'percentage';
                    promoValueInput.value = editBtn.dataset.promoValue || '';
                    if (!editBtn.dataset.promoValue && editBtn.dataset.promoPrice) {
                        promoValueInput.value = editBtn.dataset.promoPrice;
                        promoTypeInput.value = 'fixed';
                    }
                    syncPromoType();
                    if (editBtn.dataset.promoPrice) promoPriceInput.value = formatPriceValue(editBtn.dataset.promoPrice);
                    promoStartInput.value = editBtn.dataset.promoStart || '';
                    promoEndInput.value = editBtn.dataset.promoEnd || '';
                    syncPromoFields();
                    resetImage(editBtn.dataset.image || '');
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
