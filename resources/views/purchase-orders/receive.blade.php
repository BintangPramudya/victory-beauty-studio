@extends('layouts.app')

@section('title', 'Terima Barang')
@section('page_title', 'Penerimaan Barang - ' . $order->po_number)

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <a href="{{ route('purchase-orders.show', $order->id) }}" class="btn btn-outline btn-sm">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
        <div class="badge badge-lg font-bold text-sm uppercase {{ $order->status === 'partial' ? 'badge-warning badge-outline' : 'badge-info badge-outline' }}">
            {{ $order->status === 'partial' ? 'Partial Receipt' : 'Menunggu Penerimaan' }}
        </div>
    </div>

    <div class="card bg-base-100 border border-base-200 shadow-sm mb-6">
        <div class="card-body p-6">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <span class="text-[10px] font-bold text-base-content/50 uppercase tracking-wider block">PO Number</span>
                    <p class="font-bold text-lg font-mono mt-1">{{ $order->po_number }}</p>
                </div>
                <div>
                    <span class="text-[10px] font-bold text-base-content/50 uppercase tracking-wider block">Supplier</span>
                    <p class="font-bold mt-1">{{ $order->supplier->name ?? '-' }}</p>
                </div>
                <div>
                    <span class="text-[10px] font-bold text-base-content/50 uppercase tracking-wider block">Tanggal PO</span>
                    <p class="font-bold mt-1">{{ $order->order_date->format('d/m/Y') }}</p>
                </div>
            </div>
        </div>
    </div>

    <form action="{{ route('purchase-orders.receive.store', $order->id) }}" method="POST">
        @csrf

        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-0">
                <div class="p-6 border-b border-base-200">
                    <h3 class="font-bold text-base-content">
                        <i class="fa-solid fa-truck-loading text-success"></i> Terima Barang
                    </h3>
                    <p class="text-sm text-base-content/60 mt-1">Masukkan jumlah barang yang diterima. Untuk role Stok, stok akan bertambah setelah disetujui Admin melalui Stok Log.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="table w-full table-mobile-card">
                        <thead class="bg-base-200 text-base-content/70">
                            <tr>
                                <th>Produk</th>
                                <th>SKU</th>
                                <th class="text-right">Qty PO</th>
                                <th class="text-right">Sudah Diterima</th>
                                <th class="text-right">Menunggu Approval</th>
                                <th class="text-right">Sisa</th>
                                <th class="text-right">Diterima Sekarang</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                @php
                                    $pendingQuantity = (int) ($pendingReceipts[$item->id] ?? 0);
                                    $remaining = $item->quantity - $item->received_quantity - $pendingQuantity;
                                @endphp
                                <tr class="{{ $remaining <= 0 ? 'opacity-50' : '' }}">
                                    <td data-label="Produk" class="font-bold">{{ $item->product->name ?? '-' }}</td>
                                    <td data-label="SKU" class="font-mono text-xs">{{ $item->product->sku ?? '-' }}</td>
                                    <td data-label="Qty PO" class="text-right font-semibold">{{ $item->quantity }}</td>
                                    <td data-label="Diterima" class="text-right">
                                        <span class="badge badge-success badge-outline font-bold">{{ $item->received_quantity }}</span>
                                    </td>
                                    <td data-label="Menunggu Approval" class="text-right">
                                        <span class="badge badge-{{ $pendingQuantity > 0 ? 'warning' : 'ghost' }} badge-outline font-bold">
                                            {{ $pendingQuantity }}
                                        </span>
                                    </td>
                                    <td data-label="Sisa" class="text-right">
                                        <span class="badge badge-{{ $remaining > 0 ? 'warning' : 'ghost' }} badge-outline font-bold">
                                            {{ max($remaining, 0) }}
                                        </span>
                                    </td>
                                    <td data-label="Diterima Sekarang" class="text-right">
                                        @if($remaining > 0)
                                            <input type="number" name="items[{{ $item->id }}][receive_qty]"
                                                min="0" max="{{ $remaining }}"
                                                value="{{ $remaining }}"
                                                class="input input-bordered input-sm w-24 text-right font-bold">
                                        @else
                                            <span class="text-base-content/50 text-sm">Lengkap</span>
                                            <input type="hidden" name="items[{{ $item->id }}][receive_qty]" value="0">
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 mt-6">
            <a href="{{ route('purchase-orders.show', $order->id) }}" class="btn btn-outline">Batal</a>
            <button type="submit" class="btn btn-success">
                <i class="fa-solid fa-check"></i> Konfirmasi Penerimaan
            </button>
        </div>
    </form>
</div>
@endsection
