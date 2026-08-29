@extends('layouts.app')

@section('title', 'Detail Sesi')
@section('page_title', 'Detail Sesi')

@section('content')
<div class="space-y-6">
    {{-- Back Button --}}
    <div>
        <a href="{{ route('reports.sessions') }}" class="btn btn-ghost btn-sm gap-2">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Laporan Sesi
        </a>
    </div>

    {{-- Session Info Card --}}
    <div class="card bg-base-100 border border-base-200 shadow-sm">
        <div class="card-body p-6">
            <h3 class="text-sm font-bold text-base-content mb-4">Informasi Sesi</h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                {{-- Terapis --}}
                <div class="bg-base-200/40 rounded-xl p-4 space-y-1">
                    <span class="text-[9px] font-bold text-base-content/60 uppercase tracking-widest block">Terapis</span>
                    @php
                        $therapistNames = $session->transactions->flatMap(fn($t) => $t->items->flatMap(fn($item) => $item->therapists->pluck('name')))->filter()->unique()->values();
                    @endphp
                    @if($therapistNames->count() > 0)
                        <div class="flex flex-wrap gap-1">
                            @foreach($therapistNames as $tName)
                                <span class="badge badge-secondary badge-outline text-xs">{{ $tName }}</span>
                            @endforeach
                        </div>
                    @else
                        <p class="text-base font-black text-base-content/40">-</p>
                    @endif
                </div>

                {{-- Waktu Buka --}}
                <div class="bg-base-200/40 rounded-xl p-4 space-y-1">
                    <span class="text-[9px] font-bold text-base-content/60 uppercase tracking-widest block">Waktu Buka</span>
                    <p class="text-sm font-bold text-base-content">{{ $session->opened_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
                </div>

                {{-- Waktu Tutup --}}
                <div class="bg-base-200/40 rounded-xl p-4 space-y-1">
                    <span class="text-[9px] font-bold text-base-content/60 uppercase tracking-widest block">Waktu Tutup</span>
                    <p class="text-sm font-bold text-base-content">
                        {{ $session->closed_at ? $session->closed_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB' : 'Belum Ditutup' }}
                    </p>
                </div>

                {{-- Status --}}
                <div class="bg-base-200/40 rounded-xl p-4 space-y-1">
                    <span class="text-[9px] font-bold text-base-content/60 uppercase tracking-widest block">Status</span>
                    @if($session->status === 'open')
                        <span class="badge badge-warning font-bold uppercase">OPEN</span>
                    @else
                        <span class="badge badge-neutral font-bold uppercase">CLOSED</span>
                    @endif
                </div>
            </div>

            {{-- Financial Summary --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
                <div class="bg-base-200/40 rounded-xl p-4 space-y-1">
                    <span class="text-[9px] font-bold text-base-content/60 uppercase tracking-widest block">Modal Awal</span>
                    <p class="text-base font-black text-base-content">Rp {{ number_format($session->opening_amount, 0, ',', '.') }}</p>
                </div>

                @if($session->status === 'closed')
                <div class="bg-base-200/40 rounded-xl p-4 space-y-1">
                    <span class="text-[9px] font-bold text-base-content/60 uppercase tracking-widest block">Ekspektasi Sistem</span>
                    <p class="text-base font-black text-info">Rp {{ number_format($session->system_closing_amount, 0, ',', '.') }}</p>
                </div>

                <div class="bg-base-200/40 rounded-xl p-4 space-y-1">
                    <span class="text-[9px] font-bold text-base-content/60 uppercase tracking-widest block">Aktual Uang Fisik</span>
                    <p class="text-base font-black text-success">Rp {{ number_format($session->closing_amount, 0, ',', '.') }}</p>
                </div>

                @php $diff = $session->closing_amount - $session->system_closing_amount; @endphp
                <div class="bg-base-200/40 rounded-xl p-4 space-y-1">
                    <span class="text-[9px] font-bold text-base-content/60 uppercase tracking-widest block">Selisih</span>
                    <p class="text-base font-extrabold {{ $diff < 0 ? 'text-error' : ($diff > 0 ? 'text-success' : 'text-base-content/40') }}">
                        {{ $diff < 0 ? '-' : ($diff > 0 ? '+' : '') }}Rp {{ number_format(abs($diff), 0, ',', '.') }}
                    </p>
                </div>
                @endif
            </div>

            @if($session->notes)
            <div class="mt-4 bg-base-200/40 rounded-xl p-4">
                <span class="text-[9px] font-bold text-base-content/60 uppercase tracking-widest block mb-1">Catatan</span>
                <p class="text-sm text-base-content">{{ $session->notes }}</p>
            </div>
            @endif
        </div>
    </div>

    {{-- Aggregate Stats --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="card bg-base-100 border border-base-200 shadow-sm p-5 space-y-1">
            <span class="text-[9px] font-bold text-base-content/60 uppercase tracking-widest block">Total Transaksi</span>
            <p class="text-lg font-black text-base-content">{{ $transactions->count() }} Nota</p>
        </div>
        <div class="card bg-base-100 border border-base-200 shadow-sm p-5 space-y-1">
            <span class="text-[9px] font-bold text-base-content/60 uppercase tracking-widest block">Total Pendapatan</span>
            <p class="text-lg font-black text-emerald-600">Rp {{ number_format($transactions->sum('total'), 0, ',', '.') }}</p>
        </div>
        <div class="card bg-base-100 border border-base-200 shadow-sm p-5 space-y-1">
            <span class="text-[9px] font-bold text-base-content/60 uppercase tracking-widest block">Total Item Terjual</span>
            <p class="text-lg font-black text-base-content">{{ $transactions->sum(fn($t) => $t->items->sum('quantity') + $t->transactionPackages->sum('quantity')) }} pcs</p>
        </div>
    </div>

    {{-- Transactions Table --}}
    <div class="card bg-base-100 border border-base-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-base-200">
            <h3 class="text-sm font-bold text-base-content">Daftar Transaksi Dalam Sesi Ini</h3>
            <p class="text-xs text-base-content/60">Semua nota belanja yang tercatat selama sesi berlangsung.</p>
        </div>

        <div class="overflow-x-auto">
            <table id="session-transactions-table" class="table table-zebra table-sm w-full table-mobile-card">
                <thead>
                    <tr>
                        <th>No. Invoice</th>
                        <th>Waktu</th>
                        <th>Terapis</th>
                        <th>Pelanggan</th>
                        <th>Metode Bayar</th>
                        <th>Item</th>
                        <th class="text-right">Total</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $trans)
                        <tr>
                            <td data-label="Invoice" class="font-mono font-bold text-sm">{{ $trans->invoice_number }}</td>
                            <td data-label="Waktu" class="text-base-content/60 text-xs">{{ $trans->created_at->timezone('Asia/Jakarta')->format('H:i:s') }}</td>
                            <td data-label="Terapis">
                                @php
                                    $tNames = $trans->items->flatMap(fn($item) => $item->therapists->pluck('name'))->filter()->unique()->values();
                                @endphp
                                @if($tNames->count() > 0)
                                    @foreach($tNames as $tName)
                                        <span class="badge badge-secondary badge-outline text-[10px]">{{ $tName }}</span>
                                    @endforeach
                                @else
                                    <span class="text-base-content/40 text-xs">-</span>
                                @endif
                            </td>
                            <td data-label="Pelanggan">
                                @if($trans->customer)
                                    <span class="font-bold">{{ $trans->customer->name }}</span>
                                @else
                                    <span class="text-base-content/50 italic">Walk-in</span>
                                @endif
                            </td>
                            <td data-label="Metode Bayar">
                                <span class="badge badge-sm font-bold uppercase">{{ $trans->payment_method }}</span>
                            </td>
                            <td data-label="Item" class="text-base-content/70">{{ $trans->items->sum('quantity') + $trans->transactionPackages->sum('quantity') }} items/paket</td>
                            <td data-label="Total" class="text-right text-primary font-extrabold">Rp {{ number_format($trans->total, 0, ',', '.') }}</td>
                            <td data-label="Aksi" class="text-center">
                                <a href="{{ route('pos.receipt', $trans->id) }}" target="_blank" class="btn btn-xs btn-outline btn-primary">
                                    <i class="fa-solid fa-receipt"></i> Cetak
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-base-content/50">
                                <i class="fa-solid fa-file-lines text-3xl mb-2.5"></i>
                                <p class="text-sm font-bold">Belum Ada Transaksi</p>
                                <p class="text-xs">Belum ada transaksi yang tercatat pada sesi ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const dataTable = new simpleDatatables.DataTable("#session-transactions-table", {
            searchable: true,
            perPage: 10,
            labels: {
                placeholder: "Cari invoice, pelanggan...",
                perPage: "data per halaman",
                noRows: "Tidak ada transaksi ditemukan",
                info: "Menampilkan {start} sampai {end} dari {rows} transaksi",
            }
        });
    });
</script>
@endsection
