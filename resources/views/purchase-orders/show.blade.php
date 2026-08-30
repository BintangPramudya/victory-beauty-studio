@extends('layouts.app')

@section('title', 'Detail PO')
@section('page_title', 'Detail Purchase Order')

@section('content')
    <div class="max-w-7xl mx-auto space-y-6">
        <div class="flex justify-between items-center">
            <a href="{{ route('purchase-orders.index') }}" class="btn btn-outline btn-sm">
                <i class="fa-solid fa-arrow-left"></i> Kembali
                </a>
            <div class="flex gap-2">
                <a href="{{ route('purchase-orders.pdf', $order->id) }}" class="btn btn-secondary btn-sm" target="_blank">
                    <i class="fa-solid fa-print"></i> Cetak PDF
                </a>
                @if ($order->status === 'draft')
                    @if (Auth::user()->hasPermission('purchases.edit'))
                        <a href="{{ route('purchase-orders.edit', $order->id) }}" class="btn btn-info btn-sm">
                            <i class="fa-solid fa-pen-to-square"></i> Edit
                        </a>
                        <form action="{{ route('purchase-orders.place-order', $order->id) }}" method="POST" id="place-order-form" class="inline">
                            @csrf
                            <button type="button" class="btn btn-success btn-sm" onclick="document.getElementById('modal-place-order').showModal()">
                                <i class="fa-solid fa-paper-plane"></i> Pesan ke Supplier
                            </button>
                        </form>
                    @endif
                    @if (Auth::user()->hasPermission('purchases.delete'))
                        <form action="{{ route('purchase-orders.destroy', $order->id) }}" method="POST" id="delete-order-form" class="inline">
                            @csrf @method('DELETE')
                            <button type="button" class="btn btn-error btn-sm" onclick="document.getElementById('modal-delete-order').showModal()">
                                <i class="fa-solid fa-trash-can"></i> Hapus
                            </button>
                        </form>
                    @endif
                @endif

                @if (in_array($order->status, ['ordered', 'partial']))
                    @if (Auth::user()->hasPermission('purchases.receive'))
                        <a href="{{ route('purchase-orders.receive', $order->id) }}" class="btn btn-success btn-sm">
                            <i class="fa-solid fa-truck-loading"></i> Terima Barang
                        </a>
                    @endif
                    @if (Auth::user()->hasPermission('purchases.edit'))
                        <form action="{{ route('purchase-orders.cancel', $order->id) }}" method="POST" id="cancel-order-form" class="inline">
                            @csrf
                            <button type="button" class="btn btn-error btn-sm" onclick="document.getElementById('modal-cancel-order').showModal()">
                                <i class="fa-solid fa-ban"></i> Batalkan PO
                            </button>
                        </form>
                    @endif
                @endif

                @if ($order->status === 'received')
                    <span class="badge badge-success badge-lg font-bold text-xs">SELESAI</span>
                @endif
            </div>
        </div>

        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-6">
                <div class="flex flex-col sm:flex-row justify-between items-start gap-4 mb-6">
                    <div>
                        <h3 class="font-extrabold text-xl text-base-content flex items-center gap-2">
                            <i class="fa-solid fa-file-invoice text-primary"></i>
                            {{ $order->po_number }}
                        </h3>
                        <p class="text-sm text-base-content/60 mt-1">
                            Dibuat oleh <span class="font-bold">{{ $order->creator->name ?? '-' }}</span>
                            pada {{ $order->created_at->format('d/m/Y H:i') }}
                        </p>
                    </div>
                    <div>
                        @php
                            $statusClass = match ($order->status) {
                                'draft' => 'badge-ghost',
                                'ordered' => 'badge-info badge-outline',
                                'partial' => 'badge-warning badge-outline',
                                'received' => 'badge-success badge-outline',
                                'cancelled' => 'badge-error badge-outline',
                                default => 'badge-ghost',
                            };
                        @endphp
                        <div class="badge font-bold text-sm uppercase px-4 py-3 {{ $statusClass }}">
                            {{ $order->status }}
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 p-4 bg-base-200/50 rounded-box">
                    <div>
                        <span
                            class="text-[10px] font-bold text-base-content/50 uppercase tracking-wider block">Supplier</span>
                        <p class="font-bold text-base-content mt-1">{{ $order->supplier->name ?? '-' }}</p>
                        <p class="text-xs text-base-content/60">{{ $order->supplier->phone ?? '' }}</p>
                        <p class="text-xs text-base-content/60">{{ $order->supplier->address ?? '' }}</p>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-base-content/50 uppercase tracking-wider block">Tanggal
                            PO</span>
                        <p class="font-bold text-base-content mt-1">{{ $order->order_date->format('d/m/Y') }}</p>
                        @if ($order->expected_date)
                            <span
                                class="text-[10px] font-bold text-base-content/50 uppercase tracking-wider block mt-2">Ekspektasi</span>
                            <p class="font-bold text-base-content mt-1">{{ $order->expected_date->format('d/m/Y') }}</p>
                        @endif
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-base-content/50 uppercase tracking-wider block">Total
                            PO</span>
                        <p class="font-extrabold text-2xl text-primary mt-1">Rp
                            {{ number_format($order->total, 0, ',', '.') }}</p>
                        <p class="text-xs text-base-content/60">{{ $order->items->count() }} item barang</p>
                    </div>
                </div>

                @if ($order->notes)
                    <div class="mt-4 p-4 bg-base-200/30 rounded-box">
                        <span
                            class="text-[10px] font-bold text-base-content/50 uppercase tracking-wider block">Catatan</span>
                        <p class="text-sm text-base-content/80 mt-1 italic">{{ $order->notes }}</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-0">
                <div class="p-6 border-b border-base-200">
                    <h3 class="font-bold text-base-content">
                        <i class="fa-solid fa-list"></i> Item Barang
                    </h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="table w-full table-mobile-card">
                        <thead class="bg-base-200 text-base-content/70">
                            <tr>
                                <th>Produk</th>
                                <th>SKU</th>
                                <th class="text-right">Qty PO</th>
                                <th class="text-right">Harga Satuan</th>
                                <th class="text-right">Subtotal</th>
                                <th class="text-right">Sudah Diterima</th>
                                <th class="text-right">Sisa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                @php
                                    $remaining = $item->quantity - $item->received_quantity;
                                @endphp
                                <tr>
                                    <td data-label="Produk" class="font-bold">{{ $item->product->name ?? '-' }}</td>
                                    <td data-label="SKU" class="font-mono text-xs">{{ $item->product->sku ?? '-' }}</td>
                                    <td data-label="Qty PO" class="text-right font-semibold">{{ $item->quantity }}</td>
                                    <td data-label="Harga" class="text-right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                    <td data-label="Subtotal" class="text-right font-bold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                    </td>
                                    <td data-label="Diterima" class="text-right">
                                        <span
                                            class="badge badge-success badge-outline font-bold">{{ $item->received_quantity }}</span>
                                    </td>
                                    <td data-label="Sisa" class="text-right">
                                        @if ($remaining > 0)
                                            <span class="badge badge-warning badge-outline font-bold">{{ $remaining }}</span>
                                        @else
                                            <span class="badge badge-ghost font-bold">0</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-base-200/50 font-bold">
                            <tr>
                                <td colspan="4" class="text-right">Grand Total</td>
                                <td class="text-right text-primary text-lg">Rp
                                    {{ number_format($order->total, 0, ',', '.') }}</td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @push('modals')
        <!-- Modal Konfirmasi Pesan ke Supplier -->
        <dialog id="modal-place-order" class="modal">
            <div class="modal-box bg-base-100">
                <h3 class="font-bold text-lg gap-2 flex items-center">
                    <i class="fa-solid fa-paper-plane text-success"></i> Kirim PO ke Supplier?
                </h3>
                <p class="py-4 text-base-content/70">Apakah anda yakin ingin mengirim PO ini ke supplier? Status PO akan berubah menjadi <span class="badge badge-info badge-outline font-bold">ordered</span>.</p>
                <div class="modal-action">
                    <form method="dialog">
                        <button class="btn btn-ghost">Batal</button>
                    </form>
                    <button class="btn btn-success gap-2" onclick="document.getElementById('place-order-form').submit()">
                        <i class="fa-solid fa-paper-plane"></i> Ya, Kirim
                    </button>
                </div>
            </div>
            <form method="dialog" class="modal-backdrop">
                <button>close</button>
            </form>
        </dialog>

        <!-- Modal Konfirmasi Hapus PO -->
        <dialog id="modal-delete-order" class="modal">
            <div class="modal-box bg-base-100">
                <h3 class="font-bold text-lg gap-2 flex items-center">
                    <i class="fa-solid fa-trash-can text-error"></i> Hapus PO Ini?
                </h3>
                <p class="py-4 text-base-content/70">Data PO akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan.</p>
                <div class="modal-action">
                    <form method="dialog">
                        <button class="btn btn-ghost">Batal</button>
                    </form>
                    <button class="btn btn-error gap-2" onclick="document.getElementById('delete-order-form').submit()">
                        <i class="fa-solid fa-trash-can"></i> Ya, Hapus
                    </button>
                </div>
            </div>
            <form method="dialog" class="modal-backdrop">
                <button>close</button>
            </form>
        </dialog>

        <!-- Modal Konfirmasi Batalkan PO -->
        <dialog id="modal-cancel-order" class="modal">
            <div class="modal-box bg-base-100">
                <h3 class="font-bold text-lg gap-2 flex items-center">
                    <i class="fa-solid fa-ban text-error"></i> Batalkan PO Ini?
                </h3>
                <p class="py-4 text-base-content/70">PO ini akan dibatalkan. Status PO akan berubah menjadi <span class="badge badge-error badge-outline font-bold">cancelled</span>.</p>
                <div class="modal-action">
                    <form method="dialog">
                        <button class="btn btn-ghost">Batal</button>
                    </form>
                    <button class="btn btn-error gap-2" onclick="document.getElementById('cancel-order-form').submit()">
                        <i class="fa-solid fa-ban"></i> Ya, Batalkan
                    </button>
                </div>
            </div>
            <form method="dialog" class="modal-backdrop">
                <button>close</button>
            </form>
        </dialog>
    @endpush
@endsection
