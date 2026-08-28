@extends('layouts.app')

@section('title', 'Buat PO')
@section('page_title', 'Buat Purchase Order Baru')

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
    </style>
@endsection

@section('content')
<div class="max-w-6xl mx-auto" x-data="poForm()">
    <form action="{{ route('purchase-orders.store') }}" method="POST">
        @csrf

        <div class="card bg-base-100 border border-base-200 shadow-sm mb-6">
            <div class="card-body p-6">
                <h3 class="card-title text-base-content mb-4">
                    <i class="fa-solid fa-file-invoice text-primary"></i> Informasi PO
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="form-control w-full">
                        <label class="label"><span class="label-text font-bold">Supplier</span></label>
                        <select name="supplier_id" x-model="supplierId" required class="select select-bordered w-full">
                            <option value="" disabled selected>-- Pilih Supplier --</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}">{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-control w-full">
                        <label class="label"><span class="label-text font-bold">Tanggal PO</span></label>
                        <input type="date" name="order_date" value="{{ date('Y-m-d') }}" required class="input input-bordered w-full">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                    <div class="form-control w-full">
                        <label class="label"><span class="label-text font-bold">Tanggal Ekspektasi</span></label>
                        <input type="date" name="expected_date" class="input input-bordered w-full">
                    </div>
                </div>

                <div class="form-control w-full mt-4">
                    <label class="label"><span class="label-text font-bold">Catatan</span></label>
                    <textarea name="notes" rows="2" class="textarea textarea-bordered w-full" placeholder="Catatan untuk supplier..."></textarea>
                </div>
            </div>
        </div>

        <div class="card bg-base-100 border border-base-200 shadow-sm mb-6">
            <div class="card-body p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="card-title text-base-content">
                        <i class="fa-solid fa-boxes text-primary"></i> Daftar Produk
                    </h3>
                    <button type="button" @click="addItem()" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-plus"></i> Tambah Produk
                    </button>
                </div>

                <template x-if="items.length === 0">
                    <div class="text-center py-8 text-base-content/50">
                        <i class="fa-solid fa-cart-plus text-3xl mb-2 opacity-30"></i>
                        <p class="text-sm font-bold">Belum ada produk</p>
                        <p class="text-xs">Klik "Tambah Produk" untuk menambahkan item ke PO.</p>
                    </div>
                </template>

                <template x-for="(item, index) in items" :key="item.id">
                    <div class="border border-base-200 rounded-box mb-3 overflow-hidden">
                        <div class="flex justify-between items-center bg-base-200/50 px-4 py-2">
                            <span class="text-xs font-bold text-base-content/70">
                                <i class="fa-solid fa-box mr-1"></i> Item #<span x-text="index + 1"></span>
                            </span>
                            <button type="button" @click="removeItem(index)" class="btn btn-ghost btn-xs text-error gap-1">
                                <i class="fa-solid fa-trash-can text-[10px]"></i> Hapus
                            </button>
                        </div>

                        <div class="p-4">
                            <input type="hidden" :name="'items[' + index + '][product_id]'" x-model="item.product_id">

                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                                <div class="sm:col-span-2">
                                    <label class="label py-1"><span class="label-text font-bold text-xs">Produk</span></label>
                                    <select 
                                        :id="'product-select-' + item.id"
                                        x-model="item.product_id"
                                        x-init="$nextTick(() => {
                                            const $select = $($el);
                                            $select.select2({
                                                placeholder: '-- Pilih Produk --',
                                                allowClear: false,
                                                width: '100%',
                                                theme: 'bootstrap-5',
                                                dropdownParent: $select.parent()
                                            });

                                            if (item.product_id) {
                                                $select.val(item.product_id).trigger('change.select2');
                                            }

                                            $select.on('change', function (e) {
                                                const val = $select.val();
                                                item.product_id = val;
                                                
                                                const selectedOption = e.target.options[e.target.selectedIndex];
                                                item.product_name = selectedOption ? selectedOption.text : '';
                                                
                                                const price = selectedOption ? parseInt($(selectedOption).attr('data-price')) : 0;
                                                item.unit_price = price || 0;
                                                item.unit_price_display = (price || 0).toLocaleString('id-ID');
                                                
                                                item.subtotal = item.quantity * item.unit_price;
                                                updateTotal();
                                            });
                                        })"
                                        required 
                                        class="select select-bordered select-sm w-full"
                                    >
                                        <option value="" disabled selected>-- Pilih Produk --</option>
                                        @foreach($products as $p)
                                            <option value="{{ $p->id }}" data-price="{{ $p->purchase_price }}">{{ $p->name }} (SKU: {{ $p->sku }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="label py-1"><span class="label-text font-bold text-xs">Harga Satuan</span></label>
                                    <input type="text" inputmode="numeric" x-model="item.unit_price_display"
                                        @input="item.unit_price = parseInt($event.target.value.replace(/\D/g, '')) || 0; item.subtotal = item.quantity * item.unit_price; updateTotal();"
                                        class="input input-bordered input-sm w-full font-bold" placeholder="0">
                                    <input type="hidden" :name="'items[' + index + '][unit_price]'" x-model="item.unit_price">
                                </div>
                                <div>
                                    <label class="label py-1"><span class="label-text font-bold text-xs">Qty</span></label>
                                    <input type="number" :name="'items[' + index + '][quantity]'" x-model.number="item.quantity"
                                        @input="item.subtotal = item.quantity * item.unit_price; updateTotal();" min="1" required class="input input-bordered input-sm w-full">
                                </div>
                            </div>

                            <div class="text-right mt-2 text-sm font-bold text-base-content/70">
                                Subtotal: <span class="text-primary font-extrabold" x-text="formatRp(item.subtotal)"></span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div class="card bg-base-100 border border-base-200 shadow-sm mb-6">
            <div class="card-body p-6">
                <div class="flex justify-between items-center text-lg">
                    <span class="font-bold">Grand Total</span>
                    <span class="font-extrabold text-primary text-2xl" x-text="formatRp(total)"></span>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('purchase-orders.index') }}" class="btn btn-outline">Batal</a>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Simpan PO
            </button>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    function poForm() {
        const initialItems = @json($autoFillProducts ?? []);
        
        return {
            supplierId: '',
            items: initialItems,
            total: 0,
            productIndex: initialItems.length,

            init() {
                // Map initial items to ensure they have IDs and display prices
                this.items = this.items.map((item, idx) => {
                    if (item.id === undefined) {
                        item.id = idx;
                    }
                    if (item.unit_price_display === undefined) {
                        item.unit_price_display = Number(item.unit_price || 0).toLocaleString('id-ID');
                    }
                    return item;
                });
                this.updateTotal();
            },

            addItem() {
                this.items.push({
                    id: this.productIndex++,
                    product_id: '',
                    product_name: '',
                    unit_price: 0,
                    unit_price_display: '0',
                    quantity: 1,
                    subtotal: 0,
                });
            },

            removeItem(index) {
                this.items.splice(index, 1);
                this.updateTotal();
            },

            updateSubtotal(index) {
                const item = this.items[index];
                if (item) {
                    item.subtotal = item.quantity * item.unit_price;
                }
            },

            updateTotal() {
                this.total = this.items.reduce((sum, item) => sum + (item.subtotal || 0), 0);
            },

            formatRp(value) {
                return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
            }
        };
    }
</script>
@endsection
