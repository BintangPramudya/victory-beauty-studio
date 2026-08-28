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
            'clinic_logo' => Setting::get('clinic_logo', ''),
            'tax_rate' => Setting::get('tax_rate', '11'),
            'tax_label' => Setting::get('tax_label', 'PPN'),
            'printer_width' => Setting::get('printer_width', '80'),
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
            'tax_rate' => 'required|numeric|min:0|max:100',
            'tax_label' => 'nullable|string|max:50',
            'printer_width' => 'required|in:58,80',
        ]);

        Setting::set('clinic_name', $request->clinic_name);
        Setting::set('clinic_address', $request->clinic_address);
        Setting::set('clinic_phone', $request->clinic_phone);
        Setting::set('clinic_footer', $request->clinic_footer);
        Setting::set('tax_rate', $request->tax_rate);
        Setting::set('tax_label', $request->tax_label);
        Setting::set('printer_width', $request->printer_width);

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
}
