@extends('layouts.app')

@section('title', 'Riwayat Stok')
@section('page_title', 'Manajemen Stok & Log Gudang')

@section('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css"
        rel="stylesheet" />
    <style>
        .select2-container--bootstrap-5 {
            width: 100% !important;
        }

        .select2-container--bootstrap-5 .select2-selection {
            min-height: 48px;
            border-color: hsl(var(--bc) / 0.2);
            background-color: hsl(var(--b1));
        }

        .select2-container--bootstrap-5 .select2-selection--single {
            display: flex;
            align-items: center;
        }

        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            padding-left: 12px;
            color: hsl(var(--bc));
        }

        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__arrow {
            height: 100%;
        }

        .select2-container--bootstrap-5.select2-container--focus .select2-selection,
        .select2-container--bootstrap-5.select2-container--open .select2-selection {
            border-color: hsl(var(--p));
            box-shadow: 0 0 0 1px hsl(var(--p));
        }

        .select2-results__option {
            padding: 8px 12px !important;
            font-size: 0.875rem;
        }

        .select2-results__option--highlighted {
            background-color: hsl(var(--p) / 0.1) !important;
            color: hsl(var(--bc)) !important;
        }

        .select2-container--bootstrap-5 .select2-dropdown {
            z-index: 10000 !important;
        }
    </style>
@endsection

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6" x-data="{ activeFilter: 'all', detailModalOpen: false, selectedLog: {} }">
    <!-- Left Pane: Stock Logs List -->
    <div class="xl:col-span-2 flex flex-col card bg-base-100 border border-base-200 shadow-sm overflow-hidden">
        <div class="card-body p-0">
            <div class="p-6 border-b border-base-200 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h3 class="card-title text-base-content">Riwayat Mutasi Stok</h3>
                    <p class="text-sm text-base-content/60 mt-1">Daftar semua log keluar-masuk barang, baik transaksi kasir maupun manual adjustment.</p>
                </div>
                
                <!-- Type Filters -->
                <div class="join">
                    <button type="button" @click="activeFilter = 'all'; window.inventoryTable.search('')"
                        class="btn join-item btn-sm"
                        :class="activeFilter === 'all' ? 'btn-active' : ''">
                        Semua
                    </button>
                    <button type="button" @click="activeFilter = 'in'; window.inventoryTable.search('Masuk')"
                        class="btn join-item btn-sm"
                        :class="activeFilter === 'in' ? 'btn-success text-success-content' : ''">
                        Masuk
                    </button>
                    <button type="button" @click="activeFilter = 'out'; window.inventoryTable.search('Keluar')"
                        class="btn join-item btn-sm"
                        :class="activeFilter === 'out' ? 'btn-error text-error-content' : ''">
                        Keluar
                    </button>
                </div>
            </div>

            <!-- Date Filter -->
            <div class="px-6 py-4 border-b border-base-200 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <form action="{{ route('inventories.index') }}" method="GET" class="flex flex-wrap items-end gap-3">
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-base-content/60 uppercase tracking-wider">Dari Tanggal</label>
                        <input type="date" name="start_date" value="{{ $startDate }}" class="input input-bordered input-sm w-40">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-base-content/60 uppercase tracking-wider">Sampai Tanggal</label>
                        <input type="date" name="end_date" value="{{ $endDate }}" class="input input-bordered input-sm w-40">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-filter"></i> Filter
                    </button>
                    <a href="{{ route('inventories.index') }}" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrows-rotate"></i> Reset
                    </a>
                </form>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto max-h-[calc(100vh-22rem)]">
                <table id="inventory-table" class="table table-zebra table-pin-rows w-full table-mobile-card">
                    <thead class="bg-base-200 text-base-content/70">
                        <tr>
                            <th>Tanggal & Waktu</th>
                            <th>Produk</th>
                            <th>Tipe</th>
                            <th>Qty</th>
                            <th>Catatan / Keterangan</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr>
                                {{-- Date & Time --}}
                                <td data-label="Tanggal" class="font-mono text-xs text-base-content/70">
                                    {{ $log->created_at->format('d/m/Y H:i') }}
                                </td>

                                {{-- Product Name & SKU --}}
                                <td data-label="Produk">
                                    <div class="font-bold text-base-content">{{ $log->product->name ?? '-' }}</div>
                                    <div class="text-[10px] text-base-content/50 font-bold uppercase font-mono mt-0.5">SKU: {{ $log->product->sku ?? '-' }}</div>
                                </td>

                                {{-- Type Badge --}}
                                <td data-label="Tipe">
                                    <div class="badge font-bold text-xs {{ $log->type === 'in' ? 'badge-success badge-outline' : 'badge-error badge-outline' }}">
                                        {{ $log->type === 'in' ? 'Masuk' : 'Keluar' }}
                                    </div>
                                </td>

                                {{-- Quantity --}}
                                <td data-label="Qty" class="font-extrabold {{ $log->type === 'in' ? 'text-success' : 'text-error' }}">
                                    {{ $log->type === 'in' ? '+' : '-' }}{{ $log->quantity }}
                                </td>

                                {{-- Note --}}
                                <td data-label="Catatan" class="text-base-content/70 italic max-w-[180px] truncate text-sm">{{ $log->note ?? '-' }}</td>

                                {{-- Status --}}
                                <td data-label="Status">
                                    @php
                                        $statusClass = match($log->status) {
                                            'pending'  => 'badge-warning badge-outline',
                                            'approved' => 'badge-success badge-outline',
                                            'rejected' => 'badge-error badge-outline',
                                            default    => 'badge-ghost',
                                        };
                                    @endphp
                                    <div class="badge font-bold text-xs uppercase {{ $statusClass }}">
                                        {{ $log->status }}
                                    </div>
                                </td>

                                {{-- Actions --}}
                                <td data-label="Aksi" class="text-right space-x-1">
                                    <button type="button" 
                                        @click="selectedLog = {
                                            product_name: '{{ addslashes($log->product->name ?? '-') }}',
                                            sku: '{{ $log->product->sku ?? '-' }}',
                                            barcode: '{{ $log->product->barcode ?? '-' }}',
                                            type: '{{ $log->type }}',
                                            quantity: {{ $log->quantity }},
                                            note: '{{ addslashes($log->note ?? '') }}',
                                            status: '{{ $log->status }}',
                                            approver_name: '{{ $log->approver->name ?? '' }}',
                                            date: '{{ $log->created_at->format('d/m/Y H:i') }}'
                                        }; detailModalOpen = true;"
                                        class="btn btn-primary btn-xs btn-square" title="Detail">
                                        <i class="fa-solid fa-eye text-[10px]"></i>
                                    </button>
                                    @if(Auth::user()->hasPermission('inventories.approve') && $log->status === 'pending')
                                        <form action="{{ url('inventories/' . $log->id . '/approve') }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-xs btn-square" title="Setujui">
                                                <i class="fa-solid fa-check text-[10px]"></i>
                                            </button>
                                        </form>
                                        <form action="{{ url('inventories/' . $log->id . '/reject') }}" method="POST" class="inline inventory-reject-form">
                                            @csrf
                                            <button type="submit" class="btn btn-error btn-xs btn-square" title="Tolak">
                                                <i class="fa-solid fa-xmark text-[10px]"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-12 text-base-content/50">
                                    <i class="fa-solid fa-warehouse text-4xl mb-3 opacity-30"></i>
                                    <p class="text-base font-bold">Belum Ada Riwayat Mutasi</p>
                                    <p class="text-sm">Semua perubahan stok barang akan tercatat otomatis di sini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Pane: Manual Adjustment Form -->
    <div class="card bg-base-300 border border-base-content/10 shadow-sm self-start">
        <div class="card-body p-6">
            <div class="pb-4 border-b border-base-content/10 mb-6">
                <h3 class="card-title text-base flex items-center">
                    <i class="fa-solid fa-wrench text-primary mr-2"></i> Penyesuaian Stok Manual
                </h3>
                <p class="text-xs text-base-content/60 mt-1 leading-tight">Input stok barang masuk dari supplier atau hapus stok rusak/kadaluarsa.</p>
            </div>

            <form action="{{ route('inventories.store') }}" method="POST" class="space-y-4">
                @csrf
                <!-- Product Picker -->
                <div class="form-control w-full">
                    <label class="label" for="product_id">
                        <span class="label-text font-bold">Pilih Produk</span>
                    </label>
                    <select id="product_id" name="product_id" required class="select select-bordered w-full bg-base-100">
                        <option value=""></option>
                        @foreach($products as $prod)
                            <option value="{{ $prod->id }}" {{ (string) old('product_id') === (string) $prod->id ? 'selected' : '' }}>
                                {{ $prod->name }} (Stok: {{ $prod->stock }} pcs)
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Adjustment Type -->
                <div class="form-control w-full">
                    <label class="label">
                        <span class="label-text font-bold">Jenis Mutasi</span>
                    </label>
                    <div class="grid grid-cols-2 gap-3" x-data="{ type: 'in' }">
                        <label class="flex items-center justify-center py-3 bg-base-100 border border-base-content/20 rounded-box cursor-pointer hover:border-success transition-all select-none"
                            :class="type === 'in' ? 'border-success bg-success/10' : ''">
                            <input type="radio" name="type" value="in" x-model="type" required class="sr-only">
                            <span class="text-sm font-bold" :class="type === 'in' ? 'text-success' : 'text-base-content/70'">
                                <i class="fa-solid fa-circle-arrow-down mr-1"></i> Stok Masuk
                            </span>
                        </label>
                        <label class="flex items-center justify-center py-3 bg-base-100 border border-base-content/20 rounded-box cursor-pointer hover:border-error transition-all select-none"
                            :class="type === 'out' ? 'border-error bg-error/10' : ''">
                            <input type="radio" name="type" value="out" x-model="type" required class="sr-only">
                            <span class="text-sm font-bold" :class="type === 'out' ? 'text-error' : 'text-base-content/70'">
                                <i class="fa-solid fa-circle-arrow-up mr-1"></i> Stok Keluar
                            </span>
                        </label>
                    </div>
                </div>

                <!-- Quantity -->
                <div class="form-control w-full">
                    <label class="label" for="quantity">
                        <span class="label-text font-bold">Jumlah Barang</span>
                    </label>
                    <input type="number" id="quantity" name="quantity" required min="1" placeholder="Masukkan qty..."
                        class="input input-bordered w-full bg-base-100">
                </div>

                <!-- Note -->
                <div class="form-control w-full">
                    <label class="label" for="note">
                        <span class="label-text font-bold">Keterangan / Catatan</span>
                    </label>
                    <textarea id="note" name="note" rows="3" placeholder="Contoh: Barang datang supplier, Barang pecah, dll..."
                        class="textarea textarea-bordered w-full bg-base-100"></textarea>
                </div>

                <!-- Submit Button -->
                @if (Auth::user()->hasPermission('inventories.create'))
                    <div class="pt-2">
                        <button type="submit" class="btn btn-primary w-full">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Penyesuaian
                        </button>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <!-- Detail Modal -->
    <div class="modal" :class="{ 'modal-open': detailModalOpen }">
        <div class="modal-box bg-base-100 max-w-md border border-base-200 shadow-xl">
            <h3 class="font-extrabold text-lg text-base-content flex items-center gap-2">
                <i class="fa-solid fa-circle-info text-primary"></i> Detail Mutasi Stok
            </h3>
            <div class="divider my-2"></div>
            <div class="space-y-4 py-2">
                <div>
                    <span class="text-[10px] font-bold text-base-content/50 uppercase tracking-wider block">Produk</span>
                    <p class="font-bold text-base-content" x-text="selectedLog.product_name"></p>
                    <p class="text-xs text-base-content/60 font-mono" x-text="'SKU: ' + selectedLog.sku + ' | BC: ' + selectedLog.barcode"></p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <span class="text-[10px] font-bold text-base-content/50 uppercase tracking-wider block">Mutasi</span>
                        <span class="badge font-bold text-xs" :class="selectedLog.type === 'in' ? 'badge-success badge-outline' : 'badge-error badge-outline'" x-text="selectedLog.type === 'in' ? 'Masuk' : 'Keluar'"></span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-base-content/50 uppercase tracking-wider block">Jumlah</span>
                        <p class="font-extrabold text-sm" :class="selectedLog.type === 'in' ? 'text-success' : 'text-error'" x-text="(selectedLog.type === 'in' ? '+' : '-') + selectedLog.quantity + ' pcs'"></p>
                    </div>
                </div>
                <div>
                    <span class="text-[10px] font-bold text-base-content/50 uppercase tracking-wider block">Catatan / Keterangan</span>
                    <p class="text-sm text-base-content bg-base-200/50 p-3 rounded-lg border border-base-300 italic" x-text="selectedLog.note || '-'"></p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <span class="text-[10px] font-bold text-base-content/50 uppercase tracking-wider block">Status</span>
                        <span class="badge font-bold text-xs uppercase" :class="selectedLog.status === 'approved' ? 'badge-success badge-outline' : (selectedLog.status === 'rejected' ? 'badge-error badge-outline' : 'badge-warning badge-outline')" x-text="selectedLog.status"></span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-base-content/50 uppercase tracking-wider block">Diproses Oleh</span>
                        <p class="text-sm font-bold text-base-content" x-text="selectedLog.approver_name || 'Menunggu Persetujuan'"></p>
                    </div>
                </div>
                <div>
                    <span class="text-[10px] font-bold text-base-content/50 uppercase tracking-wider block">Tanggal & Waktu</span>
                    <p class="text-xs font-mono text-base-content/70" x-text="selectedLog.date"></p>
                </div>
            </div>
            <div class="modal-action border-t border-base-200 pt-3">
                <button type="button" class="btn btn-sm btn-outline" @click="detailModalOpen = false">Tutup</button>
            </div>
        </div>
        <form method="dialog" class="modal-backdrop">
            <button @click="detailModalOpen = false">close</button>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const productSelect = $('#product_id');

        if (productSelect.length && typeof productSelect.select2 === 'function') {
            productSelect.select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: '-- Cari & pilih produk --',
                allowClear: true,
                language: {
                    noResults: function() {
                        return 'Produk tidak ditemukan';
                    },
                    searching: function() {
                        return 'Mencari...';
                    }
                }
            });
        }

        window.inventoryTable = new simpleDatatables.DataTable("#inventory-table", {
            searchable: true,
            perPage: 10,
            labels: {
                placeholder: "Cari produk, catatan...",
                perPage: "data per halaman",
                noRows: "Tidak ada riwayat mutasi ditemukan",
                info: "Menampilkan {start} sampai {end} dari {rows} mutasi",
            }
        });

        document.querySelectorAll('.inventory-reject-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                Swal.fire({
                    title: 'Tolak Penyesuaian?',
                    text: 'Permintaan penyesuaian stok ini akan ditolak.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ef4444',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Tolak!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    });
</script>
@endsection
