@extends('layouts.app')

@section('title', 'Laporan Sesi')
@section('page_title', 'Laporan Buka & Tutup Sesi')

@section('content')
<div class="space-y-6">
    <!-- Filters Card -->
    <div class="card bg-base-100 border border-base-200 shadow-sm p-6">
        <h3 class="text-sm font-bold text-base-content mb-4">Filter Tanggal Laporan</h3>
        
        <form action="{{ route('reports.sessions') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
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

            <!-- Filter Buttons -->
            <div class="flex items-end gap-2 pt-2 sm:pt-0">
                <button type="submit" class="btn btn-primary btn-sm flex-1">
                    <i class="fa-solid fa-filter"></i> Terapkan
                </button>
            </div>
        </form>
    </div>

    <!-- Data List Table -->
    <div class="card bg-base-100 border border-base-200 shadow-sm overflow-hidden flex flex-col">
        <div class="p-6 border-b border-base-200">
            <h3 class="text-sm font-bold text-base-content">Riwayat Sesi</h3>
            <p class="text-xs text-base-content/60">Menampilkan rekaman aktivitas buka dan tutup sesi setiap harinya beserta total uang aktual di laci.</p>
        </div>

        <!-- Table View -->
        <div class="overflow-x-auto">
            <table id="cashier-sessions-table" class="table table-zebra table-sm w-full table-mobile-card">
                <thead>
                    <tr>
                        <th>Waktu Buka / Tutup</th>
                        <th>Terapis</th>
                        <th class="text-right">Modal Awal</th>
                        <th class="text-right">Ekspektasi (Sistem)</th>
                        <th class="text-right">Aktual Uang Fisik</th>
                        <th class="text-right">Selisih</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sessions as $session)
                        <tr>
                            <td data-label="Waktu">
                                <div class="font-bold text-base-content">{{ $session->opened_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</div>
                                <div class="text-[10px] text-base-content/60 mt-1">
                                    {{ $session->closed_at ? 'Tutup: ' . $session->closed_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB' : 'Belum Ditutup' }}
                                </div>
                            </td>
                            <td data-label="Terapis" class="font-bold">
                                @php
                                    $therapistNames = $session->transactions->flatMap(fn($t) => $t->items->flatMap(fn($item) => $item->therapists->pluck('name')))->filter()->unique()->values();
                                @endphp
                                @if($therapistNames->count() > 0)
                                    @foreach($therapistNames as $tName)
                                        <span class="badge badge-secondary badge-outline text-[10px]">{{ $tName }}</span>
                                    @endforeach
                                @else
                                    <span class="text-base-content/40 text-xs">-</span>
                                @endif
                            </td>
                            <td data-label="Modal" class="text-right">Rp {{ number_format($session->opening_amount, 0, ',', '.') }}</td>
                            
                            @if($session->status === 'closed')
                                <td data-label="Ekspektasi" class="text-right text-info font-bold">Rp {{ number_format($session->system_closing_amount, 0, ',', '.') }}</td>
                                <td data-label="Aktual" class="text-right text-success font-black">Rp {{ number_format($session->closing_amount, 0, ',', '.') }}</td>
                                
                                @php
                                    $diff = $session->closing_amount - $session->system_closing_amount;
                                @endphp
                                <td class="text-right font-extrabold {{ $diff < 0 ? 'text-error' : ($diff > 0 ? 'text-success' : 'text-base-content/40') }}">
                                    {{ $diff < 0 ? '-' : ($diff > 0 ? '+' : '') }}Rp {{ number_format(abs($diff), 0, ',', '.') }}
                                </td>
                            @else
                                <td class="text-right text-base-content/40">-</td>
                                <td class="text-right text-base-content/40">-</td>
                                <td class="text-right text-base-content/40">-</td>
                            @endif
 
                            <td class="text-center">
                                @if($session->status === 'open')
                                    <span class="badge badge-warning badge-sm font-bold uppercase">Open</span>
                                @else
                                    <span class="badge badge-neutral badge-sm font-bold uppercase">Closed</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <a href="{{ route('reports.sessions.detail', $session->id) }}" class="btn btn-xs btn-outline btn-primary">
                                    <i class="fa-solid fa-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-base-content/50">
                                <i class="fa-solid fa-clock-rotate-left text-3xl mb-2.5"></i>
                                <p class="text-sm font-bold">Belum Ada Data Sesi</p>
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
        const dataTable = new simpleDatatables.DataTable("#cashier-sessions-table", {
            searchable: true,
            perPage: 10,
            labels: {
                placeholder: "Cari terapis, status...",
                perPage: "data per halaman",
                noRows: "Tidak ada sesi ditemukan",
                info: "Menampilkan {start} sampai {end} dari {rows} sesi",
            }
        });
    });
</script>
@endsection
