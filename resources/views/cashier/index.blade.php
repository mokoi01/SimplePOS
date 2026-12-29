@extends('layouts.app')

@section('title', 'Kasir | SimplePOS')
@section('page-heading', 'Kasir')

@section('content')
    @php
        $noImageSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="8" fill="#eef4fa"/><circle cx="22" cy="24" r="5" fill="#b8d2ea"/><path d="M8 50l15-16 10 10 8-8 15 14z" fill="#b8d2ea"/></svg>';
        $noImage = 'data:image/svg+xml,' . rawurlencode($noImageSvg);

        $items = ($products ?? collect())->map(fn($p) => [
            'id' => $p->id,
            'code' => $p->product_code ?? '-',
            'name' => $p->product_name,
            'description' => trim((string) ($p->description ?? '')),
            'category' => is_object($p->category ?? null) ? ($p->category->name ?? 'Umum') : ($p->category ?? 'Umum'),
            'price' => (float) $p->price,
            'original_price' => (float) $p->price,
            'promo_price' => $p->isPromoActive() ? (float) $p->final_price : null,
            'promo_discount' => (float) $p->promo_discount_amount,
            'is_promo_active' => $p->isPromoActive(),
            'promo_label' => $p->promo_label,
            'stock' => (int) $p->stock,
            'promo_type' => $p->promo_type ?? null,
            'promo_value' => $p->promo_value ?? null,
            'image_url' => !empty($p->image_url)
                ? $p->image_url
                : (!empty($p->image) ? asset('storage/' . ltrim($p->image, '/')) : null),
        ])->values();

        // Diurutkan sesuai abjad (Makanan, Minuman, Sembako, dst.)
        $categoriesList = $items->pluck('category')
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    @endphp

    <div class="space-y-6">

        {{-- Header Halaman Kasir --}}
        <div class="flex flex-wrap items-end justify-between gap-6">
            <div>
                <p class="text-xs font-semibold text-[#53677d]">Transaksi penjualan</p>
                <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.035em] text-[#173653] sm:text-[30px]">Kasir</h1>
                <p class="mt-1 text-sm text-[#53677d]">Pilih produk untuk dimasukkan ke keranjang transaksi.</p>
            </div>

            <div class="flex shrink-0 items-center gap-2.5">
                <button id="cart-open-btn" type="button" aria-haspopup="dialog" aria-controls="cart-dialog"
                    aria-label="Buka keranjang, 0 item"
                    class="inline-flex h-11 items-center gap-2 rounded-md bg-[#163a63] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#1e4b7e] active:bg-[#102d4e] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="8" cy="21" r="1" />
                        <circle cx="19" cy="21" r="1" />
                        <path d="M2.05 2h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.96-1.6L22 7H5" />
                    </svg>
                    <span>Keranjang</span>
                    <span id="cart-count" aria-live="polite"
                        class="grid min-h-6 min-w-6 place-items-center rounded-full bg-white/15 px-1.5 text-[11px] tabular-nums">0</span>
                </button>
            </div>
        </div>

        {{-- Pesan Error / Feedback API Keranjang --}}
        <div id="cart-alert" role="alert"
            class="hidden rounded-md border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-[#b91c1c]"></div>

        <section class="@container min-w-0 space-y-5">
            {{-- Baris Pencarian & Dropdown Kategori --}}
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <label
                    class="flex h-10 w-full items-center gap-2.5 rounded-md border border-[#cbd7e3] bg-white px-3 text-[#53677d] focus-within:border-[#2b6da8] focus-within:ring-2 focus-within:ring-[#2b6da8]/15 sm:w-80">
                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                        class="shrink-0">
                        <circle cx="11" cy="11" r="8" />
                        <path d="m21 21-4.3-4.3" />
                    </svg>
                    <input id="search-product" type="text" placeholder="Cari nama atau kode produk..."
                        class="w-full bg-transparent text-sm text-[#20354a] placeholder:text-[#8496a9] focus:outline-none">
                </label>

                <div class="flex items-center gap-2 sm:w-auto">
                    <label for="category-filter" class="shrink-0 text-xs font-semibold text-[#53677d]">Kategori:</label>
                    <div class="relative w-full sm:w-52">
                        <select id="category-filter" aria-label="Filter kategori produk"
                            class="h-10 w-full cursor-pointer appearance-none rounded-md border border-[#cbd7e3] bg-white pl-3 pr-9 text-sm font-medium text-[#20354a] transition-colors hover:border-[#8da9c3] focus:border-[#2b6da8] focus:outline-none focus:ring-2 focus:ring-[#2b6da8]/15">
                            <option value="Semua">Semua Kategori</option>
                            @foreach ($categoriesList as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round"
                            class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-[#53677d]">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </div>
                </div>
            </div>

            {{-- Grid Card Produk Lebih Kompak --}}
            <div id="product-grid" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {{-- Dirender via JavaScript --}}
            </div>

            <div id="product-empty" class="hidden rounded-lg border border-[#dbe3ec] bg-white px-6 py-12 text-center">
                <p class="text-sm font-semibold text-[#344d65]">Produk tidak ditemukan</p>
                <p class="mt-1.5 text-xs text-[#53677d]">Coba gunakan kata kunci atau kategori lain.</p>
            </div>
        </section>

        {{-- Modal Detail Produk --}}
        <dialog id="product-detail-dialog" aria-labelledby="product-detail-name"
            class="fixed inset-0 m-auto max-h-[92dvh] w-[calc(100%-1.5rem)] max-w-2xl overflow-y-auto rounded-lg border border-[#dbe3ec] bg-white p-0 text-[#20354a] shadow-2xl backdrop:bg-[#163a63]/55">
            <div class="flex flex-col">
                <div class="flex items-center justify-between gap-4 border-b border-[#e7edf3] px-5 py-4 sm:px-6">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#53677d]">Informasi produk</p>
                        <h2 class="mt-0.5 text-base font-semibold text-[#173653]">Detail Produk</h2>
                    </div>
                    <button id="product-detail-close" type="button" aria-label="Tutup detail produk"
                        class="grid h-10 w-10 place-items-center rounded-md text-[#53677d] transition-colors hover:bg-[#f3f7fb] hover:text-[#173653]">
                        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path d="m18 6-12 12M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="grid gap-5 p-5 sm:grid-cols-[14.5rem_1fr] sm:p-6">
                    <div class="space-y-2.5">
                        <div class="relative overflow-hidden rounded-lg border border-[#dbe3ec] bg-[#f7f9fc]">
                            <img id="product-detail-image" src="{{ $noImage }}" alt=""
                                class="aspect-square w-full object-cover">
                            <span id="product-detail-promo-badge"
                                class="hidden absolute left-2.5 top-2.5 rounded border border-[#c7d7e7] bg-white/95 px-2 py-0.5 text-[10px] font-semibold text-[#163a63] shadow-sm"></span>
                        </div>
                        <div class="flex items-center justify-between rounded-md border border-[#e7edf3] bg-[#f7f9fc] px-3 py-2 text-xs">
                            <span class="font-medium text-[#53677d]">Kode</span>
                            <span id="product-detail-code" class="font-mono font-semibold text-[#20354a]">-</span>
                        </div>
                    </div>

                    <div class="flex min-w-0 flex-col justify-between space-y-4">
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span id="product-detail-category"
                                    class="inline-flex rounded bg-[#eef4fa] px-2.5 py-0.5 text-[11px] font-semibold text-[#163a63]"></span>
                                <span id="product-detail-stock"
                                    class="inline-flex rounded border px-2 py-0.5 text-[11px] font-medium"></span>
                            </div>

                            <h3 id="product-detail-name"
                                class="text-xl font-semibold leading-snug tracking-tight text-[#173653]"></h3>

                            <div class="rounded-lg border border-[#e7edf3] bg-[#fafcfe] px-4 py-3">
                                <p class="text-[11px] font-medium text-[#53677d]">Harga jual</p>
                                <div id="product-detail-price" class="mt-1"></div>
                            </div>

                            <div id="product-detail-promo"
                                class="hidden rounded-lg border border-emerald-200 bg-emerald-50/70 px-3.5 py-2.5 text-xs font-medium text-emerald-800">
                            </div>

                            <div>
                                <p class="text-xs font-semibold text-[#344d65]">Deskripsi</p>
                                <p id="product-detail-description"
                                    class="mt-1.5 whitespace-pre-wrap break-words rounded-lg border border-[#e7edf3] bg-white p-3 text-xs leading-5 text-[#53677d]">
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-[#e7edf3] bg-[#fafcfe] px-5 py-3.5 sm:flex-row sm:justify-end sm:px-6">
                    <button id="product-detail-cancel" type="button"
                        class="inline-flex h-10 items-center justify-center rounded-md border border-[#cbd7e3] bg-white px-4 text-xs font-semibold text-[#53677d] transition-colors hover:bg-[#f3f7fb]">
                        Tutup
                    </button>
                    <button id="product-detail-add-btn" type="button"
                        class="inline-flex h-10 items-center justify-center rounded-md bg-[#163a63] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#1e4b7e] disabled:cursor-not-allowed disabled:bg-[#cbd7e3] disabled:text-[#53677d]">
                        Tambah ke Keranjang
                    </button>
                </div>
            </div>
        </dialog>

        <dialog id="cart-dialog" aria-labelledby="cart-dialog-title"
            class="fixed inset-0 m-auto h-dvh max-h-dvh w-full max-w-none overflow-hidden border-0 bg-white p-0 text-[#20354a] shadow-xl backdrop:bg-[#163a63]/55 sm:h-auto sm:max-h-[90dvh] sm:max-w-5xl sm:rounded-lg">
            <form id="payment-form" method="POST" action="{{ route('cashier.checkout') }}"
                class="flex h-dvh flex-col sm:h-[86dvh] sm:max-h-[90dvh]">
                @csrf

                {{-- Header Dialog --}}
                <div class="flex items-center justify-between gap-4 border-b border-[#e7edf3] px-5 py-4 sm:px-6">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#53677d]">Keranjang belanja</p>
                        <h2 id="cart-dialog-title" class="mt-1 text-lg font-semibold leading-tight text-[#173653]">Detail
                            Transaksi</h2>
                    </div>
                    <div class="flex items-center gap-2">
                        <button id="clear-cart-btn" type="button"
                            class="hidden min-h-11 rounded-md px-3 text-xs font-semibold text-[#b91c1c] transition-colors hover:bg-red-50 active:bg-red-100">
                            Kosongkan
                        </button>
                        <button id="cart-close-btn" type="button" aria-label="Tutup keranjang"
                            class="grid h-11 w-11 place-items-center rounded-md text-[#53677d] transition-colors hover:bg-[#f3f7fb] hover:text-[#173653] active:bg-[#e7edf3]">
                            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="m18 6-12 12M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Body 2 Kolom Seimbang (50:50): Kiri (Daftar Produk), Kanan (Pembayaran & Diskon) --}}
                <div class="grid min-h-0 flex-1 grid-cols-1 lg:grid-cols-2">
                    {{-- Kolom Kiri: Daftar Produk yang Dibeli --}}
                    <div class="flex min-h-0 flex-col border-b border-[#e7edf3] lg:border-b-0 lg:border-r">
                        <div
                            class="flex items-center justify-between border-b border-[#e7edf3] bg-[#f7f9fc] px-5 py-2.5 sm:px-6">
                            <span class="text-xs font-semibold text-[#344d65]">Produk dibeli</span>
                            <span id="summary-qty" class="text-xs font-semibold tabular-nums text-[#53677d]">0 pcs</span>
                        </div>
                        <div id="cart-empty" class="m-5 rounded-md bg-[#f7f9fc] px-4 py-10 text-center sm:m-6">
                            <p class="text-xs font-semibold text-[#344d65]">Keranjang masih kosong</p>
                            <p class="mt-1.5 text-[11px] text-[#53677d]">Tambahkan produk untuk memulai transaksi.</p>
                        </div>
                        <div id="cart-items" class="min-h-0 flex-1 divide-y divide-[#e7edf3] overflow-y-auto px-5 sm:px-6">
                            {{-- Dirender via JavaScript --}}
                        </div>
                    </div>

                    {{-- Kolom Kanan: Pembayaran, Diskon & Ringkasan --}}
                    <div class="flex min-h-0 flex-col justify-between gap-4 overflow-y-auto bg-[#fafcfe] px-5 py-4 sm:px-6">
                        <div class="space-y-4">
                            <div id="payment-alert" role="alert"
                                class="hidden rounded-md border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-[#b91c1c]">
                            </div>
                            <div id="checkout-success" role="status"
                                class="hidden rounded-md border border-green-200 bg-green-50 px-3.5 py-2.5 text-xs font-medium text-green-800">
                            </div>

                            {{-- 1. Input Uang yang Dibayarkan --}}
                            <label class="grid gap-1.5 text-xs font-semibold text-[#344d65]" for="paid-amount">
                                <span>Uang yang dibayarkan</span>
                                <div
                                    class="flex h-11 w-full overflow-hidden rounded-md border border-[#cbd7e3] bg-white focus-within:border-[#2b6da8] focus-within:ring-2 focus-within:ring-[#2b6da8]/15">
                                    <span
                                        class="inline-flex select-none items-center border-r border-[#cbd7e3] bg-[#f7f9fc] px-3 text-xs font-semibold text-[#53677d]">
                                        Rp
                                    </span>
                                    <input id="paid-amount" name="paid_amount" type="text" inputmode="numeric" required
                                        value="{{ old('paid_amount') }}" placeholder="0"
                                        class="h-full w-full border-0 bg-transparent px-3 text-sm font-semibold tabular-nums text-[#20354a] placeholder:font-normal placeholder:text-[#7c90a5] focus:outline-none">
                                </div>
                            </label>

                            {{-- 2. Input Kode Diskon (di bawah input uang bayar) --}}
                            <div class="space-y-2 rounded-md border border-[#e7edf3] bg-white p-3">
                                <div class="grid gap-2 sm:grid-cols-[minmax(0,1fr)_auto_auto] sm:items-end">
                                    <label class="grid gap-1 text-xs font-semibold text-[#344d65]" for="discount-code">
                                        <span>Kode diskon (opsional)</span>
                                        <input id="discount-code" name="discount_code" type="text" maxlength="50"
                                            placeholder="Contoh: HEMAT10"
                                            class="h-10 w-full rounded-md border border-[#cbd7e3] bg-[#fafcfe] px-3 text-sm uppercase text-[#20354a] placeholder:normal-case placeholder:text-[#7c90a5] focus:border-[#2b6da8] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#2b6da8]/15">
                                    </label>
                                    <button id="apply-discount-btn" type="button" disabled
                                        class="h-10 rounded-md bg-[#163a63] px-3.5 text-xs font-semibold text-white transition-colors hover:bg-[#1e4b7e] active:bg-[#102d4e] disabled:cursor-not-allowed disabled:bg-[#cbd7e3] disabled:text-[#53677d]">
                                        Terapkan
                                    </button>
                                    <button id="remove-discount-btn" type="button"
                                        class="hidden h-10 rounded-md border border-red-200 bg-white px-3 text-xs font-semibold text-[#b91c1c] transition-colors hover:bg-red-50">
                                        Hapus
                                    </button>
                                </div>
                                <p id="discount-feedback" class="hidden text-xs font-medium"></p>
                            </div>

                            {{-- 3. Rincian Subtotal, Potongan, Total Setelah Diskon & Kembalian --}}
                            <div class="space-y-2.5 rounded-md border border-[#e7edf3] bg-white p-3.5">
                                <div class="flex items-center justify-between gap-4 text-sm text-[#53677d]">
                                    <span>Subtotal (sebelum diskon)</span>
                                    <span id="summary-subtotal" class="font-semibold tabular-nums text-[#20354a]">Rp
                                        0</span>
                                </div>
                                <div class="flex items-center justify-between gap-4 text-sm text-[#53677d]">
                                    <span class="flex flex-wrap items-center gap-2">
                                        <span>Potongan diskon</span>
                                        <span id="discount-badge"
                                            class="hidden rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700"></span>
                                    </span>
                                    <span id="summary-discount" class="font-semibold tabular-nums text-emerald-700">- Rp
                                        0</span>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-4 border-t border-dashed border-[#cbd7e3] pt-3 font-semibold text-[#173653]">
                                    <div>
                                        <span class="block text-base">Total Pembayaran</span>
                                        <span id="summary-total-discount-note"
                                            class="hidden text-[11px] font-normal text-[#53677d]">Setelah diskon</span>
                                    </div>
                                    <span id="summary-total" class="text-xl tabular-nums">Rp 0</span>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-4 border-t border-[#e7edf3] pt-2.5 text-sm">
                                    <span class="text-[#53677d]">Kembalian</span>
                                    <span id="change-amount" class="font-semibold tabular-nums text-[#20354a]">Rp 0</span>
                                </div>
                            </div>
                        </div>

                        <button id="checkout-btn" type="submit" disabled
                            class="h-11 w-full shrink-0 rounded-md bg-[#163a63] text-sm font-semibold text-white transition-colors hover:bg-[#1e4b7e] active:bg-[#102d4e] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8] disabled:cursor-not-allowed disabled:bg-[#cbd7e3] disabled:text-[#53677d]">
                            Selesaikan transaksi
                        </button>
                    </div>
                </div>
            </form>
        </dialog>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const products = @json($items);
            const noImage = @json($noImage);
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
                || document.querySelector('#payment-form input[name="_token"]')?.value
                || '';

            const urls = {
                getCart: @json(route('cashier.cart.index')),
                addCart: @json(route('cashier.cart.add')),
                updateCart: @json(route('cashier.cart.update', ['productId' => '__ID__'])),
                removeCart: @json(route('cashier.cart.remove', ['productId' => '__ID__'])),
                clearCart: @json(route('cashier.cart.clear')),
                checkDiscount: @json(route('cashier.discount.check')),
                checkout: @json(route('cashier.checkout')),
            };

            let activeCategory = 'Semua';
            let searchQuery = '';
            let activeDetailProductId = null;
            let cartState = { items: [], total_items: 0, total_price: 0 };
            let discountState = { code: '', name: '', type: null, value: 0, amount: 0 };
            let isBusy = false;
            let isPaymentBusy = false;

            const productGrid = document.getElementById('product-grid');
            const productEmpty = document.getElementById('product-empty');
            const searchInput = document.getElementById('search-product');
            const categoryFilter = document.getElementById('category-filter');
            const cartAlert = document.getElementById('cart-alert');
            const cartDialog = document.getElementById('cart-dialog');
            const productDetailDialog = document.getElementById('product-detail-dialog');
            const productDetailAddBtn = document.getElementById('product-detail-add-btn');
            const cartOpenBtn = document.getElementById('cart-open-btn');
            const cartCloseBtn = document.getElementById('cart-close-btn');
            const cartCount = document.getElementById('cart-count');

            const cartItemsEl = document.getElementById('cart-items');
            const cartEmptyEl = document.getElementById('cart-empty');
            const clearCartBtn = document.getElementById('clear-cart-btn');
            const summaryQty = document.getElementById('summary-qty');
            const summarySubtotal = document.getElementById('summary-subtotal');
            const summaryDiscount = document.getElementById('summary-discount');
            const discountBadge = document.getElementById('discount-badge');
            const summaryTotal = document.getElementById('summary-total');
            const checkoutBtn = document.getElementById('checkout-btn');
            const paymentForm = document.getElementById('payment-form');
            const paymentInput = document.getElementById('paid-amount');
            const discountInput = document.getElementById('discount-code');
            const applyDiscountBtn = document.getElementById('apply-discount-btn');
            const removeDiscountBtn = document.getElementById('remove-discount-btn');
            const discountFeedback = document.getElementById('discount-feedback');
            const paymentAlert = document.getElementById('payment-alert');
            const checkoutSuccess = document.getElementById('checkout-success');
            const changeAmount = document.getElementById('change-amount');

            const formatRupiah = (angka) => 'Rp ' + Number(angka || 0).toLocaleString('id-ID');

            function formatAmountInput(input) {
                const previousValue = input.value;
                const cursorPosition = input.selectionStart ?? previousValue.length;
                const digitsBeforeCursor = previousValue.slice(0, cursorPosition).replace(/\D/g, '').length;
                const digits = previousValue.replace(/\D/g, '');
                const formattedValue = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

                input.value = formattedValue;

                let nextCursorPosition = 0;
                let digitsSeen = 0;
                while (nextCursorPosition < formattedValue.length && digitsSeen < digitsBeforeCursor) {
                    if (/\d/.test(formattedValue[nextCursorPosition])) digitsSeen++;
                    nextCursorPosition++;
                }
                input.setSelectionRange(nextCursorPosition, nextCursorPosition);
            }

            const getPaymentAmount = () => Number(paymentInput.value.replace(/\D/g, '') || 0);

            function esc(value) {
                return String(value ?? '').replace(/[&<>"']/g, (c) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
                }[c]));
            }

            function promoView(item = {}) {
                const normalPrice = Number(item.original_price ?? item.normal_price ?? item.price ?? 0);
                const promoPrice = Number(item.promo_price ?? item.sale_price ?? item.price ?? 0);
                const active = (item.is_promo_active === true || item.promo_enabled === true || item.has_promo === true)
                    && promoPrice > 0
                    && promoPrice < normalPrice;
                return {
                    active,
                    normalPrice,
                    promoPrice: active ? promoPrice : normalPrice,
                    name: item.promo_name || 'Promo',
                    discount: Math.max(0, normalPrice - promoPrice),
                    discountLabel: String(item.promo_type || '').toLowerCase() === 'percentage'
                        ? `-${Number(item.promo_value || 0)}%`
                        : `-${formatRupiah(Math.max(0, normalPrice - promoPrice))}`,
                };
            }

            function renderPromoPrice(item = {}, size = 'card') {
                const promo = promoView(item);
                if (!promo.active) {
                    const cls = size === 'detail'
                        ? 'text-lg font-bold tabular-nums text-[#173653]'
                        : size === 'cart'
                            ? 'text-xs font-semibold tabular-nums text-[#163a63]'
                            : 'text-[13px] font-semibold tabular-nums text-[#163a63]';
                    return `<span class="${cls}">${formatRupiah(promo.normalPrice)}</span>`;
                }
                return `<div class="flex flex-wrap items-baseline gap-x-2 gap-y-1">
                    <span class="${size === 'detail' ? 'text-xs' : size === 'cart' ? 'text-[10px]' : 'text-[11px]'} tabular-nums text-[#7c90a5] line-through">${formatRupiah(promo.normalPrice)}</span>
                    <span class="${size === 'detail' ? 'text-lg' : size === 'cart' ? 'text-xs' : 'text-[13px]'} font-bold tabular-nums text-emerald-700">${formatRupiah(promo.promoPrice)}</span>
                </div>`;
            }

            function openProductDetail(id) {
                const product = products.find((item) => Number(item.id) === Number(id));
                if (!product) return;

                activeDetailProductId = Number(product.id);
                const promo = promoView(product);
                const stock = Number(product.stock || 0);

                document.getElementById('product-detail-code').textContent = product.code || '-';
                document.getElementById('product-detail-name').textContent = product.name || '-';
                document.getElementById('product-detail-category').textContent = product.category || 'Umum';
                document.getElementById('product-detail-description').textContent = product.description || 'Tidak ada deskripsi produk.';
                document.getElementById('product-detail-price').innerHTML = renderPromoPrice(product, 'detail');

                const stockEl = document.getElementById('product-detail-stock');
                if (stock <= 0) {
                    stockEl.textContent = 'Stok habis';
                    stockEl.className = 'inline-flex rounded border border-red-200 bg-red-50 px-2 py-0.5 text-[11px] font-semibold text-[#b91c1c]';
                } else if (stock <= 5) {
                    stockEl.textContent = `Sisa ${stock}`;
                    stockEl.className = 'inline-flex rounded border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-[#b45309]';
                } else {
                    stockEl.textContent = `Stok ${stock}`;
                    stockEl.className = 'inline-flex rounded border border-[#dbe3ec] bg-[#f7f9fc] px-2 py-0.5 text-[11px] font-semibold text-[#344d65]';
                }

                const badgeEl = document.getElementById('product-detail-promo-badge');
                if (promo.active) {
                    badgeEl.textContent = promo.discountLabel;
                    badgeEl.classList.remove('hidden');
                } else {
                    badgeEl.textContent = '';
                    badgeEl.classList.add('hidden');
                }

                const promoDetail = document.getElementById('product-detail-promo');
                if (promo.active) {
                    promoDetail.textContent = `${product.promo_label || 'Promo aktif'} · Hemat ${formatRupiah(promo.discount)} per pcs`;
                    promoDetail.classList.remove('hidden');
                } else {
                    promoDetail.textContent = '';
                    promoDetail.classList.add('hidden');
                }

                const image = document.getElementById('product-detail-image');
                image.onerror = () => { image.onerror = null; image.src = noImage; };
                image.src = product.image_url || noImage;
                image.alt = product.name || 'Foto produk';

                productDetailAddBtn.disabled = stock <= 0 || isBusy || isPaymentBusy;

                if (typeof productDetailDialog.showModal === 'function') {
                    productDetailDialog.showModal();
                } else {
                    productDetailDialog.setAttribute('open', '');
                }
            }

            function closeProductDetail() {
                activeDetailProductId = null;
                if (productDetailDialog?.open) {
                    productDetailDialog.close();
                } else {
                    productDetailDialog.removeAttribute('open');
                }
            }

            function showAlert(message) {
                const alert = cartDialog.open ? paymentAlert : cartAlert;
                if (!message) {
                    alert.classList.add('hidden');
                    alert.textContent = '';
                    return;
                }
                alert.textContent = message;
                alert.classList.remove('hidden');
            }

            function showPaymentAlert(message) {
                paymentAlert.textContent = message;
                paymentAlert.classList.toggle('hidden', !message);
            }

            function setDiscountFeedback(message, isError = false) {
                if (!message) {
                    discountFeedback.textContent = '';
                    discountFeedback.classList.add('hidden');
                    return;
                }
                discountFeedback.textContent = message;
                discountFeedback.className = isError
                    ? 'text-xs font-medium text-[#b91c1c]'
                    : 'text-xs font-medium text-emerald-700';
                discountFeedback.classList.remove('hidden');
            }

            function clearDiscountState(keepInput = false) {
                discountState = { code: '', name: '', type: null, value: 0, amount: 0 };
                if (!keepInput) discountInput.value = '';
                removeDiscountBtn.classList.add('hidden');
                discountBadge.classList.add('hidden');
                discountBadge.textContent = '';
                setDiscountFeedback('');
            }

            function resetPaymentState(keepSuccess = false) {
                paymentInput.value = '';
                clearDiscountState(false);
                showPaymentAlert('');
                if (!keepSuccess) {
                    checkoutSuccess.textContent = '';
                    checkoutSuccess.classList.add('hidden');
                }
            }

            function computeDiscountAmount(subtotal) {
                if (!discountState.code || subtotal <= 0) return 0;
                if (discountState.type === 'percentage' || discountState.type === 'percent') {
                    return Math.min(subtotal, (subtotal * Number(discountState.value || 0)) / 100);
                }
                return Math.min(subtotal, Number(discountState.amount || discountState.value || 0));
            }

            function getCartTotals() {
                const entries = cartState.items || [];
                const fallbackSubtotal = entries.reduce((sum, item) => sum + (Number(item.price) * Number(item.quantity)), 0);
                const subtotalAmount = Number(cartState.total_price ?? fallbackSubtotal);
                const discountAmount = discountState.code ? Math.min(subtotalAmount, computeDiscountAmount(subtotalAmount)) : 0;
                const finalTotal = Math.max(0, subtotalAmount - discountAmount);
                return { subtotalAmount, discountAmount, finalTotal };
            }

            function syncPaymentSummary() {
                const entries = cartState.items || [];
                const { subtotalAmount, discountAmount, finalTotal } = getCartTotals();
                const paid = getPaymentAmount();
                const hasPaidInput = paymentInput.value.replace(/\D/g, '').length > 0;

                summarySubtotal.textContent = formatRupiah(subtotalAmount);

                if (discountState.code) {
                    const label = (discountState.type === 'percentage' || discountState.type === 'percent')
                        ? `${discountState.code} · ${discountState.value}%`
                        : discountState.code;
                    discountBadge.textContent = label;
                    discountBadge.classList.remove('hidden');
                    summaryDiscount.textContent = `- ${formatRupiah(discountAmount)}`;
                    document.getElementById('summary-total-discount-note')?.classList.remove('hidden');
                } else {
                    discountBadge.classList.add('hidden');
                    summaryDiscount.textContent = '- Rp 0';
                    document.getElementById('summary-total-discount-note')?.classList.add('hidden');
                }

                summaryTotal.textContent = formatRupiah(finalTotal);

                if (entries.length === 0 || !hasPaidInput) {
                    changeAmount.textContent = 'Rp 0';
                    changeAmount.className = 'font-semibold tabular-nums text-[#20354a]';
                    checkoutBtn.disabled = true;
                    return;
                }

                if (paid < finalTotal) {
                    const shortage = finalTotal - paid;
                    changeAmount.textContent = `Kurang ${formatRupiah(shortage)}`;
                    changeAmount.className = 'font-semibold tabular-nums text-[#b91c1c]';
                    checkoutBtn.disabled = true;
                    return;
                }

                changeAmount.textContent = formatRupiah(paid - finalTotal);
                changeAmount.className = 'font-semibold tabular-nums text-emerald-700';
                checkoutBtn.disabled = isBusy || isPaymentBusy;
            }

            function getCartItemMap() {
                const map = {};
                for (const item of (cartState.items || [])) {
                    map[Number(item.product_id)] = item;
                }
                return map;
            }

            function renderProducts() {
                const q = searchQuery.trim().toLowerCase();
                const cartMap = getCartItemMap();

                const filtered = products.filter((p) => {
                    const matchCat = activeCategory === 'Semua' || p.category === activeCategory;
                    const matchSearch = !q || p.name.toLowerCase().includes(q) || p.code.toLowerCase().includes(q);
                    return matchCat && matchSearch;
                });

                if (filtered.length === 0) {
                    productGrid.innerHTML = '';
                    productEmpty.classList.remove('hidden');
                    return;
                }

                productEmpty.classList.add('hidden');
                productGrid.innerHTML = filtered.map((p) => {
                    const isHabis = p.stock <= 0;
                    const inCartQty = Number(cartMap[Number(p.id)]?.quantity || 0);
                    const isLow = p.stock > 0 && p.stock <= 5;
                    const imgSrc = p.image_url || noImage;
                    const descriptionText = String(p.description || '').trim();

                    const cardClass = isHabis
                        ? 'border-[#dbe3ec] bg-[#f7f9fc] text-[#8496a9]'
                        : inCartQty > 0
                            ? 'border-[#2b6da8] bg-[#f3f7fb]'
                            : 'border-[#dbe3ec] bg-white hover:border-[#8da9c3]';

                    const stockBadge = isHabis
                        ? '<span class="rounded-full bg-[#fbecee] px-2 py-0.5 text-[10px] font-semibold text-[#b91c1c]">Habis</span>'
                        : isLow
                            ? `<span class="rounded-full bg-[#fff4e5] px-2 py-0.5 text-[10px] font-semibold text-[#b45309]">Sisa ${p.stock}</span>`
                            : `<span class="text-[10px] font-medium text-[#53677d]">Stok: ${p.stock}</span>`;

                    return `
                    <article data-product-detail="${p.id}" class="product-card flex min-w-0 cursor-pointer flex-col overflow-hidden rounded-xl border transition-colors hover:shadow-md ${cardClass}">
                                <div class="relative">
                                    <img data-kasir-thumb src="${esc(imgSrc)}" alt="${esc(p.name)}" width="320" height="240" loading="lazy" class="aspect-[4/3] w-full bg-[#f7f9fc] object-cover">
                                    ${promoView(p).active ? `<span class="pointer-events-none absolute left-2 top-2 rounded-md bg-emerald-700 px-2 py-1 text-[10px] font-bold text-white shadow">${esc(promoView(p).discountLabel)}</span>` : ''}
                                    ${inCartQty > 0 ? `<span class="absolute right-2 top-2 grid h-6 min-w-6 place-items-center rounded-full bg-[#163a63] px-1.5 text-[11px] font-semibold text-white">${inCartQty}</span>` : ''}
                                </div>
                                <div class="flex flex-1 flex-col p-4">
                                    <div class="min-w-0">
                                        <p class="truncate text-[10px] font-medium text-[#53677d]">${esc(p.category)}</p>
                                        <h2 class="mt-0.5 line-clamp-2 text-[13px] font-semibold leading-tight ${isHabis ? 'text-[#8496a9]' : 'text-[#173653]'}">${esc(p.name)}</h2>
                                        ${descriptionText ? `<p class="mt-2 line-clamp-2 text-xs leading-5 ${isHabis ? 'text-[#9aaabe]' : 'text-[#64788c]'}">${esc(descriptionText)}</p>` : `<p class="mt-2 text-xs text-[#9aaabe]">Tidak ada deskripsi</p>`}
                                    </div>
                                    <div class="mt-auto space-y-2 pt-2.5">
                                        <div class="flex min-h-12 flex-col items-start justify-center gap-2 px-1 py-2">
                                            ${renderPromoPrice(p)}
                                            ${stockBadge}
                                        </div>
                                        <button
                                            type="button"
                                            data-add-id="${p.id}"
                                            aria-label="Tambah ${esc(p.name)} ke keranjang"
                                            ${isHabis || isBusy || isPaymentBusy ? 'disabled' : ''}
                                            class="h-9 w-full rounded-md bg-[#163a63] px-2.5 text-xs font-semibold text-white transition-colors hover:bg-[#1e4b7e] active:bg-[#102d4e] disabled:cursor-not-allowed disabled:bg-[#cbd7e3] disabled:text-[#53677d]"
                                        >
                                            Tambah
                                        </button>
                                    </div>
                                </div>
                            </article>
                        `;
                }).join('');

                productGrid.querySelectorAll('.product-card[data-product-detail]').forEach((productCard) => {
                    productCard.addEventListener('click', (event) => {
                        if (event.target.closest('[data-add-id]')) return;
                        openProductDetail(Number(productCard.dataset.productDetail));
                    });
                    productCard.addEventListener('keydown', (event) => {
                        if (event.target === productCard && (event.key === 'Enter' || event.key === ' ')) {
                            event.preventDefault();
                            openProductDetail(Number(productCard.dataset.productDetail));
                        }
                    });
                    productCard.tabIndex = 0;
                    productCard.setAttribute('role', 'button');
                    productCard.setAttribute('aria-label', `Lihat detail ${productCard.querySelector('h2')?.textContent || 'produk'}`);
                });
            }

            function renderCart() {
                const entries = cartState.items || [];
                const itemCount = Number(cartState.total_items ?? entries.reduce((total, item) => total + Number(item.quantity), 0));
                cartCount.textContent = String(itemCount);
                cartOpenBtn.setAttribute('aria-label', `Buka keranjang, ${itemCount} item`);

                if (entries.length === 0) {
                    cartItemsEl.innerHTML = '';
                    cartEmptyEl.classList.remove('hidden');
                    clearCartBtn.classList.add('hidden');
                    summaryQty.textContent = '0 pcs';
                    applyDiscountBtn.disabled = true;
                    syncPaymentSummary();
                    return;
                }

                cartEmptyEl.classList.add('hidden');
                clearCartBtn.classList.remove('hidden');

                let totalQty = 0;
                cartItemsEl.innerHTML = entries.map((item) => {
                    const pid = Number(item.product_id);
                    const qty = Number(item.quantity);
                    const price = Number(item.price);
                    const maxStock = Number(item.stock ?? 999999);
                    const lineSubtotal = Number(item.subtotal ?? (price * qty));
                    totalQty += qty;
                    const imgSrc = item.image_url || noImage;

                    return `
                            <div class="space-y-3 py-4 first:pt-2 last:pb-4">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <img data-kasir-thumb src="${esc(imgSrc)}" alt="" width="80" height="80" loading="lazy" class="h-10 w-10 shrink-0 rounded-md border border-[#dbe3ec] bg-[#f7f9fc] object-cover">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold leading-snug text-[#173653]">${esc(item.product_name)}</p>
                                            <div class="mt-0.5">${renderPromoPrice(item, 'cart')} <span class="text-[10px] text-[#53677d]">/ pcs</span></div>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        data-remove-id="${pid}"
                                        ${isBusy || isPaymentBusy ? 'disabled' : ''}
                                        aria-label="Hapus ${esc(item.product_name)}"
                                        class="grid h-11 w-11 shrink-0 place-items-center rounded-md text-[#8496a9] transition-colors hover:bg-red-50 hover:text-[#b91c1c] disabled:cursor-not-allowed disabled:opacity-40"
                                    >
                                        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                    </button>
                                </div>

                                <div class="flex items-center justify-between gap-3 pl-[52px]">
                                    <div class="inline-flex h-8 items-center overflow-hidden rounded-md border border-[#cbd7e3] bg-white">
                                        <button type="button" data-dec-id="${pid}" data-current-qty="${qty}" ${isBusy || isPaymentBusy ? 'disabled' : ''} aria-label="Kurangi jumlah ${esc(item.product_name)}" class="grid h-7 w-7 shrink-0 place-items-center text-sm font-medium text-[#315675] transition-colors hover:bg-[#f3f7fb] active:bg-[#e7edf3] disabled:cursor-not-allowed disabled:opacity-40">−</button>
                                        <span class="min-w-7 border-x border-[#e7edf3] px-1 text-center text-xs font-semibold tabular-nums text-[#20354a]">${qty}</span>
                                        <button type="button" data-inc-id="${pid}" data-current-qty="${qty}" ${qty >= maxStock || isBusy || isPaymentBusy ? 'disabled' : ''} aria-label="Tambah jumlah ${esc(item.product_name)}" class="grid h-7 w-7 shrink-0 place-items-center text-sm font-medium text-[#315675] transition-colors hover:bg-[#f3f7fb] active:bg-[#e7edf3] disabled:cursor-not-allowed disabled:opacity-40">+</button>
                                    </div>
                                    <span class="text-sm font-semibold tabular-nums text-[#163a63]">${formatRupiah(lineSubtotal)}</span>
                                </div>
                            </div>
                        `;
                }).join('');

                summaryQty.textContent = `${Number(cartState.total_items ?? totalQty)} pcs`;
                applyDiscountBtn.disabled = isBusy || isPaymentBusy || entries.length === 0;
                syncPaymentSummary();
            }

            async function requestCart(url, method = 'GET', payload = null) {
                isBusy = true;
                renderProducts();
                renderCart();

                try {
                    const options = {
                        method,
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    };
                    if (method !== 'GET') options.headers['X-CSRF-TOKEN'] = csrfToken;
                    if (payload !== null) {
                        options.headers['Content-Type'] = 'application/json';
                        options.body = JSON.stringify(payload);
                    }

                    const res = await fetch(url, options);
                    const data = await res.json();

                    if (!res.ok) {
                        showAlert(data.message || 'Gagal memperbarui keranjang.');
                        return;
                    }

                    showAlert('');
                    cartState = {
                        items: Array.isArray(data.items) ? data.items : [],
                        total_items: Number(data.total_items ?? 0),
                        total_price: Number(data.total_price ?? 0),
                    };
                    resetPaymentState();
                } catch (err) {
                    showAlert('Terjadi kesalahan koneksi saat sinkronisasi keranjang.');
                } finally {
                    isBusy = false;
                    renderProducts();
                    renderCart();
                }
            }

            function addToCart(productId) {
                const product = products.find((p) => Number(p.id) === Number(productId));
                if (!product || product.stock <= 0) return;
                const existing = getCartItemMap()[Number(productId)];
                if (!existing) return requestCart(urls.addCart, 'POST', { product_id: Number(productId), quantity: 1 });
                const nextQty = Number(existing.quantity) + 1;
                if (nextQty > product.stock) return;
                return requestCart(urls.updateCart.replace('__ID__', encodeURIComponent(productId)), 'PATCH', { quantity: nextQty });
            }

            function updateQuantity(productId, nextQty) {
                if (nextQty <= 0) return removeFromCart(productId);
                return requestCart(urls.updateCart.replace('__ID__', encodeURIComponent(productId)), 'PATCH', { quantity: Number(nextQty) });
            }

            function removeFromCart(productId) {
                return requestCart(urls.removeCart.replace('__ID__', encodeURIComponent(productId)), 'DELETE');
            }

            function clearCart() {
                return requestCart(urls.clearCart, 'DELETE');
            }

            async function applyDiscount() {
                const rawCode = discountInput.value.trim().toUpperCase();
                if (!rawCode) {
                    setDiscountFeedback('Masukkan kode diskon terlebih dahulu.', true);
                    return;
                }
                if ((cartState.items || []).length === 0) {
                    setDiscountFeedback('Keranjang masih kosong.', true);
                    return;
                }

                isPaymentBusy = true;
                renderCart();

                try {
                    const response = await fetch(urls.checkDiscount, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({ discount_code: rawCode }),
                    });
                    const result = await response.json();

                    if (!response.ok) {
                        clearDiscountState(true);
                        showPaymentAlert('');
                        setDiscountFeedback(result.message || 'Kode diskon tidak valid.', true);
                        return;
                    }

                    const d = result.data;
                    discountState = {
                        code: d.discount_code,
                        name: d.discount_name || '',
                        type: d.type,
                        value: Number(d.value ?? 0),
                        amount: Number(d.discount_amount ?? 0),
                    };
                    discountInput.value = d.discount_code;
                    removeDiscountBtn.classList.remove('hidden');
                    showPaymentAlert('');
                    setDiscountFeedback(
                        `${result.message || 'Kode diskon diterapkan'} (${d.discount_name ? d.discount_name + ' · ' : ''}Potongan ${formatRupiah(d.discount_amount)})`,
                        false
                    );
                } catch (error) {
                    setDiscountFeedback('Terjadi kesalahan koneksi saat memeriksa kode diskon.', true);
                } finally {
                    isPaymentBusy = false;
                    renderCart();
                }
            }

            async function submitCheckout(event) {
                event.preventDefault();
                const { finalTotal } = getCartTotals();
                const paid = getPaymentAmount();

                if ((cartState.items || []).length === 0) {
                    showPaymentAlert('Keranjang masih kosong.');
                    return;
                }

                if (paid < finalTotal) {
                    showPaymentAlert('Nominal pembayaran kurang dari total setelah diskon.');
                    return;
                }

                isPaymentBusy = true;
                renderProducts();
                renderCart();

                let receiptWindow = window.open('about:blank', '_blank');
                if (receiptWindow) receiptWindow.opener = null;

                try {
                    const response = await fetch(urls.checkout, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            paid_amount: paid,
                            discount_code: discountState.code || null,
                        }),
                    });
                    const result = await response.json();

                    if (!response.ok) {
                        receiptWindow?.close();
                        showPaymentAlert(result.message || 'Transaksi tidak dapat diselesaikan.');
                        return;
                    }

                    const transaction = result.data;
                    const receiptUrl = transaction.receipt_url
                        ? new URL(transaction.receipt_url, window.location.origin)
                        : null;

                    if (receiptUrl && receiptUrl.origin === window.location.origin) {
                        if (receiptWindow) {
                            receiptWindow.location.href = receiptUrl.href;
                        }
                    } else {
                        receiptWindow?.close();
                        receiptWindow = null;
                    }

                    for (const soldItem of transaction.items) {
                        const product = products.find((item) => Number(item.id) === Number(soldItem.product_id));
                        if (product) product.stock = Math.max(0, product.stock - Number(soldItem.quantity));
                    }

                    cartState = { items: [], total_items: 0, total_price: 0 };
                    resetPaymentState(true);
                    checkoutSuccess.textContent = `Transaksi ${transaction.transaction_code} berhasil disimpan. Kembalian ${formatRupiah(transaction.change_amount)}.`;
                    if (receiptUrl && receiptUrl.origin === window.location.origin) {
                        const receiptLink = document.createElement('a');
                        receiptLink.href = receiptUrl.href;
                        receiptLink.target = '_blank';
                        receiptLink.rel = 'noopener';
                        checkoutSuccess.append(' ', receiptLink);
                    }
                    checkoutSuccess.classList.remove('hidden');
                } catch (error) {
                    receiptWindow?.close();
                    showPaymentAlert('Terjadi kesalahan koneksi saat menyelesaikan transaksi.');
                } finally {
                    isPaymentBusy = false;
                    renderProducts();
                    renderCart();
                }
            }

            document.addEventListener('error', (e) => {
                const img = e.target;
                if (img.tagName !== 'IMG' || (img.dataset.kasirThumb === undefined && img.id !== 'product-detail-image') || img.dataset.fallback) return;
                img.dataset.fallback = '1';
                img.src = noImage;
            }, true);

            searchInput.addEventListener('input', (e) => { searchQuery = e.target.value; renderProducts(); });

            categoryFilter.addEventListener('change', (e) => {
                activeCategory = e.target.value;
                renderProducts();
            });

            productGrid.addEventListener('click', (event) => {
                const target = event.target instanceof Element ? event.target : event.target.parentElement;
                const addButton = target?.closest('[data-add-id]');
                if (addButton && !addButton.disabled) addToCart(Number(addButton.dataset.addId));
            });

            cartItemsEl.addEventListener('click', (e) => {
                const incBtn = e.target.closest('[data-inc-id]');
                const decBtn = e.target.closest('[data-dec-id]');
                const remBtn = e.target.closest('[data-remove-id]');
                if (incBtn) updateQuantity(Number(incBtn.dataset.incId), Number(incBtn.dataset.currentQty) + 1);
                if (decBtn) updateQuantity(Number(decBtn.dataset.decId), Number(decBtn.dataset.currentQty) - 1);
                if (remBtn) removeFromCart(Number(remBtn.dataset.removeId));
            });

            clearCartBtn.addEventListener('click', clearCart);
            cartOpenBtn.addEventListener('click', () => cartDialog.showModal());
            cartCloseBtn.addEventListener('click', () => cartDialog.close());
            document.getElementById('product-detail-close')?.addEventListener('click', closeProductDetail);
            document.getElementById('product-detail-cancel')?.addEventListener('click', closeProductDetail);
            productDetailDialog?.addEventListener('click', (e) => {
                if (e.target === productDetailDialog) closeProductDetail();
            });
            productDetailAddBtn?.addEventListener('click', () => {
                if (!activeDetailProductId) return;
                const id = activeDetailProductId;
                closeProductDetail();
                addToCart(id);
            });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && cartDialog.open) cartDialog.close(); });
            cartDialog.addEventListener('click', (e) => { if (e.target === cartDialog) cartDialog.close(); });

            applyDiscountBtn.addEventListener('click', applyDiscount);
            removeDiscountBtn.addEventListener('click', () => {
                clearDiscountState(false);
                showPaymentAlert('');
                renderCart();
            });
            discountInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    applyDiscount();
                }
            });
            discountInput.addEventListener('input', () => {
                const normalized = discountInput.value.trim().toUpperCase();
                if (discountState.code && normalized !== discountState.code) {
                    clearDiscountState(true);
                    showPaymentAlert('');
                    renderCart();
                }
            });

            paymentInput.addEventListener('input', () => {
                formatAmountInput(paymentInput);
                showPaymentAlert('');
                syncPaymentSummary();
            });
            paymentForm.addEventListener('submit', submitCheckout);

            formatAmountInput(paymentInput);
            renderProducts();
            renderCart();
            requestCart(urls.getCart, 'GET');
        });
    </script>
@endpush