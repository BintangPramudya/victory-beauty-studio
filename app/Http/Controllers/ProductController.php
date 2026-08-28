<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use App\Models\Inventory;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $products = Product::with('category')->orderBy('name', 'asc')->get();
        $categories = Category::orderBy('name', 'asc')->get();
        return view('products.index', compact('products', 'categories'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $isTreatment = $request->type === 'treatment';

        $rules = [
            'category_id' => 'required|exists:categories,id',
            'type' => 'required|in:product,treatment',
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|unique:products,sku',
            'barcode' => 'nullable|string',
            'purchase_price' => 'required|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ];

        if (!$isTreatment) {
            $rules['stock'] = 'required|integer|min:0';
        }

        $request->validate($rules, [
            'category_id.required' => 'Kategori wajib dipilih.',
            'type.required' => 'Tipe item wajib dipilih.',
            'name.required' => 'Nama wajib diisi.',
            'purchase_price.required' => 'Harga beli wajib diisi.',
            'price.required' => 'Harga jual wajib diisi.',
            'stock.required' => 'Stok wajib diisi.',
            'sku.unique' => 'SKU tersebut sudah digunakan.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Format gambar harus jpeg, jpg, png, atau webp.',
            'image.max' => 'Ukuran gambar maksimal 2MB.',
        ]);

        $sku = $request->sku;
        if (empty($sku)) {
            $prefix = $isTreatment ? 'TRT' : 'PRD';
            $sku = $prefix . '-' . strtoupper(Str::random(3)) . rand(100, 999);
            while (Product::where('sku', $sku)->exists()) {
                $sku = $prefix . '-' . strtoupper(Str::random(3)) . rand(100, 999);
            }
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $user = auth()->user();
        $isAdmin = $user->isAdmin();
        $requestedStock = $isTreatment ? 0 : (int) $request->stock;

        $product = Product::create([
            'category_id' => $request->category_id,
            'type' => $request->type,
            'name' => $request->name,
            'sku' => strtoupper($sku),
            'barcode' => $request->barcode,
            'purchase_price' => $request->purchase_price,
            'price' => $request->price,
            'stock' => $isTreatment ? 0 : ($isAdmin ? $requestedStock : 0),
            'image' => $imagePath,
            'description' => $request->description,
        ]);

        if (!$isTreatment && $requestedStock > 0) {
            Inventory::create([
                'product_id' => $product->id,
                'type' => 'in',
                'quantity' => $requestedStock,
                'note' => 'Stok awal saat ' . ($isTreatment ? 'treatment' : 'produk') . ' dibuat',
                'status' => $isAdmin ? 'approved' : 'pending',
                'approved_by' => $isAdmin ? $user->id : null,
            ]);
        }

        if ($isTreatment) {
            return redirect()->route('products.index')->with('success', 'Treatment berhasil ditambahkan!');
        } elseif ($isAdmin) {
            return redirect()->route('products.index')->with('success', 'Produk berhasil ditambahkan!');
        } else {
            return redirect()->route('products.index')->with('success', 'Produk berhasil ditambahkan! Stok awal menunggu persetujuan Admin.');
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $isTreatment = $request->type === 'treatment';

        $rules = [
            'category_id' => 'required|exists:categories,id',
            'type' => 'required|in:product,treatment',
            'name' => 'required|string|max:255',
            'sku' => 'required|string|unique:products,sku,' . $product->id,
            'barcode' => 'nullable|string',
            'purchase_price' => 'required|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ];

        if (!$isTreatment) {
            $rules['stock'] = 'required|integer|min:0';
        }

        $request->validate($rules, [
            'category_id.required' => 'Kategori wajib dipilih.',
            'type.required' => 'Tipe item wajib dipilih.',
            'name.required' => 'Nama wajib diisi.',
            'purchase_price.required' => 'Harga beli wajib diisi.',
            'price.required' => 'Harga jual wajib diisi.',
            'stock.required' => 'Stok wajib diisi.',
            'sku.unique' => 'SKU tersebut sudah digunakan.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Format gambar harus jpeg, jpg, png, atau webp.',
            'image.max' => 'Ukuran gambar maksimal 2MB.',
        ]);

        $user = auth()->user();
        $isAdmin = $user->isAdmin();
        $oldStock = $product->stock;
        $newStock = $isTreatment ? 0 : (int) $request->stock;

        $imageData = [];
        if ($request->hasFile('image')) {
            if ($product->image && Storage::disk('public')->exists($product->image)) {
                Storage::disk('public')->delete($product->image);
            }
            $imageData['image'] = $request->file('image')->store('products', 'public');
        }

        if ($request->has('remove_image') && $request->remove_image && !$request->hasFile('image')) {
            if ($product->image && Storage::disk('public')->exists($product->image)) {
                Storage::disk('public')->delete($product->image);
            }
            $imageData['image'] = null;
        }

        $product->update(array_merge([
            'category_id' => $request->category_id,
            'type' => $request->type,
            'name' => $request->name,
            'sku' => strtoupper($request->sku),
            'barcode' => $request->barcode,
            'purchase_price' => $request->purchase_price,
            'price' => $request->price,
            'stock' => $isTreatment ? 0 : ($isAdmin ? $newStock : $oldStock),
            'description' => $request->description,
        ], $imageData));

        if (!$isTreatment && $newStock != $oldStock) {
            $diff = $newStock - $oldStock;
            Inventory::create([
                'product_id' => $product->id,
                'type' => $diff > 0 ? 'in' : 'out',
                'quantity' => abs($diff),
                'note' => 'Penyesuaian stok manual dari edit produk',
                'status' => $isAdmin ? 'approved' : 'pending',
                'approved_by' => $isAdmin ? $user->id : null,
            ]);
        }

        if ($isTreatment) {
            return redirect()->route('products.index')->with('success', 'Treatment berhasil diperbarui!');
        } elseif ($isAdmin) {
            return redirect()->route('products.index')->with('success', 'Produk berhasil diperbarui!');
        } else {
            $msg = 'Produk berhasil diperbarui!';
            if ($newStock != $oldStock) {
                $msg .= ' Perubahan stok menunggu persetujuan Admin.';
            }
            return redirect()->route('products.index')->with('success', $msg);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $product = Product::findOrFail($id);

        if ($product->image && Storage::disk('public')->exists($product->image)) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Produk berhasil dihapus!');
    }
}
