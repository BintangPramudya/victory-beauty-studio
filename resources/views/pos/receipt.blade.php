<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Transaksi - {{ $transaction->invoice_number }}</title>
    @vite(['resources/js/bluetooth-printer.js'])
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Courier New', Courier, monospace;
            background-color: #f1f5f9;
            margin: 0;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .receipt-container {
            background: #fff;
            width: 100%;
            max-width: 320px;
            padding: 20px 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .text-xs { font-size: 0.75rem; }
        .text-sm { font-size: 0.875rem; }
        .text-lg { font-size: 1.1rem; }
        .flex { display: flex; }
        .justify-between { justify-content: space-between; }
        .items-center { align-items: center; }
        .gap-2 { gap: 0.5rem; }
        .border-dashed { border-bottom: 1px dashed #9ca3af; margin: 10px 0; }
        .border-double { border-top: 2px double #9ca3af; margin: 10px 0; }
        .my-2 { margin-top: 0.5rem; margin-bottom: 0.5rem; }
        .mt-4 { margin-top: 1rem; }
        .mb-2 { margin-bottom: 0.5rem; }
        .text-warning { color: #f59e0b; }
        .text-success { color: #059669; }
        .text-muted { color: #6b7280; }
        .divider { border: none; border-top: 1px dashed #9ca3af; margin: 8px 0; }
        .logo-img { max-width: 60px; max-height: 60px; margin: 0 auto 8px; display: block; }
        .logo-placeholder { width: 40px; height: 40px; margin: 0 auto 8px; display: flex; align-items: center; justify-content: center; background: #10b981; color: #fff; border-radius: 6px; font-weight: bold; font-size: 1.1rem; }
        .clinic-name { font-size: 1rem; font-weight: bold; letter-spacing: 0.5px; margin-bottom: 2px; }
        .clinic-info { font-size: 0.65rem; color: #6b7280; line-height: 1.4; }
        .receipt-title { font-size: 0.7rem; font-weight: bold; letter-spacing: 1px; margin: 8px 0 4px; color: #374151; }
        .item-row { margin: 6px 0; }
        .item-name { font-weight: bold; font-size: 0.75rem; }
        .item-detail { color: #6b7280; font-size: 0.65rem; margin-top: 2px; }
        .item-therapist { color: #6b7280; font-size: 0.6rem; margin-top: 1px; }
        .summary-row { display: flex; justify-content: space-between; font-size: 0.75rem; margin: 3px 0; }
        .summary-total { font-weight: bold; font-size: 0.85rem; border-top: 1px dotted #9ca3af; padding-top: 4px; margin-top: 6px; }
        .status-badge { display: inline-block; padding: 2px 8px; border: 1px solid #f59e0b; color: #f59e0b; font-size: 0.7rem; font-weight: bold; margin-top: 6px; }
        .footer-msg { font-size: 0.65rem; color: #6b7280; margin-top: 12px; text-align: center; line-height: 1.4; }
        .thank-you { font-weight: bold; font-size: 0.8rem; margin-bottom: 4px; }
        .qr-block { margin-bottom: 10px; }
        .qr-block i { display: block; font-size: 2rem; color: #111827; }
        .qr-block span { display: block; font-size: 0.5rem; font-weight: bold; letter-spacing: 1px; color: #6b7280; }

        .print-btn {
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #10b981;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-family: inherit;
        }
        .print-btn:hover { background-color: #059669; }

        .pdf-btn {
            margin-top: 10px;
            margin-left: 10px;
            padding: 10px 20px;
            background-color: #3b82f6;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-family: inherit;
        }
        .pdf-btn:hover { background-color: #2563eb; }

        .bt-btn {
            margin-top: 10px;
            margin-left: 10px;
            padding: 10px 20px;
            background-color: #0ea5e9;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-family: inherit;
        }
        .bt-btn:hover { background-color: #0284c7; }
        .bt-btn:disabled { opacity: 0.6; cursor: wait; }

        @media print {
            @page {
                size: 80mm 297mm;
                margin: 0;
            }

            body { background: #fff; padding: 0; margin: 0; }
            .receipt-container { box-shadow: none; max-width: 100%; padding: 10px 8px; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

    @php
        $clinicName = \App\Models\Setting::get('clinic_name', 'KLINIK KECANTIKAN');
        $clinicAddress = \App\Models\Setting::get('clinic_address', '');
        $clinicPhone = \App\Models\Setting::get('clinic_phone', '');
        $clinicLogo = \App\Models\Setting::get('clinic_logo', '');
        $receiptHeader = \App\Models\Setting::get('receipt_header', '');
        $clinicFooter = \App\Models\Setting::get('clinic_footer', 'Barang yang dibeli tidak dapat ditukar.');
        $taxRate = \App\Models\Setting::get('tax_rate', '11');
        $taxLabel = \App\Models\Setting::get('tax_label', 'PPN');
        $showLogo = \App\Models\Setting::get('show_logo', '1') === '1';
        $showQr = \App\Models\Setting::get('show_qr', '1') === '1';
        $payLabel = $transaction->payment_method === 'Cash' ? 'Tunai' : $transaction->payment_method;
        $dpLabel = $transaction->dp_method === 'Cash' ? 'Tunai' : $transaction->dp_method;
    @endphp

    <div class="receipt-container" data-invoice="{{ $transaction->invoice_number }}">
        {{-- Header --}}
        <div class="text-center">
            @if($showLogo)
                @if($clinicLogo)
                    <img src="{{ asset($clinicLogo) }}" alt="Logo" class="logo-img">
                @else
                    <div class="logo-placeholder">{{ substr($clinicName, 0, 1) }}</div>
                @endif
            @endif
            <div class="clinic-name">{{ strtoupper($clinicName) }}</div>
            @if($receiptHeader)
                <div class="clinic-info">{{ $receiptHeader }}</div>
            @endif
            @if($clinicAddress)
                <div class="clinic-info">{{ $clinicAddress }}</div>
            @endif
            @if($clinicPhone)
                <div class="clinic-info">Telp: {{ $clinicPhone }}</div>
            @endif
        </div>

        <div class="border-double"></div>

        <div class="receipt-title text-center">STRUK PEMBELIAN</div>

        {{-- Info Transaksi --}}
        <div class="text-xs" style="margin-top: 8px;">
            <div class="flex justify-between">
                <span>No. Invoice</span>
                <span class="font-bold">{{ $transaction->invoice_number }}</span>
            </div>
            <div class="flex justify-between">
                <span>Tanggal</span>
                <span>{{ $transaction->created_at->format('d/m/Y H:i') }}</span>
            </div>
            <div class="flex justify-between">
                <span>Kasir</span>
                <span>{{ $transaction->user->name }}</span>
            </div>
            <div class="flex justify-between">
                <span>Pelanggan</span>
                <span>{{ $transaction->customer ? $transaction->customer->name : 'Walk-in' }}</span>
            </div>
            @if($transaction->customer && $transaction->customer->no_registrasi)
            <div class="flex justify-between">
                <span>No. Registrasi</span>
                <span>{{ $transaction->customer->no_registrasi }}</span>
            </div>
            @endif
        </div>

        <div class="border-dashed"></div>

        {{-- Items --}}
        <div class="text-xs">
            @foreach($transaction->items as $item)
            <div class="item-row">
                <div class="flex justify-between">
                    <span class="item-name">
                        @if($item->item_type === 'manual')
                            {{ $item->manual_item_name }}
                            <span class="text-warning">(Manual)</span>
                        @else
                            {{ $item->product->name ?? 'Produk Terhapus' }}
                        @endif
                        @if($item->discount_amount > 0)
                            <span class="text-warning">[Diskon {{ round($item->discount_amount / ($item->original_price * $item->quantity) * 100) }}%]</span>
                        @endif
                    </span>
                    <span class="item-name">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                </div>
                <div class="item-detail">
                    {{ $item->quantity }} x Rp {{ number_format($item->price, 0, ',', '.') }}
                    @if($item->discount_amount > 0)
                        | Diskon: -Rp {{ number_format($item->discount_amount, 0, ',', '.') }}
                    @endif
                </div>
                @if($item->price_note)
                <div class="item-detail" style="font-style: italic;">
                    Note: {{ $item->price_note }}
                </div>
                @endif
                @if($item->therapists->count())
                <div class="item-therapist">Terapis: {{ $item->therapists->pluck('name')->join(', ') }}</div>
                @endif
            </div>
            @endforeach

            @foreach($transaction->transactionPackages as $tp)
            <div class="item-row">
                <div class="flex justify-between">
                    <span class="item-name text-success">[PAKET] {{ $tp->package_name_snapshot }}
                        @if($tp->discount_amount > 0)
                            <span class="text-warning">[Diskon {{ round($tp->discount_amount / ($tp->package_price_snapshot * $tp->quantity) * 100) }}%]</span>
                        @endif
                    </span>
                    <span class="item-name text-success">Rp {{ number_format($tp->subtotal, 0, ',', '.') }}</span>
                </div>
                <div class="item-detail">
                    {{ $tp->quantity }} x Rp {{ number_format($tp->package_price_snapshot, 0, ',', '.') }}
                    @if($tp->discount_amount > 0)
                        | Diskon: -Rp {{ number_format($tp->discount_amount, 0, ',', '.') }}
                    @endif
                </div>
                <div class="item-detail" style="padding-left: 8px;">
                    @foreach($tp->transactionPackageProducts as $tpp)
                        - {{ $tpp->product_name_snapshot }} ({{ $tpp->quantity }}x)<br>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>

        <div class="border-dashed"></div>

        {{-- Summary --}}
        <div class="text-xs">
            <div class="summary-row">
                <span>Subtotal</span>
                <span>Rp {{ number_format($transaction->items->sum('subtotal') + $transaction->transactionPackages->sum('subtotal'), 0, ',', '.') }}</span>
            </div>
            @if($transaction->discount > 0)
            <div class="summary-row">
                <span>Diskon</span>
                <span>-Rp {{ number_format($transaction->discount, 0, ',', '.') }}</span>
            </div>
            @endif
            @if($taxRate > 0)
            <div class="summary-row">
                <span>{{ $taxLabel }} ({{ $taxRate }}%)</span>
                <span>Rp {{ number_format($transaction->tax, 0, ',', '.') }}</span>
            </div>
            @endif
            <div class="summary-row summary-total">
                <span>TOTAL</span>
                <span>Rp {{ number_format($transaction->total, 0, ',', '.') }}</span>
            </div>

            @if($transaction->dp_amount > 0)
            <div class="summary-row text-warning" style="margin-top: 6px;">
                <span>DP ({{ $dpLabel }})</span>
                <span>Rp {{ number_format($transaction->dp_amount, 0, ',', '.') }}</span>
            </div>
            <div class="summary-row font-bold text-warning">
                <span>Sisa Bayar</span>
                <span>Rp {{ number_format($transaction->remaining_balance, 0, ',', '.') }}</span>
            </div>
            @endif

            <div style="border-top: 1px dotted #9ca3af; margin-top: 6px; padding-top: 4px;">
                <div class="summary-row">
                    <span>{{ $payLabel }}</span>
                    <span>Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</span>
                </div>
                @if($transaction->change_amount > 0)
                <div class="summary-row font-bold">
                    <span>Kembalian</span>
                    <span>Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</span>
                </div>
                @endif
            </div>

            @if($transaction->payment_status === 'belum_lunas')
            <div class="text-center" style="margin-top: 8px;">
                <span class="status-badge">BELUM LUNAS</span>
            </div>
            @endif
        </div>

        <div class="border-double" style="margin-top: 12px;"></div>

        {{-- Footer --}}
        <div class="text-center footer-msg">
            @if($showQr)
                <div class="qr-block"><i class="fa-solid fa-qrcode"></i><span>Pindai Struk</span></div>
            @endif
            <div class="thank-you">TERIMA KASIH</div>
            <div>{{ $clinicFooter }}</div>
        </div>
    </div>

    <div class="no-print" style="margin-top: 20px;">
        <button type="button" class="print-btn" onclick="window.fitReceiptPage(); window.print();">
            <i class="fa-solid fa-print"></i> Cetak Struk
        </button>
        <a href="{{ route('pos.receipt.pdf', $transaction->id) }}" class="pdf-btn" target="_blank">
            <i class="fa-solid fa-file-pdf"></i> Download PDF
        </a>
        <button type="button" class="bt-btn" onclick="window.printBluetoothReceipt()">
            <i class="fa-brands fa-bluetooth-b"></i> Cetak Bluetooth
        </button>
    </div>

    @php
        $btData = [
            'clinicName' => $clinicName,
            'clinicAddress' => $clinicAddress,
            'clinicPhone' => $clinicPhone,
            'clinicHeader' => $receiptHeader,
            'clinicFooter' => $clinicFooter,
            'width' => (int) \App\Models\Setting::get('printer_width', '80'),
            'invoice' => $transaction->invoice_number,
            'date' => $transaction->created_at->format('d/m/Y H:i'),
            'cashier' => $transaction->user->name,
            'customer' => $transaction->customer ? $transaction->customer->name : 'Walk-in',
            'noReg' => $transaction->customer && $transaction->customer->no_registrasi ? $transaction->customer->no_registrasi : '',
            'method' => $payLabel,
            'items' => [],
            'subtotal' => $transaction->items->sum('subtotal') + $transaction->transactionPackages->sum('subtotal'),
            'discount' => $transaction->discount,
            'taxLabel' => $taxLabel,
            'taxRate' => $taxRate,
            'tax' => $transaction->tax,
            'total' => $transaction->total,
            'dp' => $transaction->dp_amount,
            'remaining' => $transaction->remaining_balance,
            'paid' => $transaction->paid_amount,
            'change' => $transaction->change_amount,
            'status' => $transaction->payment_status,
        ];
        foreach ($transaction->items as $btItem) {
            $btBaseTotal = $btItem->original_price * $btItem->quantity;
            $btData['items'][] = [
                'type' => $btItem->item_type === 'manual' ? 'manual' : 'product',
                'name' => $btItem->item_type === 'manual' ? $btItem->manual_item_name : ($btItem->product->name ?? 'Produk Terhapus'),
                'qty' => $btItem->quantity,
                'price' => $btItem->price,
                'subtotal' => $btItem->subtotal,
                'discount' => $btItem->discount_amount,
                'discountPercent' => $btItem->discount_amount > 0 && $btBaseTotal > 0 ? round($btItem->discount_amount / $btBaseTotal * 100) : 0,
                'therapist' => $btItem->therapists->pluck('name')->join(', '),
                'note' => $btItem->price_note ?? '',
            ];
        }
        foreach ($transaction->transactionPackages as $btPkg) {
            $btPkgBaseTotal = $btPkg->package_price_snapshot * $btPkg->quantity;
            $btData['items'][] = [
                'type' => 'package',
                'name' => $btPkg->package_name_snapshot,
                'qty' => $btPkg->quantity,
                'price' => $btPkg->package_price_snapshot,
                'subtotal' => $btPkg->subtotal,
                'discount' => $btPkg->discount_amount,
                'discountPercent' => $btPkg->discount_amount > 0 && $btPkgBaseTotal > 0 ? round($btPkg->discount_amount / $btPkgBaseTotal * 100) : 0,
                'therapist' => '',
                'note' => '',
            ];
        }
    @endphp

    <script>
        window.fitReceiptPage = function () {
            var container = document.querySelector('.receipt-container');
            if (!container) return;
            var inv = container.getAttribute('data-invoice');
            if (inv) document.title = inv;
            var savedW = container.style.width;
            var savedP = container.style.padding;
            var savedM = container.style.margin;
            container.style.width = '302px';
            container.style.padding = '10px 8px';
            container.style.margin = '0 auto';
            var height = Math.max(container.scrollHeight, container.offsetHeight);
            container.style.width = savedW;
            container.style.padding = savedP;
            container.style.margin = savedM;
            var mm = Math.min(297, Math.round(height * 0.264583 + 4));
            var style = document.getElementById('dynamic-page-size');
            if (!style) {
                style = document.createElement('style');
                style.id = 'dynamic-page-size';
                document.head.appendChild(style);
            }
            style.textContent = '@media print { @page { size: 80mm ' + mm + 'mm; margin: 0; } }';
        };

        window.__btReceiptData = @json($btData);

        window.printBluetoothReceipt = function () {
            if (typeof window.BTPrinter === 'undefined') {
                alert('Modul Bluetooth belum dimuat. Muat ulang halaman lalu coba lagi.');
                return;
            }
            if (!window.BTPrinter.isSupported()) {
                alert('Web Bluetooth tidak tersedia di browser ini.\nGunakan Chrome/Edge dengan koneksi HTTPS atau localhost.');
                return;
            }
            var btn = document.querySelector('.bt-btn');
            if (btn) btn.disabled = true;
            window.BTPrinter.print(window.__btReceiptData)
                .then(function () {
                    alert('Struk berhasil dikirim ke printer Bluetooth.');
                })
                .catch(function (err) {
                    var msg = (err && err.message) || 'Terjadi kesalahan.';
                    alert('Cetak gagal: ' + msg + '\nPastikan printer menyala dan pilih printer yang benar.');
                })
                .finally(function () {
                    if (btn) btn.disabled = false;
                });
        };
    </script>

</body>
</html>
