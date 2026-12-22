@extends('layouts.app')

@section('title', 'Kasir | SimplePOS')
@section('page-heading', 'Kasir')

@section('content')
@php
    $noImageSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="8" fill="#eef4fa"/><circle cx="22" cy="24" r="5" fill="#b8d2ea"/><path d="M8 50l15-16 10 10 8-8 15 14z" fill="#b8d2ea"/></svg>';
    $noImage = 'data:image/svg+xml,' . rawurlencode($noImageSvg);

    $items = ($products ?? collect())->map(fn ($p) => [
        'id' => $p->id,
        'code' => $p->product_code ?? '-',
        'name' => $p->product_name,
        'category' => is_object($p->category ?? null) ? ($p->category->name ?? 'Umum') : ($p->category ?? 'Umum'),
        'price' => (float) $p->price,
        'stock' => (int) $p->stock,
        'image_url' => !empty($p->image_url)
            ? $p->image_url
            : (!empty($p->image) ? asset('storage/' . $p->image) : null),
    ])->values();

    $categoriesList = $items->pluck('category')->unique()->prepend('Semua')->values();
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
        <button
            id="cart-open-btn"
            type="button"
            aria-haspopup="dialog"
            aria-controls="cart-dialog"
            aria-label="Buka keranjang, 0 item"
            class="inline-flex h-11 items-center gap-2 rounded-md bg-[#163a63] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#1e4b7e] active:bg-[#102d4e] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
        >
            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.96-1.6L22 7H5"/></svg>
            <span>Keranjang</span>
            <span id="cart-count" aria-live="polite" class="grid min-h-6 min-w-6 place-items-center rounded-full bg-white/15 px-1.5 text-[11px] tabular-nums">0</span>
        </button>

        <a href="#" class="inline-flex h-11 items-center gap-2.5 rounded-md border border-[#cbd7e3] bg-white px-4 text-xs font-semibold text-[#315675] transition-colors hover:border-[#8da9c3] hover:bg-[#f3f7fb] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/></svg>
            <span>Riwayat Transaksi</span>
        </a>
    </div>
</div>


    {{-- Pesan Error / Feedback API Keranjang --}}
    <div id="cart-alert" role="alert" class="hidden rounded-md border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-[#b91c1c]"></div>

    <section class="@container min-w-0 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <label class="flex h-11 w-full items-center gap-2.5 rounded-md border border-[#cbd7e3] bg-white px-3.5 text-[#53677d] focus-within:border-[#2b6da8] focus-within:ring-2 focus-within:ring-[#2b6da8]/15 sm:w-80">
                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input
                        id="search-product"
                        type="text"
                        placeholder="Cari nama atau kode produk..."
                        class="w-full bg-transparent text-sm text-[#20354a] placeholder:text-[#8496a9] focus:outline-none"
                    >
                </label>

                <div id="category-filters" class="flex flex-wrap gap-2">
                    @foreach ($categoriesList as $cat)
                        <button
                            type="button"
                            data-category="{{ $cat }}"
                            class="category-btn h-11 rounded-full border px-4 text-xs font-semibold transition-colors {{ $cat === 'Semua' ? 'border-[#163a63] bg-[#163a63] text-white' : 'border-[#cbd7e3] bg-white text-[#53677d] hover:border-[#8da9c3] hover:text-[#20354a]' }}"
                        >
                            {{ $cat }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div id="product-grid" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {{-- Dirender via JavaScript --}}
            </div>

            <div id="product-empty" class="hidden rounded-lg border border-[#dbe3ec] bg-white px-6 py-12 text-center">
                <p class="text-sm font-semibold text-[#344d65]">Produk tidak ditemukan</p>
                <p class="mt-1.5 text-xs text-[#53677d]">Coba gunakan kata kunci atau kategori lain.</p>
            </div>
    </section>

    <dialog
        id="cart-dialog"
        aria-labelledby="cart-dialog-title"
        class="fixed inset-0 m-auto h-dvh max-h-dvh w-full max-w-none overflow-hidden border-0 bg-white p-0 text-[#20354a] shadow-xl backdrop:bg-[#163a63]/55 sm:h-auto sm:max-h-[90dvh] sm:max-w-2xl sm:rounded-lg"
    >
        <form id="payment-form" method="POST" action="{{ route('cashier.checkout') }}" class="flex max-h-dvh flex-col sm:max-h-[90dvh]">
            @csrf
            <div class="flex items-center justify-between gap-4 border-b border-[#e7edf3] px-5 py-4 sm:px-6">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#53677d]">Keranjang belanja</p>
                    <h2 id="cart-dialog-title" class="mt-1 text-lg font-semibold leading-tight text-[#173653]">Detail Transaksi</h2>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        id="clear-cart-btn"
                        type="button"
                        class="hidden min-h-11 rounded-md px-3 text-xs font-semibold text-[#b91c1c] transition-colors hover:bg-red-50 active:bg-red-100"
                    >
                        Kosongkan
                    </button>
                    <button
                        id="cart-close-btn"
                        type="button"
                        aria-label="Tutup keranjang"
                        class="grid h-11 w-11 place-items-center rounded-md text-[#53677d] transition-colors hover:bg-[#f3f7fb] hover:text-[#173653] active:bg-[#e7edf3]"
                    >
                        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m18 6-12 12M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <div id="payment-alert" role="alert" class="mx-5 mt-4 hidden rounded-md border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-[#b91c1c] sm:mx-6"></div>
            <div id="checkout-success" role="status" class="mx-5 mt-4 hidden rounded-md border border-green-200 bg-green-50 px-4 py-3 text-xs font-medium text-green-800 sm:mx-6"></div>

            <div id="cart-items" class="min-h-0 flex-1 divide-y divide-[#e7edf3] overflow-y-auto px-5 sm:px-6">
                {{-- Dirender via JavaScript --}}
            </div>

            <div id="cart-empty" class="mx-5 my-4 rounded-md bg-[#f7f9fc] px-4 py-8 text-center sm:mx-6">
                <p class="text-xs font-semibold text-[#344d65]">Keranjang masih kosong</p>
                <p class="mt-1.5 text-[11px] text-[#53677d]">Tambahkan produk untuk memulai transaksi.</p>
            </div>

            <div class="min-h-0 space-y-4 overflow-y-auto border-t border-[#e7edf3] px-5 py-4 sm:px-6">
                <div class="flex items-center justify-between gap-4 text-sm text-[#53677d]">
                    <span>Jumlah item</span>
                    <span id="summary-qty" class="font-semibold tabular-nums text-[#20354a]">0 pcs</span>
                </div>
                <div class="flex items-center justify-between gap-4 text-sm text-[#53677d]">
                    <span>Subtotal</span>
                    <span id="summary-subtotal" class="font-semibold tabular-nums text-[#20354a]">Rp 0</span>
                </div>
                <div class="space-y-2 rounded-md border border-[#e7edf3] bg-[#f7f9fc] p-3">
                <div class="flex gap-2">
                    <label for="discount-code-input" class="sr-only">Kode diskon</label>
                    <input
                        id="discount-code-input"
                        type="text"
                        placeholder="Masukkan kode diskon..."
                        class="h-10 flex-1 rounded-md border border-[#cbd7e3] bg-white px-3 font-mono text-xs uppercase text-[#20354a] placeholder:font-sans placeholder:normal-case placeholder:text-[#7c90a5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                    >
                    <button
                        id="apply-discount-btn"
                        type="button"
                        class="h-10 shrink-0 rounded-md border border-[#163a63] bg-white px-3.5 text-xs font-semibold text-[#163a63] transition-colors hover:bg-[#eef4fa] disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Pakai
                    </button>
                </div>

                <div id="applied-discount-badge" class="hidden items-center justify-between gap-2 text-xs text-[#163a63]">
                    <span id="applied-discount-label" class="font-medium"></span>
                    <button id="remove-discount-btn" type="button" class="font-semibold text-[#b91c1c] hover:underline">
                        Lepas
                    </button>
                </div>
                <p id="discount-feedback" class="hidden text-[11px] font-medium"></p>
            </div>

            <div class="flex items-center justify-between gap-4 text-sm text-[#53677d]">
                <span>Potongan diskon</span>
                <span id="summary-discount" class="font-semibold tabular-nums text-[#2f6a47]">-Rp 0</span>
            </div>
                <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
                    <label class="grid gap-2 text-xs font-semibold text-[#344d65]" for="paid-amount">
                        <span>Uang yang dibayarkan</span>
                        <div class="flex h-11 w-full overflow-hidden rounded-md border border-[#cbd7e3] bg-white focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-[#2b6da8]">
                            <span class="inline-flex select-none items-center border-r border-[#cbd7e3] bg-[#f7f9fc] px-3 text-xs font-semibold text-[#53677d]">
                                Rp
                            </span>
                            <input
                                id="paid-amount"
                                name="paid_amount"
                                type="text"
                                inputmode="numeric"
                                required
                                value="{{ old('paid_amount') }}"
                                placeholder="0"
                                class="h-full w-full border-0 bg-transparent px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus:outline-none"
                            >
                        </div>
                    </label>
                    <button
                        id="calculate-payment-btn"
                        type="button"
                        disabled
                        class="h-11 rounded-md border border-[#cbd7e3] px-4 text-xs font-semibold text-[#315675] transition-colors hover:bg-[#f3f7fb] active:bg-[#e7edf3] disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Hitung kembalian
                    </button>
                </div>
                <div class="flex items-center justify-between gap-4 border-t border-dashed border-[#cbd7e3] pt-3 font-semibold text-[#173653]">
                    <span class="text-base">Total Pembayaran</span>
                    <span id="summary-total" class="text-xl tabular-nums">Rp 0</span>
                </div>
                <div class="flex items-center justify-between gap-4 text-sm text-[#53677d]">
                    <span>Kembalian</span>
                    <span id="change-amount" class="font-semibold tabular-nums text-[#20354a]">Belum dihitung</span>
                </div>
                <button
                    id="checkout-btn"
                    type="submit"
                    disabled
                    class="h-11 w-full rounded-md bg-[#163a63] text-sm font-semibold text-white transition-colors hover:bg-[#1e4b7e] active:bg-[#102d4e] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8] disabled:cursor-not-allowed disabled:bg-[#cbd7e3] disabled:text-[#53677d]"
                >
                    Selesaikan transaksi
                </button>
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
            calculatePayment: @json(route('cashier.checkout.calculate')),
            checkout: @json(route('cashier.checkout')),
        };

        let activeCategory = 'Semua';
        let searchQuery = '';
        let cartState = {
            items: [],
            total_items: 0,
            total_price: 0,
        };
        let isBusy = false;
        let isPaymentBusy = false;
        let isPaymentCalculated = false;

        const productGrid = document.getElementById('product-grid');
        const productEmpty = document.getElementById('product-empty');
        const searchInput = document.getElementById('search-product');
        const categoryBtns = document.querySelectorAll('.category-btn');
        const cartAlert = document.getElementById('cart-alert');
        const cartDialog = document.getElementById('cart-dialog');
        const cartOpenBtn = document.getElementById('cart-open-btn');
        const cartCloseBtn = document.getElementById('cart-close-btn');
        const cartCount = document.getElementById('cart-count');

        const cartItemsEl = document.getElementById('cart-items');
        const cartEmptyEl = document.getElementById('cart-empty');
        const clearCartBtn = document.getElementById('clear-cart-btn');
        const summaryQty = document.getElementById('summary-qty');
        const summarySubtotal = document.getElementById('summary-subtotal');
        const summaryTotal = document.getElementById('summary-total');
        const checkoutBtn = document.getElementById('checkout-btn');
        const paymentForm = document.getElementById('payment-form');
        const paymentInput = document.getElementById('paid-amount');
        const paymentAlert = document.getElementById('payment-alert');
        const checkoutSuccess = document.getElementById('checkout-success');
        const calculatePaymentBtn = document.getElementById('calculate-payment-btn');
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
                if (/\d/.test(formattedValue[nextCursorPosition])) {
                    digitsSeen++;
                }

                nextCursorPosition++;
            }

            input.setSelectionRange(nextCursorPosition, nextCursorPosition);
        }

        const getPaymentAmount = () => Number(paymentInput.value.replace(/\D/g, ''));

        function esc(value) {
            return String(value ?? '').replace(/[&<>"']/g, (c) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
            }[c]));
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

        function resetPaymentState() {
            isPaymentCalculated = false;
            paymentInput.value = '';
            changeAmount.textContent = 'Belum dihitung';
            showPaymentAlert('');
            checkoutSuccess.textContent = '';
            checkoutSuccess.classList.add('hidden');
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

                const cardClass = isHabis
                    ? 'border-[#dbe3ec] bg-[#f7f9fc] text-[#8496a9]'
                    : inCartQty > 0
                        ? 'border-[#2b6da8] bg-[#f3f7fb]'
                        : 'border-[#dbe3ec] bg-white hover:border-[#8da9c3]';

                const stockBadge = isHabis
                    ? '<span class="rounded-full bg-[#fbecee] px-2.5 py-1 text-[11px] font-semibold text-[#b91c1c]">Stok habis</span>'
                    : isLow
                        ? `<span class="rounded-full bg-[#fff4e5] px-2.5 py-1 text-[11px] font-semibold text-[#b45309]">Sisa ${p.stock}</span>`
                        : `<span class="text-[11px] font-medium text-[#53677d]">Stok: ${p.stock}</span>`;

                return `
                    <article class="product-card flex min-w-0 flex-col overflow-hidden rounded-lg border transition-colors ${cardClass}">
                        <div class="relative">
                            <img
                                data-kasir-thumb
                                src="${esc(imgSrc)}"
                                alt="${esc(p.name)}"
                                width="400"
                                height="320"
                                loading="lazy"
                                class="aspect-[5/4] w-full bg-[#f7f9fc] object-cover"
                            >
                            ${inCartQty > 0 ? `<span class="absolute right-3 top-3 grid h-7 min-w-7 place-items-center rounded-full bg-[#163a63] px-2 text-xs font-semibold text-white">${inCartQty}</span>` : ''}
                        </div>
                        <div class="flex flex-1 flex-col gap-3 p-3.5">
                            <div class="min-w-0">
                                <p class="truncate text-[11px] font-medium text-[#53677d]">${esc(p.code)} · ${esc(p.category)}</p>
                                <h2 class="mt-1 line-clamp-2 min-h-10 text-sm font-semibold leading-snug ${isHabis ? 'text-[#8496a9]' : 'text-[#173653]'}">${esc(p.name)}</h2>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold tabular-nums ${isHabis ? 'text-[#8496a9]' : 'text-[#163a63]'}">${formatRupiah(p.price)}</span>
                                ${stockBadge}
                            </div>
                            <button
                                type="button"
                                data-add-id="${p.id}"
                                aria-label="Tambah ${esc(p.name)} ke keranjang"
                                ${isHabis || isBusy || isPaymentBusy ? 'disabled' : ''}
                                class="mt-auto h-11 w-full rounded-md bg-[#163a63] px-3 text-xs font-semibold text-white transition-colors hover:bg-[#1e4b7e] active:bg-[#102d4e] disabled:cursor-not-allowed disabled:bg-[#cbd7e3] disabled:text-[#53677d]"
                            >
                                Tambah ke keranjang
                            </button>
                        </div>
                    </article>
                `;
            }).join('');
        }

        function renderCart() {
            const entries = cartState.items || [];
            const itemCount = Number(cartState.total_items ?? entries.reduce((total, item) => total + Number(item.quantity), 0));
            const discountAmount = getDiscountAmount(finalTotal);
            const payableTotal = Math.max(0, finalTotal - discountAmount);

            summarySubtotal.textContent = formatRupiah(finalTotal);
            summaryDiscount.textContent = '-' + formatRupiah(discountAmount);
            summaryTotal.textContent = formatRupiah(payableTotal);
            cartCount.textContent = String(itemCount);
            cartOpenBtn.setAttribute('aria-label', `Buka keranjang, ${itemCount} item`);

            if (entries.length === 0) {
                cartItemsEl.innerHTML = '';
                cartEmptyEl.classList.remove('hidden');
                clearCartBtn.classList.add('hidden');
                summaryQty.textContent = '0 pcs';
                summarySubtotal.textContent = 'Rp 0';
                summaryDiscount.textContent = 'Rp 0';
                summaryTotal.textContent = 'Rp 0';
                calculatePaymentBtn.disabled = true;
                checkoutBtn.disabled = true;
                return;
            }

            cartEmptyEl.classList.add('hidden');
            clearCartBtn.classList.remove('hidden');

            let totalQty = 0;
            let subtotal = 0;

            cartItemsEl.innerHTML = entries.map((item) => {
                const pid = Number(item.product_id);
                const qty = Number(item.quantity);
                const price = Number(item.price);
                const maxStock = Number(item.stock ?? 999999);
                const lineSubtotal = Number(item.subtotal ?? (price * qty));
                totalQty += qty;
                subtotal += lineSubtotal;
                const imgSrc = item.image_url || noImage;

                return `
                    <div class="space-y-3 py-4 first:pt-1 last:pb-2">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <img
                                    data-kasir-thumb
                                    src="${esc(imgSrc)}"
                                    alt=""
                                    width="80"
                                    height="80"
                                    loading="lazy"
                                    class="h-10 w-10 shrink-0 rounded-md border border-[#dbe3ec] bg-[#f7f9fc] object-cover"
                                >
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold leading-snug text-[#173653]">${esc(item.product_name)}</p>
                                    <p class="mt-0.5 text-xs text-[#53677d]">${formatRupiah(price)} / pcs</p>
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
                                <button
                                    type="button"
                                    data-dec-id="${pid}"
                                    data-current-qty="${qty}"
                                    ${isBusy || isPaymentBusy ? 'disabled' : ''}
                                    aria-label="Kurangi jumlah ${esc(item.product_name)}"
                                    class="grid h-7 w-7 shrink-0 place-items-center text-sm font-medium text-[#315675] transition-colors hover:bg-[#f3f7fb] active:bg-[#e7edf3] disabled:cursor-not-allowed disabled:opacity-40"
                                >−</button>
                                <span class="min-w-7 border-x border-[#e7edf3] px-1 text-center text-xs font-semibold tabular-nums text-[#20354a]">${qty}</span>
                                <button
                                    type="button"
                                    data-inc-id="${pid}"
                                    data-current-qty="${qty}"
                                    ${qty >= maxStock || isBusy || isPaymentBusy ? 'disabled' : ''}
                                    aria-label="Tambah jumlah ${esc(item.product_name)}"
                                    class="grid h-7 w-7 shrink-0 place-items-center text-sm font-medium text-[#315675] transition-colors hover:bg-[#f3f7fb] active:bg-[#e7edf3] disabled:cursor-not-allowed disabled:opacity-40"
                                >+</button>
                            </div>
                            <span class="text-sm font-semibold tabular-nums text-[#163a63]">${formatRupiah(lineSubtotal)}</span>
                        </div>
                    </div>
                `;
            }).join('');

            const finalQty = Number(cartState.total_items ?? totalQty);
            const finalTotal = Number(cartState.total_price ?? subtotal);

            summaryQty.textContent = `${finalQty} pcs`;
            summarySubtotal.textContent = formatRupiah(finalTotal);
            summaryTotal.textContent = formatRupiah(finalTotal);
            calculatePaymentBtn.disabled = isBusy || isPaymentBusy || entries.length === 0;
            checkoutBtn.disabled = isBusy || isPaymentBusy || entries.length === 0 || !isPaymentCalculated;
        }

        async function requestCart(url, method = 'GET', payload = null) {
            isBusy = true;
            renderProducts();
            renderCart();

            try {
                const options = {
                    method,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                };

                if (method !== 'GET') {
                    options.headers['X-CSRF-TOKEN'] = csrfToken;
                }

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
            if (!existing) {
                return requestCart(urls.addCart, 'POST', { product_id: Number(productId), quantity: 1 });
            }

            const nextQty = Number(existing.quantity) + 1;
            if (nextQty > product.stock) return;

            const url = urls.updateCart.replace('__ID__', encodeURIComponent(productId));
            return requestCart(url, 'PATCH', { quantity: nextQty });
        }

        function updateQuantity(productId, nextQty) {
            if (nextQty <= 0) {
                return removeFromCart(productId);
            }
            const url = urls.updateCart.replace('__ID__', encodeURIComponent(productId));
            return requestCart(url, 'PATCH', { quantity: Number(nextQty) });
        }

        function removeFromCart(productId) {
            const url = urls.removeCart.replace('__ID__', encodeURIComponent(productId));
            return requestCart(url, 'DELETE');
        }

        function clearCart() {
            return requestCart(urls.clearCart, 'DELETE');
        }

        async function calculatePayment() {
            if (!paymentInput.reportValidity()) {
                return;
            }

            isPaymentBusy = true;
            renderProducts();
            renderCart();

            try {
                const response = await fetch(urls.calculatePayment, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ paid_amount: getPaymentAmount() }),
                });
                const data = await response.json();

                if (!response.ok) {
                    isPaymentCalculated = false;
                    changeAmount.textContent = 'Belum dihitung';
                    showPaymentAlert(data.message || 'Pembayaran belum dapat dihitung.');
                    return;
                }

                isPaymentCalculated = true;
                changeAmount.textContent = formatRupiah(data.change_amount);
                showPaymentAlert('');
            } catch (error) {
                isPaymentCalculated = false;
                changeAmount.textContent = 'Belum dihitung';
                showPaymentAlert('Terjadi kesalahan koneksi saat menghitung pembayaran.');
            } finally {
                isPaymentBusy = false;
                renderProducts();
                renderCart();
            }
        }

        async function submitCheckout(event) {
            event.preventDefault();

            if (!isPaymentCalculated) {
                showPaymentAlert('Hitung kembalian terlebih dahulu sebelum menyelesaikan transaksi.');
                return;
            }

            isPaymentBusy = true;
            renderProducts();
            renderCart();

            try {
                const response = await fetch(urls.checkout, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ paid_amount: getPaymentAmount() }),
                });
                const result = await response.json();

                if (!response.ok) {
                    isPaymentCalculated = false;
                    changeAmount.textContent = 'Belum dihitung';
                    showPaymentAlert(result.message || 'Transaksi tidak dapat diselesaikan.');
                    return;
                }

                const transaction = result.data;
                for (const soldItem of transaction.items) {
                    const product = products.find((item) => Number(item.id) === Number(soldItem.product_id));
                    if (product) {
                        product.stock = Math.max(0, product.stock - Number(soldItem.quantity));
                    }
                }

                cartState = { items: [], total_items: 0, total_price: 0 };
                isPaymentCalculated = false;
                paymentInput.value = '';
                changeAmount.textContent = formatRupiah(transaction.change_amount);
                showPaymentAlert('');
                checkoutSuccess.textContent = `Transaksi ${transaction.transaction_code} berhasil disimpan. Kembalian ${formatRupiah(transaction.change_amount)}.`;
                checkoutSuccess.classList.remove('hidden');
            } catch (error) {
                isPaymentCalculated = false;
                changeAmount.textContent = 'Belum dihitung';
                showPaymentAlert('Terjadi kesalahan koneksi saat menyelesaikan transaksi.');
            } finally {
                isPaymentBusy = false;
                renderProducts();
                renderCart();
            }
        }

        document.addEventListener('error', (e) => {
            const img = e.target;
            if (img.tagName !== 'IMG' || img.dataset.kasirThumb === undefined || img.dataset.fallback) return;
            img.dataset.fallback = '1';
            img.src = noImage;
        }, true);

        searchInput.addEventListener('input', (e) => {
            searchQuery = e.target.value;
            renderProducts();
        });

        categoryBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                activeCategory = btn.dataset.category;
                categoryBtns.forEach((b) => {
                    const isActive = b === btn;
                    b.className = isActive
                        ? 'category-btn h-11 rounded-full border border-[#163a63] bg-[#163a63] px-4 text-xs font-semibold text-white transition-colors'
                        : 'category-btn h-11 rounded-full border border-[#cbd7e3] bg-white px-4 text-xs font-semibold text-[#53677d] transition-colors hover:border-[#8da9c3] hover:text-[#20354a]';
                });
                renderProducts();
            });
        });

        productGrid.addEventListener('click', (e) => {
            const card = e.target.closest('[data-add-id]');
            if (!card || card.disabled) return;
            addToCart(Number(card.dataset.addId));
        });

        cartItemsEl.addEventListener('click', (e) => {
            const incBtn = e.target.closest('[data-inc-id]');
            const decBtn = e.target.closest('[data-dec-id]');
            const remBtn = e.target.closest('[data-remove-id]');

            if (incBtn) {
                const pid = Number(incBtn.dataset.incId);
                const curr = Number(incBtn.dataset.currentQty);
                updateQuantity(pid, curr + 1);
            }
            if (decBtn) {
                const pid = Number(decBtn.dataset.decId);
                const curr = Number(decBtn.dataset.currentQty);
                updateQuantity(pid, curr - 1);
            }
            if (remBtn) {
                removeFromCart(Number(remBtn.dataset.removeId));
            }
        });

        clearCartBtn.addEventListener('click', () => {
            clearCart();
        });

        cartOpenBtn.addEventListener('click', () => {
            cartDialog.showModal();
        });

        cartCloseBtn.addEventListener('click', () => {
            cartDialog.close();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && cartDialog.open) {
                cartDialog.close();
            }
        });

        cartDialog.addEventListener('click', (event) => {
            if (event.target === cartDialog) {
                cartDialog.close();
            }
        });

        calculatePaymentBtn.addEventListener('click', calculatePayment);

        paymentInput.addEventListener('input', () => {
            formatAmountInput(paymentInput);
            isPaymentCalculated = false;
            changeAmount.textContent = 'Belum dihitung';
            showPaymentAlert('');
            renderCart();
        });

        paymentForm.addEventListener('submit', submitCheckout);

        formatAmountInput(paymentInput);
        renderProducts();
        renderCart();
        requestCart(urls.getCart, 'GET');
    });

    const applyDiscountUrl = @json(route('discounts.apply'));
    let appliedDiscount = null; // { code, name, type, amount, discount_amount }

    function getDiscountAmount(subtotal) {
        if (!appliedDiscount || subtotal <= 0) return 0;
        if (appliedDiscount.type === 'percentage') {
            const pct = Math.min(100, Math.max(0, Number(appliedDiscount.amount || 0)));
            return Math.round((subtotal * pct) / 100);
        }
        return Math.min(subtotal, Math.max(0, Number(appliedDiscount.amount || 0)));
    }
</script>
@endpush