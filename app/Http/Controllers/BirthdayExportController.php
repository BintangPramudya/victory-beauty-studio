<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Customer;
use Illuminate\Support\Facades\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;

class BirthdayExportController extends Controller
{
    public function index()
    {
        return view('birthday-export.index');
    }

    public function preview(Request $request)
    {
        $request->validate([
            'bulan' => 'required|integer|min:1|max:12',
        ]);

        $bulan = $request->input('bulan');

        $customers = Customer::whereMonth('tanggal_lahir', $bulan)
            ->whereNotNull('tanggal_lahir')
            ->orderBy('name')
            ->get(['name', 'no_registrasi', 'phone', 'tanggal_lahir']);

        return response()->json([
            'data' => $customers->map(function ($c) {
                return [
                    'name' => $c->name,
                    'no_registrasi' => $c->no_registrasi ?? '-',
                    'phone' => $c->phone ?? '-',
                    'tanggal_lahir' => $c->tanggal_lahir ? \Carbon\Carbon::parse($c->tanggal_lahir)->format('d/m/Y') : '-',
                ];
            }),
        ]);
    }

    public function export(Request $request)
    {
        $request->validate([
            'bulan' => 'required|integer|min:1|max:12',
            'format' => 'required|in:xlsx,csv',
        ]);

        $bulan = $request->input('bulan');

        $customers = Customer::whereMonth('tanggal_lahir', $bulan)
            ->whereNotNull('tanggal_lahir')
            ->orderBy('name')
            ->get(['name', 'no_registrasi', 'phone', 'tanggal_lahir']);

        if ($request->input('format') === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="export_ulang_tahun_' . $bulan . '.csv"',
            ];

            $callback = function () use ($customers, $bulan) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['Nama', 'No. Registrasi', 'No. HP', 'Tanggal Lahir']);

                foreach ($customers as $customer) {
                    fputcsv($file, [
                        $customer->name,
                        $customer->no_registrasi,
                        $customer->phone,
                        $customer->tanggal_lahir ? \Carbon\Carbon::parse($customer->tanggal_lahir)->format('d/m/Y') : '',
                    ]);
                }

                fclose($file);
            };

            return Response::stream($callback, 200, $headers);
        }

        // Excel export
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Header
        $sheet->setCellValue('A1', 'Export Ulang Tahun - Bulan ' . $bulan);
        $sheet->mergeCells('A1:D1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $headers = ['Nama', 'No. Registrasi', 'No. HP', 'Tanggal Lahir'];
        foreach ($headers as $col => $header) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col + 1);
            $sheet->setCellValue($colLetter . '3', $header);
            $sheet->getStyle($colLetter . '3')->getFont()->setBold(true);
        }

        // Data
        $row = 4;
        foreach ($customers as $customer) {
            $sheet->setCellValue('A' . $row, $customer->name);
            $sheet->setCellValue('B' . $row, $customer->no_registrasi);
            $sheet->setCellValue('C' . $row, $customer->phone);
            $sheet->setCellValue('D' . $row, $customer->tanggal_lahir ? \Carbon\Carbon::parse($customer->tanggal_lahir)->format('d-m-Y') : '');
            $row++;
        }

        // Auto-width
        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xls($spreadsheet);
        $filename = 'export_ulang_tahun_' . $bulan . '.xls';

        return Response::stream(function () use ($writer) {
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.ms-excel',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
