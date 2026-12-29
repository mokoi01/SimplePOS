<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk {{ $transaction->transaction_code }} - SimplePOS</title>
    <style>
        /* Pengaturan kertas thermal lebar 57mm, panjang menyesuaikan isi */
        @page {
            size: 57mm auto;
            margin: 0;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            /* font-family: 'Courier New', Courier, monospace; */
            font-size: 8.5pt;
            line-height: 1.35;
            color: #000;
            background: #eef2f6;
            padding: 16px 0 32px;
        }

        /* Bar tombol hanya tampil di layar, disembunyikan saat print */
        .action-bar {
            width: 57mm;
            margin: 0 auto 10px;
            display: flex;
            gap: 6px;
        }

        .action-bar button {
            flex: 1;
            padding: 7px 10px;
            border: 1px solid #163A63;
            border-radius: 4px;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-print {
            background: #163A63;
            color: #fff;
        }

        .btn-close {
            background: #fff;
            color: #163A63;
        }

        /* Container struk 57mm (padding kiri-kanan 4.5mm -> area cetak aman ±48mm) */
        .receipt {
            width: 57mm;
            max-width: 57mm;
            margin: 0 auto;
            padding: 3mm 4.5mm;
            background: #fff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
        }

        .text-center {
            text-align: center;
        }

        .store-logo {
            display: block;
            max-width: 32mm;
            height: auto;
            margin: 0 auto 2mm;
            filter: grayscale(100%) contrast(140%);
        }

        .store-name {
            font-size: 12pt;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .store-info {
            font-size: 7.5pt;
            margin-top: 1px;
        }

        .divider {
            border-top: 1px dashed #000;
            margin: 2.5mm 0;
        }

        .row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 6px;
            font-variant-numeric: tabular-nums;
        }

        .row .label {
            flex-shrink: 0;
        }

        .row .value {
            text-align: right;
            word-break: break-word;
        }

        .item {
            margin-bottom: 1.8mm;
        }

        .item:last-child {
            margin-bottom: 0;
        }

        .item-name {
            font-weight: bold;
            word-wrap: break-word;
        }

        .total-row {
            font-size: 9.5pt;
            font-weight: bold;
            margin: 1mm 0;
        }

        .footer {
            text-align: center;
            font-size: 7.5pt;
            margin-top: 2mm;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
                margin: 0;
            }

            .no-print {
                display: none !important;
            }

            .receipt {
                width: 57mm;
                margin: 0;
                padding: 2mm 4.5mm 4mm;
                box-shadow: none;
            }
        }
    </style>
</head>

<body>
    {{-- @if (!request()->boolean('embed')) --}}
    <div class="action-bar no-print">
        <button type="button" class="btn-print" onclick="window.print()">Cetak</button>
        <button type="button" class="btn-close" onclick="window.close()">Tutup</button>
    </div>
    {{-- @endif --}}

    <div class="receipt">
        {{-- Header Nama Toko --}}
        <div class="text-center">
            {{-- Aktifkan baris di bawah jika ingin menampilkan logo hitam-putih di struk --}}
            @if (is_file(public_path('logo.png')))
                <img src="{{ asset('logo.png') }}" alt="SimplePOS" class="store-logo">
            @endif

            <div class="store-name">My Toko</div>
            <div class="store-info">Struk Belanja</div>
        </div>

        <div class="divider"></div>

        {{-- Info Transaksi --}}
        <div class="row">
            <span class="label">No. TRX</span>
            <span class="value">{{ $transaction->transaction_code }}</span>
        </div>
        <div class="row">
            <span class="label">Tanggal</span>
            <span class="value">{{ $transaction->transaction_date?->format('d/m/Y H:i:s') ?? '-' }}</span>
        </div>
        <!-- <div class="row">
            <span class="label">Kasir</span>
            <span class="value">{{ $transaction->user?->username ?? '-' }}</span>
        </div> -->

        <div class="divider"></div>

        {{-- Daftar Item --}}
        @foreach ($transaction->details as $detail)
            <div class="item">
                <div class="item-name">{{ $detail->product?->product_name ?? 'Produk dihapus' }}</div>
                <div class="row">
                    <span class="label">
                        {{ $detail->quantity }} x
                        @if ($detail->promo_discount > 0)
                            <del>{{ number_format($detail->original_price, 0, ',', '.') }}</del>
                            {{ number_format($detail->price, 0, ',', '.') }}
                        @else
                            {{ number_format($detail->price, 0, ',', '.') }}
                        @endif
                    </span>
                    <span class="value">
                        Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        @endforeach

        <div class="divider"></div>

        {{-- Ringkasan Pembayaran --}}
        <div class="row">
            <span class="label">Subtotal</span>
            <span class="value">Rp {{ number_format($transaction->subtotal_amount, 0, ',', '.') }}</span>
        </div>

        <div class="row">
            <span class="label">
                Diskon{{ $transaction->discount_code ? ' (' . $transaction->discount_code . ')' : '' }}
            </span>
            <span class="value">
                {{ $transaction->discount_amount > 0 ? '-Rp ' . number_format($transaction->discount_amount, 0, ',', '.') : 'Rp 0' }}
            </span>
        </div>

        <div class="divider"></div>

        <div class="row total-row">
            <span class="label">TOTAL</span>
            <span class="value">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</span>
        </div>

        <div class="row">
            <span class="label">Bayar</span>
            <span class="value">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</span>
        </div>
        <div class="row">
            <span class="label">Kembalian</span>
            <span class="value">Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</span>
        </div>

        <div class="divider"></div>

        <div class="footer">
            <div>Terima kasih telah berbelanja!</div>
            <div>Barang yang sudah dibeli tidak dapat ditukar.</div>
        </div>
    </div>

    @if (request()->boolean('autoprint', true))
        <script>
            window.addEventListener('load', function () {
                setTimeout(function () {
                    window.print();
                }, 200);
            });
        </script>
    @endif
</body>

</html>