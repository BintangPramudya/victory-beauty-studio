<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Keuangan - POS Emerald</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Courier+Prime:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            color: #1e293b;
            background: #fff;
            margin: 0;
            padding: 20px;
            font-size: 12px;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            margin-bottom: 25px;
        }
        .header h2 {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
        }
        .header p {
            margin: 3px 0 0;
            color: #64748b;
            font-size: 11px;
        }
        .meta-box {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
            background-color: #f8fafc;
            display: grid;
            grid-template-cols: 1fr 1fr;
            gap: 15px;
        }
        .meta-box div p {
            margin: 4px 0;
            font-weight: 500;
        }
        .meta-box div p span {
            font-weight: 700;
            color: #0f172a;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            margin-bottom: 30px;
        }
        th, td {
            padding: 8px 10px;
            text-align: left;
            border-bottom: 1px solid #cbd5e1;
        }
        th {
            background-color: #f1f5f9;
            color: #475569;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.5px;
        }
        td.font-mono {
            font-family: 'Courier Prime', monospace;
            font-weight: 700;
        }
        .text-right {
            text-align: right;
        }
        .text-emerald {
            color: #059669;
            font-weight: 800;
        }
        .footer {
            text-align: center;
            font-size: 10px;
            color: #94a3b8;
            margin-top: 50px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 15px;
        }
        /* Buttons for screen preview only */
        .no-print-bar {
            background-color: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn {
            background-color: #10b981;
            color: white;
            border: none;
            padding: 8px 16px;
            font-family: inherit;
            font-weight: 700;
            font-size: 11px;
            border-radius: 8px;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .btn-secondary {
            background-color: #64748b;
        }
        @media print {
            .no-print-bar {
                display: none;
            }
            body {
                padding: 0;
            }
        }
    </style>
</head>
<body>

    <!-- Top Action bar visible on-screen only -->
    <div class="no-print-bar">
        <span>Pratinjau Cetak Laporan Keuangan Penjualan</span>
        <div style="display: flex; gap: 8px;">
            <button class="btn btn-secondary" onclick="window.close()">Tutup Halaman</button>
            <button class="btn" onclick="window.print()">Mulai Cetak</button>
        </div>
    </div>

    <!-- Printable Area -->
    <div class="header">
        <h2>LAPORAN PENJUALAN KLINIK KECANTIKAN</h2>
        <p>Laporan Transaksi Point of Sale Klinik Kecantikan</p>
    </div>

    <div class="meta-box">
        <div>
            <p>Periode Laporan: <span>{{ $startDate ? date('d F Y', strtotime($startDate)) : 'Awal' }} s/d {{ $endDate ? date('d F Y', strtotime($endDate)) : 'Akhir' }}</span></p>
            <p>Metode Pembayaran: <span>{{ $paymentMethod === 'all' ? 'Semua Pembayaran' : $paymentMethod }}</span></p>
            <p>Kategori Produk: <span>{{ $categoryLabel }}</span></p>
            <p>Dicetak Pada: <span>{{ date('d-m-Y H:i:s') }}</span></p>
        </div>
        <div style="text-align: right;">
            <p>Jumlah Transaksi: <span>{{ $totalTransactions }} Faktur</span></p>
            <p>Potongan Diskon: <span>Rp {{ number_format($totalDiscount, 0, ',', '.') }}</span></p>
            <p>PPN Terkumpul (11%): <span>Rp {{ number_format($totalTax, 0, ',', '.') }}</span></p>
            <p>Total Laba Bersih: <span style="color: #059669;">Rp {{ number_format($totalProfit, 0, ',', '.') }}</span></p>
            <p>Total Komisi Terapis: <span style="color: #7c3aed; font-weight: 800;">Rp {{ number_format($commissionData['total'], 0, ',', '.') }}</span></p>
            <p style="font-size: 14px;">Total Pendapatan: <span class="text-emerald">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</span></p>
        </div>
    </div>

    <h3>Rincian Riwayat Nota Belanja</h3>
    <table>
        <thead>
            <tr>
                <th>No. Invoice</th>
                <th>Tanggal & Waktu</th>
                <th>Terapis</th>
                <th>Pelanggan / Member</th>
                <th>Pembayaran</th>
                <th class="text-right">Diskon (Rp)</th>
                <th class="text-right">Pajak (Rp)</th>
                <th class="text-right">Komisi (Rp)</th>
                <th class="text-right">Total Tagihan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $trans)
                <tr>
                    <td class="font-mono">{{ $trans->invoice_number }}</td>
                    <td>{{ $trans->created_at->format('d/m/Y H:i') }}</td>
                    <td>
                        @php
                            $therapistNames = $trans->items->flatMap(fn($item) => $item->therapists->pluck('name'))->filter()->unique()->implode(', ');
                        @endphp
                        {{ $therapistNames ?: '-' }}
                    </td>
                    <td>{{ $trans->customer ? $trans->customer->name : 'Walk-in Customer' }}</td>
                    <td>{{ $trans->payment_method }}</td>
                    <td class="text-right">Rp {{ number_format($trans->discount, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($trans->tax, 0, ',', '.') }}</td>
                    <td class="text-right" style="color: #7c3aed; font-weight: 800;">Rp {{ number_format($commissionData['byTransaction'][$trans->id] ?? 0, 0, ',', '.') }}</td>
                    <td class="text-right text-emerald">Rp {{ number_format($trans->total, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align: center; color: #94a3b8; padding: 20px;">Belum ada transaksi terekam pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p>Laporan ini dihasilkan secara otomatis oleh POS Klinik Kecantikan System.</p>
        <p>© 2026 Klinik Kecantikan. Hak Cipta Dilindungi Undang-Undang.</p>
    </div>

    <!-- Autotrigger print dialog -->
    <script>
        window.addEventListener("DOMContentLoaded", function() {
            setTimeout(function() {
                window.print();
            }, 1000);
        });
    </script>
</body>
</html>
