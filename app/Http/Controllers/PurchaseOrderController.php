<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = PurchaseOrder::with(['supplier', 'creator', 'items'])->orderBy('created_at', 'desc');

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('order_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('order_date', '<=', $request->end_date);
        }

        $orders = $query->get();
        $suppliers = Supplier::where('status', 'aktif')->orderBy('name', 'asc')->get();

        return view('purchase-orders.index', compact('orders', 'suppliers'));
    }

    public function create(Request $request)
    {
        $suppliers = Supplier::where('status', 'aktif')->orderBy('name', 'asc')->get();
        $products = Product::where('type', 'product')->orderBy('name', 'asc')->get();
        
        $autoFillProducts = [];
        if ($request->get('auto_fill') === 'low_stock') {
            $autoFillProducts = Product::where('stock', '<=', 5)->where('type', 'product')->get()->map(function($p, $index) {
                return [
                    'id' => $index,
                    'product_id' => (string) $p->id,
                    'product_name' => $p->name,
                    'unit_price' => $p->purchase_price ?? 0,
                    'unit_price_display' => number_format($p->purchase_price ?? 0, 0, '', ''),
                    'quantity' => 10,
                    'subtotal' => ($p->purchase_price ?? 0) * 10
                ];
            })->toArray();
        } elseif ($request->get('auto_fill') === 'single' && $request->filled('product_id')) {
            $singleProduct = Product::find($request->product_id);
            if ($singleProduct) {
                $autoFillProducts[] = [
                    'id' => 0,
                    'product_id' => (string) $singleProduct->id,
                    'product_name' => $singleProduct->name,
                    'unit_price' => $singleProduct->purchase_price ?? 0,
                    'unit_price_display' => number_format($singleProduct->purchase_price ?? 0, 0, '', ''),
                    'quantity' => 10,
                    'subtotal' => ($singleProduct->purchase_price ?? 0) * 10
                ];
            }
        }

        return view('purchase-orders.create', compact('suppliers', 'products', 'autoFillProducts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'order_date' => 'required|date',
            'expected_date' => 'nullable|date|after_or_equal:order_date',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ], [
            'supplier_id.required' => 'Supplier wajib dipilih.',
            'order_date.required' => 'Tanggal PO wajib diisi.',
            'items.required' => 'Minimal 1 produk harus ditambahkan.',
            'items.*.quantity.min' => 'Quantity minimal 1.',
            'items.*.unit_price.min' => 'Harga satuan tidak boleh negatif.',
        ]);

        try {
            DB::transaction(function () use ($request) {
                $subtotal = 0;
                $itemsData = [];

                foreach ($request->items as $item) {
                    $product = Product::findOrFail($item['product_id']);
                    $lineSubtotal = $item['quantity'] * $item['unit_price'];
                    $subtotal += $lineSubtotal;

                    $itemsData[] = new PurchaseOrderItem([
                        'product_id' => $product->id,
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'subtotal' => $lineSubtotal,
                    ]);
                }

                $poNumber = $this->generatePoNumber();

                $order = PurchaseOrder::create([
                    'supplier_id' => $request->supplier_id,
                    'po_number' => $poNumber,
                    'order_date' => $request->order_date,
                    'expected_date' => $request->expected_date,
                    'status' => 'draft',
                    'notes' => $request->notes,
                    'subtotal' => $subtotal,
                    'total' => $subtotal,
                    'created_by' => auth()->id(),
                ]);

                $order->items()->saveMany($itemsData);
            });

            return redirect()->route('purchase-orders.index')->with('success', 'Purchase Order berhasil dibuat!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal membuat PO: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $order = PurchaseOrder::with(['supplier', 'creator', 'items.product'])->findOrFail($id);
        return view('purchase-orders.show', compact('order'));
    }

    public function edit($id)
    {
        $order = PurchaseOrder::with(['items.product'])->findOrFail($id);

        if ($order->status !== 'draft') {
            return redirect()->route('purchase-orders.show', $id)
                ->with('error', 'PO dengan status "' . $order->status . '" tidak dapat diedit.');
        }

        $suppliers = Supplier::where('status', 'aktif')->orderBy('name', 'asc')->get();
        $products = Product::where('type', 'product')->orderBy('name', 'asc')->get();

        $orderProductIds = $order->items->pluck('product_id')->filter();
        if ($orderProductIds->isNotEmpty()) {
            $trashedOrderProducts = Product::withTrashed()
                ->whereIn('id', $orderProductIds)
                ->orderBy('name', 'asc')
                ->get();
            $products = $products->merge($trashedOrderProducts)->unique('id')->values();
        }

        return view('purchase-orders.edit', compact('order', 'suppliers', 'products'));
    }

    public function update(Request $request, $id)
    {
        $order = PurchaseOrder::with('items')->findOrFail($id);

        if ($order->status !== 'draft') {
            return redirect()->route('purchase-orders.show', $id)
                ->with('error', 'PO dengan status "' . $order->status . '" tidak dapat diubah.');
        }

        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'order_date' => 'required|date',
            'expected_date' => 'nullable|date|after_or_equal:order_date',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        try {
            DB::transaction(function () use ($request, $order) {
                $subtotal = 0;
                $newItems = [];

                foreach ($request->items as $item) {
                    $lineSubtotal = $item['quantity'] * $item['unit_price'];
                    $subtotal += $lineSubtotal;

                    $newItems[] = new PurchaseOrderItem([
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'subtotal' => $lineSubtotal,
                    ]);
                }

                $order->items()->delete();
                $order->items()->saveMany($newItems);

                $order->update([
                    'supplier_id' => $request->supplier_id,
                    'order_date' => $request->order_date,
                    'expected_date' => $request->expected_date,
                    'notes' => $request->notes,
                    'subtotal' => $subtotal,
                    'total' => $subtotal,
                ]);
            });

            return redirect()->route('purchase-orders.show', $id)->with('success', 'PO berhasil diperbarui!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui PO: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $order = PurchaseOrder::findOrFail($id);

        if ($order->status !== 'draft') {
            return redirect()->route('purchase-orders.index')
                ->with('error', 'Hanya PO dengan status draft yang dapat dihapus.');
        }

        $order->items()->delete();
        $order->delete();

        return redirect()->route('purchase-orders.index')->with('success', 'PO berhasil dihapus!');
    }

    public function placeOrder($id)
    {
        $order = PurchaseOrder::with('items')->findOrFail($id);

        if ($order->status !== 'draft') {
            return redirect()->back()->with('error', 'PO sudah diproses sebelumnya.');
        }

        $order->update(['status' => 'ordered']);

        return redirect()->route('purchase-orders.show', $id)->with('success', 'PO berhasil dipesan ke supplier!');
    }

    public function receiveForm($id)
    {
        $order = PurchaseOrder::with(['items.product', 'supplier'])->findOrFail($id);

        if (!in_array($order->status, ['ordered', 'partial'])) {
            return redirect()->route('purchase-orders.show', $id)
                ->with('error', 'PO dengan status "' . $order->status . '" tidak dapat menerima barang.');
        }

        $pendingReceipts = Inventory::whereIn('purchase_order_item_id', $order->items->pluck('id'))
            ->where('status', 'pending')
            ->select('purchase_order_item_id', DB::raw('SUM(quantity) as pending_quantity'))
            ->groupBy('purchase_order_item_id')
            ->pluck('pending_quantity', 'purchase_order_item_id');

        return view('purchase-orders.receive', compact('order', 'pendingReceipts'));
    }

    public function receiveStore(Request $request, $id)
    {
        $order = PurchaseOrder::with(['items.product', 'supplier'])->findOrFail($id);

        if (!in_array($order->status, ['ordered', 'partial'])) {
            return redirect()->back()->with('error', 'PO ini tidak dapat menerima barang.');
        }

        $request->validate([
            'items' => 'required|array',
            'items.*.receive_qty' => 'required|integer|min:0',
        ], [
            'items.*.receive_qty.required' => 'Quantity penerimaan wajib diisi.',
            'items.*.receive_qty.min' => 'Quantity penerimaan minimal 0.',
        ]);

        try {
            $user = auth()->user();
            $requiresApproval = !$user->isAdmin();

            DB::transaction(function () use ($request, $order, $requiresApproval, $user) {
                $lockedOrder = PurchaseOrder::with(['items.product', 'supplier'])
                    ->lockForUpdate()
                    ->findOrFail($order->id);
                $allReceived = true;
                $hasReceiving = false;

                foreach ($lockedOrder->items as $item) {
                    $receiveQty = (int) ($request->items[$item->id]['receive_qty'] ?? 0);

                    if ($receiveQty < 0) {
                        throw new \Exception("Quantity penerimaan tidak boleh negatif.");
                    }

                    $pendingQuantity = (int) Inventory::where('purchase_order_item_id', $item->id)
                        ->where('status', 'pending')
                        ->sum('quantity');
                    $remainingQuantity = $item->quantity - $item->received_quantity - $pendingQuantity;

                    if ($receiveQty > $remainingQuantity) {
                        throw new \Exception(
                            "Total penerimaan produk {$item->product->name} melebihi quantity PO. " .
                            "PO: {$item->quantity}, Sudah diterima: {$item->received_quantity}, " .
                            "Menunggu approval: {$pendingQuantity}, Mau diterima: {$receiveQty}"
                        );
                    }

                    if ($receiveQty > 0) {
                        $hasReceiving = true;

                        $product = Product::lockForUpdate()->findOrFail($item->product_id);

                        if (!$requiresApproval) {
                            $item->received_quantity += $receiveQty;
                            $item->save();
                            $product->stock += $receiveQty;
                            $product->save();
                        }

                        Inventory::create([
                            'product_id' => $product->id,
                            'purchase_order_id' => $lockedOrder->id,
                            'purchase_order_item_id' => $item->id,
                            'type' => 'in',
                            'quantity' => $receiveQty,
                            'note' => 'Penerimaan dari PO: ' . $lockedOrder->po_number . ' (' . $lockedOrder->supplier->name . ')',
                            'status' => $requiresApproval ? 'pending' : 'approved',
                            'approved_by' => $requiresApproval ? null : $user->id,
                        ]);
                    }

                    if ($item->received_quantity + $pendingQuantity + $receiveQty < $item->quantity) {
                        $allReceived = false;
                    }
                }

                if (!$hasReceiving) {
                    throw new \Exception("Minimal 1 produk harus diterima.");
                }

                if (!$requiresApproval) {
                    $lockedOrder->status = $allReceived ? 'received' : 'partial';
                    $lockedOrder->save();
                }
            });

            $message = $requiresApproval
                ? 'Penerimaan barang berhasil dicatat dan menunggu persetujuan Admin di Stok Log. Stok belum diperbarui.'
                : 'Barang berhasil diterima! Stok sudah diperbarui.';

            return redirect()->route('purchase-orders.show', $id)->with('success', $message);

        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function cancel($id)
    {
        $order = PurchaseOrder::findOrFail($id);

        if (in_array($order->status, ['received', 'cancelled'])) {
            return redirect()->back()->with('error', 'PO dengan status "' . $order->status . '" tidak dapat dibatalkan.');
        }

        $order->update(['status' => 'cancelled']);

        return redirect()->route('purchase-orders.show', $id)->with('success', 'PO berhasil dibatalkan!');
    }

    public function printPdf($id)
    {
        $order = PurchaseOrder::with(['supplier', 'creator', 'items.product'])->findOrFail($id);

        $pdf = Pdf::loadView('purchase-orders.pdf', compact('order'));
        $pdf->setPaper('A4', 'portrait');

        return $pdf->download('PO-' . $order->po_number . '.pdf');
    }

    private function generatePoNumber(): string
    {
        $prefix = 'PO-' . now()->format('Ymd') . '-';
        $lastPo = PurchaseOrder::where('po_number', 'like', $prefix . '%')
            ->orderBy('po_number', 'desc')
            ->first();

        if ($lastPo) {
            $lastNumber = (int) substr($lastPo->po_number, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }
}
