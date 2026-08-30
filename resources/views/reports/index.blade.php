@extends('layouts.app')

@section('title', 'Laporan Keuangan')
@section('page_title', 'Laporan Penjualan & Keuangan')

@section('content')
<div class="space-y-6" x-data="{}">
    <!-- Filters Card -->
    <div class="card bg-base-100 border border-base-200 shadow-sm p-6">
        <h3 class="text-sm font-bold text-base-content mb-4">Filter Periode Laporan</h3>
        
        <form action="{{ route('reports.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
            <!-- Start Date -->
            <div class="space-y-1.5">
                <label for="start_date" class="block text-xs font-bold text-base-content/70 uppercase tracking-wider">Tanggal Mulai</label>
                <input type="date" id="start_date" name="start_date" value="{{ $startDate }}"
                    class="input input-bordered input-sm w-full">
            </div>

            <!-- End Date -->
            <div class="space-y-1.5">
                <label for="end_date" class="block text-xs font-bold text-base-content/70 uppercase tracking-wider">Tanggal Akhir</label>
                <input type="date" id="end_date" name="end_date" value="{{ $endDate }}"
                    class="input input-bordered input-sm w-full">
            </div>

            <!-- Payment Method -->
            <div class="space-y-1.5">
                <label for="payment_method" class="block text-xs font-bold text-base-content/70 uppercase tracking-wider">Metode Bayar</label>
                <select id="payment_method" name="payment_method" class="select select-bordered select-sm w-full cursor-pointer">
                    <option value="all" {{ $paymentMethod === 'all' ? 'selected' : '' }}>Semua Pembayaran</option>
                    <option value="Cash" {{ $paymentMethod === 'Cash' ? 'selected' : '' }}>Tunai / Cash</option>
                    <option value="QRIS" {{ $paymentMethod === 'QRIS' ? 'selected' : '' }}>QRIS</option>
                    <option value="Debit Card" {{ $paymentMethod === 'Debit Card' ? 'selected' : '' }}>Kartu Debit</option>
                    <option value="E-Wallet" {{ $paymentMethod === 'E-Wallet' ? 'selected' : '' }}>E-Wallet</option>
                    <option value="Transfer" {{ $paymentMethod === 'Transfer' ? 'selected' : '' }}>Transfer</option>
                </select>
            </div>

            <!-- Category Filter -->
            <div class="space-y-1.5">
                <label for="category_id" class="block text-xs font-bold text-base-content/70 uppercase tracking-wider">Kategori Produk</label>
                <select id="category_id" name="category_id" class="select select-bordered select-sm w-full cursor-pointer">
                    <option value="all" {{ $categoryId === 'all' ? 'selected' : '' }}>Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Therapist Filter -->
            <div class="space-y-1.5">
                <label for="therapist_id" class="block text-xs font-bold text-base-content/70 uppercase tracking-wider">Terapis</label>
                <select id="therapist_id" name="therapist_id" class="select select-bordered select-sm w-full cursor-pointer">
                    <option value="all" {{ $therapistId === 'all' ? 'selected' : '' }}>Semua Terapis</option>
                    @foreach($therapists as $therapist)
                        <option value="{{ $therapist->id }}" {{ $therapistId == $therapist->id ? 'selected' : '' }}>{{ $therapist->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Buttons -->
            <div class="flex items-end gap-2 pt-2 sm:pt-0">
                <button type="submit" class="btn btn-primary btn-sm flex-1">
                    <i class="fa-solid fa-filter"></i> Terapkan
                </button>
                <a href="{{ route('reports.index') }}" class="btn btn-outline btn-sm flex-1">
                    <i class="fa-solid fa-arrows-rotate"></i> Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Financial Aggregates Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
        <!-- Gross Revenue -->
        <div class="card bg-base-100 border border-base-200 shadow-sm p-5 space-y-1">
            <span class="text-[9px] font-bold text-base-content/60 uppercase tracking-widest block">Total Omset</span>
            <p class="text-lg font-black text-base-content">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p>
            <span class="text-[9px] font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-100 inline-block">Pendapatan Kotor</span>
        </div>

        <!-- Profit Estimate -->
        <div class="card bg-base-100 border border-base-200 shadow-sm p-5 space-y-1">
            <span class="text-[9px] font-bold text-base-content/60 uppercase tracking-widest block">Est. Laba Bersih</span>
            <p class="text-lg font-black text-emerald-600">Rp {{ number_format($totalProfit, 0, ',', '.') }}</p>
            <span class="text-[9px] font-bold text-base-content/50 bg-base-200 px-1.5 py-0.5 rounded border border-base-300 inline-block">Berdasarkan Harga Beli</span>
        </div>

        <!-- Transaction Count -->
        <div class="card bg-base-100 border border-base-200 shadow-sm p-5 space-y-1">
            <span class="text-[9px] font-bold text-base-content/60 uppercase tracking-widest block">Total Transaksi</span>
            <p class="text-lg font-black text-base-content">{{ $totalTransactions }} Nota</p>
            <span class="text-[9px] font-bold text-base-content/50 bg-base-200 px-1.5 py-0.5 rounded border border-base-300 inline-block">Faktur Terbit</span>
        </div>

        <!-- Total Discounts -->
        <div class="card bg-base-100 border border-base-200 shadow-sm p-5 space-y-1">
            <span class="text-[9px] font-bold text-base-content/60 uppercase tracking-widest block">Diskon Terpakai</span>
            <p class="text-lg font-black text-error">Rp {{ number_format($totalDiscount, 0, ',', '.') }}</p>
            <span class="text-[9px] font-bold text-error bg-error/10 px-1.5 py-0.5 rounded border border-error/20 inline-block">Potongan Harga</span>
        </div>

        <!-- Total Tax -->
        <div class="card bg-base-100 border border-base-200 shadow-sm p-5 space-y-1">
            <span class="text-[9px] font-bold text-base-content/60 uppercase tracking-widest block">Pajak Terkumpul</span>
            <p class="text-lg font-black text-base-content">Rp {{ number_format($totalTax, 0, ',', '.') }}</p>
            <span class="text-[9px] font-bold text-base-content/50 bg-base-200 px-1.5 py-0.5 rounded border border-base-300 inline-block">PPN 11%</span>
        </div>

        <!-- Total Therapist Commission -->
        <div class="card bg-base-100 border border-base-200 shadow-sm p-5 space-y-1">
            <span class="text-[9px] font-bold text-violet-600/60 uppercase tracking-widest block">Total Komisi Terapis</span>
            <p class="text-lg font-black text-violet-600">Rp {{ number_format($commissionData['total'], 0, ',', '.') }}</p>
            <span class="text-[9px] font-bold text-violet-600 bg-violet-50 px-1.5 py-0.5 rounded border border-violet-100 inline-block">% dari Kategori</span>
        </div>
    </div>

    <!-- Per-Category Revenue Breakdown -->
    @if($categoryBreakdown->count() > 0)
    <div class="card bg-base-100 border border-base-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-base-200">
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 bg-primary/10 rounded-xl flex items-center justify-center">
                    <i class="fa-solid fa-chart-pie text-primary text-sm"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-base-content">Pendapatan Per Kategori Produk</h3>
                    <p class="text-xs text-base-content/60">Rincian omset berdasarkan kategori produk yang terjual.</p>
                </div>
            </div>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @php
                    $maxRevenue = $categoryBreakdown->max('total_revenue') ?: 1;
                    $catColors = [
                        ['bg' => 'bg-emerald-500', 'bgLight' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'border' => 'border-emerald-100'],
                        ['bg' => 'bg-violet-500', 'bgLight' => 'bg-violet-50', 'text' => 'text-violet-700', 'border' => 'border-violet-100'],
                        ['bg' => 'bg-sky-500', 'bgLight' => 'bg-sky-50', 'text' => 'text-sky-700', 'border' => 'border-sky-100'],
                        ['bg' => 'bg-amber-500', 'bgLight' => 'bg-amber-50', 'text' => 'text-amber-700', 'border' => 'border-amber-100'],
                        ['bg' => 'bg-rose-500', 'bgLight' => 'bg-rose-50', 'text' => 'text-rose-700', 'border' => 'border-rose-100'],
                        ['bg' => 'bg-indigo-500', 'bgLight' => 'bg-indigo-50', 'text' => 'text-indigo-700', 'border' => 'border-indigo-100'],
                        ['bg' => 'bg-teal-500', 'bgLight' => 'bg-teal-50', 'text' => 'text-teal-700', 'border' => 'border-teal-100'],
                        ['bg' => 'bg-orange-500', 'bgLight' => 'bg-orange-50', 'text' => 'text-orange-700', 'border' => 'border-orange-100'],
                    ];
                @endphp
                @foreach($categoryBreakdown as $index => $cat)
                    @php $color = $catColors[$index % count($catColors)]; @endphp
                    <div class="rounded-2xl border {{ $color['border'] }} {{ $color['bgLight'] }} p-4 space-y-3 hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold {{ $color['text'] }} uppercase tracking-wider">{{ $cat->category_name }}</span>
                            <span class="text-[9px] font-bold text-base-content/60 bg-base-100 px-2 py-0.5 rounded-lg border border-base-200">{{ $cat->total_transactions }} Nota</span>
                        </div>
                        <p class="text-lg font-black text-base-content" x-text="formatRupiah({{ $cat->total_revenue }})"></p>
                        <div class="flex items-center justify-between text-[10px]">
                            <span class="font-bold text-base-content/60">{{ number_format($cat->total_items_sold) }} item terjual</span>
                            <span class="font-extrabold {{ $color['text'] }}">{{ $maxRevenue > 0 ? round(($cat->total_revenue / $categoryBreakdown->sum('total_revenue')) * 100) : 0 }}%</span>
                        </div>
                        <div class="flex items-center justify-between rounded-lg bg-base-100/80 border border-base-200 px-2.5 py-1.5">
                            <span class="text-[9px] font-bold text-base-content/50 uppercase tracking-wider">Komisi {{ number_format($cat->commission_percent, 0, ',', '.') }}%</span>
                            <span class="text-[11px] font-extrabold {{ $color['text'] }}">Rp {{ number_format($cat->commission, 0, ',', '.') }}</span>
                        </div>
                        <!-- Progress bar -->
                        <div class="w-full bg-white/60 rounded-full h-1.5">
                            <div class="{{ $color['bg'] }} h-1.5 rounded-full transition-all duration-700" style="width: {{ $maxRevenue > 0 ? round(($cat->total_revenue / $maxRevenue) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <!-- Data List Table -->
    <div class="card bg-base-100 border border-base-200 shadow-sm overflow-hidden flex flex-col">        <!-- Title & Download buttons -->
        <div class="p-6 border-b border-base-200 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h3 class="text-sm font-bold text-base-content">Rincian Faktur Penjualan</h3>
                <p class="text-xs text-base-content/60">Menampilkan daftar semua struk belanja pelanggan yang terdaftar.</p>
            </div>
            
            <!-- Export Options -->
            <div class="flex items-center gap-2 w-full sm:w-auto">
                @if (Auth::user()->hasPermission('reports.export'))
                    <a href="{{ route('reports.export.csv', ['start_date' => $startDate, 'end_date' => $endDate, 'payment_method' => $paymentMethod, 'category_id' => $categoryId, 'therapist_id' => $therapistId]) }}"
                        class="btn btn-primary btn-sm flex-1 sm:flex-none">
                        <i class="fa-solid fa-file-excel"></i> Ekspor Excel
                    </a>
                    <a href="{{ route('reports.export.pdf', ['start_date' => $startDate, 'end_date' => $endDate, 'payment_method' => $paymentMethod, 'category_id' => $categoryId, 'therapist_id' => $therapistId]) }}" target="_blank"
                        class="btn btn-neutral btn-sm flex-1 sm:flex-none">
                        <i class="fa-solid fa-print"></i> Cetak Laporan
                    </a>
                    <button type="button" @click="$dispatch('open-commission-modal')"
                        class="btn btn-secondary btn-sm flex-1 sm:flex-none">
                        <i class="fa-solid fa-hand-holding-dollar"></i> Cetak Komisi Terapis
                    </button>
                @endif
            </div>
        </div>

        <!-- Table View -->
        <div class="overflow-x-auto">
            <table id="sales-reports-table" class="table table-zebra table-sm w-full table-mobile-card">
                <thead>
                    <tr>
                        <th>No. Invoice</th>
                        <th>Tanggal & Waktu</th>
                        <th>Terapis</th>
                        <th>Pelanggan</th>
                        <th>Metode Bayar</th>
                        <th>Diskon (Rp)</th>
                        <th>Pajak (Rp)</th>
                        <th class="text-right">Komisi (Rp)</th>
                        <th class="text-right">Total Akhir</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $trans)
                        <tr>
                            <td data-label="Invoice" class="font-mono font-bold text-sm">
                                {{ $trans->invoice_number }}
                            </td>
                            <td data-label="Tanggal" class="text-base-content/60 font-mono text-xs">
                                {{ $trans->created_at->translatedFormat('d M Y, H:i') }}
                            </td>
                            <td data-label="Terapis">
                                @php
                                    $therapistNames = $trans->items->flatMap(fn($item) => $item->therapists->pluck('name'))->filter()->unique()->values();
                                @endphp
                                @if($therapistNames->count() > 0)
                                    @foreach($therapistNames as $tName)
                                        <span class="badge badge-secondary badge-outline text-[10px]">{{ $tName }}</span>
                                    @endforeach
                                @else
                                    <span class="text-base-content/40 text-xs">-</span>
                                @endif
                            </td>
                            <td data-label="Pelanggan">
                                @if($trans->customer)
                                    <span class="font-bold">{{ $trans->customer->name }}</span>
                                    <span class="text-[9px] text-primary block">+{{ $trans->points_earned }} Poin Loyalty</span>
                                @else
                                    <span class="text-base-content/50 italic">Walk-in Customer</span>
                                @endif
                            </td>
                            <td data-label="Metode Bayar">
                                <span class="badge badge-sm font-bold uppercase tracking-wider 
                                    {{ $trans->payment_method === 'Cash' ? 'badge-ghost' : 
                                       ($trans->payment_method === 'QRIS' ? 'badge-primary badge-outline' : 
                                       'badge-info badge-outline') }}">
                                    {{ $trans->payment_method }}
                                </span>
                            </td>
                            <td data-label="Diskon" class="text-base-content/60 font-bold">
                                Rp {{ number_format($trans->discount, 0, ',', '.') }}
                            </td>
                            <td data-label="Pajak" class="text-base-content/60 font-bold">
                                Rp {{ number_format($trans->tax, 0, ',', '.') }}
                            </td>
                            <td data-label="Komisi" class="text-violet-600 font-extrabold text-sm text-right">
                                Rp {{ number_format($commissionData['byTransaction'][$trans->id] ?? 0, 0, ',', '.') }}
                            </td>
                            <td data-label="Total" class="text-primary font-extrabold text-sm text-right">
                                Rp {{ number_format($trans->total, 0, ',', '.') }}
                            </td>
                            <td data-label="Aksi" class="text-center">
                                <a href="{{ route('pos.receipt', $trans->id) }}" target="_blank" class="btn btn-xs btn-outline btn-primary">
                                    <i class="fa-solid fa-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-12 text-center text-base-content/50">
                                <i class="fa-solid fa-file-lines text-3xl mb-2.5"></i>
                                <p class="text-sm font-bold">Belum Ada Transaksi</p>
                                <p class="text-xs">Sesuaikan tanggal filter untuk mencari faktur penjualan lama.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('modals')
    <!-- Commission Print Therapist Selection Modal (teleported to body, outside .drawer) -->
    <div x-data="{ commissionModalOpen: false, therapistSearch: '' }"
        @open-commission-modal.window="commissionModalOpen = true">
        <div class="modal" :class="{ 'modal-open': commissionModalOpen }">
            <div class="modal-box max-w-lg">
                <h3 class="font-bold text-lg">Cetak Laporan Komisi Terapis</h3>
                <p class="py-2 text-sm text-base-content/70">Pilih terapis yang laporan komisinya ingin dicetak atau diekspor. Laporan mengikuti filter periode yang sedang aktif.</p>

                <div class="form-control w-full mb-3">
                    <label class="label">
                        <span class="label-text font-bold">Cari Terapis</span>
                    </label>
                    <input type="text" x-model="therapistSearch" class="input input-bordered w-full"
                        placeholder="Ketik nama terapis...">
                </div>

                <div class="max-h-80 overflow-y-auto space-y-2 pr-1">
                    @forelse($therapists as $therapist)
                        @php
                            $printUrl = route('reports.commission.print', [
                                'therapist_id' => $therapist->id,
                                'start_date' => $startDate,
                                'end_date' => $endDate,
                                'payment_method' => $paymentMethod,
                                'category_id' => $categoryId,
                            ]);
                            $excelUrl = route('reports.commission.export', [
                                'therapist_id' => $therapist->id,
                                'start_date' => $startDate,
                                'end_date' => $endDate,
                                'payment_method' => $paymentMethod,
                                'category_id' => $categoryId,
                            ]);
                        @endphp
                        <div x-show="therapistSearch === '' || '{{ strtolower($therapist->name) }}'.includes(therapistSearch.toLowerCase())"
                            class="flex items-center justify-between p-3 rounded-xl border border-base-200 bg-base-100 hover:bg-primary/5 hover:border-primary/30 transition-colors">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-primary/10 flex items-center justify-center">
                                    <i class="fa-solid fa-user-doctor text-primary text-sm"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-bold">{{ $therapist->name }}</p>
                                    <p class="text-[10px] text-base-content/50">{{ $therapist->phone ?: 'Tanpa No. HP' }}</p>
                                </div>
                            </div>
                            <div class="flex gap-1.5">
                                <a href="{{ $excelUrl }}" class="btn btn-success btn-outline btn-xs gap-1" title="Ekspor Excel">
                                    <i class="fa-solid fa-file-excel"></i> Excel
                                </a>
                                <a href="{{ $printUrl }}" target="_blank" class="btn btn-outline btn-primary btn-xs gap-1" title="Cetak PDF">
                                    <i class="fa-solid fa-print"></i> Cetak
                                </a>
                            </div>
                        </div>
                    @empty
                        <p class="text-center text-sm text-base-content/50 py-6">Belum ada terapis aktif.</p>
                    @endforelse
                </div>

                <div class="modal-action">
                    <button type="button" @click="commissionModalOpen = false" class="btn">Tutup</button>
                </div>
            </div>
            <form method="dialog" class="modal-backdrop">
                <button @click="commissionModalOpen = false">close</button>
            </form>
        </div>
    </div>
@endpush

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const dataTable = new simpleDatatables.DataTable("#sales-reports-table", {
            searchable: true,
            perPage: 10,
            labels: {
                placeholder: "Cari invoice, terapis, pelanggan...",
                perPage: "data per halaman",
                noRows: "Tidak ada transaksi ditemukan",
                info: "Menampilkan {start} sampai {end} dari {rows} transaksi",
            }
        });
    });
</script>
@endsection
