<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Product;
use App\Models\Category;
use App\Models\Therapist;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Display report filters and transaction records.
     */
    public function index(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $paymentMethod = $request->input('payment_method', 'all');
        $categoryId = $request->input('category_id', 'all');
        $therapistId = $request->input('therapist_id', 'all');

        $categories = Category::orderBy('name')->get();
        $therapists = Therapist::where('status', 'aktif')->orderBy('name')->get();

        $query = Transaction::with(['user', 'customer', 'items.product.category', 'items.therapists', 'transactionPackages.transactionPackageProducts.product']);

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        if ($paymentMethod !== 'all') {
            $query->where('payment_method', $paymentMethod);
        }

        if ($categoryId !== 'all') {
            $query->whereHas('items.product', function ($q) use ($categoryId) {
                $q->where('category_id', $categoryId);
            });
        }

        if ($therapistId !== 'all') {
            $query->whereHas('items', function ($q) use ($therapistId) {
                $q->where('therapist_id', $therapistId);
            });
        }

        $transactions = $query->orderBy('created_at', 'desc')->get();

        $totalRevenue = $transactions->sum('total');
        $totalTransactions = $transactions->count();
        $totalDiscount = $transactions->sum('discount');
        $totalTax = $transactions->sum('tax');
        
        $totalProfit = 0;
        foreach ($transactions as $transaction) {
            foreach ($transaction->items as $item) {
                $totalProfit += $item->quantity * ($item->price - $item->purchase_price);
            }
            foreach ($transaction->transactionPackages as $tp) {
                $packageCost = 0;
                foreach ($tp->transactionPackageProducts as $tpp) {
                    $packageCost += $tpp->quantity * ($tpp->product ? $tpp->product->purchase_price : 0);
                }
                $totalProfit += $tp->subtotal - ($tp->quantity * $packageCost);
            }
        }

        $categoryBreakdown = $this->getCategoryBreakdown($startDate, $endDate, $paymentMethod, $categoryId);

        $commissionData = $this->calculateCommissions($transactions, $therapistId !== 'all' ? (int) $therapistId : null);

        return view('reports.index', compact(
            'transactions',
            'startDate',
            'endDate',
            'paymentMethod',
            'categoryId',
            'therapistId',
            'categories',
            'therapists',
            'totalRevenue',
            'totalTransactions',
            'totalDiscount',
            'totalTax',
            'totalProfit',
            'categoryBreakdown',
            'commissionData'
        ));
    }

    /**
     * Generate and download Excel (.xlsx) report with professional formatting.
     */
    public function exportCsv(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $paymentMethod = $request->input('payment_method', 'all');
        $categoryId = $request->input('category_id', 'all');
        $therapistId = $request->input('therapist_id', 'all');

        $query = Transaction::with(['user', 'customer', 'items.product.category', 'items.therapists', 'transactionPackages']);

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        if ($paymentMethod !== 'all') {
            $query->where('payment_method', $paymentMethod);
        }

        if ($categoryId !== 'all') {
            $query->whereHas('items.product', function ($q) use ($categoryId) {
                $q->where('category_id', $categoryId);
            });
        }

        if ($therapistId !== 'all') {
            $query->whereHas('items', function ($q) use ($therapistId) {
                $q->where('therapist_id', $therapistId);
            });
        }

        $transactions = $query->orderBy('created_at', 'asc')->get();

        $commissionData = $this->calculateCommissions($transactions, $therapistId !== 'all' ? (int) $therapistId : null);
        $commissionByTransaction = $commissionData['byTransaction'];

        $categoryLabel = $categoryId !== 'all' ? Category::find($categoryId)?->name ?? 'Semua' : 'Semua';
        $paymentLabel = $paymentMethod !== 'all' ? $paymentMethod : 'Semua Metode';
        $therapistLabel = $therapistId !== 'all' ? Therapist::find($therapistId)?->name ?? 'Semua' : 'Semua';

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Penjualan');

        $sheet->mergeCells('A1:J1');
        $sheet->setCellValue('A1', 'LAPORAN PENJUALAN');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(40);

        $sheet->mergeCells('A2:J2');
        $startLabel = $startDate ? Carbon::parse($startDate)->format('d/m/Y') : 'Awal';
        $endLabel = $endDate ? Carbon::parse($endDate)->format('d/m/Y') : 'Akhir';
        $filterInfo = "Periode: " . $startLabel . " s/d " . $endLabel;
        $filterInfo .= "  |  Kategori: {$categoryLabel}  |  Pembayaran: {$paymentLabel}  |  Terapis: {$therapistLabel}";
        $sheet->setCellValue('A2', $filterInfo);
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['size' => 10, 'italic' => true, 'color' => ['rgb' => '94A3B8']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(28);

        $sheet->getRowDimension(3)->setRowHeight(8);

        $columns = ['No', 'No. Invoice', 'Tanggal & Waktu', 'Terapis', 'Pelanggan', 'Metode Bayar', 'Diskon (Rp)', 'Pajak (Rp)', 'Total Tagihan (Rp)', 'Komisi Terapis (Rp)'];
        $colLetters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
        $headerRow = 4;

        foreach ($columns as $i => $col) {
            $sheet->setCellValue($colLetters[$i] . $headerRow, $col);
        }

        $sheet->getStyle("A{$headerRow}:J{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '059669']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => '047857']],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(30);

        $dataStartRow = 5;
        $rowNum = $dataStartRow;
        $no = 1;
        foreach ($transactions as $trans) {
            $therapistNames = $trans->items->pluck('therapist.name')->filter()->unique()->implode(', ');
            $therapistDisplay = $therapistNames ?: '-';

            $sheet->setCellValue("A{$rowNum}", $no);
            $sheet->setCellValueExplicit("B{$rowNum}", $trans->invoice_number, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("C{$rowNum}", $trans->created_at->format('d/m/Y H:i'));
            $sheet->setCellValue("D{$rowNum}", $therapistDisplay);
            $sheet->setCellValue("E{$rowNum}", $trans->customer ? $trans->customer->name : 'Walk-in Customer');
            $sheet->setCellValue("F{$rowNum}", $trans->payment_method);
            $sheet->setCellValue("G{$rowNum}", (float) $trans->discount);
            $sheet->setCellValue("H{$rowNum}", (float) $trans->tax);
            $sheet->setCellValue("I{$rowNum}", (float) $trans->total);
            $sheet->setCellValue("J{$rowNum}", (float) ($commissionByTransaction[$trans->id] ?? 0));

            if ($no % 2 === 0) {
                $sheet->getStyle("A{$rowNum}:J{$rowNum}")->applyFromArray([
                    'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0FDF4']],
                ]);
            }

            $sheet->getRowDimension($rowNum)->setRowHeight(22);
            $rowNum++;
            $no++;
        }
        $dataEndRow = $rowNum - 1;

        if ($dataEndRow >= $dataStartRow) {
            $sheet->getStyle("A{$dataStartRow}:J{$dataEndRow}")->applyFromArray([
                'font' => ['size' => 10],
                'borders' => [
                    'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']],
                ],
                'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            ]);

            $sheet->getStyle("A{$dataStartRow}:A{$dataEndRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$dataStartRow}:C{$dataEndRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$dataStartRow}:F{$dataEndRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            $currencyFormat = '#,##0';
            $sheet->getStyle("G{$dataStartRow}:J{$dataEndRow}")->getNumberFormat()->setFormatCode($currencyFormat);
            $sheet->getStyle("G{$dataStartRow}:J{$dataEndRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        }

        $footerRow = $dataEndRow + 2;
        $sheet->mergeCells("A{$footerRow}:F{$footerRow}");
        $sheet->setCellValue("A{$footerRow}", 'TOTAL');
        $sheet->setCellValue("G{$footerRow}", $transactions->sum('discount'));
        $sheet->setCellValue("H{$footerRow}", $transactions->sum('tax'));
        $sheet->setCellValue("I{$footerRow}", $transactions->sum('total'));
        $sheet->setCellValue("J{$footerRow}", $commissionData['total']);

        $sheet->getStyle("A{$footerRow}:J{$footerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'borders' => [
                'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => '0F172A']],
            ],
            'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("A{$footerRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("G{$footerRow}:J{$footerRow}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("G{$footerRow}:J{$footerRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension($footerRow)->setRowHeight(32);

        $countRow = $footerRow + 1;
        $sheet->mergeCells("A{$countRow}:F{$countRow}");
        $sheet->setCellValue("A{$countRow}", "Total Transaksi: {$transactions->count()} nota");
        $sheet->mergeCells("G{$countRow}:J{$countRow}");
        $sheet->setCellValue("G{$countRow}", "Diekspor: " . Carbon::now()->format('d/m/Y H:i'));
        $sheet->getStyle("A{$countRow}:J{$countRow}")->applyFromArray([
            'font' => ['size' => 9, 'italic' => true, 'color' => ['rgb' => '64748B']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
            'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("G{$countRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);

        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(28);
        $sheet->getColumnDimension('C')->setWidth(20);
        $sheet->getColumnDimension('D')->setWidth(20);
        $sheet->getColumnDimension('E')->setWidth(22);
        $sheet->getColumnDimension('F')->setWidth(16);
        $sheet->getColumnDimension('G')->setWidth(16);
        $sheet->getColumnDimension('H')->setWidth(16);
        $sheet->getColumnDimension('I')->setWidth(20);
        $sheet->getColumnDimension('J')->setWidth(20);

        $sheet->freezePane('A5');
        $sheet->setAutoFilter("A{$headerRow}:J{$headerRow}");

        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);

        $fileStart = $startDate ?? 'awal';
        $fileEnd = $endDate ?? Carbon::today()->format('Y-m-d');
        $filename = "Laporan_Penjualan_{$categoryLabel}_{$fileStart}_sd_{$fileEnd}.xlsx";

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        $headers = [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'max-age=0',
        ];

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, $headers);
    }

    /**
     * Render printer-friendly layout.
     */
    public function exportPdf(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $paymentMethod = $request->input('payment_method', 'all');
        $categoryId = $request->input('category_id', 'all');
        $therapistId = $request->input('therapist_id', 'all');

        $query = Transaction::with(['user', 'customer', 'items.product.category', 'items.therapists', 'transactionPackages.transactionPackageProducts.product']);

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        if ($paymentMethod !== 'all') {
            $query->where('payment_method', $paymentMethod);
        }

        if ($categoryId !== 'all') {
            $query->whereHas('items.product', function ($q) use ($categoryId) {
                $q->where('category_id', $categoryId);
            });
        }

        if ($therapistId !== 'all') {
            $query->whereHas('items', function ($q) use ($therapistId) {
                $q->where('therapist_id', $therapistId);
            });
        }

        $transactions = $query->orderBy('created_at', 'asc')->get();

        // Calculate aggregates
        $totalRevenue = $transactions->sum('total');
        $totalTransactions = $transactions->count();
        $totalDiscount = $transactions->sum('discount');
        $totalTax = $transactions->sum('tax');

        // Profit calculation
        $totalProfit = 0;
        foreach ($transactions as $transaction) {
            foreach ($transaction->items as $item) {
                $totalProfit += $item->quantity * ($item->price - $item->purchase_price);
            }
            foreach ($transaction->transactionPackages as $tp) {
                $packageCost = 0;
                foreach ($tp->transactionPackageProducts as $tpp) {
                    $packageCost += $tpp->quantity * ($tpp->product ? $tpp->product->purchase_price : 0);
                }
                $totalProfit += $tp->subtotal - ($tp->quantity * $packageCost);
            }
        }

        $categoryLabel = $categoryId !== 'all' ? Category::find($categoryId)?->name : 'Semua Kategori';

        $commissionData = $this->calculateCommissions($transactions, $therapistId !== 'all' ? (int) $therapistId : null);

        return view('reports.print', compact(
            'transactions',
            'startDate',
            'endDate',
            'paymentMethod',
            'categoryId',
            'categoryLabel',
            'totalRevenue',
            'totalTransactions',
            'totalDiscount',
            'totalTax',
            'totalProfit',
            'commissionData'
        ));
    }

    /**
     * Render printer-friendly therapist commission report.
     */
    public function exportCommission(Request $request)
    {
        $therapist = Therapist::withTrashed()->findOrFail((int) $request->input('therapist_id'));

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $paymentMethod = $request->input('payment_method', 'all');
        $categoryId = $request->input('category_id', 'all');

        $query = Transaction::with(['customer', 'items.product.category', 'items.therapists'])
            ->whereHas('items.therapists', function ($q) use ($therapist) {
                $q->where('therapists.id', $therapist->id);
            });

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        if ($paymentMethod !== 'all') {
            $query->where('payment_method', $paymentMethod);
        }

        if ($categoryId !== 'all') {
            $query->whereHas('items.product', function ($q) use ($categoryId) {
                $q->where('category_id', $categoryId);
            });
        }

        $transactions = $query->orderBy('created_at', 'asc')->get();

        $commissionRows = $this->getCommissionRows($transactions, $therapist);

        $categoryLabel = $categoryId !== 'all' ? Category::find($categoryId)?->name : 'Semua Kategori';

        return view('reports.commission', [
            'therapist' => $therapist,
            'rows' => $commissionRows['rows'],
            'totalCommission' => $commissionRows['totalCommission'],
            'totalSubtotal' => $commissionRows['totalSubtotal'],
            'startDate' => $startDate,
            'endDate' => $endDate,
            'paymentMethod' => $paymentMethod,
            'categoryLabel' => $categoryLabel,
            'clinicName' => Setting::get('clinic_name', 'KLINIK KECANTIKAN'),
            'clinicAddress' => Setting::get('clinic_address', ''),
            'clinicPhone' => Setting::get('clinic_phone', ''),
            'clinicLogo' => Setting::get('clinic_logo', ''),
        ]);
    }

    /**
     * Download Excel (.xlsx) therapist commission report.
     */
    public function exportCommissionExcel(Request $request)
    {
        $therapist = Therapist::withTrashed()->findOrFail((int) $request->input('therapist_id'));

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $paymentMethod = $request->input('payment_method', 'all');
        $categoryId = $request->input('category_id', 'all');

        $query = Transaction::with(['customer', 'items.product.category', 'items.therapists'])
            ->whereHas('items.therapists', function ($q) use ($therapist) {
                $q->where('therapists.id', $therapist->id);
            });

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        if ($paymentMethod !== 'all') {
            $query->where('payment_method', $paymentMethod);
        }

        if ($categoryId !== 'all') {
            $query->whereHas('items.product', function ($q) use ($categoryId) {
                $q->where('category_id', $categoryId);
            });
        }

        $transactions = $query->orderBy('created_at', 'asc')->get();

        $commissionRows = $this->getCommissionRows($transactions, $therapist);
        $rows = $commissionRows['rows'];
        $totalCommission = $commissionRows['totalCommission'];

        $categoryLabel = $categoryId !== 'all' ? Category::find($categoryId)?->name : 'Semua Kategori';
        $paymentLabel = $paymentMethod !== 'all' ? $paymentMethod : 'Semua Metode';

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Komisi');

        $sheet->mergeCells('A1:I1');
        $sheet->setCellValue('A1', 'LAPORAN KOMISI TERAPIS');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(40);

        $sheet->mergeCells('A2:I2');
        $startLabel = $startDate ? Carbon::parse($startDate)->format('d/m/y') : 'Awal';
        $endLabel = $endDate ? Carbon::parse($endDate)->format('d/m/y') : 'Akhir';
        $filterInfo = "Terapis: {$therapist->name}  |  Periode: {$startLabel} s/d {$endLabel}";
        $filterInfo .= "  |  Kategori: {$categoryLabel}  |  Pembayaran: {$paymentLabel}";
        $sheet->setCellValue('A2', $filterInfo);
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['size' => 10, 'italic' => true, 'color' => ['rgb' => '94A3B8']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(28);

        $sheet->getRowDimension(3)->setRowHeight(8);

        $columns = ['No', 'No. Invoice', 'Tanggal', 'Kategori', 'Item', 'Jumlah Terapis', 'Subtotal (Rp)', 'Komisi (%)', 'Komisi (Rp)'];
        $colLetters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I'];
        $headerRow = 4;

        foreach ($columns as $i => $col) {
            $sheet->setCellValue($colLetters[$i] . $headerRow, $col);
        }

        $sheet->getStyle("A{$headerRow}:I{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '059669']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => '047857']],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(30);

        $dataStartRow = 5;
        $rowNum = $dataStartRow;
        $no = 1;
        foreach ($rows as $row) {
            $sheet->setCellValue("A{$rowNum}", $no);
            $sheet->setCellValueExplicit("B{$rowNum}", $row['invoice'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("C{$rowNum}", $row['date']->format('d/m/y'));
            $sheet->setCellValue("D{$rowNum}", $row['category']);
            $sheet->setCellValue("E{$rowNum}", $row['item_name']);
            $sheet->setCellValue("F{$rowNum}", $row['therapist_count']);
            $sheet->setCellValue("G{$rowNum}", (float) $row['subtotal']);
            $sheet->setCellValue("H{$rowNum}", (float) $row['percent']);
            $sheet->setCellValue("I{$rowNum}", (float) $row['commission']);

            if ($no % 2 === 0) {
                $sheet->getStyle("A{$rowNum}:I{$rowNum}")->applyFromArray([
                    'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0FDF4']],
                ]);
            }

            $sheet->getRowDimension($rowNum)->setRowHeight(22);
            $rowNum++;
            $no++;
        }
        $dataEndRow = $rowNum - 1;

        if ($dataEndRow >= $dataStartRow) {
            $sheet->getStyle("A{$dataStartRow}:I{$dataEndRow}")->applyFromArray([
                'font' => ['size' => 10],
                'borders' => [
                    'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']],
                ],
                'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            ]);

            $sheet->getStyle("A{$dataStartRow}:A{$dataEndRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$dataStartRow}:C{$dataEndRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$dataStartRow}:F{$dataEndRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            $currencyFormat = '#,##0';
            $sheet->getStyle("G{$dataStartRow}:I{$dataEndRow}")->getNumberFormat()->setFormatCode($currencyFormat);
            $sheet->getStyle("G{$dataStartRow}:I{$dataEndRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("H{$dataStartRow}:H{$dataEndRow}")->getNumberFormat()->setFormatCode('0.0');
        }

        $footerRow = $dataEndRow + 2;
        $sheet->mergeCells("A{$footerRow}:F{$footerRow}");
        $sheet->setCellValue("A{$footerRow}", 'TOTAL');
        $sheet->setCellValue("G{$footerRow}", $commissionRows['totalSubtotal']);
        $sheet->setCellValue("I{$footerRow}", $totalCommission);

        $sheet->getStyle("A{$footerRow}:I{$footerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'borders' => [
                'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => '0F172A']],
            ],
            'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("A{$footerRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("G{$footerRow}:I{$footerRow}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("G{$footerRow}:I{$footerRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension($footerRow)->setRowHeight(32);

        $countRow = $footerRow + 1;
        $sheet->mergeCells("A{$countRow}:F{$countRow}");
        $sheet->setCellValue("A{$countRow}", "Total Baris Komisi: " . count($rows) . " item");
        $sheet->mergeCells("G{$countRow}:I{$countRow}");
        $sheet->setCellValue("G{$countRow}", "Diekspor: " . Carbon::now()->format('d/m/y H:i'));
        $sheet->getStyle("A{$countRow}:I{$countRow}")->applyFromArray([
            'font' => ['size' => 9, 'italic' => true, 'color' => ['rgb' => '64748B']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
            'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("G{$countRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);

        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(28);
        $sheet->getColumnDimension('C')->setWidth(14);
        $sheet->getColumnDimension('D')->setWidth(20);
        $sheet->getColumnDimension('E')->setWidth(28);
        $sheet->getColumnDimension('F')->setWidth(16);
        $sheet->getColumnDimension('G')->setWidth(18);
        $sheet->getColumnDimension('H')->setWidth(14);
        $sheet->getColumnDimension('I')->setWidth(18);

        $sheet->freezePane('A5');
        $sheet->setAutoFilter("A{$headerRow}:I{$headerRow}");

        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);

        $fileStart = $startDate ?? 'awal';
        $fileEnd = $endDate ?? Carbon::today()->format('Y-m-d');
        $therapistSlug = str_replace(' ', '_', $therapist->name);
        $filename = "Laporan_Komisi_{$therapistSlug}_{$fileStart}_sd_{$fileEnd}.xlsx";

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        $headers = [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'max-age=0',
        ];

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, $headers);
    }

    /**
     * Display cashier sessions report.
     */
    public function sessions(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = \App\Models\CashierSession::with(['user', 'transactions.items.therapists']);

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $sessions = $query->orderBy('created_at', 'desc')->get();

        return view('reports.sessions', compact('sessions', 'startDate', 'endDate'));
    }

    /**
     * Display detailed transactions for a specific cashier session.
     */
    public function sessionDetail($id)
    {
        $session = \App\Models\CashierSession::with('user')->findOrFail($id);
        
        $transactions = Transaction::with(['customer', 'items.product', 'items.therapists', 'transactionPackages'])
            ->where('cashier_session_id', $session->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('reports.session_detail', compact('session', 'transactions'));
    }

    /**
     * Build therapist commission detail rows shared by PDF print & Excel export.
     * Commission per item = subtotal * category.commission_percent / 100,
     * split evenly when handled by multiple therapists.
     */
    private function getCommissionRows($transactions, $therapist)
    {
        $rows = [];
        $totalCommission = 0;
        $totalSubtotal = 0;

        foreach ($transactions as $transaction) {
            foreach ($transaction->items as $item) {
                $involved = $item->therapists->contains(fn ($t) => (int) $t->id === (int) $therapist->id);
                if (!$involved) {
                    continue;
                }
                $category = $item->product?->category;
                $percent = $category?->commission_percent ?? 0;
                $therapistCount = $item->therapists->count();
                $commission = $percent > 0 ? ($item->subtotal * $percent / 100 / max(1, $therapistCount)) : 0;

                $rows[] = [
                    'invoice' => $transaction->invoice_number,
                    'date' => $transaction->created_at,
                    'category' => $category?->name ?? '-',
                    'item_name' => $item->product?->name ?? $item->manual_item_name ?? 'Item Manual',
                    'subtotal' => $item->subtotal,
                    'percent' => $percent,
                    'therapist_count' => $therapistCount,
                    'commission' => $commission,
                ];
                $totalCommission += $commission;
                $totalSubtotal += $item->subtotal;
            }
        }

        return [
            'rows' => $rows,
            'totalCommission' => round($totalCommission),
            'totalSubtotal' => $totalSubtotal,
        ];
    }

    /**
     * Calculate therapist commission from category percentage.
     * Commission per item = subtotal * category.commission_percent / 100.
     * If an item is handled by multiple therapists, the commission is split evenly.
     * When $therapistId is given, only that therapist's share is counted.
     */
    private function calculateCommissions($transactions, $therapistId = null)
    {
        $commissionByTransaction = [];
        $therapistCommissions = [];
        $totalCommission = 0;

        foreach ($transactions as $transaction) {
            $transTotal = 0;
            foreach ($transaction->items as $item) {
                $percent = $item->product?->category?->commission_percent ?? 0;
                if ($percent <= 0) {
                    continue;
                }
                $itemCommission = $item->subtotal * $percent / 100;
                $therapistCount = $item->therapists->count();

                if ($therapistCount > 0) {
                    $share = $itemCommission / $therapistCount;
                    $involved = false;
                    foreach ($item->therapists as $therapist) {
                        if ($therapistId !== null && (int) $therapist->id !== $therapistId) {
                            continue;
                        }
                        $involved = true;
                        $therapistCommissions[$therapist->id]['name'] = $therapist->name;
                        $therapistCommissions[$therapist->id]['total'] = ($therapistCommissions[$therapist->id]['total'] ?? 0) + $share;
                    }
                    if ($therapistId !== null && $involved) {
                        $transTotal += $share;
                    } elseif ($therapistId === null) {
                        $transTotal += $itemCommission;
                    }
                } elseif ($therapistId === null) {
                    $transTotal += $itemCommission;
                }
            }
            $commissionByTransaction[$transaction->id] = round($transTotal);
            $totalCommission += $transTotal;
        }

        foreach ($therapistCommissions as $id => $data) {
            $therapistCommissions[$id]['total'] = round($data['total']);
        }

        return [
            'byTransaction' => $commissionByTransaction,
            'total' => round($totalCommission),
            'byTherapist' => $therapistCommissions,
        ];
    }

    /**
     * Get revenue breakdown per category.
     */
    private function getCategoryBreakdown($startDate, $endDate, $paymentMethod, $categoryId)
    {
        $query = TransactionItem::join('products', 'transaction_items.product_id', '=', 'products.id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id');

        if ($startDate) {
            $query->whereDate('transactions.created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('transactions.created_at', '<=', $endDate);
        }

        if ($paymentMethod !== 'all') {
            $query->where('transactions.payment_method', $paymentMethod);
        }

        if ($categoryId !== 'all') {
            $query->where('products.category_id', $categoryId);
        }

        return $query->select(
                'categories.id as category_id',
                'categories.name as category_name',
                'categories.commission_percent as commission_percent',
                DB::raw('SUM(transaction_items.subtotal) as total_revenue'),
                DB::raw('SUM(transaction_items.quantity) as total_items_sold'),
                DB::raw('COUNT(DISTINCT transaction_items.transaction_id) as total_transactions')
            )
            ->groupBy('categories.id', 'categories.name', 'categories.commission_percent')
            ->orderByDesc('total_revenue')
            ->get()
            ->map(function ($cat) {
                $cat->commission = $cat->total_revenue * $cat->commission_percent / 100;
                return $cat;
            });
    }
}
