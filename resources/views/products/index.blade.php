@extends('layouts.app')

@section('title', 'Kelola Produk')
@section('page_title', 'Kelola Produk Barang')

@section('content')
    <div class="space-y-6" x-data="productCRUD()">
        <!-- Top Action Card -->
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-6 flex-row flex-wrap justify-between items-center gap-4">
                <div>
                    <h3 class="card-title text-base-content">Daftar Produk Barang</h3>
                    <p class="text-sm text-base-content/60 mt-1">Kelola data SKU, barcode, stok, harga, dan kategori produk
                        bisnis Anda.</p>
                </div>
                @if (Auth::user()->hasPermission('products.create'))
                    <button type="button" @click="openCreateModal()" class="btn btn-primary shadow-sm">
                        <i class="fa-solid fa-plus"></i> Tambah Produk
                    </button>
                @endif
            </div>
        </div>

        <!-- Table Card -->
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-0">
                <!-- Search & Filter Bar -->
                <div class="p-6 border-b border-base-200 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <!-- Category filter dropdown -->
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="text-sm font-bold text-base-content/60">Kategori:</label>
                        <select id="category-filter-select" class="select select-bordered select-sm">
                            <option value="all">Semua Kategori</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Table View -->
                <div class="overflow-x-auto">
                    <table id="products-table" class="table table-zebra w-full table-mobile-card">
                        <thead class="bg-base-200 text-base-content/70">
                            <tr>
                                <th>Produk</th>
                                <th>Tipe</th>
                                <th>SKU / Barcode</th>
                                <th>Kategori</th>
                                <th>Harga Beli</th>
                                <th>Harga Jual</th>
                                <th>Stok</th>
                                @if (Auth::user()->hasAnyPermission(['products.edit', 'products.delete']))
                                    <th class="text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $prod)
                                <tr class="{{ $prod->type !== 'treatment' && $prod->stock <= 5 ? 'bg-warning/10 hover:bg-warning/20' : '' }}">
                                    <!-- Product Name -->
                                    <td data-label="Produk">
                                        <div class="flex items-center gap-3">
                                            <div class="avatar placeholder">
                                                <div class="bg-base-200 text-base-content/50 rounded-lg w-12 h-12 border border-base-300 flex items-center justify-center">
                                                    @if($prod->image)
                                                        <img src="/storage/{{ $prod->image }}" alt="{{ $prod->name }}"
                                                            class="w-full h-full object-cover rounded-lg">
                                                    @else
                                                        <i class="fa-solid {{ $prod->type === 'treatment' ? 'fa-spa' : 'fa-box' }} text-lg"></i>
                                                    @endif
                                                </div>
                                            </div>
                                            <div>
                                                <div class="font-bold text-base-content">{{ $prod->name }}</div>
                                                <div class="text-xs text-base-content/60 truncate max-w-[200px]">
                                                    {{ $prod->description ?? 'Tidak ada deskripsi' }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <!-- Type -->
                                    <td data-label="Tipe">
                                        @if($prod->type === 'treatment')
                                            <div class="badge badge-secondary badge-outline font-bold text-xs whitespace-nowrap">
                                                <i class="fa-solid fa-spa mr-1"></i> Treatment
                                            </div>
                                        @else
                                            <div class="badge badge-success badge-outline font-bold text-xs whitespace-nowrap">
                                                <i class="fa-solid fa-box mr-1"></i> Produk
                                            </div>
                                        @endif
                                    </td>
                                    <!-- SKU / Barcode -->
                                    <td data-label="SKU / Barcode">
                                        <div class="badge badge-ghost badge-sm font-mono font-bold whitespace-nowrap">{{ $prod->sku }}</div>
                                        <div class="text-[10px] text-base-content/50 block mt-1 font-mono">
                                            BC: {{ $prod->barcode ?? '-' }}
                                        </div>
                                    </td>
                                    <!-- Category -->
                                    <td data-label="Kategori">
                                        <span class="text-base-content/70 font-semibold">{{ $prod->category->name ?? '-' }}</span>
                                    </td>
                                    <!-- Purchase Price -->
                                    <td data-label="Harga Beli" class="text-base-content/70 font-semibold whitespace-nowrap">Rp {{ number_format($prod->purchase_price, 0, ',', '.') }}</td>
                                    <!-- Price -->
                                    <td data-label="Harga Jual" class="text-success font-extrabold whitespace-nowrap">Rp {{ number_format($prod->price, 0, ',', '.') }}</td>
                                    <!-- Stock -->
                                    <td data-label="Stok">
                                        @if($prod->type === 'treatment')
                                            <span class="text-base-content/50 text-sm">-</span>
                                        @else
                                            <div class="badge font-bold whitespace-nowrap {{ $prod->stock <= 5 ? 'badge-warning' : 'badge-success badge-outline' }}">
                                                {{ $prod->stock }} pcs
                                            </div>
                                        @endif
                                    </td>
                                    <!-- Actions -->
                                    @if (Auth::user()->hasAnyPermission(['products.edit', 'products.delete']))
                                        <td data-label="Aksi" class="text-right space-x-1">
                                        @if (Auth::user()->hasPermission('products.edit'))
                                            <button type="button" @click="openEditModal({{ Js::from($prod) }})"
                                                class="btn btn-info btn-sm btn-square" title="Edit">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                        @endif
                                        @if (Auth::user()->hasPermission('products.delete'))
                                            <button type="button" @click="submitDelete({{ $prod->id }})"
                                                class="btn btn-error btn-sm btn-square" title="Hapus">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        @endif
                                        <form action="{{ route('products.destroy', $prod->id) }}" method="POST"
                                            id="delete-form-{{ $prod->id }}" class="hidden">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Create/Edit Modals (DaisyUI + Alpine.js) -->
        <div class="modal" :class="{ 'modal-open': modalOpen }">
            <div class="modal-box w-11/12 max-w-2xl max-h-[90vh] overflow-hidden flex flex-col p-0">
                <div class="flex justify-between items-center p-6 border-b border-base-200">
                    <h3 class="font-bold text-lg" x-text="editMode ? 'Edit Produk' : 'Tambah Produk Baru'"></h3>
                    <button type="button" @click="modalOpen = false" class="btn btn-sm btn-circle btn-ghost">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <!-- Form -->
                <form :action="editMode ? '{{ route('products.index') }}/' + form.id : '{{ route('products.store') }}'"
                    method="POST" enctype="multipart/form-data" class="p-6 overflow-y-auto space-y-4">
                    @csrf
                    <template x-if="editMode">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="form-control w-full">
                            <label class="label">
                                <span class="label-text font-bold">Tipe Item</span>
                            </label>
                            <select id="type" name="type" x-model="form.type" required
                                class="select select-bordered w-full">
                                <option value="product">Produk (Barang Fisik)</option>
                                <option value="treatment">Treatment (Jasa/Perawatan)</option>
                            </select>
                            <label class="label">
                                <span class="label-text-alt text-base-content/50">
                                    <template x-if="form.type === 'treatment'">
                                        <span>Treatment tidak memiliki stok dan tidak dikurangi saat penjualan.</span>
                                    </template>
                                    <template x-if="form.type !== 'treatment'">
                                        <span>Produk fisik akan dikurangi stoknya saat terjual.</span>
                                    </template>
                                </span>
                            </label>
                        </div>

                        <div class="form-control w-full">
                            <label class="label">
                                <span class="label-text font-bold">Kategori</span>
                            </label>
                            <select id="category_id" name="category_id" x-model="form.category_id" required
                                class="select select-bordered w-full">
                                <option value="" disabled>-- Pilih Kategori --</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-control w-full">
                        <label class="label">
                            <span class="label-text font-bold">Nama</span>
                        </label>
                        <input type="text" id="name" name="name" x-model="form.name" required
                            class="input input-bordered w-full"
                            :placeholder="form.type === 'treatment' ? 'Contoh: Facial Treatment Basic' : 'Contoh: Aqua 600ml'">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="form-control w-full">
                            <label class="label">
                                <span class="label-text font-bold">SKU (Stock Keeping Unit)</span>
                            </label>
                            <input type="text" id="sku" name="sku" x-model="form.sku"
                                class="input input-bordered w-full font-mono" placeholder="Kosongkan untuk auto-generate">
                        </div>

                        <div class="form-control w-full">
                            <label class="label">
                                <span class="label-text font-bold">Barcode EAN-13 (Opsional)</span>
                            </label>
                            <input type="text" id="barcode" name="barcode" x-model="form.barcode"
                                class="input input-bordered w-full font-mono" placeholder="Contoh: 899000123456">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="form-control w-full">
                            <label class="label">
                                <span class="label-text font-bold">Harga Beli (Rp)</span>
                            </label>
                            <input type="text" id="purchase_price_display" required inputmode="numeric" :value="formatNumber(form.purchase_price)"
                                @input="form.purchase_price = parseInt($event.target.value.replace(/\D/g, '')) || 0"
                                class="input input-bordered w-full font-bold"
                                placeholder="Modal awal">
                            <input type="hidden" name="purchase_price" :value="form.purchase_price">
                        </div>

                        <div class="form-control w-full">
                            <label class="label">
                                <span class="label-text font-bold">Harga Jual (Rp)</span>
                            </label>
                            <input type="text" id="price_display" required inputmode="numeric" :value="formatNumber(form.price)"
                                @input="form.price = parseInt($event.target.value.replace(/\D/g, '')) || 0"
                                class="input input-bordered w-full font-bold"
                                placeholder="Harga satuan">
                            <input type="hidden" name="price" :value="form.price">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="form-control w-full" x-show="form.type !== 'treatment'">
                            <label class="label">
                                <span class="label-text font-bold">Jumlah Stok</span>
                            </label>
                            <input type="number" id="stock" name="stock" x-model.number="form.stock"
                                :required="form.type !== 'treatment'"
                                min="0" class="input input-bordered w-full" placeholder="Jumlah barang">
                        </div>
                    </div>

                    <div class="form-control w-full">
                        <label class="label">
                            <span class="label-text font-bold">Deskripsi Produk (Opsional)</span>
                        </label>
                        <textarea id="description" name="description" x-model="form.description" rows="3"
                            class="textarea textarea-bordered w-full" placeholder="Deskripsi singkat produk..."></textarea>
                    </div>

                    <!-- Image Upload -->
                    <div class="form-control w-full">
                        <label class="label">
                            <span class="label-text font-bold">Gambar Produk (Opsional)</span>
                        </label>

                        <!-- Current image preview (edit mode) -->
                        <div x-show="editMode && form.image && !removeImage" class="mb-3">
                            <div class="indicator">
                                <button type="button" @click="toggleRemoveImage()"
                                    class="indicator-item badge badge-error cursor-pointer font-bold text-[10px] hover:bg-red-600">
                                    <i class="fa-solid fa-xmark mr-1"></i> Hapus
                                </button>
                                <img :src="'/storage/' + form.image" alt="Preview"
                                    class="w-24 h-24 object-cover rounded-xl border border-base-300 shadow-sm">
                            </div>
                        </div>

                        <!-- Image removed notice -->
                        <div x-show="editMode && form.image && removeImage" class="mb-3">
                            <div class="flex items-center gap-3 p-3 bg-error/10 border border-error/30 rounded-xl">
                                <i class="fa-solid fa-image-slash text-error text-lg"></i>
                                <div class="flex-1">
                                    <span class="text-sm font-bold text-error">Gambar akan dihapus</span>
                                    <p class="text-xs text-error/70">Klik "Simpan Perubahan" untuk menghapus gambar.</p>
                                </div>
                                <button type="button" @click="toggleRemoveImage()"
                                    class="btn btn-ghost btn-xs text-base-content/60">
                                    <i class="fa-solid fa-undo"></i> Batalkan
                                </button>
                            </div>
                            <input type="hidden" name="remove_image" value="1" :disabled="!removeImage">
                        </div>

                        <!-- File upload area -->
                        <input type="file" id="image" name="image"
                            accept="image/jpeg,image/jpg,image/png,image/webp"
                            @change="previewImage($event); if(removeImage) removeImage = false;"
                            class="file-input file-input-bordered w-full" />
                        <label class="label">
                            <span class="label-text-alt text-base-content/50">Format: JPG, PNG, WEBP. Maks: 2MB</span>
                        </label>

                        <!-- New image preview -->
                        <div x-show="imagePreview" class="mt-3">
                            <div class="indicator">
                                <img :src="imagePreview" alt="Preview"
                                    class="w-24 h-24 object-cover rounded-xl border border-success shadow-sm">
                            </div>
                        </div>
                    </div>

                    <div class="modal-action border-t border-base-200 pt-4 mt-6">
                        <button type="button" @click="modalOpen = false" class="btn">Batal</button>
                        <button type="submit" class="btn btn-primary"
                            x-text="editMode ? 'Simpan Perubahan' : 'Tambah Produk'"></button>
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
        function productCRUD() {
            return {
                modalOpen: false,
                editMode: false,
                imagePreview: null,
                removeImage: false,

                form: {
                    id: '',
                    category_id: '',
                    type: 'product',
                    name: '',
                    sku: '',
                    barcode: '',
                    purchase_price: 0,
                    price: 0,
                    stock: 0,
                    description: '',
                    image: null
                },

                openCreateModal() {
                    this.editMode = false;
                    this.imagePreview = null;
                    this.removeImage = false;
                    this.form = {
                        id: '',
                        category_id: '',
                        type: 'product',
                        name: '',
                        sku: '',
                        barcode: '',
                        purchase_price: '',
                        price: '',
                        stock: '',
                        description: '',
                        image: null
                    };
                    this.modalOpen = true;
                },

                openEditModal(prod) {
                    this.editMode = true;
                    this.imagePreview = null;
                    this.removeImage = false;
                    this.form = {
                        id: prod.id,
                        category_id: prod.category_id,
                        type: prod.type || 'product',
                        name: prod.name,
                        sku: prod.sku,
                        barcode: prod.barcode || '',
                        purchase_price: Math.round(parseFloat(prod.purchase_price)) || 0,
                        price: Math.round(parseFloat(prod.price)) || 0,
                        stock: prod.stock,
                        description: prod.description || '',
                        image: prod.image || null
                    };
                    this.modalOpen = true;
                },

                toggleRemoveImage() {
                    this.removeImage = !this.removeImage;
                    if (this.removeImage) {
                        this.imagePreview = null;
                        const fileInput = document.getElementById('image');
                        if (fileInput) fileInput.value = '';
                    }
                },

                previewImage(event) {
                    const file = event.target.files[0];
                    if (file) {
                        this.imagePreview = URL.createObjectURL(file);
                        this.removeImage = false;
                    } else {
                        this.imagePreview = null;
                    }
                },

                submitDelete(id) {
                    Swal.fire({
                        title: 'Apakah Anda yakin?',
                        text: 'Produk ini akan dihapus secara permanen!',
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
                },

                formatRupiah(value) {
                    return 'Rp ' + Number(value).toLocaleString('id-ID', {
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 0
                    });
                },

                formatNumber(value) {
                    if (value === null || value === undefined || value === '') return '';
                    const integerPart = value.toString().split('.')[0];
                    const num = parseInt(integerPart.replace(/\D/g, '')) || 0;
                    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
                }
            };
        }

        document.addEventListener('DOMContentLoaded', function() {
            const dataTable = new simpleDatatables.DataTable("#products-table", {
                searchable: true,
                perPage: 10,
                labels: {
                    placeholder: "Cari produk...",
                    perPage: "data per halaman",
                    noRows: "Tidak ada produk ditemukan",
                    info: "Menampilkan {start} sampai {end} dari {rows} produk",
                }
            });

            // Handle Category Filter programmatically via DataTable search API
            const categorySelect = document.getElementById('category-filter-select');
            if (categorySelect) {
                categorySelect.addEventListener('change', function(e) {
                    const selectedValue = e.target.value;
                    if (selectedValue === 'all') {
                        dataTable.search('');
                    } else {
                        const selectedText = e.target.options[e.target.selectedIndex].text;
                        dataTable.search(selectedText);
                    }
                });
            }
        });
    </script>
@endsection
