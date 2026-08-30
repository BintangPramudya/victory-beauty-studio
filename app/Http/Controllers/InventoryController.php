<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = Inventory::with(['product', 'approver', 'purchaseOrder'])->orderBy('created_at', 'desc');

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $logs = $query->get();
        $products = Product::orderBy('name', 'asc')->get();

        return view('inventories.index', compact('logs', 'products', 'startDate', 'endDate'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'type' => 'required|in:in,out',
            'quantity' => 'required|integer|min:1',
            'note' => 'nullable|string',
        ], [
            'product_id.required' => 'Produk wajib dipilih.',
            'type.required' => 'Tipe penyesuaian (Masuk/Keluar) wajib dipilih.',
            'quantity.required' => 'Jumlah barang wajib diisi.',
            'quantity.min' => 'Jumlah barang minimal 1.',
        ]);

        try {
            $user = auth()->user();
            $status = $user->isAdmin() ? 'approved' : 'pending';

            DB::transaction(function () use ($request, $status, $user) {
                $product = Product::lockForUpdate()->findOrFail($request->product_id);

                if ($request->type === 'out' && $product->stock < $request->quantity) {
                    throw new \Exception("Stok tidak mencukupi. Stok saat ini: {$product->stock} pcs.");
                }

                // Create inventory log
                Inventory::create([
                    'product_id' => $product->id,
                    'type' => $request->type,
                    'quantity' => $request->quantity,
                    'note' => $request->note ?? 'Penyesuaian stok manual',
                    'status' => $status,
                    'approved_by' => ($status === 'approved') ? $user->id : null,
                ]);

                // Update product stock if approved immediately
                if ($status === 'approved') {
                    if ($request->type === 'in') {
                        $product->stock += $request->quantity;
                    } else {
                        $product->stock -= $request->quantity;
                    }
                    $product->save();
                }
            });

            if ($status === 'pending') {
                return redirect()->route('inventories.index')->with('success', 'Permintaan penyesuaian stok berhasil dikirim dan menunggu persetujuan Admin.');
            } else {
                return redirect()->route('inventories.index')->with('success', 'Stok produk berhasil disesuaikan!');
            }
            
        } catch (\Exception $e) {
            return redirect()->route('inventories.index')->with('error', $e->getMessage());
        }
    }

    /**
     * Approve pending inventory.
     */
    public function approve($id)
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        try {
            DB::transaction(function () use ($id) {
                $log = Inventory::where('status', 'pending')->lockForUpdate()->findOrFail($id);

                $purchaseOrder = null;
                $purchaseOrderItem = null;
                if ($log->purchase_order_id || $log->purchase_order_item_id) {
                    if (!$log->purchase_order_id || !$log->purchase_order_item_id) {
                        throw new \Exception('Referensi Purchase Order pada log stok tidak lengkap.');
                    }

                    $purchaseOrder = PurchaseOrder::lockForUpdate()->findOrFail($log->purchase_order_id);
                    if ($purchaseOrder->status === 'cancelled') {
                        throw new \Exception('Penerimaan tidak dapat disetujui karena Purchase Order sudah dibatalkan.');
                    }

                    $purchaseOrderItem = PurchaseOrderItem::where('id', $log->purchase_order_item_id)
                        ->where('purchase_order_id', $purchaseOrder->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($purchaseOrderItem->received_quantity + $log->quantity > $purchaseOrderItem->quantity) {
                        throw new \Exception("Gagal menyetujui. Jumlah penerimaan produk {$purchaseOrderItem->product->name} melebihi quantity PO.");
                    }
                }

                $product = Product::lockForUpdate()->findOrFail($log->product_id);

                if ($log->type === 'out' && $product->stock < $log->quantity) {
                    throw new \Exception("Gagal menyetujui. Stok produk {$product->name} saat ini ({$product->stock} pcs) kurang dari permintaan pengurangan ({$log->quantity} pcs).");
                }

                $log->status = 'approved';
                $log->approved_by = auth()->id();
                $log->save();

                if ($log->type === 'in') {
                    $product->stock += $log->quantity;
                } else {
                    $product->stock -= $log->quantity;
                }
                $product->save();

                if ($purchaseOrderItem) {
                    $purchaseOrderItem->received_quantity += $log->quantity;
                    $purchaseOrderItem->save();
                    $this->syncPurchaseOrderStatus($purchaseOrder);
                }
            });

            return redirect()->route('inventories.index')->with('success', 'Penyesuaian stok telah disetujui dan stok diperbarui.');
        } catch (\Exception $e) {
            return redirect()->route('inventories.index')->with('error', $e->getMessage());
        }
    }

    /**
     * Reject pending inventory.
     */
    public function reject($id)
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $log = Inventory::where('status', 'pending')->findOrFail($id);
        $log->status = 'rejected';
        $log->approved_by = auth()->id();
        $log->save();

        return redirect()->route('inventories.index')->with('success', 'Permintaan penyesuaian stok telah ditolak.');
    }

    private function syncPurchaseOrderStatus(PurchaseOrder $order): void
    {
        $items = PurchaseOrderItem::where('purchase_order_id', $order->id)
            ->get(['quantity', 'received_quantity']);

        $hasReceived = $items->contains(fn ($item) => $item->received_quantity > 0);
        $allReceived = $items->isNotEmpty() && $items->every(
            fn ($item) => $item->received_quantity >= $item->quantity
        );

        $order->status = $allReceived ? 'received' : ($hasReceived ? 'partial' : 'ordered');
        $order->save();
    }
}
