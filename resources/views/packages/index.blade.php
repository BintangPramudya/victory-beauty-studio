@extends('layouts.app')

@section('title', 'Kelola Paket Produk')
@section('page_title', 'Kelola Paket Produk')

@section('content')
<div class="space-y-6">
    <!-- Top Action Card -->
    <div class="card bg-base-100 border border-base-200 shadow-sm">
        <div class="card-body p-6 flex-row flex-wrap justify-between items-center gap-4">
            <div>
                <h3 class="card-title text-base-content">Daftar Paket Produk</h3>
                <p class="text-sm text-base-content/60 mt-1">Kelola paket bundling produk dengan harga khusus untuk penjualan.</p>
            </div>
            @if (Auth::user()->hasPermission('packages.create'))
                <a href="{{ route('packages.create') }}" class="btn btn-primary shadow-sm">
                    <i class="fa-solid fa-plus"></i> Tambah Paket
                </a>
            @endif
        </div>
    </div>

    <!-- Table Card -->
    <div class="card bg-base-100 border border-base-200 shadow-sm">
        <div class="card-body p-0">
            <div class="overflow-x-auto">
                <table id="packages-table" class="table table-zebra w-full table-mobile-card">
                    <thead class="bg-base-200 text-base-content/70">
                        <tr>
                            <th class="w-28">Kode</th>
                            <th>Nama Paket</th>
                            <th>Harga</th>
                            <th>Produk Default</th>
                            <th class="w-24">Status</th>
                            @if (Auth::user()->hasAnyPermission(['packages.edit', 'packages.delete']))
                                <th class="text-right w-28">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($packages as $package)
                            <tr>
                                <td data-label="Kode">
                                    <span class="badge badge-ghost font-mono font-bold text-xs">{{ $package->kode_paket }}</span>
                                </td>
                                <td data-label="Nama Paket">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-primary/10 flex items-center justify-center flex-shrink-0">
                                            <i class="fa-solid fa-boxes-packing text-sm text-primary"></i>
                                        </div>
                                        <div>
                                            <div class="font-bold text-sm">{{ $package->nama_paket }}</div>
                                            @if($package->deskripsi)
                                                <div class="text-xs text-base-content/50 truncate max-w-[250px]">{{ $package->deskripsi }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Harga">
                                    <span class="font-extrabold text-success text-sm">Rp {{ number_format($package->harga_paket, 0, ',', '.') }}</span>
                                </td>
                                <td data-label="Produk Default">
                                    <div class="flex flex-wrap gap-1 max-w-[250px]">
                                        @forelse($package->packageProducts as $pp)
                                            @if($pp->product)
                                                <span class="badge badge-outline badge-xs" title="{{ $pp->product->name }} (x{{ $pp->quantity }})">
                                                    {{ $pp->product->name }} @if($pp->quantity > 1) x{{ $pp->quantity }} @endif
                                                </span>
                                            @endif
                                        @empty
                                            <span class="text-xs text-base-content/40 italic">-</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td data-label="Status">
                                    @if($package->status == 'aktif')
                                        <span class="badge badge-success badge-sm gap-1">
                                            <i class="fa-solid fa-circle text-[6px]"></i> Aktif
                                        </span>
                                    @else
                                        <span class="badge badge-ghost badge-sm gap-1 text-base-content/50">
                                            <i class="fa-solid fa-circle text-[6px]"></i> Nonaktif
                                        </span>
                                    @endif
                                </td>
                                @if (Auth::user()->hasAnyPermission(['packages.edit', 'packages.delete']))
                                    <td data-label="Aksi" class="text-right space-x-1">
                                    @if (Auth::user()->hasPermission('packages.edit'))
                                        <a href="{{ route('packages.edit', $package->id) }}" class="btn btn-info btn-sm btn-square" title="Edit">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                    @endif
                                    @if (Auth::user()->hasPermission('packages.delete'))
                                        <button type="button" onclick="submitDelete({{ $package->id }}, '{{ addslashes($package->nama_paket) }}')" class="btn btn-error btn-sm btn-square" title="Hapus">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    @endif
                                    <form action="{{ route('packages.destroy', $package->id) }}" method="POST" id="delete-form-{{ $package->id }}" class="hidden">
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-16">
                                    <div class="flex flex-col items-center text-base-content/40">
                                        <div class="w-20 h-20 rounded-2xl bg-base-200 flex items-center justify-center mb-4">
                                            <i class="fa-solid fa-boxes-packing text-3xl"></i>
                                        </div>
                                        <p class="text-base font-bold mb-1">Belum Ada Paket</p>
                                        <p class="text-sm mb-4">Buat paket bundling produk untuk menarik lebih banyak penjualan.</p>
                                        @if (Auth::user()->hasPermission('packages.create'))
                                            <a href="{{ route('packages.create') }}" class="btn btn-primary btn-sm gap-2">
                                                <i class="fa-solid fa-plus"></i> Buat Paket Pertama
                                            </a>
                                        @endif
                                    </div>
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
        const dataTable = new simpleDatatables.DataTable("#packages-table", {
            searchable: true,
            perPage: 10,
            labels: {
                placeholder: "Cari paket...",
                perPage: "data per halaman",
                noRows: "Tidak ada paket ditemukan",
                info: "Menampilkan {start} sampai {end} dari {rows} paket",
            }
        });
    });

    function submitDelete(id, name) {
        Swal.fire({
            title: 'Hapus Paket?',
            html: 'Paket <strong>"' + name + '"</strong> akan dihapus permanen beserta semua produk di dalamnya.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
            customClass: {
                popup: 'swal2-popup-custom'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-form-' + id).submit();
            }
        });
    }
</script>
@endsection
