<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk - {{ $transaction->invoice_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Courier, monospace;
            font-size: 11px;
            color: #000;
            line-height: 1.4;
        }
        .receipt { padding: 10px 12px; width: auto; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .clinic-name { font-size: 14px; font-weight: bold; letter-spacing: 0.5px; margin-bottom: 2px; }
        .clinic-info { font-size: 9px; color: #555; line-height: 1.3; }
        .logo-img { max-width: 50px; max-height: 50px; margin: 0 auto 6px; display: block; }
        .logo-placeholder { width: 36px; height: 36px; margin: 0 auto 6px; display: flex; align-items: center; justify-content: center; background: #10b981; color: #fff; border-radius: 5px; font-weight: bold; font-size: 14px; }
        .receipt-title { font-size: 10px; font-weight: bold; letter-spacing: 1px; margin: 6px 0 4px; }
        .divider { border-top: 1px dashed #999; margin: 6px 0; }
        .divider-double { border-top: 2px double #999; margin: 6px 0; }
        .info-row { width: 100%; border-collapse: collapse; font-size: 10px; margin: 2px 0; }
        .info-row td { padding: 0; }
        .info-row td.amount { text-align: right; }
        .item { margin: 5px 0; }
        .item-header { width: 100%; border-collapse: collapse; font-weight: bold; font-size: 10px; }
        .item-header td { padding: 0; vertical-align: top; }
        .item-header td.amount { text-align: right; white-space: nowrap; }
        .item-detail { color: #555; font-size: 9px; margin-top: 1px; }
        .item-therapist { color: #555; font-size: 8.5px; margin-top: 1px; }
        .summary-row { width: 100%; border-collapse: collapse; font-size: 10px; margin: 2px 0; }
        .summary-row td { padding: 0; }
        .summary-row td.amount { text-align: right; }
        .summary-total { font-weight: bold; font-size: 11px; border-top: 1px dotted #999; padding-top: 3px; margin-top: 4px; }
        .status-badge { display: inline-block; padding: 1px 6px; border: 1px solid #f59e0b; color: #f59e0b; font-size: 9px; font-weight: bold; margin-top: 4px; }
        .footer { font-size: 9px; color: #555; margin-top: 10px; text-align: center; line-height: 1.3; }
        .thank-you { font-weight: bold; font-size: 11px; margin-bottom: 2px; }
        .qr-block { text-align: center; margin-bottom: 8px; font-weight: bold; font-size: 9px; }
        .qr-block .qr-mark { font-size: 18px; letter-spacing: 2px; }
        .text-success { color: #059669; }
        .text-warning { color: #f59e0b; }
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

    <div class="receipt">
        <div class="text-center">
            @if($showLogo)
                @if($clinicLogo)
                    <img src="{{ public_path($clinicLogo) }}" alt="Logo" class="logo-img">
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

        <div class="divider-double"></div>
        <div class="receipt-title text-center">STRUK PEMBELIAN</div>

        <div style="margin-top: 6px;">
            <table class="info-row">
                <tr><td>No. Invoice</td><td class="amount font-bold">{{ $transaction->invoice_number }}</td></tr>
                <tr><td>Tanggal</td><td class="amount">{{ $transaction->created_at->format('d/m/Y H:i') }}</td></tr>
                <tr><td>Kasir</td><td class="amount">{{ $transaction->user->name }}</td></tr>
                <tr><td>Pelanggan</td><td class="amount">{{ $transaction->customer ? $transaction->customer->name : 'Walk-in' }}</td></tr>
                @if($transaction->customer && $transaction->customer->no_registrasi)
                <tr><td>No. Registrasi</td><td class="amount">{{ $transaction->customer->no_registrasi }}</td></tr>
                @endif
            </table>
        </div>

        <div class="divider"></div>

        @foreach($transaction->items as $item)
        <div class="item">
            <table class="item-header">
                <tr>
                    <td>
                        @if($item->item_type === 'manual')
                            {{ $item->manual_item_name }} (Manual)
                        @else
                            {{ $item->product->name ?? 'Produk Terhapus' }}
                        @endif
                        @if($item->discount_amount > 0)
                            <span class="text-warning">[Diskon {{ round($item->discount_amount / ($item->original_price * $item->quantity) * 100) }}%]</span>
                        @endif
                    </td>
                    <td class="amount">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            </table>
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
        <div class="item">
            <table class="item-header text-success">
                <tr>
                    <td>[PAKET] {{ $tp->package_name_snapshot }}
                        @if($tp->discount_amount > 0)
                            <span class="text-warning">[Diskon {{ round($tp->discount_amount / ($tp->package_price_snapshot * $tp->quantity) * 100) }}%]</span>
                        @endif
                    </td>
                    <td class="amount">Rp {{ number_format($tp->subtotal, 0, ',', '.') }}</td>
                </tr>
            </table>
            <div class="item-detail">{{ $tp->quantity }} x Rp {{ number_format($tp->package_price_snapshot, 0, ',', '.') }}
                @if($tp->discount_amount > 0)
                    | Diskon: -Rp {{ number_format($tp->discount_amount, 0, ',', '.') }}
                @endif
            </div>
            <div class="item-detail" style="padding-left: 6px;">
                @foreach($tp->transactionPackageProducts as $tpp)
                    - {{ $tpp->product_name_snapshot }} ({{ $tpp->quantity }}x)<br>
                @endforeach
            </div>
        </div>
        @endforeach

        <div class="divider"></div>

        <table class="summary-row">
            <tr><td>Subtotal</td><td class="amount">Rp {{ number_format($transaction->items->sum('subtotal') + $transaction->transactionPackages->sum('subtotal'), 0, ',', '.') }}</td></tr>
        </table>
        @if($transaction->discount > 0)
        <table class="summary-row">
            <tr><td>Diskon</td><td class="amount">-Rp {{ number_format($transaction->discount, 0, ',', '.') }}</td></tr>
        </table>
        @endif
        @if($taxRate > 0)
        <table class="summary-row">
            <tr><td>{{ $taxLabel }} ({{ $taxRate }}%)</td><td class="amount">Rp {{ number_format($transaction->tax, 0, ',', '.') }}</td></tr>
        </table>
        @endif
        <table class="summary-row summary-total">
            <tr><td>TOTAL</td><td class="amount">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td></tr>
        </table>

        @if($transaction->dp_amount > 0)
        <table class="summary-row text-warning" style="margin-top: 4px;">
            <tr><td>DP ({{ $dpLabel }})</td><td class="amount">Rp {{ number_format($transaction->dp_amount, 0, ',', '.') }}</td></tr>
        </table>
        <table class="summary-row font-bold text-warning">
            <tr><td>Sisa Bayar</td><td class="amount">Rp {{ number_format($transaction->remaining_balance, 0, ',', '.') }}</td></tr>
        </table>
        @endif

        <div style="border-top: 1px dotted #999; margin-top: 4px; padding-top: 3px;">
            <table class="summary-row">
                <tr><td>{{ $payLabel }}</td><td class="amount">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</td></tr>
            </table>
            @if($transaction->change_amount > 0)
            <table class="summary-row font-bold">
                <tr><td>Kembalian</td><td class="amount">Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</td></tr>
            </table>
            @endif
        </div>

        @if($transaction->payment_status === 'belum_lunas')
        <div class="text-center">
            <span class="status-badge">BELUM LUNAS</span>
        </div>
        @endif

        <div class="divider-double" style="margin-top: 8px;"></div>

        <div class="footer">
            @if($showQr)
                <div class="qr-block"><div class="qr-mark">[ QR ]</div><div>Pindai Struk</div></div>
            @endif
            <div class="thank-you">TERIMA KASIH</div>
            <div>{{ $clinicFooter }}</div>
        </div>
    </div>
</body>
</html>
