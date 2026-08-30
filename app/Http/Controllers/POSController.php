<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\TransactionPromotion;
use App\Models\Inventory;
use App\Models\Therapist;
use App\Models\Promo;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class POSController extends Controller
{
    public function index()
    {
        $products = Product::with('category')
            ->where(function ($query) {
                $query->where('stock', '>', 0)
                    ->orWhere('type', 'treatment');
            })
            ->get();
        $categories = Category::all();
        $customers = Customer::orderBy('name', 'asc')->get();
        $therapists = Therapist::where('status', 'aktif')->orderBy('name')->get();

        $packages = \App\Models\Package::with('packageProducts.product')
            ->where('status', 'aktif')
            ->get();

        $promos = Promo::where('status', 'aktif')
            ->whereDate('tanggal_mulai', '<=', Carbon::now())
            ->whereDate('tanggal_selesai', '>=', Carbon::now())
            ->with(['targetProduct', 'targetPackage'])
            ->get();

        $taxRate = Setting::get('tax_rate', '11');
        $taxLabel = Setting::get('tax_label', 'PPN');
        $printerWidth = (int) Setting::get('printer_width', 80);

        $clinicSettings = [
            'name' => Setting::get('clinic_name', 'KLINIK KECANTIKAN'),
            'address' => Setting::get('clinic_address', ''),
            'phone' => Setting::get('clinic_phone', ''),
            'logo' => Setting::get('clinic_logo', ''),
            'header' => Setting::get('receipt_header', ''),
            'footer' => Setting::get('clinic_footer', 'Barang yang dibeli tidak dapat ditukar.'),
            'showLogo' => Setting::get('show_logo', '1') === '1',
            'showQr' => Setting::get('show_qr', '1') === '1',
        ];

        return view('pos.index', compact('products', 'categories', 'customers', 'therapists', 'packages', 'promos', 'taxRate', 'taxLabel', 'clinicSettings', 'printerWidth'));
    }

    public function checkout(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.type' => 'required|in:product,package,manual',
            'payment_method' => 'required|string',
            'paid_amount' => 'required|numeric|min:0',
        ]);

        try {
            return DB::transaction(function () use ($request) {
                $itemsData = $request->input('items');
                $customerId = $request->input('customer_id');
                $paymentMethod = $request->input('payment_method');
                $paidAmount = $request->input('paid_amount');
                $taxRate = Setting::get('tax_rate', '11');
                $dpAmount = $request->input('dp_amount', 0);
                $dpMethod = $request->input('dp_method');

                $subtotal = 0;
                $subtotalForPromo = 0;
                $totalDiscount = 0;
                $itemsToCreate = [];
                $packagesToCreate = [];
                $stockUpdates = [];
                $cartItemsForPromo = [];
                $cartToItemsMap = [];
                $cartToPackagesMap = [];

                // 1. Process items
                foreach ($itemsData as $item) {
                    if ($item['type'] === 'manual') {
                        $itemPrice = floatval($item['price']);
                        $itemQty = intval($item['quantity']);
                        $itemSubtotal = $itemPrice * $itemQty;
                        $subtotal += $itemSubtotal;
                        // Manual items excluded from promo subtotal

                        $itemsToCreate[] = [
                            'product_id' => null,
                            'therapist_id' => null,
                            'item_type' => 'manual',
                            'manual_item_name' => $item['name'] ?? 'Item Manual',
                            'original_price' => $itemPrice,
                            'discount_amount' => 0,
                            'final_price' => $itemPrice,
                            'quantity' => $itemQty,
                            'purchase_price' => 0,
                            'price' => $itemPrice,
                            'subtotal' => $itemSubtotal,
                            'price_note' => $item['price_note'] ?? null,
                            'therapist_ids' => $item['therapist_ids'] ?? [],
                        ];

                        // Manual items excluded from promo calculation
                    } elseif ($item['type'] === 'package') {
                        $package = \App\Models\Package::find($item['package_id']);
                        if (!$package) throw new \Exception("Paket tidak ditemukan");

                        foreach ($item['custom_items'] as $ci) {
                            $product = Product::lockForUpdate()->find($ci['selected_product_id']);
                            if (!$product) throw new \Exception("Produk paket tidak ditemukan");

                            $totalQtyNeeded = $ci['quantity'] * $item['quantity'];
                            if ($product->stock < $totalQtyNeeded) {
                                throw new \Exception("Stok tidak mencukupi untuk produk: {$product->name} dalam paket.");
                            }

                            $stockUpdates[] = [
                                'product' => $product,
                                'quantity' => $totalQtyNeeded
                            ];
                        }

                        $itemSubtotal = $package->harga_paket * $item['quantity'];
                        $subtotal += $itemSubtotal;
                        $subtotalForPromo += $itemSubtotal;

                        $packagesToCreate[] = [
                            'package' => $package,
                            'quantity' => $item['quantity'],
                            'subtotal' => $itemSubtotal,
                            'discount_amount' => 0,
                            'custom_items' => $item['custom_items']
                        ];

                        $cartItemsForPromo[] = [
                            'type' => 'package',
                            'price' => $package->harga_paket,
                            'quantity' => $item['quantity'],
                            'product_id' => null,
                            'package_id' => $package->id,
                        ];
                        $cartToPackagesMap[count($cartItemsForPromo) - 1] = count($packagesToCreate) - 1;
                    } else {
                        $product = Product::lockForUpdate()->find($item['product_id']);
                        if (!$product) throw new \Exception("Produk tidak ditemukan");

                        $isTreatment = $product->type === 'treatment';

                        if (!$isTreatment && $product->stock < $item['quantity']) {
                            throw new \Exception("Stok tidak mencukupi untuk produk: {$product->name}. Tersedia: {$product->stock}");
                        }

                        $originalPrice = $product->price;
                        $itemSubtotal = $originalPrice * $item['quantity'];
                        $subtotal += $itemSubtotal;
                        $subtotalForPromo += $itemSubtotal;

                        $itemsToCreate[] = [
                            'product_id' => $product->id,
                            'therapist_id' => null,
                            'item_type' => 'normal',
                            'manual_item_name' => null,
                            'original_price' => $originalPrice,
                            'discount_amount' => 0,
                            'final_price' => $originalPrice,
                            'quantity' => $item['quantity'],
                            'purchase_price' => $product->purchase_price,
                            'price' => $originalPrice,
                            'subtotal' => $itemSubtotal,
                            'price_note' => null,
                            'therapist_ids' => $item['therapist_ids'] ?? [],
                        ];

                        if (!$isTreatment) {
                            $stockUpdates[] = [
                                'product' => $product,
                                'quantity' => $item['quantity']
                            ];
                        }

                        $cartItemsForPromo[] = [
                            'type' => 'product',
                            'price' => $originalPrice,
                            'quantity' => $item['quantity'],
                            'product_id' => $product->id,
                            'package_id' => null,
                        ];
                        $cartToItemsMap[count($cartItemsForPromo) - 1] = count($itemsToCreate) - 1;
                    }
                }

                // 2. Apply Advanced Promos
                $appliedPromos = [];
                $promoDiscounts = $this->calculateAdvancedPromos($cartItemsForPromo, $subtotalForPromo, $request->input('selected_promos', []));

                // Apply per-item discounts
                foreach ($promoDiscounts['item_discounts'] as $itemDiscount) {
                    $cartIdx = $itemDiscount['cart_index'];
                    $discountAmt = $itemDiscount['discount_amount'];
                    $cartItemType = $cartItemsForPromo[$cartIdx]['type'] ?? null;

                    if ($cartItemType === 'product' && isset($cartToItemsMap[$cartIdx])) {
                        $targetIdx = $cartToItemsMap[$cartIdx];
                        $itemsToCreate[$targetIdx]['discount_amount'] += $discountAmt;
                        $itemsToCreate[$targetIdx]['final_price'] = $itemsToCreate[$targetIdx]['original_price'] - ($itemsToCreate[$targetIdx]['discount_amount'] / $itemsToCreate[$targetIdx]['quantity']);
                        $itemsToCreate[$targetIdx]['subtotal'] = $itemsToCreate[$targetIdx]['original_price'] * $itemsToCreate[$targetIdx]['quantity'] - $itemsToCreate[$targetIdx]['discount_amount'];
                    } elseif ($cartItemType === 'package' && isset($cartToPackagesMap[$cartIdx])) {
                        $targetIdx = $cartToPackagesMap[$cartIdx];
                        $packagesToCreate[$targetIdx]['discount_amount'] += $discountAmt;
                    }
                    $totalDiscount += $discountAmt;
                }

                foreach ($promoDiscounts['promo_applied'] as $pa) {
                    $appliedPromos[] = $pa;
                }

                // Minimal purchase promo
                if (isset($promoDiscounts['minimal_discount']) && $promoDiscounts['minimal_discount'] > 0) {
                    $totalDiscount += $promoDiscounts['minimal_discount'];
                    $appliedPromos[] = $promoDiscounts['minimal_promo'];
                }

                // 3. Calculations
                $taxAmount = round(($subtotal - $totalDiscount) * ($taxRate / 100), 2);
                if ($taxAmount < 0) $taxAmount = 0;

                $total = $subtotal - $totalDiscount + $taxAmount;
                if ($total < 0) $total = 0;

                // DP validation
                if ($dpAmount > 0) {
                    if ($dpAmount >= $total) {
                        $dpAmount = $total;
                    }
                    $paymentStatus = 'belum_lunas';
                    $remainingBalance = $total - $dpAmount;
                    $finalPaidAmount = $dpAmount;
                } else {
                    $paymentStatus = 'lunas';
                    $remainingBalance = 0;
                    $finalPaidAmount = $paymentMethod === 'Cash' ? $paidAmount : $total;
                }

                if ($paymentStatus === 'lunas' && $finalPaidAmount < $total) {
                    throw new \Exception("Jumlah uang bayar kurang dari total belanja");
                }

                $changeAmount = $paymentStatus === 'lunas' ? ($finalPaidAmount - $total) : 0;

                // 4. Generate Invoice Number
                $todayDate = Carbon::now()->format('Ymd');
                $lastTransaction = Transaction::whereDate('created_at', Carbon::today())->latest('id')->first();
                $seq = 1;
                if ($lastTransaction) {
                    $parts = explode('-', $lastTransaction->invoice_number);
                    $lastSeq = end($parts);
                    $seq = intval($lastSeq) + 1;
                }
                $invoiceNumber = 'INV-' . $todayDate . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);

                // 5. Calculate loyalty points
                $pointsEarned = 0;
                if ($customerId) {
                    $pointsEarned = floor($total / 10000);
                }

                // 6. Find open cashier session
                $activeSession = \App\Models\CashierSession::where('user_id', Auth::id())
                    ->where('status', 'open')
                    ->first();

                if (!$activeSession) {
                    throw new \Exception("Anda belum melakukan Buka Kasir hari ini.");
                }

                // 7. Save Transaction
                $transaction = Transaction::create([
                    'user_id' => Auth::id(),
                    'customer_id' => $customerId,
                    'cashier_session_id' => $activeSession->id,
                    'invoice_number' => $invoiceNumber,
                    'total' => $total,
                    'payment_method' => $paymentMethod,
                    'paid_amount' => $finalPaidAmount,
                    'change_amount' => $changeAmount,
                    'discount' => $totalDiscount,
                    'tax' => $taxAmount,
                    'points_earned' => $pointsEarned,
                    'dp_amount' => $dpAmount > 0 ? $dpAmount : null,
                    'dp_method' => $dpMethod,
                    'remaining_balance' => $remainingBalance > 0 ? $remainingBalance : null,
                    'payment_status' => $paymentStatus,
                ]);

                // 8. Save items
                foreach ($itemsToCreate as $itemData) {
                    $therapistIds = $itemData['therapist_ids'] ?? [];
                    unset($itemData['therapist_ids']);

                    $itemData['transaction_id'] = $transaction->id;
                    $txnItem = TransactionItem::create($itemData);

                    if (!empty($therapistIds)) {
                        $txnItem->therapists()->sync($therapistIds);
                    }
                }

                foreach ($packagesToCreate as $pkgData) {
                    $tp = \App\Models\TransactionPackage::create([
                        'transaction_id' => $transaction->id,
                        'package_id' => $pkgData['package']->id,
                        'package_code_snapshot' => $pkgData['package']->kode_paket,
                        'package_name_snapshot' => $pkgData['package']->nama_paket,
                        'package_price_snapshot' => $pkgData['package']->harga_paket,
                        'quantity' => $pkgData['quantity'],
                        'subtotal' => $pkgData['subtotal'],
                        'discount_amount' => $pkgData['discount_amount'],
                    ]);

                    foreach ($pkgData['custom_items'] as $ci) {
                        $prod = Product::find($ci['selected_product_id']);
                        \App\Models\TransactionPackageProduct::create([
                            'transaction_package_id' => $tp->id,
                            'product_id' => $prod->id,
                            'product_code_snapshot' => $prod->sku,
                            'product_name_snapshot' => $prod->name,
                            'quantity' => $ci['quantity'],
                        ]);
                    }
                }

                // 9. Save applied promos
                foreach ($appliedPromos as $ap) {
                    if ($ap && isset($ap['id'])) {
                        TransactionPromotion::create([
                            'transaction_id' => $transaction->id,
                            'promo_id' => $ap['id'],
                            'promotion_type' => $ap['tipe_promo'] ?? 'general',
                            'discount_amount' => $ap['discount'] ?? 0,
                        ]);

                        // Increment usage count
                        Promo::where('id', $ap['id'])->increment('terpakai');
                    }
                }

                // 10. Deduct stock and log inventories
                foreach ($stockUpdates as $update) {
                    $prod = $update['product'];
                    $qty = $update['quantity'];

                    $prod->stock -= $qty;
                    $prod->save();

                    Inventory::create([
                        'product_id' => $prod->id,
                        'type' => 'out',
                        'quantity' => $qty,
                        'note' => 'POS Transaction ' . $invoiceNumber,
                        'status' => 'approved',
                        'approved_by' => Auth::id(),
                    ]);
                }

                // 11. Award points to customer
                if ($customerId && $pointsEarned > 0) {
                    $customer = Customer::find($customerId);
                    $customer->points += $pointsEarned;
                    $customer->save();
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Transaksi berhasil diproses!',
                    'transaction' => [
                        'id' => $transaction->id,
                        'invoice_number' => $transaction->invoice_number,
                        'total' => $transaction->total,
                        'paid_amount' => $transaction->paid_amount,
                        'change_amount' => $transaction->change_amount,
                        'payment_method' => $transaction->payment_method,
                        'cashier' => Auth::user()->name,
                        'customer' => $transaction->customer ? $transaction->customer->name : 'Walk-in Customer',
                        'date' => $transaction->created_at->format('d/m/Y H:i:s'),
                        'dp_amount' => $transaction->dp_amount,
                        'remaining_balance' => $transaction->remaining_balance,
                        'payment_status' => $transaction->payment_status,
                    ]
                ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    private function calculateAdvancedPromos($cartItems, $subtotal, $selectedPromoIds)
    {
        $result = [
            'item_discounts' => [],
            'promo_applied' => [],
            'minimal_discount' => 0,
            'minimal_promo' => null,
        ];

        $activePromos = Promo::where('status', 'aktif')
            ->whereDate('tanggal_mulai', '<=', Carbon::now())
            ->whereDate('tanggal_selesai', '>=', Carbon::now())
            ->orderBy('prioritas', 'asc')
            ->get();

        // Filter to selected promos if provided
        if (!empty($selectedPromoIds)) {
            $activePromos = $activePromos->whereIn('id', $selectedPromoIds);
        }

        // Separate promos by type
        $promoProduk = $activePromos->where('tipe_promo', 'promo_produk');
        $promoPaket = $activePromos->where('tipe_promo', 'promo_paket');
        $promoMinimal = $activePromos->where('tipe_promo', 'minimal_pembelian');

        // 1. Apply Promo Produk (per-item)
        foreach ($cartItems as $idx => &$cartItem) {
            if ($cartItem['type'] === 'product' && $cartItem['product_id']) {
                foreach ($promoProduk as $promo) {
                    if ($promo->target_product_id && $promo->target_product_id != $cartItem['product_id']) continue;
                    if ($promo->batas_penggunaan && $promo->terpakai >= $promo->batas_penggunaan) continue;

                    $itemTotal = $cartItem['price'] * $cartItem['quantity'];
                    if ($promo->minimal_transaksi && $itemTotal < $promo->minimal_transaksi) continue;

                    $discount = $this->calculateDiscount($cartItem['price'], $cartItem['quantity'], $promo);

                    if ($discount > 0) {
                        $result['item_discounts'][] = [
                            'cart_index' => $idx,
                            'discount_amount' => $discount,
                        ];
                        $result['promo_applied'][] = [
                            'id' => $promo->id,
                            'tipe_promo' => 'promo_produk',
                            'discount' => $discount,
                        ];
                    }

                    if (!$promo->stackable) break;
                }
            }
        }
        unset($cartItem);

        // 2. Apply Promo Paket (per-package)
        foreach ($cartItems as $idx => &$cartItem) {
            if ($cartItem['type'] === 'package' && $cartItem['package_id']) {
                foreach ($promoPaket as $promo) {
                    if ($promo->target_package_id && $promo->target_package_id != $cartItem['package_id']) continue;
                    if ($promo->batas_penggunaan && $promo->terpakai >= $promo->batas_penggunaan) continue;

                    $itemTotal = $cartItem['price'] * $cartItem['quantity'];
                    if ($promo->minimal_transaksi && $itemTotal < $promo->minimal_transaksi) continue;

                    $discount = $this->calculateDiscount($cartItem['price'], $cartItem['quantity'], $promo);

                    if ($discount > 0) {
                        $result['item_discounts'][] = [
                            'cart_index' => $idx,
                            'discount_amount' => $discount,
                        ];
                        $result['promo_applied'][] = [
                            'id' => $promo->id,
                            'tipe_promo' => 'promo_paket',
                            'discount' => $discount,
                        ];
                    }

                    if (!$promo->stackable) break;
                }
            }
        }
        unset($cartItem);

        // 3. Apply Promo Minimal Pembelian (on total)
        $afterItemDiscount = $subtotal - collect($result['item_discounts'])->sum('discount_amount');

        foreach ($promoMinimal as $promo) {
            if ($promo->batas_penggunaan && $promo->terpakai >= $promo->batas_penggunaan) continue;
            if ($promo->minimal_transaksi && $afterItemDiscount < $promo->minimal_transaksi) continue;

            $discount = $this->calculateDiscountFromTotal($afterItemDiscount, $promo);

            if ($discount > 0) {
                $result['minimal_discount'] = $discount;
                $result['minimal_promo'] = [
                    'id' => $promo->id,
                    'tipe_promo' => 'minimal_pembelian',
                    'discount' => $discount,
                ];
                break; // Only first applicable minimal promo
            }
        }

        return $result;
    }

    private function calculateDiscount($price, $quantity, $promo)
    {
        $itemTotal = $price * $quantity;

        if ($promo->tipe_diskon === 'nominal') {
            $discount = min($promo->nilai_diskon, $itemTotal);
        } else {
            $discount = $itemTotal * ($promo->nilai_diskon / 100);
            if ($promo->maksimal_diskon && $discount > $promo->maksimal_diskon) {
                $discount = $promo->maksimal_diskon;
            }
        }

        return round($discount, 2);
    }

    private function calculateDiscountFromTotal($total, $promo)
    {
        if ($promo->tipe_diskon === 'nominal') {
            $discount = min($promo->nilai_diskon, $total);
        } else {
            $discount = $total * ($promo->nilai_diskon / 100);
            if ($promo->maksimal_diskon && $discount > $promo->maksimal_diskon) {
                $discount = $promo->maksimal_diskon;
            }
        }

        return round($discount, 2);
    }

    public function receipt($id)
    {
        $transaction = Transaction::with([
            'user',
            'customer',
            'items.product',
            'items.therapists',
            'transactionPackages.transactionPackageProducts.product',
            'transactionPromotions.promo'
        ])->findOrFail($id);

        return view('pos.receipt', compact('transaction'));
    }

    public function receiptPdf($id)
    {
        $transaction = Transaction::with([
            'user',
            'customer',
            'items.product',
            'items.therapists',
            'transactionPackages.transactionPackageProducts.product',
            'transactionPromotions.promo'
        ])->findOrFail($id);

        $pdf = Pdf::loadView('pos.receipt-pdf', compact('transaction'));
        $pdf->setPaper([0, 0, 227, 500], 'portrait');

        return $pdf->download($transaction->invoice_number . '.pdf');
    }
}
