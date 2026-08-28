<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Komisi Terapis - {{ $clinicName }}</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Courier+Prime:wght@400;700&display=swap"
        rel="stylesheet">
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

        th,
        td {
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
        <span>Pratinjau Laporan Komisi Terapis</span>
        <div style="display: flex; gap: 8px;">
            <button class="btn btn-secondary" onclick="window.close()">Tutup Halaman</button>
            <button class="btn" onclick="window.print()">Mulai Cetak</button>
        </div>
    </div>

    <!-- Printable Area -->
    <div class="header">
        @if($clinicLogo)
            <img src="{{ asset($clinicLogo) }}" alt="Logo"
                style="max-height: 60px; max-width: 120px; object-fit: contain; margin: 0 auto 8px;">
        @endif
        <h2>{{ strtoupper($clinicName) }}</h2>
        <p>{{ $clinicAddress }}</p>
        @if($clinicPhone)
            <p>Telp: {{ $clinicPhone }}</p>
        @endif
        <p style="margin-top: 8px;">Laporan Komisi Terapis {{ $therapist->name }}</p>
    </div>

    <div class="meta-box">
        <div>
            <p>Nama Terapis: <span>{{ $therapist->name }}</span></p>
            <p>Periode Laporan: <span>{{ $startDate ? date('d/m/y', strtotime($startDate)) : 'Awal' }} s/d
                    {{ $endDate ? date('d/m/y', strtotime($endDate)) : 'Akhir' }}</span></p>
            <p>Metode Pembayaran: <span>{{ $paymentMethod === 'all' ? 'Semua Pembayaran' : $paymentMethod }}</span></p>
            <p>Kategori Produk: <span>{{ $categoryLabel }}</span></p>
        </div>
        <div style="text-align: right;">
            <p>Dicetak Pada: <span>{{ date('d/m/y H:i:s') }}</span></p>
            <p>Total Omset Terkait: <span>Rp {{ number_format($totalSubtotal, 0, ',', '.') }}</span></p>
            <p style="font-size: 14px;">Total Komisi: <span class="text-emerald">Rp
                    {{ number_format($totalCommission, 0, ',', '.') }}</span></p>
        </div>
    </div>

    <h3>Rincian Komisi Per Transaksi</h3>
    <table>
        <thead>
            <tr>
                <th>No. Invoice</th>
                <th>Tanggal</th>
                <th>Kategori</th>
                <th>Item</th>
                <th>Terapis</th>
                <th class="text-right">Subtotal (Rp)</th>
                <th class="text-right">Komisi (%)</th>
                <th class="text-right">Komisi (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td class="font-mono">{{ $row['invoice'] }}</td>
                    <td>{{ $row['date']->format('d/m/y H:i') }}</td>
                    <td>{{ $row['category'] }}</td>
                    <td>{{ $row['item_name'] }}</td>
                    <td>{{ $row['therapist_count'] > 1 ? "{$row['therapist_count']} terapis (dibagi)" : $therapist->name }}
                    </td>
                    <td class="text-right">Rp {{ number_format($row['subtotal'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($row['percent'], 0, ',', '.') }}%</td>
                    <td class="text-right text-emerald">Rp {{ number_format($row['commission'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; color: #94a3b8; padding: 20px;">Tidak ada transaksi
                        komisi untuk terapis ini pada periode tersebut.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="border-top: 2px solid #94a3b8;">
                <td colspan="7" class="text-right" style="font-weight: 800;">TOTAL KOMISI</td>
                <td class="text-right text-emerald" style="font-weight: 800;">Rp
                    {{ number_format($totalCommission, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        <p>Laporan komisi ini dihitung otomatis dari persentase komisi per kategori. Komisi item dibagi rata jika
            ditangani lebih dari satu terapis.</p>
        <p>Laporan ini dihasilkan secara otomatis oleh POS {{ $clinicName }} System.</p>
        <p>© 2026 {{ $clinicName }}. Hak Cipta Dilindungi Undang-Undang.</p>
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
