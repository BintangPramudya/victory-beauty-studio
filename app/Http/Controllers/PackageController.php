<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Package;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class PackageController extends Controller
{
    public function index()
    {
        $packages = Package::withCount('packageProducts')->orderBy('created_at', 'desc')->get();
        return view('packages.index', compact('packages'));
    }

    public function create()
    {
        $products = Product::withTrashed()->orderBy('name', 'asc')->get();
        return view('packages.create', compact('products'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kode_paket' => 'required|string|unique:packages,kode_paket',
            'nama_paket' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'harga_paket' => 'required|numeric|min:0',
            'status' => 'required|in:aktif,nonaktif',
            'products' => 'required|array|min:1',
            'products.*.id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
        ]);

        DB::transaction(function () use ($request) {
            $package = Package::create($request->only('kode_paket', 'nama_paket', 'deskripsi', 'harga_paket', 'status'));

            foreach ($request->products as $prod) {
                $package->packageProducts()->create([
                    'product_id' => $prod['id'],
                    'quantity' => $prod['quantity'],
                ]);
            }
        });

        return redirect()->route('packages.index')->with('success', 'Paket berhasil ditambahkan!');
    }

    public function edit($id)
    {
        $package = Package::with('packageProducts.product')->findOrFail($id);
        $products = Product::withTrashed()->orderBy('name', 'asc')->get();
        return view('packages.edit', compact('package', 'products'));
    }

    public function update(Request $request, $id)
    {
        $package = Package::findOrFail($id);

        $request->validate([
            'kode_paket' => 'required|string|unique:packages,kode_paket,' . $package->id,
            'nama_paket' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'harga_paket' => 'required|numeric|min:0',
            'status' => 'required|in:aktif,nonaktif',
            'products' => 'required|array|min:1',
            'products.*.id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
        ]);

        DB::transaction(function () use ($request, $package) {
            $package->update($request->only('kode_paket', 'nama_paket', 'deskripsi', 'harga_paket', 'status'));

            // Delete existing products and recreate
            $package->packageProducts()->delete();

            foreach ($request->products as $prod) {
                $package->packageProducts()->create([
                    'product_id' => $prod['id'],
                    'quantity' => $prod['quantity'],
                ]);
            }
        });

        return redirect()->route('packages.index')->with('success', 'Paket berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $package = Package::findOrFail($id);
        $package->delete();

        return redirect()->route('packages.index')->with('success', 'Paket berhasil dihapus!');
    }
}
