@extends('layouts.app')

@section('title', 'Kelola Kategori')
@section('page_title', 'Kelola Kategori Produk')

@section('content')
<div class="space-y-6" x-data="{ 
    modalOpen: false, 
    editMode: false,
    catId: '',
    catName: '',
    catCommission: 10,
    
    openCreateModal() {
        this.editMode = false;
        this.catId = '';
        this.catName = '';
        this.catCommission = 10;
        this.modalOpen = true;
    },
    
    openEditModal(id, name, commission) {
        this.editMode = true;
        this.catId = id;
        this.catName = name;
        this.catCommission = commission;
        this.modalOpen = true;
    },
    
    submitDelete(id) {
        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: 'Kategori ini akan dihapus secara permanen!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-form-' + id).submit();
            }
        });
    }
}">
    <!-- Top Action Card -->
    <div class="card bg-base-100 border border-base-200 shadow-sm">
        <div class="card-body p-6 flex-row flex-wrap justify-between items-center gap-4">
            <div>
                <h3 class="card-title text-base-content">Kategori Barang</h3>
                <p class="text-sm text-base-content/60">Kelompokkan produk Anda untuk mempermudah pencarian dan filter di kasir.</p>
            </div>
            @if (Auth::user()->hasPermission('categories.create'))
                <button type="button" @click="openCreateModal()" class="btn btn-primary shadow-sm">
                    <i class="fa-solid fa-plus"></i> Tambah Kategori
                </button>
            @endif
        </div>
    </div>

    <!-- Table Card -->
    <div class="card bg-base-100 border border-base-200 shadow-sm">
        <div class="card-body p-0">
            <!-- Table View -->
            <div class="overflow-x-auto">
                <table id="categories-table" class="table table-zebra w-full table-mobile-card">
                    <thead class="bg-base-200 text-base-content/70">
                        <tr>
                            <th>No</th>
                            <th>Nama Kategori</th>
                            <th>Slug</th>
                            <th>Jumlah Produk</th>
                            <th>Komisi Terapis</th>
                            @if (Auth::user()->hasAnyPermission(['categories.edit', 'categories.delete']))
                                <th class="text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @php $no = 1; @endphp
                        @forelse($categories as $cat)
                            <tr>
                                <td data-label="No" class="text-base-content/60">{{ $no++ }}</td>
                                <td data-label="Nama" class="font-bold text-base">{{ $cat->name }}</td>
                                <td data-label="Slug" class="font-mono text-xs opacity-70">{{ $cat->slug }}</td>
                                <td data-label="Jumlah Produk">
                                    <div class="badge badge-success badge-outline font-bold">
                                        {{ $cat->products_count }} Produk
                                    </div>
                                </td>
                                <td data-label="Komisi">
                                    <div class="badge badge-warning badge-outline font-bold">
                                        {{ number_format($cat->commission_percent, 0, ',', '.') }}%
                                    </div>
                                </td>
                                @if (Auth::user()->hasAnyPermission(['categories.edit', 'categories.delete']))
                                    <td data-label="Aksi" class="text-right space-x-1">
                                    @if (Auth::user()->hasPermission('categories.edit'))
                                        <button type="button" @click="openEditModal({{ $cat->id }}, '{{ addslashes($cat->name) }}', {{ $cat->commission_percent }})"
                                            class="btn btn-info btn-sm btn-square" title="Edit">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                    @endif
                                    @if (Auth::user()->hasPermission('categories.delete'))
                                        <button type="button" @click="submitDelete({{ $cat->id }})"
                                            class="btn btn-error btn-sm btn-square" title="Hapus">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    @endif
                                    <form action="{{ route('categories.destroy', $cat->id) }}" method="POST" id="delete-form-{{ $cat->id }}" class="hidden">
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-12 text-base-content/50">
                                    <i class="fa-solid fa-tags text-4xl mb-3 opacity-30"></i>
                                    <p class="text-base font-bold">Belum Ada Kategori</p>
                                    <p class="text-sm">Silakan tambahkan kategori baru terlebih dahulu.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Create/Edit Modal (DaisyUI + Alpine.js) -->
    <div class="modal" :class="{ 'modal-open': modalOpen }">
        <div class="modal-box">
            <h3 class="font-bold text-lg" x-text="editMode ? 'Edit Kategori' : 'Tambah Kategori Baru'"></h3>
            <p class="py-4 text-sm text-base-content/70">Silakan masukkan nama kategori yang sesuai untuk produk-produk Anda.</p>
            
            <form :action="editMode ? '{{ route('categories.index') }}/' + catId : '{{ route('categories.store') }}'" method="POST">
                @csrf
                <template x-if="editMode">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="form-control w-full">
                    <label class="label">
                        <span class="label-text font-bold">Nama Kategori</span>
                    </label>
                    <input type="text" id="name" name="name" x-model="catName" required 
                        class="input input-bordered w-full"
                        placeholder="Contoh: Makanan Instan, Aksesoris, dll">
                </div>

                <div class="form-control w-full mt-4">
                    <label class="label">
                        <span class="label-text font-bold">Komisi Terapis (%)</span>
                    </label>
                    <input type="number" id="commission_percent" name="commission_percent" x-model.number="catCommission" min="0" max="100" step="0.5"
                        class="input input-bordered w-full"
                        placeholder="Contoh: 10 untuk komisi 10%">
                    <label class="label">
                        <span class="label-text-alt text-base-content/50">Persentase komisi terapis dari subtotal penjualan kategori ini. Jika satu item ditangani lebih dari satu terapis, komisi dibagi rata.</span>
                    </label>
                </div>

                <div class="modal-action">
                    <button type="button" @click="modalOpen = false" class="btn">Batal</button>
                    <button type="submit" class="btn btn-primary" x-text="editMode ? 'Simpan Perubahan' : 'Tambah Kategori'"></button>
                </div>
            </form>
        </div>
        <form method="dialog" class="modal-backdrop">
            <button @click="modalOpen = false">close</button>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const dataTable = new simpleDatatables.DataTable("#categories-table", {
            searchable: true,
            perPage: 10,
            labels: {
                placeholder: "Cari kategori...",
                perPage: "data per halaman",
                noRows: "Tidak ada kategori ditemukan",
                info: "Menampilkan {start} sampai {end} dari {rows} kategori",
            }
        });
    });
</script>
@endsection
