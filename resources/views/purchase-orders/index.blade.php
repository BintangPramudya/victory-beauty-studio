@extends('layouts.app')

@section('title', 'Purchase Orders')
@section('page_title', 'Purchase Orders (Pemesanan Pembelian)')

@section('content')
<div class="space-y-6">
    <div class="card bg-base-100 border border-base-200 shadow-sm">
        <div class="card-body p-6 flex-row flex-wrap justify-between items-center gap-4">
            <div>
                <h3 class="card-title text-base-content">Daftar Purchase Order</h3>
                <p class="text-sm text-base-content/60 mt-1">Kelola pemesanan pembelian barang ke supplier.</p>
            </div>
            @if (Auth::user()->hasPermission('purchases.create'))
                <a href="{{ route('purchase-orders.create') }}" class="btn btn-primary shadow-sm">
                    <i class="fa-solid fa-plus"></i> Buat PO Baru
                </a>
            @endif
        </div>
    </div>

    <div class="card bg-base-100 border border-base-200 shadow-sm">
        <div class="card-body p-0">
            <div class="p-6 border-b border-base-200">
                <form method="GET" class="flex flex-wrap items-end gap-3">
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-base-content/60 uppercase tracking-wider">Supplier</label>
                        <select name="supplier_id" class="select select-bordered select-sm w-44">
                            <option value="">Semua Supplier</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" {{ request('supplier_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-base-content/60 uppercase tracking-wider">Status</label>
                        <select name="status" class="select select-bordered select-sm w-36">
                            <option value="">Semua Status</option>
                            <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="ordered" {{ request('status') === 'ordered' ? 'selected' : '' }}>Ordered</option>
                            <option value="partial" {{ request('status') === 'partial' ? 'selected' : '' }}>Partial</option>
                            <option value="received" {{ request('status') === 'received' ? 'selected' : '' }}>Received</option>
                            <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-base-content/60 uppercase tracking-wider">Dari</label>
                        <input type="date" name="start_date" value="{{ request('start_date') }}" class="input input-bordered input-sm w-36">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-base-content/60 uppercase tracking-wider">Sampai</label>
                        <input type="date" name="end_date" value="{{ request('end_date') }}" class="input input-bordered input-sm w-36">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
                    <a href="{{ route('purchase-orders.index') }}" class="btn btn-outline btn-sm"><i class="fa-solid fa-arrows-rotate"></i> Reset</a>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table id="po-table" class="table table-zebra w-full table-mobile-card">
                    <thead class="bg-base-200 text-base-content/70">
                        <tr>
                            <th>No. PO</th>
                            <th>Tanggal</th>
                            <th>Supplier</th>
                            <th>Jumlah Item</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Dibuat Oleh</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $o)
                            <tr>
                                <td data-label="No. PO" class="font-mono font-bold text-sm">{{ $o->po_number }}</td>
                                <td data-label="Tanggal" class="text-xs text-base-content/70 font-mono">{{ $o->order_date->format('d/m/Y') }}</td>
                                <td data-label="Supplier" class="font-semibold">{{ $o->supplier->name ?? '-' }}</td>
                                <td data-label="Item" class="text-center">{{ $o->items->count() }} item</td>
                                <td data-label="Total" class="font-extrabold">Rp {{ number_format($o->total, 0, ',', '.') }}</td>
                                <td data-label="Status">
                                    @php
                                        $statusClass = match($o->status) {
                                            'draft' => 'badge-ghost',
                                            'ordered' => 'badge-info badge-outline',
                                            'partial' => 'badge-warning badge-outline',
                                            'received' => 'badge-success badge-outline',
                                            'cancelled' => 'badge-error badge-outline',
                                            default => 'badge-ghost',
                                        };
                                    @endphp
                                    <div class="badge font-bold text-xs uppercase {{ $statusClass }}">
                                        {{ $o->status }}
                                    </div>
                                </td>
                                <td data-label="Dibuat Oleh" class="text-sm text-base-content/70">{{ $o->creator->name ?? '-' }}</td>
                                <td data-label="Aksi" class="text-right">
                                    @if($o->status === 'draft' && Auth::user()->hasPermission('purchases.edit'))
                                        <a href="{{ route('purchase-orders.edit', $o->id) }}" class="btn btn-info btn-square" title="Edit">
                                            <i class="fa-solid fa-pen-to-square text-[10px]"></i>
                                        </a>
                                    @endif
                                    <a href="{{ route('purchase-orders.show', $o->id) }}" class="btn btn-primary btn-square" title="Detail">
                                        <i class="fa-solid fa-eye text-[10px]"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-12 text-base-content/50">
                                    <i class="fa-solid fa-file-invoice text-4xl mb-3 opacity-30"></i>
                                    <p class="text-base font-bold">Belum Ada Purchase Order</p>
                                    <p class="text-sm">Buat purchase order baru untuk memesan barang ke supplier.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        new simpleDatatables.DataTable("#po-table", {
            searchable: true,
            perPage: 10,
            labels: {
                placeholder: "Cari PO...",
                perPage: "data per halaman",
                noRows: "Tidak ada PO ditemukan",
                info: "Menampilkan {start} sampai {end} dari {rows} PO",
            }
        });
    });
</script>
@endsection
