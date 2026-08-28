<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\Product;
use App\Models\Category;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Show main dashboard overview.
     */
    public function index()
    {
        // 1. Core KPIs (Today vs Yesterday)
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        $todaySales = Transaction::whereDate('created_at', $today)->sum('total');
        $todayCount = Transaction::whereDate('created_at', $today)->count();
        
        $yesterdaySales = Transaction::whereDate('created_at', $yesterday)->sum('total');
        
        // Sales percentage change
        $salesChange = 0;
        if ($yesterdaySales > 0) {
            $salesChange = round((($todaySales - $yesterdaySales) / $yesterdaySales) * 100, 1);
        } else if ($todaySales > 0) {
            $salesChange = 100; // 100% increase if yesterday was 0
        }

        $totalProducts = Product::count();
        $lowStockCount = Product::where('stock', '<=', 5)->count();

        // 2. Recent Transactions (last 5)
        $recentTransactions = Transaction::with(['user', 'customer'])
            ->latest()
            ->limit(5)
            ->get();

        // 3. Best Selling Items (Top 5) — products + bundles + manual items
        $bestSellers = collect()
            ->merge($this->productBestSellers())
            ->merge($this->packageBestSellers())
            ->merge($this->manualBestSellers())
            ->sortByDesc('total_qty')
            ->take(5)
            ->values();

        // 4. Sales Chart Data (Last 7 Days)
        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $chartLabels = [];
        $chartData = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $chartLabels[] = $dayNames[$date->dayOfWeek];

            $dayRevenue = Transaction::whereDate('created_at', $date)->sum('total');
            $chartData[] = (float)$dayRevenue;
        }

        // 5. Category Performance Doughnut Chart
        $categoryShares = DB::table('transaction_items')
            ->join('products', 'transaction_items.product_id', '=', 'products.id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->select('categories.name', DB::raw('SUM(transaction_items.quantity) as total_qty'))
            ->groupBy('categories.id', 'categories.name')
            ->orderBy('total_qty', 'desc')
            ->get();

        $catLabels = $categoryShares->pluck('name')->toArray();
        $catData = $categoryShares->pluck('total_qty')->map(fn($val) => (int)$val)->toArray();

        // 6. Treatment Summary (products with type = treatment)
        $treatmentBase = DB::table('transaction_items')
            ->join('products', 'transaction_items.product_id', '=', 'products.id')
            ->join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
            ->where('products.type', 'treatment');

        $treatmentToday = (clone $treatmentBase)
            ->whereDate('transactions.created_at', $today)
            ->selectRaw('COALESCE(SUM(transaction_items.quantity), 0) as total_qty, COALESCE(SUM(transaction_items.subtotal), 0) as total_rev, COUNT(DISTINCT transactions.id) as total_txns')
            ->first();

        $treatmentWeek = (clone $treatmentBase)
            ->where('transactions.created_at', '>=', Carbon::today()->subDays(6)->startOfDay())
            ->selectRaw('COALESCE(SUM(transaction_items.quantity), 0) as total_qty, COALESCE(SUM(transaction_items.subtotal), 0) as total_rev, COUNT(DISTINCT transactions.id) as total_txns')
            ->first();

        $topTreatments = (clone $treatmentBase)
            ->select('products.name', DB::raw('SUM(transaction_items.quantity) as total_qty'), DB::raw('SUM(transaction_items.subtotal) as total_rev'))
            ->groupBy('products.id', 'products.name')
            ->orderBy('total_qty', 'desc')
            ->limit(5)
            ->get();

        $totalTreatmentProducts = Product::where('type', 'treatment')->count();

        return view('dashboard', compact(
            'todaySales',
            'todayCount',
            'salesChange',
            'totalProducts',
            'lowStockCount',
            'recentTransactions',
            'bestSellers',
            'chartLabels',
            'chartData',
            'catLabels',
            'catData',
            'treatmentToday',
            'treatmentWeek',
            'topTreatments',
            'totalTreatmentProducts'
        ));
    }

    private function productBestSellers()
    {
        return DB::table('transaction_items')
            ->join('products', 'transaction_items.product_id', '=', 'products.id')
            ->select(
                'products.name as name',
                'products.sku as sku',
                DB::raw('SUM(transaction_items.quantity) as total_qty'),
                DB::raw('SUM(transaction_items.subtotal) as total_rev')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderBy('total_qty', 'desc')
            ->limit(10)
            ->get();
    }

    private function packageBestSellers()
    {
        return DB::table('transaction_packages')
            ->select(
                'package_name_snapshot as name',
                'package_code_snapshot as sku',
                DB::raw('SUM(quantity) as total_qty'),
                DB::raw('SUM(subtotal) as total_rev')
            )
            ->groupBy('package_name_snapshot', 'package_code_snapshot')
            ->orderBy('total_qty', 'desc')
            ->limit(10)
            ->get();
    }

    private function manualBestSellers()
    {
        return DB::table('transaction_items')
            ->where('item_type', 'manual')
            ->whereNotNull('manual_item_name')
            ->select(
                'manual_item_name as name',
                DB::raw("'MANUAL' as sku"),
                DB::raw('SUM(quantity) as total_qty'),
                DB::raw('SUM(subtotal) as total_rev')
            )
            ->groupBy('manual_item_name')
            ->orderBy('total_qty', 'desc')
            ->limit(10)
            ->get();
    }
}