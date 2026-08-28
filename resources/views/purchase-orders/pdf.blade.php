<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Purchase Order - {{ $order->po_number }}</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #333; }
        .header { text-align: center; margin-bottom: 20px; }
        .header h2 { margin: 0; padding: 0; }
        .details-table { width: 100%; margin-bottom: 20px; border-collapse: collapse; }
        .details-table td { padding: 5px; vertical-align: top; }
        .details-table .label { font-weight: bold; width: 100px; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .items-table th, .items-table td { border: 1px solid #ddd; padding: 8px; }
        .items-table th { background-color: #f8f9fa; text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .total-row th, .total-row td { font-weight: bold; background-color: #f8f9fa; }
        .footer { margin-top: 50px; width: 100%; border-collapse: collapse; text-align: center;}
        .footer td { width: 33%; vertical-align: bottom; height: 100px; }
    </style>
</head>
<body>

    <div class="header">
        <h2>PURCHASE ORDER</h2>
        <p>No: {{ $order->po_number }}</p>
    </div>

    <table class="details-table">
        <tr>
            <td style="width: 50%;">
                <div style="font-weight: bold; margin-bottom: 5px;">Kepada (Supplier):</div>
                <div>{{ $order->supplier->name ?? '-' }}</div>
                <div>{{ $order->supplier->phone ?? '-' }}</div>
                <div>{{ $order->supplier->address ?? '-' }}</div>
            </td>
            <td style="width: 50%;">
                <table style="width:100%; border-collapse:collapse;">
                    <tr><td class="label">Tanggal PO:</td><td>{{ $order->order_date->format('d/m/Y') }}</td></tr>
                    <tr><td class="label">Tgl. Ekspektasi:</td><td>{{ $order->expected_date ? $order->expected_date->format('d/m/Y') : '-' }}</td></tr>
                    <tr><td class="label">Status:</td><td style="text-transform: uppercase;">{{ $order->status }}</td></tr>
                    <tr><td class="label">Dibuat Oleh:</td><td>{{ $order->creator->name ?? '-' }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Produk</th>
                <th>SKU</th>
                <th class="text-center">Qty</th>
                <th class="text-right">Harga Satuan</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $index => $item)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td>{{ $item->product->name ?? '-' }}</td>
                <td>{{ $item->product->sku ?? '-' }}</td>
                <td class="text-center">{{ $item->quantity }}</td>
                <td class="text-right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
            </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="5" class="text-right">Grand Total</td>
                <td class="text-right">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    @if($order->notes)
    <div style="margin-top: 10px;">
        <strong>Catatan:</strong><br>
        {{ $order->notes }}
    </div>
    @endif

    <table class="footer">
        <tr>
            <td>
                <div>Dibuat Oleh,</div>
                <br><br><br>
                <div>( {{ $order->creator->name ?? '____________________' }} )</div>
            </td>
            <td>
                <div>Disetujui Oleh,</div>
                <br><br><br>
                <div>( ____________________ )</div>
            </td>
            <td>
                <div>Diterima Oleh,</div>
                <br><br><br>
                <div>( ____________________ )</div>
            </td>
        </tr>
    </table>

</body>
</html>
