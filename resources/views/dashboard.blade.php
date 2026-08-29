@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Ringkasan Bisnis / Dashboard')

@section('content')
<div class="space-y-6">
    <!-- Quick Analytics Stats Row -->
    <div class="stats stats-vertical lg:stats-horizontal shadow w-full bg-base-100 border border-base-200">
        <!-- Today Sales Card -->
        <div class="stat">
            <div class="stat-figure text-primary">
                <i class="fa-solid fa-money-bill-wave text-3xl"></i>
            </div>
            <div class="stat-title">Penjualan Hari Ini</div>
            <div class="stat-value text-primary">Rp {{ number_format($todaySales, 0, ',', '.') }}</div>
            <div class="stat-desc flex gap-1 items-center mt-1">
                @if($salesChange >= 0)
                    <i class="fa-solid fa-arrow-trend-up text-success"></i>
                    <span class="text-success">+{{ $salesChange }}% dibanding kemarin</span>
                @else
                    <i class="fa-solid fa-arrow-trend-down text-error"></i>
                    <span class="text-error">{{ $salesChange }}% dibanding kemarin</span>
                @endif
            </div>
        </div>

        <!-- Today Transactions Card -->
        <div class="stat">
            <div class="stat-figure text-secondary">
                <i class="fa-solid fa-receipt text-3xl"></i>
            </div>
            <div class="stat-title">Transaksi Hari Ini</div>
            <div class="stat-value text-secondary">{{ $todayCount }}</div>
            <div class="stat-desc mt-1">Kasir berjalan aktif</div>
        </div>

        <!-- Total Products Card -->
        <div class="stat">
            <div class="stat-figure text-accent">
                <i class="fa-solid fa-box text-3xl"></i>
            </div>
            <div class="stat-title">Total Produk Aktif</div>
            <div class="stat-value">{{ $totalProducts }}</div>
            <div class="stat-desc mt-1">
                <a href="{{ route('products.index') }}" class="link link-hover link-accent text-xs">Lihat Katalog <i class="fa-solid fa-arrow-right ml-1"></i></a>
            </div>
        </div>

        <!-- Low Stock Alerts Card -->
        <div class="stat {{ $lowStockCount > 0 ? 'bg-error text-error-content' : '' }}">
            <div class="stat-figure {{ $lowStockCount > 0 ? 'text-error-content' : 'text-warning' }}">
                <i class="fa-solid fa-triangle-exclamation text-3xl {{ $lowStockCount > 0 ? 'animate-pulse' : '' }}"></i>
            </div>
            <div class="stat-title {{ $lowStockCount > 0 ? 'text-error-content/70' : '' }}">Peringatan Stok Low</div>
            <div class="stat-value">{{ $lowStockCount }} Produk</div>
            <div class="stat-desc mt-1">
                <a href="{{ route('inventories.index') }}" class="link link-hover {{ $lowStockCount > 0 ? 'text-error-content' : 'text-warning' }} text-xs">Restock Gudang <i class="fa-solid fa-arrow-right ml-1"></i></a>
            </div>
        </div>
    </div>

    <!-- Treatment Summary Stats Row -->
    <div class="stats stats-vertical lg:stats-horizontal shadow w-full bg-base-100 border border-base-200">
        <!-- Treatment Today Card -->
        <div class="stat">
            <div class="stat-figure text-primary">
                <i class="fa-solid fa-hand-sparkles text-3xl"></i>
            </div>
            <div class="stat-title">Omset Treatment Hari Ini</div>
            <div class="stat-value text-primary">Rp {{ number_format($treatmentToday->total_rev, 0, ',', '.') }}</div>
            <div class="stat-desc mt-1">{{ $treatmentToday->total_qty }} treatment · {{ $treatmentToday->total_txns }} transaksi</div>
        </div>

        <!-- Treatment Week Card -->
        <div class="stat">
            <div class="stat-figure text-secondary">
                <i class="fa-solid fa-calendar-week text-3xl"></i>
            </div>
            <div class="stat-title">Omset Treatment 7 Hari</div>
            <div class="stat-value text-secondary">Rp {{ number_format($treatmentWeek->total_rev, 0, ',', '.') }}</div>
            <div class="stat-desc mt-1">{{ $treatmentWeek->total_qty }} treatment · {{ $treatmentWeek->total_txns }} transaksi</div>
        </div>

        <!-- Active Treatments Card -->
        <div class="stat">
            <div class="stat-figure text-accent">
                <i class="fa-solid fa-spa text-3xl"></i>
            </div>
            <div class="stat-title">Layanan Treatment Aktif</div>
            <div class="stat-value">{{ $totalTreatmentProducts }}</div>
            <div class="stat-desc mt-1">
                <a href="{{ route('products.index') }}" class="link link-hover link-accent text-xs">Lihat Katalog <i class="fa-solid fa-arrow-right ml-1"></i></a>
            </div>
        </div>
    </div>

    <!-- Charts Row (Chart.js Grid) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Revenue Line Chart (2/3 width) -->
        <div class="card bg-base-100 border border-base-200 shadow-sm lg:col-span-2">
            <div class="card-body">
                <h2 class="card-title text-base-content">Tren Pendapatan Mingguan</h2>
                <p class="text-xs text-base-content/60">Total omset harian selama 7 hari terakhir.</p>
                <div class="h-80 w-full mt-4">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Category shares Doughnut (1/3 width) -->
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body flex flex-col">
                <h2 class="card-title text-base-content">Share Penjualan Kategori</h2>
                <p class="text-xs text-base-content/60">Porsi kuantitas produk terjual per kategori.</p>
                <div class="h-64 w-full flex items-center justify-center mt-4">
                    @if(count($catLabels) > 0)
                        <canvas id="categoryChart"></canvas>
                    @else
                        <div class="text-center text-base-content/40">
                            <i class="fa-solid fa-chart-pie text-4xl mb-2"></i>
                            <p class="text-sm">Belum ada transaksi</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Top Treatments -->
    <div class="card bg-base-100 border border-base-200 shadow-sm">
        <div class="card-body p-0">
            <div class="p-6 pb-2 flex justify-between items-center">
                <h2 class="card-title text-base">Top Treatment</h2>
                <div class="badge badge-secondary badge-outline badge-sm uppercase font-bold">5 Terlaris</div>
            </div>
            <div class="overflow-x-auto">
                <table class="table table-zebra w-full table-mobile-card">
                    <thead class="bg-base-200 text-base-content/70">
                        <tr>
                            <th>Layanan Treatment</th>
                            <th>QTY Terjual</th>
                            <th>Omset</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($topTreatments as $tt)
                            <tr>
                                <td data-label="Layanan" class="font-bold text-base-content">{{ $tt->name }}</td>
                                <td data-label="QTY" class="font-semibold">{{ $tt->total_qty }} pcs</td>
                                <td data-label="Omset" class="text-primary font-bold">Rp {{ number_format($tt->total_rev, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center py-8 text-base-content/50">
                                    <p class="text-sm">Belum ada transaksi treatment terekam.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Detailed Ledger Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Best Selling Products -->
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-0">
                <div class="p-6 pb-2 flex justify-between items-center">
                    <h2 class="card-title text-base">Produk Terlaris</h2>
                    <div class="badge badge-primary badge-outline badge-sm uppercase font-bold">Top 5 Item</div>
                </div>
                <div class="overflow-x-auto">
                    <table class="table table-zebra w-full table-mobile-card">
                        <thead class="bg-base-200 text-base-content/70">
                            <tr>
                                <th>Produk</th>
                                <th>QTY Terjual</th>
                                <th>Omset</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($bestSellers as $seller)
                                <tr>
                                    <td data-label="Produk">
                                        <div class="font-bold text-base-content">{{ $seller->name }}</div>
                                        <div class="text-[10px] opacity-60 font-mono">SKU: {{ $seller->sku }}</div>
                                    </td>
                                    <td data-label="QTY" class="font-semibold">{{ $seller->total_qty }} pcs</td>
                                    <td data-label="Omset" class="text-primary font-bold">Rp {{ number_format($seller->total_rev, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-8 text-base-content/50">
                                        <p class="text-sm">Belum ada transaksi terekam.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Recent Checkout Transactions -->
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-0">
                <div class="p-6 pb-2 flex justify-between items-center">
                    <h2 class="card-title text-base">Riwayat Checkout Terbaru</h2>
                    <a href="{{ route('reports.index') }}" class="link link-hover text-xs text-base-content/60 uppercase font-bold tracking-wider">Semua Transaksi</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="table table-zebra w-full table-mobile-card">
                        <thead class="bg-base-200 text-base-content/70">
                            <tr>
                                <th>No Invoice</th>
                                <th>Kasir / Pelanggan</th>
                                <th>Total Belanja</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentTransactions as $trans)
                                <tr>
                                    <td data-label="Invoice">
                                        <div class="font-mono font-bold text-base-content">{{ $trans->invoice_number }}</div>
                                        <div class="text-[10px] opacity-60">{{ $trans->created_at->format('d/m/Y H:i') }}</div>
                                    </td>
                                    <td data-label="Kasir / Pelanggan">
                                        <div class="font-medium">By: {{ $trans->user->name }}</div>
                                        <div class="text-[10px] opacity-60">Member: {{ $trans->customer ? $trans->customer->name : 'Walk-in' }}</div>
                                    </td>
                                    <td data-label="Total" class="text-primary font-bold">Rp {{ number_format($trans->total, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-8 text-base-content/50">
                                        <p class="text-sm">Belum ada transaksi terekam.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/chart.umd.min.js') }}"></script>
<script>
    function formatRupiah(value) {
        return 'Rp ' + Number(value).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    }

    // Chart.js configurations
    document.addEventListener("DOMContentLoaded", function() {
        // 1. Weekly Revenue Line Chart
        const ctxRevenue = document.getElementById('revenueChart');
        if (ctxRevenue) {
            new Chart(ctxRevenue, {
                type: 'line',
                data: {
                    labels: @json($chartLabels),
                    datasets: [{
                        label: 'Omset Harian (Rp)',
                        data: @json($chartData),
                        borderColor: '#10b981', // Emerald 500
                        backgroundColor: 'rgba(16, 185, 129, 0.05)',
                        borderWidth: 3,
                        pointBackgroundColor: '#10b981',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        tension: 0.35,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            padding: 12,
                            bodyFont: { family: 'Outfit', size: 12, weight: 'bold' },
                            titleFont: { family: 'Outfit', size: 10 },
                            callbacks: {
                                label: function(context) {
                                    return ' ' + formatRupiah(context.raw);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            grid: {
                                color: 'rgba(241, 245, 249, 0.8)',
                            },
                            ticks: {
                                font: { family: 'Outfit', size: 10, weight: 'bold' },
                                color: '#94a3b8',
                                callback: function(value) {
                                    if (value >= 1000000) {
                                        return (value / 1000000) + ' Jt';
                                    }
                                    if (value >= 1000) {
                                        return (value / 1000) + 'K';
                                    }
                                    return value;
                                }
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                font: { family: 'Outfit', size: 10, weight: 'bold' },
                                color: '#94a3b8'
                            }
                        }
                    }
                }
            });
        }

        // 2. Category Share Doughnut Chart
        const ctxCategory = document.getElementById('categoryChart');
        if (ctxCategory) {
            new Chart(ctxCategory, {
                type: 'doughnut',
                data: {
                    labels: @json($catLabels),
                    datasets: [{
                        data: @json($catData),
                        backgroundColor: [
                            '#10b981', // Emerald
                            '#0ea5e9', // Sky
                            '#f59e0b', // Amber
                            '#a855f7', // Purple
                            '#ec4899'  // Pink
                        ],
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 10,
                                boxHeight: 10,
                                padding: 15,
                                font: { family: 'Outfit', size: 10, weight: 'bold' },
                                color: '#475569'
                            }
                        },
                        tooltip: {
                            padding: 10,
                            bodyFont: { family: 'Outfit', size: 11, weight: 'bold' },
                            callbacks: {
                                label: function(context) {
                                    return ' ' + context.label + ': ' + context.raw + ' pcs';
                                }
                            }
                        }
                    }
                }
            });
        }
    });
</script>
@endsection
