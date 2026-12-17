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
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold text-[#53677d]">Transaksi penjualan</p>
            <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.035em] text-[#173653] sm:text-[30px]">Kasir</h1>
            <p class="mt-1 text-sm text-[#53677d]">Pilih produk untuk dimasukkan ke keranjang transaksi.</p>
        </div>

        <a href="#" class="inline-flex h-11 items-center gap-2.5 rounded-md border border-[#cbd7e3] bg-white px-4 text-xs font-semibold text-[#315675] transition-colors hover:border-[#8da9c3] hover:bg-[#f3f7fb] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/></svg>
            <span>Riwayat Transaksi</span>
        </a>
    </div>

    {{-- Pesan Error / Feedback API Keranjang --}}
    <div id="cart-alert" class="hidden rounded-md border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-[#b91c1c]"></div>

    {{-- Form Utama: kiri produk, kanan keranjang (sticky) --}}
    <form id="kasir-form" method="POST" action="#" class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_320px] xl:grid-cols-[minmax(0,1fr)_380px]">
        @csrf

        {{-- KIRI: Pencarian, Filter Kategori, Daftar Produk --}}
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
                            class="category-btn h-10 rounded-full border px-4 text-xs font-semibold transition-colors {{ $cat === 'Semua' ? 'border-[#163a63] bg-[#163a63] text-white' : 'border-[#cbd7e3] bg-white text-[#53677d] hover:border-[#8da9c3] hover:text-[#20354a]' }}"
                        >
                            {{ $cat }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div id="product-grid" class="grid grid-cols-1 gap-3 @md:grid-cols-2">
                {{-- Dirender via JavaScript --}}
            </div>

            <div id="product-empty" class="hidden rounded-lg border border-[#dbe3ec] bg-white px-6 py-12 text-center">
                <p class="text-sm font-semibold text-[#344d65]">Produk tidak ditemukan</p>
                <p class="mt-1.5 text-xs text-[#53677d]">Coba gunakan kata kunci atau kategori lain.</p>
            </div>
        </section>

        {{-- KANAN: Keranjang --}}
        <aside class="flex flex-col gap-5 rounded-lg border border-[#dbe3ec] bg-white p-5 shadow-xs lg:sticky lg:top-[92px] lg:max-h-[calc(100vh-7rem)]">
            <div class="flex items-start justify-between gap-3 border-b border-[#e7edf3] pb-4">
                <div class="space-y-1">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#53677d]">Keranjang belanja</p>
                    <h2 class="text-lg font-semibold leading-tight text-[#173653]">Detail Transaksi</h2>
                </div>
                <button
                    id="clear-cart-btn"
                    type="button"
                    class="hidden shrink-0 rounded-md px-2.5 py-1.5 text-xs font-semibold text-[#b91c1c] transition-colors hover:bg-red-50"
                >
                    Kosongkan
                </button>
            </div>

            <div id="cart-items" class="min-h-0 flex-1 divide-y divide-[#e7edf3] overflow-y-auto pr-1">
                {{-- Dirender via JavaScript --}}
            </div>

            <div id="cart-empty" class="rounded-md bg-[#f7f9fc] px-4 py-8 text-center">
                <p class="text-xs font-semibold text-[#344d65]">Keranjang masih kosong</p>
                <p class="mt-1.5 text-[11px] text-[#53677d]">Klik produk di sebelah kiri untuk menambahkan.</p>
            </div>

            {{-- Ringkasan Pembayaran --}}
            <div class="space-y-4 border-t border-[#e7edf3] pt-5 text-sm">
                <div class="flex items-center justify-between gap-4 text-[#53677d]">
                    <span>Jumlah item</span>
                    <span id="summary-qty" class="font-semibold tabular-nums text-[#20354a]">0 pcs</span>
                </div>
                <div class="flex items-center justify-between gap-4 text-[#53677d]">
                    <span>Subtotal</span>
                    <span id="summary-subtotal" class="font-semibold tabular-nums text-[#20354a]">Rp 0</span>
                </div>
                <div class="flex items-center justify-between gap-4 border-t border-dashed border-[#cbd7e3] pt-4 font-semibold text-[#173653]">
                    <span class="text-base">Total Pembayaran</span>
                    <span id="summary-total" class="text-xl tabular-nums">Rp 0</span>
                </div>
            </div>

            <button
                id="checkout-btn"
                type="submit"
                disabled
                class="h-11 w-full shrink-0 rounded-md bg-[#163a63] text-sm font-semibold text-white transition-colors hover:bg-[#1e4b7e] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8] disabled:cursor-not-allowed disabled:bg-[#cbd7e3] disabled:text-[#53677d]"
            >
                Checkout <span id="checkout-btn-total"></span>
            </button>
        </aside>
    </form>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const products = @json($items);
        const noImage = @json($noImage);
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('#kasir-form input[name="_token"]')?.value
            || '';

        const urls = {
            getCart: @json(route('cashier.cart.index')),
            addCart: @json(route('cashier.cart.add')),
            updateCart: @json(route('cashier.cart.update', ['productId' => '__ID__'])),
            removeCart: @json(route('cashier.cart.remove', ['productId' => '__ID__'])),
            clearCart: @json(route('cashier.cart.clear')),
        };

        let activeCategory = 'Semua';
        let searchQuery = '';
        let cartState = {
            items: [],
            total_items: 0,
            total_price: 0,
        };
        let isBusy = false;

        const productGrid = document.getElementById('product-grid');
        const productEmpty = document.getElementById('product-empty');
        const searchInput = document.getElementById('search-product');
        const categoryBtns = document.querySelectorAll('.category-btn');
        const cartAlert = document.getElementById('cart-alert');

        const cartItemsEl = document.getElementById('cart-items');
        const cartEmptyEl = document.getElementById('cart-empty');
        const clearCartBtn = document.getElementById('clear-cart-btn');
        const summaryQty = document.getElementById('summary-qty');
        const summarySubtotal = document.getElementById('summary-subtotal');
        const summaryTotal = document.getElementById('summary-total');
        const checkoutBtn = document.getElementById('checkout-btn');
        const checkoutBtnTotal = document.getElementById('checkout-btn-total');

        const formatRupiah = (angka) => 'Rp ' + Number(angka || 0).toLocaleString('id-ID');

        function esc(value) {
            return String(value ?? '').replace(/[&<>"']/g, (c) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
            }[c]));
        }

        function showAlert(message) {
            if (!message) {
                cartAlert.classList.add('hidden');
                cartAlert.textContent = '';
                return;
            }
            cartAlert.textContent = message;
            cartAlert.classList.remove('hidden');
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
                    ? 'cursor-not-allowed border-[#dbe3ec] bg-[#f7f9fc] text-[#8496a9]'
                    : inCartQty > 0
                        ? 'border-[#2b6da8] bg-[#f3f7fb] ring-2 ring-[#2b6da8]/20'
                        : 'border-[#dbe3ec] bg-white hover:border-[#8da9c3]';

                const stockBadge = isHabis
                    ? '<span class="rounded-full bg-[#fbecee] px-2.5 py-0.5 text-[11px] font-semibold text-[#b91c1c]">Stok habis</span>'
                    : isLow
                        ? `<span class="rounded-full bg-[#fff4e5] px-2.5 py-0.5 text-[11px] font-semibold text-[#b45309]">Sisa ${p.stock}</span>`
                        : `<span class="text-[11px] font-medium text-[#53677d]">Stok: ${p.stock}</span>`;

                return `
                    <button
                        type="button"
                        data-add-id="${p.id}"
                        ${isHabis || isBusy ? 'disabled' : ''}
                        class="product-card relative flex flex-col gap-2.5 rounded-lg border p-3 text-left transition-all ${cardClass}"
                    >
                        ${inCartQty > 0 ? `<span class="absolute right-2.5 top-2.5 grid h-6 min-w-6 place-items-center rounded-full bg-[#2b6da8] px-1.5 text-xs font-semibold text-white">${inCartQty}</span>` : ''}

                        <div class="flex items-center gap-3 pr-7">
                            <img
                                data-kasir-thumb
                                src="${esc(imgSrc)}"
                                alt=""
                                loading="lazy"
                                class="h-12 w-12 shrink-0 rounded-md border border-[#dbe3ec] bg-[#f7f9fc] object-cover"
                            >
                            <div class="min-w-0 space-y-0.5">
                                <p class="truncate text-[11px] font-medium text-[#53677d]">${esc(p.code)} · ${esc(p.category)}</p>
                                <p class="line-clamp-2 text-sm font-semibold leading-snug ${isHabis ? 'text-[#8496a9]' : 'text-[#173653]'}">${esc(p.name)}</p>
                            </div>
                        </div>

                        <div class="flex w-full items-center justify-between gap-2 border-t border-[#e7edf3] pt-2">
                            <span class="text-sm font-semibold ${isHabis ? 'text-[#8496a9]' : 'text-[#163a63]'}">${formatRupiah(p.price)}</span>
                            ${stockBadge}
                        </div>
                    </button>
                `;
            }).join('');
        }

        function renderCart() {
            const entries = cartState.items || [];

            if (entries.length === 0) {
                cartItemsEl.innerHTML = '';
                cartEmptyEl.classList.remove('hidden');
                clearCartBtn.classList.add('hidden');
                summaryQty.textContent = '0 pcs';
                summarySubtotal.textContent = 'Rp 0';
                summaryTotal.textContent = 'Rp 0';
                checkoutBtn.disabled = true;
                checkoutBtnTotal.textContent = '';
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
                                ${isBusy ? 'disabled' : ''}
                                aria-label="Hapus ${esc(item.product_name)}"
                                class="shrink-0 rounded-md p-1.5 text-[#8496a9] transition-colors hover:bg-red-50 hover:text-[#b91c1c] disabled:opacity-40"
                            >
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                            </button>
                        </div>

                        <div class="flex items-center justify-between gap-3 pl-[52px]">
                            <div class="inline-flex items-center gap-3">
                                <button
                                    type="button"
                                    data-dec-id="${pid}"
                                    data-current-qty="${qty}"
                                    ${isBusy ? 'disabled' : ''}
                                    class="grid h-8 w-8 place-items-center rounded-md border border-[#cbd7e3] bg-white text-base font-medium text-[#315675] transition-colors hover:bg-[#f3f7fb] disabled:opacity-40"
                                >−</button>
                                <span class="min-w-8 text-center text-sm font-semibold tabular-nums text-[#20354a]">${qty}</span>
                                <button
                                    type="button"
                                    data-inc-id="${pid}"
                                    data-current-qty="${qty}"
                                    ${qty >= maxStock || isBusy ? 'disabled' : ''}
                                    class="grid h-8 w-8 place-items-center rounded-md border border-[#cbd7e3] bg-white text-base font-medium text-[#315675] transition-colors hover:bg-[#f3f7fb] disabled:cursor-not-allowed disabled:opacity-40"
                                >+</button>
                            </div>
                            <span class="text-sm font-semibold tabular-nums text-[#163a63]">${formatRupiah(lineSubtotal)}</span>
                        </div>

                        <input type="hidden" name="items[${pid}]" value="${qty}">
                    </div>
                `;
            }).join('');

            const finalQty = Number(cartState.total_items ?? totalQty);
            const finalTotal = Number(cartState.total_price ?? subtotal);

            summaryQty.textContent = `${finalQty} pcs`;
            summarySubtotal.textContent = formatRupiah(finalTotal);
            summaryTotal.textContent = formatRupiah(finalTotal);
            checkoutBtn.disabled = isBusy || entries.length === 0;
            checkoutBtnTotal.textContent = `· ${formatRupiah(finalTotal)}`;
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
                        ? 'category-btn h-10 rounded-full border border-[#163a63] bg-[#163a63] px-4 text-xs font-semibold text-white transition-colors'
                        : 'category-btn h-10 rounded-full border border-[#cbd7e3] bg-white px-4 text-xs font-semibold text-[#53677d] transition-colors hover:border-[#8da9c3] hover:text-[#20354a]';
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

        document.getElementById('kasir-form').addEventListener('submit', (e) => {
            if (e.target.getAttribute('action') === '#') {
                e.preventDefault();
                alert('Keranjang tersimpan di session! Sambungkan action form ke route checkout.');
            }
        });

        renderProducts();
        renderCart();
        requestCart(urls.getCart, 'GET');
    });
</script>
@endpush