@extends('layouts.app')

@section('title', 'Kasir | SimplePOS')
@section('page-heading', 'Kasir')

@section('content')
@php
    $noImageSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="8" fill="#eef4fa"/><circle cx="22" cy="24" r="5" fill="#b8d2ea"/><path d="M8 50l15-16 10 10 8-8 15 14z" fill="#b8d2ea"/></svg>';
    $noImage = 'data:image/svg+xml,' . rawurlencode($noImageSvg);

    // Data produk contoh (dummy) — nanti rekan backend tinggal mengirim $products dari Controller
    $dummyProducts = collect([
        (object) ['id' => 1, 'product_code' => 'PRD-001', 'product_name' => 'Indomie Goreng Original', 'category' => 'Makanan', 'price' => 3500, 'stock' => 24, 'image_url' => null],
        (object) ['id' => 2, 'product_code' => 'PRD-002', 'product_name' => 'Teh Botol Sosro 450ml', 'category' => 'Minuman', 'price' => 5000, 'stock' => 12, 'image_url' => null],
        (object) ['id' => 3, 'product_code' => 'PRD-003', 'product_name' => 'Air Mineral 600ml', 'category' => 'Minuman', 'price' => 3000, 'stock' => 3, 'image_url' => null],
        (object) ['id' => 4, 'product_code' => 'PRD-004', 'product_name' => 'Pulpen Hitam Standard', 'category' => 'ATK', 'price' => 2500, 'stock' => 0, 'image_url' => null],
        (object) ['id' => 5, 'product_code' => 'PRD-005', 'product_name' => 'Roti Cokelat Sari Roti', 'category' => 'Makanan', 'price' => 6000, 'stock' => 8, 'image_url' => null],
        (object) ['id' => 6, 'product_code' => 'PRD-006', 'product_name' => 'Buku Tulis Sidu 38 Lembar', 'category' => 'ATK', 'price' => 4500, 'stock' => 15, 'image_url' => null],
    ]);

    $items = (isset($products) ? $products : $dummyProducts)->map(fn ($p) => [
        'id' => $p->id,
        'code' => $p->product_code ?? '-',
        'name' => $p->product_name,
        'category' => is_object($p->category ?? null) ? ($p->category->name ?? 'Umum') : ($p->category ?? 'Umum'),
        'price' => (float) $p->price,
        'stock' => (int) $p->stock,
        'image_url' => $p->image_url ?? null,
    ])->values();

    $categoriesList = $items->pluck('category')->unique()->prepend('Semua')->values();
@endphp

<div class="space-y-6">
    {{-- Header Halaman --}}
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

    {{-- Form Utama: Kiri Produk, Kanan Keranjang --}}
    <form id="kasir-form" method="POST" action="#" class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_400px]">
        @csrf

        {{-- KIRI: Pencarian, Filter Kategori, Daftar Produk --}}
        <section class="min-w-0 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                {{-- Pencarian --}}
                <label class="flex h-11 w-full items-center gap-2.5 rounded-md border border-[#cbd7e3] bg-white px-3.5 text-[#53677d] focus-within:border-[#2b6da8] focus-within:ring-2 focus-within:ring-[#2b6da8]/15 sm:w-80">
                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input
                        id="search-product"
                        type="text"
                        placeholder="Cari nama atau kode produk..."
                        class="w-full bg-transparent text-sm text-[#20354a] placeholder:text-[#8496a9] focus:outline-none"
                    >
                </label>

                {{-- Filter Kategori --}}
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

            {{-- Grid Kartu Produk --}}
            <div id="product-grid" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {{-- Dirender via JavaScript --}}
            </div>

            {{-- Empty State jika pencarian tidak cocok --}}
            <div id="product-empty" class="hidden rounded-lg border border-[#dbe3ec] bg-white px-6 py-12 text-center">
                <p class="text-sm font-semibold text-[#344d65]">Produk tidak ditemukan</p>
                <p class="mt-1.5 text-xs text-[#53677d]">Coba gunakan kata kunci atau kategori lain.</p>
            </div>
        </section>

        {{-- KANAN: Shopping Cart / Detail Transaksi --}}
        <aside class="sticky top-24 grid gap-5 rounded-lg border border-[#dbe3ec] bg-white p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3 border-b border-[#e7edf3] pb-4">
                <div class="space-y-1">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#53677d]">Keranjang belanja</p>
                    <h2 class="text-lg font-semibold text-[#173653]">Detail Transaksi</h2>
                </div>
                <button
                    id="clear-cart-btn"
                    type="button"
                    class="hidden rounded-md px-2.5 py-1.5 text-xs font-semibold text-[#b91c1c] transition-colors hover:bg-red-50"
                >
                    Kosongkan
                </button>
            </div>

            {{-- Daftar Item Keranjang --}}
            <div id="cart-items" class="max-h-80 divide-y divide-[#e7edf3] overflow-y-auto pr-1">
                {{-- Dirender via JavaScript --}}
            </div>

            {{-- Empty State Keranjang --}}
            <div id="cart-empty" class="rounded-md bg-[#f7f9fc] px-4 py-8 text-center">
                <p class="text-xs font-semibold text-[#344d65]">Keranjang masih kosong</p>
                <p class="mt-1.5 text-[11px] text-[#53677d]">Klik produk di sebelah kiri untuk menambahkan.</p>
            </div>

            {{-- Ringkasan Pembayaran --}}
            <div class="space-y-2 border-t border-[#e7edf3] pt-4 text-xs">
                <div class="flex justify-between text-[#53677d]">
                    <span>Jumlah item</span>
                    <span id="summary-qty" class="font-medium text-[#20354a]">0 pcs</span>
                </div>
                <div class="flex justify-between text-[#53677d]">
                    <span>Subtotal</span>
                    <span id="summary-subtotal" class="font-medium text-[#20354a]">Rp 0</span>
                </div>
                <div class="flex justify-between border-t border-[#e7edf3] pt-3.5 text-base font-semibold text-[#173653]">
                    <span>Total Pembayaran</span>
                    <span id="summary-total">Rp 0</span>
                </div>
            </div>

            {{-- Tombol Checkout --}}
            <button
                id="checkout-btn"
                type="submit"
                disabled
                class="h-11 w-full rounded-md bg-[#163a63] text-sm font-semibold text-white transition-colors hover:bg-[#1e4b7e] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8] disabled:cursor-not-allowed disabled:bg-[#cbd7e3] disabled:text-[#53677d]"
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
        let activeCategory = 'Semua';
        let searchQuery = '';
        let cart = {};

        const productGrid = document.getElementById('product-grid');
        const productEmpty = document.getElementById('product-empty');
        const searchInput = document.getElementById('search-product');
        const categoryBtns = document.querySelectorAll('.category-btn');

        const cartItemsEl = document.getElementById('cart-items');
        const cartEmptyEl = document.getElementById('cart-empty');
        const clearCartBtn = document.getElementById('clear-cart-btn');
        const summaryQty = document.getElementById('summary-qty');
        const summarySubtotal = document.getElementById('summary-subtotal');
        const summaryTotal = document.getElementById('summary-total');
        const checkoutBtn = document.getElementById('checkout-btn');
        const checkoutBtnTotal = document.getElementById('checkout-btn-total');

        const formatRupiah = (angka) => 'Rp ' + Number(angka).toLocaleString('id-ID');

        function esc(value) {
            return String(value ?? '').replace(/[&<>"']/g, (c) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
            }[c]));
        }

        function renderProducts() {
            const q = searchQuery.trim().toLowerCase();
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
                const inCartQty = cart[p.id]?.qty || 0;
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
                        ${isHabis ? 'disabled' : ''}
                        class="product-card relative flex min-h-[152px] flex-col justify-between gap-4 rounded-lg border p-4.5 text-left transition-all ${cardClass}"
                    >
                        ${inCartQty > 0 ? `<span class="absolute right-3.5 top-3.5 grid h-6 min-w-6 place-items-center rounded-full bg-[#2b6da8] px-1.5 text-xs font-semibold text-white">${inCartQty}</span>` : ''}

                        <div class="flex items-start gap-3.5 pr-7">
                            <img
                                data-kasir-thumb
                                src="${esc(imgSrc)}"
                                alt=""
                                loading="lazy"
                                class="h-12 w-12 shrink-0 rounded-md border border-[#dbe3ec] bg-[#f7f9fc] object-cover"
                            >
                            <div class="min-w-0 space-y-1">
                                <p class="text-[11px] font-medium text-[#53677d]">${esc(p.code)} · ${esc(p.category)}</p>
                                <p class="text-sm font-semibold leading-snug ${isHabis ? 'text-[#8496a9]' : 'text-[#173653]'}">${esc(p.name)}</p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-3 pt-1">
                            <span class="text-sm font-semibold ${isHabis ? 'text-[#8496a9]' : 'text-[#163a63]'}">${formatRupiah(p.price)}</span>
                            ${stockBadge}
                        </div>
                    </button>
                `;
            }).join('');
        }

        function renderCart() {
            const entries = Object.values(cart);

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
                const lineSubtotal = item.price * item.qty;
                totalQty += item.qty;
                subtotal += lineSubtotal;
                const imgSrc = item.image_url || noImage;

                return `
                    <div class="space-y-3 py-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <img
                                    data-kasir-thumb
                                    src="${esc(imgSrc)}"
                                    alt=""
                                    loading="lazy"
                                    class="h-10 w-10 shrink-0 rounded-md border border-[#dbe3ec] bg-[#f7f9fc] object-cover"
                                >
                                <div class="min-w-0 space-y-0.5">
                                    <p class="truncate text-sm font-semibold text-[#173653]">${esc(item.name)}</p>
                                    <p class="text-xs text-[#53677d]">${formatRupiah(item.price)} / pcs</p>
                                </div>
                            </div>
                            <button
                                type="button"
                                data-remove-id="${item.id}"
                                aria-label="Hapus ${esc(item.name)}"
                                class="rounded-md p-1.5 text-[#8496a9] transition-colors hover:bg-red-50 hover:text-[#b91c1c]"
                            >
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                            </button>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    data-dec-id="${item.id}"
                                    class="grid h-8 w-8 place-items-center rounded-md border border-[#cbd7e3] text-sm font-medium text-[#315675] hover:bg-[#f3f7fb]"
                                >-</button>
                                <span class="w-8 text-center text-xs font-semibold text-[#20354a]">${item.qty}</span>
                                <button
                                    type="button"
                                    data-inc-id="${item.id}"
                                    ${item.qty >= item.stock ? 'disabled' : ''}
                                    class="grid h-8 w-8 place-items-center rounded-md border border-[#cbd7e3] text-sm font-medium text-[#315675] hover:bg-[#f3f7fb] disabled:cursor-not-allowed disabled:opacity-40"
                                >+</button>
                            </div>
                            <span class="text-xs font-semibold text-[#163a63]">${formatRupiah(lineSubtotal)}</span>
                        </div>

                        <input type="hidden" name="items[${item.id}]" value="${item.qty}">
                    </div>
                `;
            }).join('');

            summaryQty.textContent = `${totalQty} pcs`;
            summarySubtotal.textContent = formatRupiah(subtotal);
            summaryTotal.textContent = formatRupiah(subtotal);
            checkoutBtn.disabled = false;
            checkoutBtnTotal.textContent = `· ${formatRupiah(subtotal)}`;
        }

        function addToCart(productId) {
            const product = products.find((p) => p.id === productId);
            if (!product || product.stock <= 0) return;

            if (!cart[productId]) {
                cart[productId] = { ...product, qty: 1 };
            } else if (cart[productId].qty < product.stock) {
                cart[productId].qty += 1;
            }
            renderProducts();
            renderCart();
        }

        function decrementCart(productId) {
            if (!cart[productId]) return;
            cart[productId].qty -= 1;
            if (cart[productId].qty <= 0) {
                delete cart[productId];
            }
            renderProducts();
            renderCart();
        }

        function removeFromCart(productId) {
            delete cart[productId];
            renderProducts();
            renderCart();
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
            if (!card) return;
            addToCart(Number(card.dataset.addId));
        });

        cartItemsEl.addEventListener('click', (e) => {
            const incBtn = e.target.closest('[data-inc-id]');
            const decBtn = e.target.closest('[data-dec-id]');
            const remBtn = e.target.closest('[data-remove-id]');

            if (incBtn) addToCart(Number(incBtn.dataset.incId));
            if (decBtn) decrementCart(Number(decBtn.dataset.decId));
            if (remBtn) removeFromCart(Number(remBtn.dataset.removeId));
        });

        clearCartBtn.addEventListener('click', () => {
            cart = {};
            renderProducts();
            renderCart();
        });

        document.getElementById('kasir-form').addEventListener('submit', (e) => {
            if (e.target.getAttribute('action') === '#') {
                e.preventDefault();
                alert('Keranjang siap! Backend checkout belum disambungkan.');
            }
        });

        renderProducts();
        renderCart();
    });
</script>
@endpush