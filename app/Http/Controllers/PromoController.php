<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Promo;
use App\Models\Product;
use App\Models\Package;
use Illuminate\Support\Carbon;

class PromoController extends Controller
{
    public function index()
    {
        $promos = Promo::with(['targetProduct', 'targetPackage'])->orderBy('created_at', 'desc')->get();
        $products = Product::withTrashed()->orderBy('name')->get();
        $packages = Package::withTrashed()->orderBy('nama_paket')->get();
        return view('promos.index', compact('promos', 'products', 'packages'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_promo' => 'required|string|max:255',
            'kode_promo' => 'nullable|string|max:100',
            'deskripsi' => 'nullable|string',
            'tipe_diskon' => 'required|in:persentase,nominal',
            'tipe_promo' => 'required|in:minimal_pembelian,promo_produk,promo_paket',
            'nilai_diskon' => 'required|numeric|min:0',
            'maksimal_diskon' => 'nullable|numeric|min:0',
            'minimal_transaksi' => 'nullable|numeric|min:0',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'status' => 'required|in:aktif,nonaktif',
            'stackable' => 'nullable|boolean',
            'prioritas' => 'nullable|integer|min:0',
            'batas_penggunaan' => 'nullable|integer|min:0',
            'target_product_id' => 'nullable|required_if:tipe_promo,promo_produk|exists:products,id',
            'target_package_id' => 'nullable|required_if:tipe_promo,promo_paket|exists:packages,id',
        ]);

        $validated['stackable'] = $request->input('stackable') ? true : false;
        $validated['prioritas'] = $validated['prioritas'] ?? 0;

        Promo::create($validated);

        return redirect()->route('promos.index')->with('success', 'Promo berhasil ditambahkan.');
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'nama_promo' => 'required|string|max:255',
            'kode_promo' => 'nullable|string|max:100',
            'deskripsi' => 'nullable|string',
            'tipe_diskon' => 'required|in:persentase,nominal',
            'tipe_promo' => 'required|in:minimal_pembelian,promo_produk,promo_paket',
            'nilai_diskon' => 'required|numeric|min:0',
            'maksimal_diskon' => 'nullable|numeric|min:0',
            'minimal_transaksi' => 'nullable|numeric|min:0',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'status' => 'required|in:aktif,nonaktif',
            'stackable' => 'nullable|boolean',
            'prioritas' => 'nullable|integer|min:0',
            'batas_penggunaan' => 'nullable|integer|min:0',
            'target_product_id' => 'nullable|exists:products,id',
            'target_package_id' => 'nullable|exists:packages,id',
        ]);

        $validated['stackable'] = $request->input('stackable') ? true : false;

        $promo = Promo::findOrFail($id);
        $promo->update($validated);

        return redirect()->route('promos.index')->with('success', 'Promo berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $promo = Promo::findOrFail($id);
        $promo->delete();

        return redirect()->route('promos.index')->with('success', 'Promo berhasil dihapus.');
    }
}
