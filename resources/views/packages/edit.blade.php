@extends('layouts.app')

@section('title', 'Edit Paket Produk')
@section('page_title', 'Edit Paket Produk')

@section('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css"
        rel="stylesheet" />
    <style>
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 38px;
            border-color: hsl(var(--bc) / 0.2);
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

        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            padding-left: 12px;
            padding-top: 4px;
        }

        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button {
            opacity: 1;
        }
    </style>
@endsection

@section('content')
    <div class="max-w-7xl mx-auto space-y-6" x-data="packageForm()" x-init="initSelect2()" x-cloak>

        <!-- Back Button -->
        <a href="{{ route('packages.index') }}" class="btn btn-ghost btn-sm gap-2">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar Paket
        </a>

        <form action="{{ route('packages.update', $package->id) }}" method="POST">
            @csrf
            @method('PUT')

            <!-- Info Paket Card -->
            <div class="card bg-base-100 shadow-sm border border-base-200 mb-6">
                <div class="card-body p-5">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-primary/10 flex items-center justify-center flex-shrink-0">
                            <i class="fa-solid fa-boxes-packing text-primary text-sm"></i>
                        </div>
                        <div>
                            <h3 class="card-title text-base-content text-sm">Informasi Paket</h3>
                            <p class="text-[11px] text-base-content/50">Perbarui detail dasar paket bundling produk.</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="form-control">
                                <p class="font-bold text-xs mb-2">Kode Paket <span class="text-error">*</span></p>
                                <input type="text" name="kode_paket" required class="input input-bordered w-full"
                                    placeholder="cth: PKT-001" value="{{ old('kode_paket', $package->kode_paket) }}">
                            </div>
                            <div class="form-control">
                                <p class="font-bold text-xs mb-2">Nama Paket <span class="text-error">*</span></p>
                                <input type="text" name="nama_paket" required class="input input-bordered w-full"
                                    placeholder="cth: Paket Perawatan Wajah"
                                    value="{{ old('nama_paket', $package->nama_paket) }}">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="form-control">
                                <p class="font-bold text-xs mb-2">Harga Paket (Rp) <span class="text-error">*</span></p>
                                <label class="input input-bordered flex items-center gap-2 w-full">
                                    <span class="text-base-content/50 font-bold text-sm">Rp</span>
                                    <input type="text" required min="0" inputmode="numeric"
                                        class="grow font-bold w-full" placeholder="0"
                                        :value="formatNumber(hargaPaket)"
                                        @input="hargaPaket = parseInt($event.target.value.replace(/\D/g, '')) || 0">
                                </label>
                                <input type="hidden" name="harga_paket" :value="hargaPaket">
                            </div>
                            <div class="form-control">
                                <p class="font-bold text-xs mb-2">Status <span class="text-error">*</span></p>
                                <select name="status" required class="select select-bordered w-full">
                                    <option value="aktif"
                                        {{ old('status', $package->status) == 'aktif' ? 'selected' : '' }}>Aktif</option>
                                    <option value="nonaktif"
                                        {{ old('status', $package->status) == 'nonaktif' ? 'selected' : '' }}>Nonaktif
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="form-control">
                            <p class="font-bold text-xs mb-2">Deskripsi</p>
                            <textarea name="deskripsi" class="textarea textarea-bordered h-20 w-full"
                                placeholder="Deskripsi singkat tentang paket ini...">{{ old('deskripsi', $package->deskripsi) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Produk Paket Card -->
            <div class="card bg-base-100 shadow-sm border border-base-200 mb-6">
                <div class="card-body p-5">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4">
                        <div class="flex items-center gap-3">
                            <div
                                class="w-10 h-10 rounded-xl bg-secondary/10 flex items-center justify-center flex-shrink-0">
                                <i class="fa-solid fa-cubes text-secondary"></i>
                            </div>
                            <div>
                                <h3 class="card-title text-base-content text-base">Produk dalam Paket</h3>
                                <p class="text-xs text-base-content/50">Pilih produk dari dropdown lalu klik Tambah.</p>
                            </div>
                        </div>
                        <div class="badge badge-lg badge-primary gap-1">
                            <i class="fa-solid fa-box text-xs"></i>
                            <span x-text="items.length"></span> Produk
                        </div>
                    </div>

                    <!-- Select2 Product Picker -->
                    <div class="mb-5">
                        <label class="label pb-1">
                            <span class="label-text font-bold text-sm">Pilih Produk</span>
                        </label>
                        <div class="flex gap-2">
                            <div class="flex-1">
                                <select id="product-select" class="form-select w-full">
                                    <option value="">-- Cari & pilih produk --</option>
                                    @foreach ($products as $prod)
                                        <option value="{{ $prod->id }}" data-name="{{ $prod->name }}"
                                            data-sku="{{ $prod->sku }}" data-price="{{ $prod->price }}"
                                            data-stock="{{ $prod->stock }}">
                                            {{ $prod->name }} ({{ $prod->sku }}) - Rp
                                            {{ number_format($prod->price, 0, ',', '.') }} - Stok: {{ $prod->stock }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            {{-- <button type="button" @click="addSelectedProduct()" class="btn btn-primary btn-sm gap-2 whitespace-nowrap">
                            <i class="fa-solid fa-plus"></i> Tambah
                        </button> --}}
                        </div>
                    </div>

                    <!-- Selected Products Table -->
                    <div class="overflow-x-auto rounded-xl border border-base-200">
                        <table class="table table-sm w-full table-mobile-card">
                            <thead class="bg-base-200 text-base-content/70">
                                <tr>
                                    <th class="w-10">#</th>
                                    <th>Nama Produk</th>
                                    <th class="w-24 text-right">Harga</th>
                                    <th class="w-32 text-center">Qty</th>
                                    <th class="w-28 text-right">Subtotal</th>
                                    <th class="w-10"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(item, index) in items" :key="'item-' + index + '-' + item.id">
                                    <tr class="hover bg-base-50">
                                        <td data-label="#">
                                            <span class="text-base-content/40 font-mono text-xs" x-text="index + 1"></span>
                                        </td>
                                        <td data-label="Nama Produk">
                                            <div class="flex items-center gap-2">
                                                <div
                                                    class="w-8 h-8 rounded-lg bg-primary/10 flex items-center justify-center flex-shrink-0">
                                                    <i class="fa-solid fa-box text-xs text-primary"></i>
                                                </div>
                                                <div>
                                                    <span class="font-semibold text-sm" x-text="item.name"></span>
                                                    <span class="text-[10px] text-base-content/40 font-mono block"
                                                        x-text="'SKU: ' + item.sku"></span>
                                                </div>
                                            </div>
                                            <input type="hidden" :name="'products[' + index + '][id]'"
                                                :value="item.id">
                                        </td>
                                        <td class="text-sm text-base-content/60 text-right font-mono"
                                            x-text="'Rp ' + formatMoney(item.price)"></td>
                                        <td>
                                            <div class="flex items-center justify-center gap-0.5">
                                                <button type="button" @click="decrementQty(index)"
                                                    class="btn btn-xs btn-square btn-ghost text-base-content/50 hover:text-error">
                                                    <i class="fa-solid fa-minus text-[10px]"></i>
                                                </button>
                                                <input type="number" :name="'products[' + index + '][quantity]'"
                                                    x-model.number="item.quantity" min="1"
                                                    class="input input-bordered input-xs w-14 text-center text-sm font-bold">
                                                <button type="button" @click="incrementQty(index)"
                                                    class="btn btn-xs btn-square btn-ghost text-base-content/50 hover:text-success">
                                                    <i class="fa-solid fa-plus text-[10px]"></i>
                                                </button>
                                            </div>
                                        </td>
                                        <td class="font-bold text-sm text-success text-right font-mono"
                                            x-text="'Rp ' + formatMoney(item.price * item.quantity)"></td>
                                        <td>
                                            <button type="button" @click="removeItem(index)"
                                                class="btn btn-ghost btn-xs btn-square text-error/70 hover:text-error hover:bg-error/10">
                                                <i class="fa-solid fa-trash-can text-xs"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>

                        <!-- Empty State -->
                        <div x-show="items.length === 0" class="py-12 text-center">
                            <div class="flex flex-col items-center text-base-content/40">
                                <div class="w-16 h-16 rounded-2xl bg-base-200 flex items-center justify-center mb-3">
                                    <i class="fa-solid fa-cubes text-2xl"></i>
                                </div>
                                <p class="text-sm font-semibold">Belum ada produk ditambahkan</p>
                                <p class="text-xs mt-1">Pilih produk dari dropdown di atas, lalu klik Tambah.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Summary Footer -->
                    <div x-show="items.length > 0" x-transition class="mt-4 pt-4 border-t border-base-200">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                            <div class="flex items-center gap-2 text-xs text-base-content/50">
                                <i class="fa-solid fa-circle-info"></i>
                                <span>Total nilai produk hanya sebagai referensi, tidak mempengaruhi harga jual
                                    paket.</span>
                            </div>
                            <div class="text-right">
                                <span class="text-[10px] text-base-content/40 uppercase tracking-wider block">Total Nilai
                                    Produk</span>
                                <span class="text-lg font-black text-primary"
                                    x-text="'Rp ' + formatMoney(calculateTotalValue())"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex justify-end gap-3">
                <a href="{{ route('packages.index') }}" class="btn btn-error"><i class="fa-solid fa-times"></i>
                    Batal</a>
                <button type="submit" class="btn btn-primary shadow-sm gap-2" :disabled="items.length === 0">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection

@section('scripts')
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        function packageForm() {
            return {
                items: [],
                hargaPaket: {{ old('harga_paket', (int) $package->harga_paket) }},
                allProducts: @json($products),

                initSelect2() {
                    const self = this;

                    // Load existing package products first
                    const existingProducts = @json($package->packageProducts);
                    if (existingProducts && existingProducts.length > 0) {
                        existingProducts.forEach(ep => {
                            if (ep.product) {
                                self.items.push({
                                    id: ep.product_id,
                                    name: ep.product.name,
                                    sku: ep.product.sku || '',
                                    price: parseFloat(ep.product.price),
                                    quantity: parseInt(ep.quantity) || 1
                                });
                            }
                        });
                    }

                    this.$nextTick(() => {
                        $('#product-select').select2({
                            theme: 'bootstrap-5',
                            width: '100%',
                            placeholder: '-- Cari & pilih produk --',
                            language: {
                                noResults: () => 'Produk tidak ditemukan',
                                searching: () => 'Mencari...'
                            },
                            templateResult: function(data) {
                                if (!data.id) return data.text;
                                const el = data.element;
                                if (!el) return data.text;
                                const name = el.getAttribute('data-name');
                                const sku = el.getAttribute('data-sku');
                                const price = el.getAttribute('data-price');
                                const stock = el.getAttribute('data-stock');
                                const wrapper = document.createElement('div');
                                wrapper.className =
                                    'd-flex justify-content-between align-items-center w-100';
                                wrapper.innerHTML = `
                                <div>
                                    <div class="fw-semibold">${name}</div>
                                    <div class="text-muted" style="font-size:0.75rem">SKU: ${sku} | Stok: ${stock}</div>
                                </div>
                                <div class="text-success fw-bold" style="font-size:0.8rem">Rp ${self.formatMoney(price)}</div>
                            `;
                                return wrapper;
                            },
                            templateSelection: function(data) {
                                if (!data.id) return data.text;
                                const el = data.element;
                                if (!el) return data.text;
                                return el.getAttribute('data-name');
                            }
                        });

                        $('#product-select').on('select2:select', function(e) {
                            const id = parseInt(e.params.data.id);
                            if (id) {
                                self.addProductById(id);
                                $(this).val(null).trigger('change');
                            }
                        });
                    });
                },

                addSelectedProduct() {
                    const val = $('#product-select').val();
                    if (val) {
                        this.addProductById(parseInt(val));
                        $('#product-select').val(null).trigger('change');
                    }
                },

                addProductById(id) {
                    const prod = this.allProducts.find(p => p.id == id);
                    if (!prod) return;

                    const existingIndex = this.items.findIndex(i => i.id == id);
                    if (existingIndex >= 0) {
                        this.items[existingIndex].quantity++;
                    } else {
                        this.items.push({
                            id: prod.id,
                            name: prod.name,
                            sku: prod.sku,
                            price: parseFloat(prod.price),
                            quantity: 1
                        });
                    }
                },

                incrementQty(index) {
                    this.items[index].quantity++;
                },

                decrementQty(index) {
                    if (this.items[index].quantity > 1) {
                        this.items[index].quantity--;
                    }
                },

                removeItem(index) {
                    this.items.splice(index, 1);
                },

                calculateTotalValue() {
                    return this.items.reduce((total, item) => total + (item.price * item.quantity), 0);
                },

                formatMoney(amount) {
                    return new Intl.NumberFormat('id-ID').format(amount);
                },

                formatNumber(value) {
                    if (value === null || value === undefined || value === '') return '';
                    const integerPart = value.toString().split('.')[0];
                    const num = parseInt(integerPart.replace(/\D/g, '')) || 0;
                    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
                }
            }
        }
    </script>
@endsection
