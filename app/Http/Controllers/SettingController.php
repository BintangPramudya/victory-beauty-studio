<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Setting;

class SettingController extends Controller
{
    public function index()
    {
        $settings = [
            'clinic_name' => Setting::get('clinic_name', 'KLINIK KECANTIKAN'),
            'clinic_address' => Setting::get('clinic_address', ''),
            'clinic_phone' => Setting::get('clinic_phone', ''),
            'clinic_footer' => Setting::get('clinic_footer', 'Barang yang dibeli tidak dapat ditukar.'),
            'receipt_header' => Setting::get('receipt_header', ''),
            'clinic_logo' => Setting::get('clinic_logo', ''),
            'tax_rate' => Setting::get('tax_rate', '11'),
            'tax_label' => Setting::get('tax_label', 'PPN'),
            'printer_width' => Setting::get('printer_width', '80'),
            'show_logo' => Setting::get('show_logo', '1'),
            'show_qr' => Setting::get('show_qr', '1'),
        ];

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'clinic_name' => 'required|string|max:255',
            'clinic_address' => 'nullable|string',
            'clinic_phone' => 'nullable|string|max:50',
            'clinic_footer' => 'nullable|string',
            'receipt_header' => 'nullable|string',
            'tax_rate' => 'required|numeric|min:0|max:100',
            'tax_label' => 'nullable|string|max:50',
            'printer_width' => 'required|in:58,80',
            'show_logo' => 'nullable|in:on,1',
            'show_qr' => 'nullable|in:on,1',
            'clinic_logo' => 'nullable|image|mimes:png,jpg,jpeg,svg|max:2048',
        ]);

        Setting::set('clinic_name', $request->clinic_name);
        Setting::set('clinic_address', $request->clinic_address);
        Setting::set('clinic_phone', $request->clinic_phone);
        Setting::set('clinic_footer', $request->clinic_footer);
        Setting::set('receipt_header', $request->receipt_header ?? '');
        Setting::set('tax_rate', $request->tax_rate);
        Setting::set('tax_label', $request->tax_label);
        Setting::set('printer_width', $request->printer_width);
        Setting::set('show_logo', $request->has('show_logo') ? '1' : '0');
        Setting::set('show_qr', $request->has('show_qr') ? '1' : '0');

        if ($request->hasFile('clinic_logo')) {
            $file = $request->file('clinic_logo');
            $filename = 'logo.' . $file->getClientOriginalExtension();
            $file->move(public_path('images'), $filename);
            Setting::set('clinic_logo', 'images/' . $filename);
        } elseif ($request->input('remove_logo')) {
            $currentLogo = Setting::get('clinic_logo', '');
            if ($currentLogo && file_exists(public_path($currentLogo))) {
                unlink(public_path($currentLogo));
            }
            Setting::set('clinic_logo', '');
        }

        return redirect()->route('settings.index')->with('success', 'Pengaturan berhasil disimpan!');
    }

    public function printer()
    {
        $settings = [
            'printer_width' => Setting::get('printer_width', '80'),
            'printer_name' => Setting::get('printer_name', ''),
        ];
        return view('settings.printer', compact('settings'));
    }

    public function updatePrinter(Request $request)
    {
        $request->validate([
            'printer_width' => 'required|in:58,80',
        ]);

        Setting::set('printer_width', $request->printer_width);
        Setting::set('printer_name', $request->printer_name ?? '');

        return redirect()->route('settings.printer')->with('success', 'Pengaturan printer berhasil disimpan!');
    }
}
