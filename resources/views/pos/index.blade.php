@extends('layouts.app')

@section('title', 'POS Kasir')
@section('page_title', 'POS Kasir (Point of Sale)')

@section('styles')
    <style>
        /* Premium glassmorphic active tabs */
        .bg-grid-glow {
            background-image: radial-gradient(circle at top right, rgba(16, 185, 129, 0.05), transparent 60%);
        }

        /* Printable receipt stylesheet override */
        @media print {
            @page {
                size: 80mm 297mm;
                margin: 0;
            }

            body {
                margin: 0;
                padding: 0;
            }

            body * {
                visibility: hidden;
            }

            .drawer-content {
                height: 0 !important;
                min-height: 0 !important;
                overflow: hidden !important;
            }

            .modal {
                position: fixed !important;
                inset: 0 !important;
                display: block !important;
                overflow: visible !important;
                transform: none !important;
                z-index: 9999 !important;
            }

            .modal-box {
                overflow: visible !important;
                max-height: none !important;
                padding: 0 !important;
                transform: none !important;
                width: auto !important;
                max-width: 80mm !important;
                margin: 0 !important;
            }

            .modal-box > *:not(#receipt-print-area) {
                display: none !important;
            }

            #receipt-print-area,
            #receipt-print-area * {
                visibility: visible;
                color: #111 !important;
            }

            #receipt-print-area {
                position: static !important;
                left: auto !important;
                top: auto !important;
                width: 100% !important;
                max-width: 80mm !important;
                margin: 0 !important;
                border: none !important;
                box-shadow: none !important;
                background: white !important;
                overflow: visible !important;
                height: auto !important;
                max-height: none !important;
                border-radius: 0 !important;
            }

            #receipt-print-area .font-mono {
                font-size: 12px !important;
                line-height: 1.7 !important;
            }

            #receipt-print-area .fa-qrcode {
                color: black !important;
            }
        }

        /* Select2 overrides for POS */
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 32px !important;
            font-size: 0.75rem !important;
        }

        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            font-size: 0.75rem !important;
            line-height: 30px !important;
            padding-left: 10px !important;
        }

        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__arrow {
            height: 30px !important;
        }

        .select2-results__option {
            font-size: 0.75rem !important;
            padding: 6px 10px !important;
        }

        .select2-container--bootstrap-5.select2-container--open .select2-selection {
            border-color: #10b981 !important;
            box-shadow: 0 0 0 1px #10b981 !important;
        }

        /* Keep Select2 dropdown above daisyUI modals (z-index 9999) */
        .select2-container--bootstrap-5 .select2-dropdown {
            z-index: 10000 !important;
        }

        /* Keep print errors/alerts above the invoice modal. */
        .swal2-container {
            z-index: 10001 !important;
        }

        /* The invoice modal is above every normal application modal. */
        .receipt-success-modal {
            z-index: 10000 !important;
        }
    </style>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css"
        rel="stylesheet" />
@endsection

@section('content')
    <div class="flex flex-col bg-grid-glow h-[calc(100vh-6.5rem)] relative" x-data="posApp()">
        <!-- Main Pane: Product Catalog (Full Width) -->
        <div
            class="flex-1 flex flex-col min-w-0 min-h-0 card bg-base-100 border border-base-200 shadow-sm overflow-hidden p-4 md:p-6">
            <!-- Top Header for POS Session -->
            <div class="flex justify-between items-center mb-4 pb-4 border-b border-base-200">
                <div>
                    <h2 class="text-lg font-black text-base-content">Sesi Kasir Aktif</h2>
                    <p class="text-xs text-base-content/60">Buka pada:
                        {{ \App\Models\CashierSession::where('user_id', auth()->id())->where('status', 'open')->first()?->opened_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                        WIB</p>
                </div>
                <div class="flex items-center space-x-2">
                    <button type="button" @click="holdSessionsModalOpen = true" x-show="heldSessions.length > 0"
                        class="btn btn-sm bg-emerald-50 text-emerald-600 border-emerald-200 hover:bg-emerald-100 hover:border-emerald-300">
                        <i class="fa-solid fa-bookmark"></i>
                        <span x-text="heldSessions.length + ' Sesi Tersimpan'"></span>
                    </button>
                    <a href="{{ route('pos.session.edit') }}" class="btn btn-error btn-outline btn-sm">
                        <i class="fa-solid fa-lock"></i> Tutup Kasir
                    </a>
                </div>
            </div>

            <!-- Catalog Controls -->
            <div class="flex-shrink-0">
                <!-- Tabs -->
                <div class="tabs tabs-boxed bg-base-200 mb-3 w-fit">
                    <a class="tab tab-sm md:tab-md"
                        :class="{ 'tab-active bg-emerald-600 text-white font-bold': activeTab === 'products' }"
                        @click="activeTab = 'products'">
                        <i class="fa-solid fa-box mr-2"></i> Produk Satuan
                    </a>
                    <a class="tab tab-sm md:tab-md"
                        :class="{ 'tab-active bg-emerald-600 text-white font-bold': activeTab === 'packages' }"
                        @click="activeTab = 'packages'">
                        <i class="fa-solid fa-boxes-packing mr-2"></i> Paket Bundling
                    </a>
                    <a class="tab tab-sm md:tab-md"
                        :class="{ 'tab-active bg-emerald-600 text-white font-bold': activeTab === 'manual' }"
                        @click="activeTab = 'manual'">
                        <i class="fa-solid fa-pen mr-2"></i> Item Manual
                    </a>
                </div>

                <div class="flex flex-col sm:flex-row justify-between gap-3 md:gap-4 mb-4"
                    x-show="activeTab === 'products'">
                    <!-- Search & Barcode Input Combo -->
                    <div class="relative flex-1">
                        <label class="input input-bordered flex items-center gap-2 w-full">
                            <i class="fa-solid fa-magnifying-glass text-base-content/50"></i>
                            <input type="text" x-model="search" class="grow text-sm"
                                placeholder="Cari nama produk, SKU, atau scan barcode..." />
                            <button type="button"
                                class="btn btn-ghost btn-sm btn-circle text-base-content/50 hover:text-emerald-600"
                                @click="simulateBarcodeScan()" title="Simulasikan Scan Barcode Acak">
                                <i class="fa-solid fa-barcode text-lg"></i>
                            </button>
                        </label>
                    </div>

                    <!-- Category Selector Dropdown -->
                    <div class="flex-shrink-0 w-full sm:w-48">
                        <select x-model="activeCategory"
                            @change="activeCategory = $event.target.value === 'all' ? 'all' : parseInt($event.target.value)"
                            class="select select-bordered w-full">
                            <option value="all">Semua Kategori</option>
                            <template x-for="cat in categories" :key="cat.id">
                                <option :value="cat.id" x-text="cat.name"></option>
                            </template>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Scrollable Catalog Grid Area -->
            <div class="flex-1 overflow-y-auto min-h-0 pr-1">
                <!-- Products Tab -->
                <div x-show="activeTab === 'products'">
                    <!-- Empty State -->
                    <div x-show="filteredProducts().length === 0"
                        class="flex flex-col items-center justify-center h-64 text-center">
                        <div
                            class="w-16 h-16 rounded-full bg-base-200 border border-base-300 flex items-center justify-center text-base-content/30 mb-4">
                            <i class="fa-solid fa-box-open text-2xl"></i>
                        </div>
                        <h4 class="text-base font-bold text-base-content">Produk Tidak Ditemukan</h4>
                        <p class="text-xs text-base-content/50 max-w-xs mt-1">Coba sesuaikan kata kunci pencarian Anda atau
                            kategori yang dipilih.</p>
                    </div>

                    <!-- Products Grid -->
                    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 md:gap-4"
                        x-show="filteredProducts().length > 0">
                        <template x-for="prod in filteredProducts()" :key="prod.id">
                            <div class="card bg-base-100 shadow-sm border border-base-200 hover:shadow-md transition-all duration-200 flex flex-col group relative overflow-hidden"
                                :class="prod.type !== 'treatment' && prod.stock <= 5 ? 'border-warning' : (prod
                                    .type === 'treatment' ? 'border-secondary' : '')">

                                <!-- Low Stock Warning Badge -->
                                <span x-show="prod.type !== 'treatment' && prod.stock <= 5"
                                    class="badge badge-warning absolute top-3 right-3 z-10 shadow-sm text-[10px] font-bold">
                                    Stok Tipis
                                </span>

                                <!-- Treatment Badge -->
                                <span x-show="prod.type === 'treatment'"
                                    class="badge badge-secondary absolute top-3 right-3 z-10 shadow-sm text-[10px] font-bold">
                                    Treatment
                                </span>

                                <figure class="px-3 pt-3 cursor-pointer" @click="addToCart(prod)">
                                    <div
                                        class="h-28 md:h-32 w-full rounded-xl bg-base-200 flex items-center justify-center text-emerald-600 text-4xl relative overflow-hidden transition-all duration-500">
                                        <div
                                            class="w-full h-full transform group-hover:scale-105 transition-transform duration-500 flex items-center justify-center">
                                            <template x-if="prod.image">
                                                <img :src="'/storage/' + prod.image" :alt="prod.name"
                                                    class="w-full h-full object-cover">
                                            </template>
                                            <template x-if="!prod.image">
                                                <i class="fa-solid"
                                                    :class="prod.type === 'treatment' ? 'fa-spa' : 'fa-box-open'"
                                                    class="opacity-80 text-base-content/30"></i>
                                            </template>
                                        </div>
                                        <span
                                            class="badge bg-emerald-600 text-white border-none badge-sm absolute bottom-2 left-2 shadow-sm font-bold"
                                            x-text="prod.sku"></span>
                                    </div>
                                </figure>

                                <div class="card-body p-3 flex flex-col justify-between gap-0">
                                    <div class="cursor-pointer" @click="addToCart(prod)">
                                        <h2 class="card-title text-[13px] line-clamp-2 leading-snug group-hover:text-emerald-600 transition-colors m-0"
                                            x-text="prod.name"></h2>
                                        <p class="text-[11px] text-base-content/60 mt-0.5" x-text="prod.category.name"></p>
                                    </div>

                                    <div class="flex items-center justify-between mt-2">
                                        <div class="flex flex-col">
                                            <span class="text-[13px] font-bold text-emerald-600 tracking-tight block"
                                                x-text="formatRupiah(prod.price)"></span>
                                            <span x-show="prod.type !== 'treatment'"
                                                class="text-[10px] text-base-content/50 block mt-0.5"
                                                :class="prod.stock <= 5 ? 'text-warning font-bold' : ''"
                                                x-text="'Stok: ' + prod.stock"></span>
                                            <span x-show="prod.type === 'treatment'"
                                                class="text-[10px] text-secondary block mt-0.5 font-bold">
                                                Treatment
                                            </span>
                                        </div>
                                        <button type="button" @click="addToCart(prod)"
                                            class="btn bg-emerald-600 hover:bg-emerald-700 text-white border-none btn-sm btn-square shadow-sm">
                                            <i class="fa-solid fa-plus text-sm"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Packages Tab -->
                <div x-show="activeTab === 'packages'">
                    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 md:gap-4"
                        x-show="packages.length > 0">
                        <template x-for="pkg in packages" :key="pkg.id">
                            <div class="card bg-base-100 shadow-sm border border-emerald-200 hover:border-emerald-500 hover:shadow-md transition-all duration-200 flex flex-col group relative overflow-hidden cursor-pointer"
                                @click="openPackageModal(pkg)">

                                <div class="bg-emerald-500 p-4 text-white">
                                    <h2 class="card-title text-[14px] leading-tight mb-1" x-text="pkg.nama_paket"></h2>
                                    <span class="badge badge-sm badge-outline text-white border-white/40"
                                        x-text="pkg.kode_paket"></span>
                                </div>

                                <div class="card-body p-3 flex flex-col justify-between gap-0">
                                    <p class="text-[11px] text-base-content/70 line-clamp-2"
                                        x-text="pkg.deskripsi || 'Paket bundling hemat.'"></p>

                                    <div class="mt-2 pt-2 border-t border-base-200">
                                        <p class="text-[10px] font-bold text-base-content/50 mb-1">Isi Paket:</p>
                                        <ul class="text-[10px] space-y-0.5">
                                            <template x-for="(pp, i) in (pkg.package_products || []).slice(0,2)"
                                                :key="i">
                                                <li class="truncate"><span x-text="pp.quantity"></span>x <span
                                                        x-text="pp.product ? pp.product.name : '-'"></span></li>
                                            </template>
                                            <template x-if="(pkg.package_products || []).length > 2">
                                                <li class="text-emerald-600 font-bold italic"
                                                    x-text="'+ ' + ((pkg.package_products || []).length - 2) + ' produk lainnya'">
                                                </li>
                                            </template>
                                        </ul>
                                    </div>

                                    <div class="flex items-center justify-between mt-3">
                                        <span class="text-[14px] font-black text-emerald-600 tracking-tight"
                                            x-text="formatRupiah(pkg.harga_paket)"></span>
                                        <button type="button"
                                            class="btn bg-emerald-100 text-emerald-700 hover:bg-emerald-200 border-none btn-sm btn-square shadow-sm">
                                            <i class="fa-solid fa-plus text-sm"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div x-show="packages.length === 0"
                        class="flex flex-col items-center justify-center py-8 text-center text-base-content/40">
                        <i class="fa-solid fa-boxes-packing text-4xl mb-3"></i>
                        <p class="text-sm font-semibold">Belum ada paket promo yang aktif</p>
                    </div>
                </div>

                <!-- Manual Item Tab -->
                <div x-show="activeTab === 'manual'">
                    <div class="card bg-base-100 border border-base-200 p-6 max-w-lg mx-auto">
                        <h3 class="font-bold text-base-content mb-4 flex items-center gap-2">
                            <i class="fa-solid fa-pen text-emerald-600"></i> Tambah Item Manual
                        </h3>
                        <p class="text-xs text-base-content/60 mb-4">Item ini tidak berasal dari master produk dan tidak
                            memengaruhi stok.</p>

                        <div class="space-y-3">
                            <div class="form-control">
                                <label class="label"><span class="label-text text-xs font-bold">Nama Item</span></label>
                                <input type="text" x-model="manualItem.name" class="input input-bordered input-sm"
                                    placeholder="cth: Jasa Facial">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="form-control">
                                    <label class="label"><span class="label-text text-xs font-bold">Biaya</span></label>
                                    <label class="input input-bordered input-sm flex items-center gap-2">
                                        <span class="text-xs">Rp</span>
                                        <input type="text" class="grow" inputmode="numeric"
                                            :value="formatNumber(manualItem.price)"
                                            @input="manualItem.price = parseNumber($event.target.value)">
                                    </label>
                                </div>
                                <div class="form-control">
                                    <label class="label"><span class="label-text text-xs font-bold">Qty</span></label>
                                    <input type="number" x-model.number="manualItem.quantity" min="1"
                                        class="input input-bordered input-sm" placeholder="1">
                                </div>
                            </div>
                            <div class="text-xs text-base-content/60 bg-base-200 rounded-lg p-2">
                                <i class="fa-solid fa-user-nurse text-secondary"></i>
                                Pilih terapis saat menambahkan item ini
                            </div>
                            <button type="button" @click="addManualItem()"
                                :disabled="!manualItem.name || manualItem.price <= 0"
                                class="btn btn-primary btn-sm w-full">
                                <i class="fa-solid fa-plus"></i> Tambah ke Keranjang
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Floating Bottom Cart Bar -->
        <div class="fixed bottom-4 left-0 w-full z-40 px-4 md:px-6 pointer-events-none flex justify-center"
            x-show="cart.length > 0" x-transition>
            <div class="pointer-events-auto w-full max-w-2xl bg-primary text-primary-content rounded-box shadow-xl p-3 flex items-center justify-between cursor-pointer hover:bg-primary/90 transition-colors"
                @click="cartModalOpen = true">
                <div class="flex items-center space-x-3">
                    <div class="indicator">
                        <span class="indicator-item badge border-none bg-warning text-warning-content font-black badge-sm"
                            x-text="cartTotalItems()"></span>
                        <div class="bg-base-100/20 p-2 rounded-lg text-primary-content">
                            <i class="fa-solid fa-basket-shopping text-lg"></i>
                        </div>
                    </div>
                    <div>
                        <h4 class="font-bold text-xs md:text-sm leading-none text-primary-content"
                            x-text="cartTotalItems() + ' Barang'"></h4>
                        <p class="text-primary-content/80 font-black text-sm md:text-base mt-0.5 leading-none"
                            x-text="formatRupiah(total())"></p>
                    </div>
                </div>
                <div class="flex items-center space-x-2">
                    <span class="text-xs font-bold hidden md:inline text-primary-content">Lihat Detail</span>
                    <button
                        class="btn btn-ghost bg-base-100/20 text-primary-content border-none btn-sm btn-square hover:bg-base-100/40">
                        <i class="fa-solid fa-chevron-up"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Cart Bottom Sheet Modal -->
        <div class="modal modal-bottom" :class="{ 'modal-open': cartModalOpen }">
            <div
                class="modal-box w-full max-w-2xl mx-auto p-0 rounded-t-3xl overflow-hidden bg-base-100 flex flex-col max-h-[85vh] md:max-h-[75vh]">

                <!-- Bottom Sheet Handle -->
                <div class="w-full flex justify-center pt-3 pb-2 cursor-pointer" @click="cartModalOpen = false">
                    <div class="w-12 h-1.5 bg-base-300 rounded-full"></div>
                </div>

                <!-- Cart Header -->
                <div class="px-5 py-3 border-b border-base-200 flex justify-between items-center">
                    <div class="flex items-center space-x-2">
                        <h3 class="text-base font-bold tracking-wide text-base-content">Keranjang Belanja</h3>
                        <button type="button" @click="holdSessionsModalOpen = true; cartModalOpen = false"
                            x-show="heldSessions.length > 0"
                            class="btn btn-xs text-emerald-600 border-emerald-600 hover:bg-emerald-600 hover:text-white rounded-full">
                            <i class="fa-solid fa-bookmark"></i> <span x-text="heldSessions.length"></span> Sesi
                        </button>
                    </div>
                    <div class="flex items-center space-x-2">
                        <button type="button" @click="saveSession(); cartModalOpen = false"
                            class="btn btn-xs btn-ghost text-emerald-600 uppercase tracking-widest"
                            x-show="cart.length > 0">
                            <i class="fa-solid fa-pause"></i> Simpan
                        </button>
                        <button type="button" @click="clearCart()"
                            class="btn btn-xs btn-ghost text-error uppercase tracking-widest" x-show="cart.length > 0">
                            Kosongkan
                        </button>
                        <button type="button" @click="cartModalOpen = false" class="btn btn-sm btn-circle btn-ghost">
                            <i class="fa-solid fa-xmark text-lg"></i>
                        </button>
                    </div>
                </div>

                <!-- Cart Items list -->
                <div class="flex-1 overflow-y-auto p-4 space-y-2">
                    <div x-show="cart.length === 0"
                        class="flex flex-col items-center justify-center py-8 text-center text-base-content/40">
                        <i class="fa-solid fa-basket-shopping text-4xl mb-3"></i>
                        <p class="text-sm font-semibold">Keranjang masih kosong</p>
                    </div>

                    <div class="space-y-2">
                        <template x-for="item in cart" :key="item.id">
                            <div class="bg-base-200/50 p-3 rounded-box border border-base-200">
                                <div class="flex items-center justify-between">
                                    <div class="min-w-0 flex-1 mr-3">
                                        <h4 class="text-sm font-bold leading-tight truncate" x-text="item.name"></h4>
                                        <div class="flex items-center gap-2 mt-0.5">
                                            <span class="text-xs text-emerald-600 font-semibold"
                                                x-text="formatRupiah(item.price)"></span>
                                            <span x-show="item.type === 'manual'"
                                                class="badge badge-xs badge-warning">Manual</span>
                                            <span x-show="item.type === 'package'"
                                                class="badge badge-xs badge-info">Paket</span>
                                        </div>
                                        <div class="text-[10px] text-base-content/50 mt-0.5"
                                            x-show="item.therapist_names">
                                            <i class="fa-solid fa-user-nurse mr-0.5"></i> <span
                                                x-text="item.therapist_names"></span>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <button type="button" @click="decreaseQty(item)" class="btn btn-xs btn-square">
                                            -
                                        </button>
                                        <span class="text-sm font-bold w-6 text-center" x-text="item.quantity"></span>
                                        <button type="button" @click="increaseQty(item)" class="btn btn-xs btn-square">
                                            +
                                        </button>
                                        <button type="button" @click="removeFromCart(item.id)"
                                            class="btn btn-xs btn-ghost text-error">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Checkout Button -->
                <div class="p-4 border-t border-base-200 bg-base-100 shadow-[0_-10px_20px_rgba(0,0,0,0.05)]">
                    <button type="button" @click="cartModalOpen = false; openPaymentModal()"
                        :disabled="cart.length === 0" class="btn btn-primary w-full flex justify-between h-auto py-3">
                        <div class="flex items-center space-x-2">
                            <div class="badge badge-secondary font-black">
                                <span x-text="cartTotalItems()"></span> Item
                            </div>
                            <span class="font-bold">Checkout</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="font-black text-lg" x-text="formatRupiah(total())"></span>
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </div>
                    </button>
                </div>
            </div>
            <form method="dialog" class="modal-backdrop">
                <button @click="cartModalOpen = false">close</button>
            </form>
        </div>

        <!-- Checkout Payment Modal (Step 2) -->
        <div class="modal" :class="{ 'modal-open': paymentModalOpen }">
            <div
                class="modal-box w-11/12 max-w-5xl p-0 flex flex-col md:flex-row bg-base-100 max-h-[90vh] md:max-h-[85vh]">
                <!-- Mobile Header -->
                <div class="flex md:hidden justify-between items-center px-4 py-3 border-b border-base-300 bg-base-200">
                    <h4 class="text-sm font-bold text-base-content flex items-center">
                        <i class="fa-solid fa-wallet text-emerald-600 mr-2"></i> Checkout
                    </h4>
                    <button type="button" @click="paymentModalOpen = false" class="btn btn-sm btn-ghost btn-circle">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <!-- Left Side: Order Details -->
                <div
                    class="flex-1 flex flex-col min-w-0 min-h-0 bg-base-200/50 md:border-r border-base-300 max-h-[40vh] md:max-h-none">
                    <div
                        class="hidden md:flex px-4 py-3 border-b border-base-300 justify-between items-center bg-base-200">
                        <h4 class="text-sm font-bold text-base-content flex items-center">
                            <i class="fa-solid fa-list-check text-emerald-600 mr-2"></i> Rincian Pesanan
                        </h4>
                    </div>

                    <div class="flex-1 overflow-y-auto p-4 space-y-2">
                        <template x-for="item in cart" :key="item.id">
                            <div class="flex justify-between items-start border-b border-base-300/50 pb-2">
                                <div class="min-w-0 flex-1 mr-2">
                                    <div class="flex items-center gap-1.5">
                                        <h5 class="text-xs font-bold text-base-content truncate" x-text="item.name"></h5>
                                        <span x-show="itemDiscount(item).amount > 0"
                                            class="badge badge-xs badge-warning text-[9px] font-bold flex-shrink-0 gap-0.5">
                                            <i class="fa-solid fa-tag text-[7px]"></i> Diskon <span
                                                x-text="itemDiscount(item).percent"></span>%
                                        </span>
                                    </div>
                                    <p class="text-[10px] text-base-content/60 mt-0.5"
                                        x-text="item.quantity + ' pcs x ' + formatRupiah(item.price)"></p>
                                    <p class="text-[9px] text-secondary mt-0.5" x-show="item.therapist_names">
                                        <i class="fa-solid fa-user-nurse mr-0.5"></i> <span
                                            x-text="item.therapist_names"></span>
                                    </p>
                                    <p class="text-[9px] text-amber-600 mt-0.5 italic" x-show="item.price_note">
                                        <i class="fa-solid fa-comment-dots mr-0.5"></i> <span
                                            x-text="item.price_note"></span>
                                    </p>
                                </div>
                                <div class="flex items-center gap-1 flex-shrink-0">
                                    <button type="button" @click="openEditPriceModal(item)"
                                        class="btn btn-ghost btn-xs text-base-content/50 hover:text-emerald-600"
                                        title="Edit harga">
                                        <i class="fa-solid fa-pen-to-square text-[10px]"></i>
                                    </button>
                                    <div class="text-xs font-bold text-emerald-600"
                                        x-text="formatRupiah(item.price * item.quantity)"></div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="p-4 bg-base-200 border-t border-base-300 space-y-1 flex-shrink-0">
                        <div class="flex justify-between text-xs text-base-content/70">
                            <span>Subtotal (<span x-text="cartTotalItems()"></span> item)</span>
                            <span x-text="formatRupiah(subtotal())"></span>
                        </div>
                        <div class="flex justify-between text-xs text-error" x-show="discount > 0">
                            <span>Diskon</span>
                            <span x-text="'-' + formatRupiah(discount)"></span>
                        </div>
                        <div class="flex justify-between text-xs text-base-content/70" x-show="taxRate > 0">
                            <span x-text="taxLabel + ' (' + taxRate + '%)'"></span>
                            <span x-text="formatRupiah(taxAmount())"></span>
                        </div>
                        <div
                            class="flex justify-between text-sm font-black text-base-content pt-2 border-t border-base-300 mt-2">
                            <span>Total Akhir</span>
                            <span class="text-emerald-600" x-text="formatRupiah(total())"></span>
                        </div>
                        <div x-show="useDP && dpAmount > 0" class="space-y-1 pt-1">
                            <div class="flex justify-between text-xs text-warning">
                                <span>DP Dibayar</span>
                                <span x-text="formatRupiah(Math.min(dpAmount, total()))"></span>
                            </div>
                            <div class="flex justify-between text-xs font-bold text-warning">
                                <span>Sisa</span>
                                <span x-text="formatRupiah(Math.max(0, total() - dpAmount))"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Side: Payment Form -->
                <div
                    class="w-full md:w-[380px] flex flex-col bg-base-100 justify-between min-h-0 max-h-[50vh] md:max-h-none">
                    <!-- Desktop Header -->
                    <div class="hidden md:flex justify-between items-center px-4 py-3 border-b border-base-300">
                        <h4 class="text-sm font-bold text-base-content flex items-center">
                            <i class="fa-solid fa-wallet text-emerald-600 mr-2"></i> Pembayaran
                        </h4>
                        <button type="button" @click="paymentModalOpen = false" class="btn btn-sm btn-ghost btn-circle">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <div class="flex-1 overflow-y-auto p-4 space-y-3 min-h-0">
                        <!-- Customer Picker -->
                        <div class="form-control w-full">
                            <label class="label py-1">
                                <span class="label-text text-xs font-bold">Pelanggan</span>
                                <span class="label-text-alt text-[10px] text-emerald-600 font-bold"
                                    x-show="selectedCustomerPoints() !== null"
                                    x-text="selectedCustomerPoints() + ' Poin'"></span>
                            </label>
                            <select id="customer-select" class="w-full">
                                <option value="">-- Walk-In --</option>
                                @foreach ($customers as $cust)
                                    <option value="{{ $cust->id }}" data-name="{{ $cust->name }}"
                                        data-no-reg="{{ $cust->no_registrasi ?? '' }}"
                                        data-phone="{{ $cust->phone ?? '' }}" data-points="{{ $cust->points ?? 0 }}">
                                        {{ $cust->name }}{{ $cust->no_registrasi ? ' (' . $cust->no_registrasi . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Multi-Promo Selection -->
                        <div class="form-control w-full">
                            <label class="label py-1">
                                <span class="label-text text-xs font-bold">Promo</span>
                                <span class="label-text-alt text-[10px] text-base-content/50">Bisa pilih lebih dari
                                    satu</span>
                            </label>
                            <div class="space-y-1 max-h-32 overflow-y-auto">
                                <template x-for="promo in promos" :key="promo.id">
                                    <label
                                        class="flex items-center gap-2 p-2 rounded-lg border hover:bg-base-200/50 cursor-pointer text-xs"
                                        :class="{
                                            'border-primary bg-primary/5': selectedPromos.includes(promo.id),
                                            'border-error/30 bg-error/5 opacity-60': new Date(promo.tanggal_selesai) <
                                                new Date(),
                                            'border-base-200': !(new Date(promo.tanggal_selesai) < new Date())
                                        }">
                                        <input type="checkbox" :value="promo.id"
                                            :checked="selectedPromos.includes(promo.id)"
                                            :disabled="new Date(promo.tanggal_selesai) < new Date()"
                                            @change="togglePromo(promo.id)" class="checkbox checkbox-primary checkbox-xs">
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-bold truncate" x-text="promo.nama_promo"></span>
                                                <span x-show="new Date(promo.tanggal_selesai) < new Date()"
                                                    class="badge badge-error badge-xs gap-0.5">
                                                    <i class="fa-solid fa-clock text-[6px]"></i> Expired
                                                </span>
                                            </div>
                                            <span class="text-[10px] text-base-content/50 block"
                                                x-text="promo.tipe_promo === 'promo_produk' ? 'Promo Produk' : (promo.tipe_promo === 'promo_paket' ? 'Promo Paket' : 'Min. Belanja')"></span>
                                        </div>
                                        <span class="font-bold flex-shrink-0"
                                            :class="new Date(promo.tanggal_selesai) < new Date() ?
                                                'text-base-content/40 line-through' : 'text-emerald-600'"
                                            x-text="promo.tipe_diskon === 'persentase' ? promo.nilai_diskon + '%' : formatRupiah(promo.nilai_diskon)"></span>
                                    </label>
                                </template>
                            </div>
                        </div>

                        <!-- Payment Method -->
                        <div class="form-control w-full">
                            <label class="label py-1"><span class="label-text text-xs font-bold">Metode
                                    Bayar</span></label>
                            <select x-model="paymentMethod" class="select select-bordered select-sm w-full text-xs">
                                <option value="Cash">Tunai</option>
                                <option value="QRIS">QRIS</option>
                                <option value="Debit Card">Debit</option>
                                <option value="E-Wallet">E-Wallet</option>
                                <option value="Transfer">Transfer</option>
                            </select>
                        </div>

                        <!-- DP Section -->
                        <div class="border border-warning/50 rounded-lg p-3 bg-warning/5">
                            <label class="label py-0 cursor-pointer">
                                <span class="label-text text-xs font-bold text-warning">Bayar DP (Uang Muka)</span>
                                <input type="checkbox" x-model="useDP" class="toggle toggle-warning toggle-sm">
                            </label>
                            <div x-show="useDP" x-transition class="mt-2 space-y-2">
                                <label class="input input-bordered input-sm flex items-center gap-2">
                                    <span class="text-xs">Rp</span>
                                    <input type="text" class="grow text-xs font-bold" inputmode="numeric"
                                        :value="formatNumber(dpAmount)"
                                        @input="dpAmount = parseNumber($event.target.value)">
                                </label>
                                <div class="grid grid-cols-2 gap-2">
                                    <div class="text-[10px]">
                                        <span class="text-base-content/50">Sisa: </span>
                                        <span class="font-bold text-warning"
                                            x-text="formatRupiah(Math.max(0, total() - dpAmount))"></span>
                                    </div>
                                    <select x-model="dpMethod" class="select select-bordered select-xs text-[10px]">
                                        <option value="Cash">Tunai</option>
                                        <option value="QRIS">QRIS</option>
                                        <option value="Transfer">Transfer</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Cash Input -->
                        <div class="space-y-1.5" x-show="paymentMethod === 'Cash' && !useDP">
                            <div class="flex justify-between text-xs font-bold text-base-content/70">
                                <span>Diterima</span>
                                <span class="text-[10px]">Kembali: <span class="text-warning font-black"
                                        x-text="formatRupiah(change())"></span></span>
                            </div>
                            <label class="input input-bordered input-sm flex items-center gap-2">
                                <span class="text-base-content/50 font-bold text-xs">Rp</span>
                                <input type="text" :value="formatNumber(paidAmount)"
                                    @input="paidAmount = parseInt($event.target.value.replace(/\D/g, '')) || 0"
                                    placeholder="0" class="grow font-bold text-emerald-600" inputmode="numeric" />
                            </label>
                            <!-- Quick cash recommendations -->
                            <div class="grid grid-cols-3 gap-1 pt-1">
                                <button type="button" @click="paidAmount = total()"
                                    class="btn btn-xs text-emerald-600 border-emerald-600 hover:bg-emerald-600 hover:text-white">Uang
                                    Pas</button>
                                <template x-for="cash in quickCashOptions()" :key="cash">
                                    <button type="button" @click="paidAmount = cash" class="btn btn-xs btn-outline"
                                        x-text="formatShortRupiah(cash)"></button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Process Payment Button -->
                    <div class="p-4 border-t border-base-300 bg-base-100 flex-shrink-0">
                        <button type="button" @click="submitCheckout()"
                            :disabled="isSubmitting || (paymentMethod === 'Cash' && !useDP && paidAmount < total())"
                            class="btn btn-primary w-full">
                            <span x-show="!isSubmitting">
                                <span x-show="useDP">Bayar DP <i class="fa-solid fa-check ml-1.5"></i></span>
                                <span x-show="!useDP">Bayar <i class="fa-solid fa-check ml-1.5"></i></span>
                            </span>
                            <span x-show="isSubmitting" class="loading loading-spinner loading-sm"></span>
                            <span x-show="isSubmitting" class="ml-2">Memproses...</span>
                        </button>
                        <div x-show="useDP" class="mt-2 text-center">
                            <p class="text-[10px] text-warning">
                                Sisa pembayaran: <span class="font-bold"
                                    x-text="formatRupiah(Math.max(0, total() - dpAmount))"></span>
                                (Status: Belum Lunas)
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <form method="dialog" class="modal-backdrop">
                <button @click="paymentModalOpen = false">close</button>
            </form>
        </div>

        <!-- Edit Price Modal -->
        <div class="modal" :class="{ 'modal-open': editPriceModalOpen }">
            <div class="modal-box w-11/12 max-w-md p-0 bg-base-100">

                <!-- Header -->
                <div class="px-5 py-4 border-b border-base-300">
                    <h4 class="flex items-center gap-2 text-base font-semibold">
                        <i class="fa-solid fa-pen-to-square text-emerald-600"></i>
                        Edit Harga Item
                    </h4>
                </div>

                <!-- Body -->
                <div class="p-5 space-y-5">

                    <!-- Item -->
                    <div>
                        <label class="block text-xs font-semibold text-base-content/70 mb-1">
                            Item
                        </label>
                        <p class="font-semibold" x-text="editingItem?.name"></p>
                        <p class="text-xs text-base-content/50" x-text="editingItem?.quantity + ' pcs'"></p>
                    </div>

                    <!-- Harga -->
                    <div>
                        <label class="block text-xs font-semibold mb-2">
                            Harga Baru (per pcs)
                        </label>

                        <label class="input input-bordered w-full">
                            <span class="text-base-content/50">Rp</span>
                            <input type="text" :value="formatNumber(editPriceForm.price)"
                                @input="editPriceForm.price = parseNumber($event.target.value)" class="grow font-semibold"
                                inputmode="numeric" placeholder="0">
                        </label>
                    </div>

                    <!-- Keterangan -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="text-xs font-semibold">
                                Keterangan
                            </label>
                            <span class="text-[11px] text-base-content/50">
                                Opsional
                            </span>
                        </div>

                        <textarea x-model="editPriceForm.note" rows="3" class="textarea textarea-bordered w-full"
                            placeholder="Contoh: Harga promo, diskon khusus, dll...">
                </textarea>
                    </div>

                    <!-- Subtotal -->
                    <div class="flex items-center justify-between rounded-lg bg-base-200 px-4 py-3">
                        <span class="text-sm text-base-content/60">
                            Subtotal
                        </span>

                        <span class="font-bold text-emerald-600"
                            x-text="formatRupiah(editPriceForm.price * (editingItem?.quantity || 1))">
                        </span>
                    </div>

                </div>

                <!-- Footer -->
                <div class="flex gap-3 border-t border-base-300 px-5 py-4">
                    <button type="button" @click="editPriceModalOpen = false" class="btn btn-outline flex-1">
                        Batal
                    </button>

                    <button type="button" @click="saveEditPrice()" class="btn btn-primary flex-1">
                        Simpan
                    </button>
                </div>
            </div>

            <form method="dialog" class="modal-backdrop">
                <button @click="editPriceModalOpen = false">close</button>
            </form>
        </div>

        <!-- Receipt Success Modal -->
        <div class="modal receipt-success-modal" :class="{ 'modal-open': checkoutModalOpen }">
            <div class="modal-box relative w-11/12 max-w-md p-0 flex flex-col bg-base-100 overflow-hidden max-h-[90vh]">
                <!-- Success Header -->
                <div class="bg-emerald-600 px-5 py-4 text-white text-center">
                    <div class="w-14 h-14 rounded-full bg-white/20 flex items-center justify-center mx-auto mb-2">
                        <i class="fa-solid fa-check-circle text-3xl"></i>
                    </div>
                    <h4 class="text-base font-bold">Pembayaran Berhasil!</h4>
                    <p class="text-white/80 text-xs mt-0.5"
                        x-text="'Invoice: ' + (lastTransaction?.invoice_number || '')"></p>
                </div>

                <!-- Receipt Preview -->
                <div class="flex-1 overflow-y-auto bg-white mx-4 my-4 rounded-lg border border-gray-200 shadow-inner"
                    id="receipt-print-area">
                    <div class="p-4 font-mono text-[10px] leading-relaxed text-gray-800">
                        <!-- Store Header -->
                        <div class="text-center mb-3">
                            <template x-if="clinicSettings.showLogo && clinicSettings.logo">
                                <img :src="'{{ asset('') }}' + clinicSettings.logo" alt="Logo"
                                    class="w-12 h-12 object-contain mx-auto mb-2">
                            </template>
                            <template x-if="clinicSettings.showLogo && !clinicSettings.logo">
                                <div
                                    class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center mx-auto mb-2 font-bold text-sm">
                                    <span x-text="(clinicSettings.name || 'K').substring(0, 1).toUpperCase()"></span>
                                </div>
                            </template>
                            <h3 class="text-[11px] font-extrabold text-gray-900 tracking-wide"
                                x-text="clinicSettings.name ? clinicSettings.name.toUpperCase() : 'KLINIK KECANTIKAN'">
                            </h3>
                            <p class="text-[9px] text-gray-500" x-show="clinicSettings.header"
                                x-text="clinicSettings.header"></p>
                            <p class="text-[9px] text-gray-500" x-show="clinicSettings.address"
                                x-text="clinicSettings.address"></p>
                            <p class="text-[9px] text-gray-500" x-show="clinicSettings.phone"
                                x-text="'Telp: ' + clinicSettings.phone"></p>
                        </div>

                        <div class="border-t-2 border-double border-gray-800 my-1.5"></div>
                        <div class="text-center my-1">
                            <p class="text-[11px] font-black uppercase tracking-[0.2em] text-gray-900">Struk
                                Pembelian</p>
                        </div>
                        <div class="border-t-2 border-double border-gray-800 my-1.5"></div>

                        <!-- Transaction Info -->
                        <div class="space-y-1">
                            <div class="flex justify-between">
                                <span class="text-gray-500">No. Invoice</span>
                                <span class="font-bold text-gray-900" x-text="lastTransaction?.invoice_number"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Tanggal</span>
                                <span x-text="lastTransaction?.date"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Kasir</span>
                                <span x-text="lastTransaction?.cashier"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Pelanggan</span>
                                <span x-text="lastTransaction?.customer || 'Walk-in'"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Metode</span>
                                <span class="font-bold"
                                    x-text="paymentMethodLabel(lastTransaction?.payment_method)"></span>
                            </div>
                        </div>

                        <div class="border-t border-dashed border-gray-300 my-2"></div>

                        <!-- Items -->
                        <div class="space-y-2">
                            <template x-for="item in receiptItems" :key="item.id">
                                <div class="flex justify-between items-start">
                                    <div class="flex-1 min-w-0 mr-2">
                                        <div class="flex items-center gap-1 flex-wrap">
                                            <div class="font-bold text-gray-900 truncate" x-text="item.name"></div>
                                            <span x-show="itemDiscount(item).amount > 0"
                                                class="text-[8px] text-amber-600 font-bold border border-amber-500 rounded px-1 leading-tight">
                                                <i class="fa-solid fa-tag text-[6px]"></i> Diskon <span
                                                    x-text="itemDiscount(item).percent"></span>%
                                            </span>
                                        </div>
                                        <div class="text-[9px] text-gray-500">
                                            <span x-text="item.quantity + ' x ' + formatRupiah(item.price)"></span>
                                            <span x-show="itemDiscount(item).amount > 0" class="text-amber-600"> | Diskon:
                                                -<span x-text="formatRupiah(itemDiscount(item).amount)"></span></span>
                                            <span x-show="item.therapist_names" class="text-emerald-600"> | <i
                                                    class="fa-solid fa-user-nurse text-[8px]"></i> <span
                                                    x-text="item.therapist_names"></span></span>
                                        </div>
                                        <div x-show="item.type === 'manual'"
                                            class="text-[8px] text-amber-600 font-bold mt-0.5">
                                            <i class="fa-solid fa-pen text-[7px]"></i> Item Manual
                                        </div>
                                        <div x-show="item.price_note"
                                            class="text-[8px] text-base-content/50 italic mt-0.5">
                                            <i class="fa-solid fa-comment-dots text-[7px]"></i> <span
                                                x-text="item.price_note"></span>
                                        </div>
                                    </div>
                                    <div class="font-bold text-gray-900 flex-shrink-0"
                                        x-text="formatRupiah(item.type === 'package' ? item.price * item.quantity : item.price * item.quantity - itemDiscount(item).amount)">
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="border-t border-dashed border-gray-300 my-2"></div>

                        <!-- Summary -->
                        <div class="space-y-1">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Subtotal</span>
                                <span x-text="formatRupiah(receiptSubtotal())"></span>
                            </div>
                            <div class="flex justify-between" x-show="lastTransactionDiscount > 0">
                                <span class="text-emerald-600 font-bold">Diskon</span>
                                <span class="text-emerald-600 font-bold"
                                    x-text="'-' + formatRupiah(lastTransactionDiscount)"></span>
                            </div>
                            <div class="flex justify-between" x-show="taxRate > 0">
                                <span class="text-gray-500" x-text="taxLabel + ' (' + taxRate + '%)'"></span>
                                <span x-text="formatRupiah(receiptTax())"></span>
                            </div>
                            <div class="flex justify-between font-bold text-[11px] border-t-2 border-gray-800 pt-1 mt-1">
                                <span class="text-gray-900">TOTAL</span>
                                <span class="text-gray-900" x-text="formatRupiah(lastTransaction?.total)"></span>
                            </div>

                            <template x-if="lastTransaction?.dp_amount > 0">
                                <div class="mt-1 space-y-1 bg-amber-50 p-1.5 rounded">
                                    <div class="flex justify-between text-amber-700">
                                        <span>DP Dibayar</span>
                                        <span x-text="formatRupiah(lastTransaction?.dp_amount)"></span>
                                    </div>
                                    <div class="flex justify-between font-bold text-amber-700">
                                        <span>Sisa Bayar</span>
                                        <span x-text="formatRupiah(lastTransaction?.remaining_balance)"></span>
                                    </div>
                                </div>
                            </template>

                            <div class="flex justify-between">
                                <span class="text-gray-500"
                                    x-text="paymentMethodLabel(lastTransaction?.payment_method)"></span>
                                <span x-text="formatRupiah(lastTransaction?.paid_amount)"></span>
                            </div>
                            <div class="flex justify-between font-bold" x-show="lastTransaction?.change_amount > 0">
                                <span class="text-emerald-600">Kembalian</span>
                                <span class="text-emerald-600"
                                    x-text="formatRupiah(lastTransaction?.change_amount)"></span>
                            </div>

                            <template x-if="lastTransaction?.payment_status === 'belum_lunas'">
                                <div class="text-center mt-1">
                                    <span
                                        class="inline-block px-3 py-1 border-2 border-amber-500 text-amber-600 font-bold text-[10px]">
                                        BELUM LUNAS
                                    </span>
                                </div>
                            </template>
                        </div>

                        <div class="border-t border-dashed border-gray-300 my-3"></div>

                        <!-- Footer -->
                        <div class="text-center space-y-1">
                            <template x-if="clinicSettings.showQr">
                                <div class="w-10 h-10 border border-gray-300 rounded flex items-center justify-center mx-auto">
                                    <i class="fa-solid fa-qrcode text-2xl text-gray-800"></i>
                                </div>
                            </template>
                            <p class="text-[9px] font-bold uppercase tracking-widest text-gray-900 mt-1">Terima Kasih</p>
                            <p class="text-[8px] text-gray-500"
                                x-text="clinicSettings.footer || 'Barang yang dibeli tidak dapat ditukar.'"></p>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="p-4 bg-base-100 border-t border-base-200 flex flex-col gap-2">
                    <div class="flex gap-3">
                        <button type="button" @click="printReceipt()" class="btn btn-primary flex-1 gap-2">
                            <i class="fa-solid fa-print"></i> Cetak Struk
                        </button>
                        <button type="button" @click="reprintBluetooth()" :disabled="isAutoPrinting" class="btn btn-info flex-1 gap-2">
                            <i class="fa-brands fa-bluetooth-b"></i> Cetak Ulang
                        </button>
                    </div>
                    <div class="flex gap-3">
                        <button type="button" @click="downloadReceiptPdf()" class="btn btn-outline btn-warning flex-1 gap-2">
                            <i class="fa-solid fa-file-pdf"></i> Simpan PDF
                        </button>
                        <button type="button" @click="closeCheckoutModal()" class="btn btn-outline flex-1 gap-2">
                            <i class="fa-solid fa-plus"></i> Transaksi Baru
                        </button>
                    </div>
                </div>

                <div x-show="isAutoPrinting" x-cloak class="absolute inset-0 z-10 flex items-center justify-center bg-base-100/90 backdrop-blur-sm">
                    <div class="text-center">
                        <span class="loading loading-spinner loading-lg text-primary"></span>
                        <p class="mt-3 text-sm font-bold text-base-content">Mencetak struk...</p>
                        <p class="mt-1 text-xs text-base-content/60">Mohon tunggu sebentar</p>
                    </div>
                </div>
            </div>
            <form method="dialog" class="modal-backdrop">
                <button @click="closeCheckoutModal()">close</button>
            </form>
        </div>

        <!-- Custom Package Modal -->
        <div class="modal" :class="{ 'modal-open': customPackageModalOpen }">
            <div class="modal-box w-11/12 max-w-2xl p-0 flex flex-col overflow-hidden bg-base-100">
                <!-- Header -->
                <div
                    class="flex justify-between items-center px-4 py-3 bg-gradient-to-r from-emerald-600 to-teal-700 text-white">
                    <h4 class="text-sm font-bold uppercase tracking-widest flex items-center">
                        <i class="fa-solid fa-boxes-packing mr-2"></i> Konfigurasi Paket
                    </h4>
                    <button type="button" @click="customPackageModalOpen = false"
                        class="btn btn-sm btn-ghost btn-circle text-white">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <!-- Body -->
                <div class="flex-1 p-4 bg-base-100 overflow-y-auto max-h-[60vh]" x-show="selectedPackage">
                    <div class="mb-4">
                        <h2 class="text-xl font-black text-base-content" x-text="selectedPackage?.nama_paket"></h2>
                        <p class="text-emerald-600 font-bold text-lg" x-text="formatRupiah(selectedPackage?.harga_paket)">
                        </p>
                        <p class="text-xs text-base-content/70 mt-1" x-text="selectedPackage?.deskripsi"></p>
                    </div>

                    <div class="divider text-xs font-bold text-base-content/50">Item Paket</div>

                    <div class="space-y-3">
                        <template x-for="(item, index) in customPackageItems" :key="index">
                            <div
                                class="flex items-center justify-between p-3 bg-base-200/50 border border-base-200 rounded-xl">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-10 h-10 rounded-lg bg-emerald-100 flex items-center justify-center text-emerald-700">
                                        <i class="fa-solid fa-box text-sm"></i>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-sm text-base-content" x-text="item.product_name"></h4>
                                        <span class="text-xs text-base-content/50"
                                            x-text="'Stok Tersedia: ' + (products.find(p => p.id === item.selected_product_id)?.stock || 0) + ' pcs'"></span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="badge badge-neutral font-bold" x-text="'x' + item.quantity"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="p-4 bg-base-200 border-t border-base-300 flex justify-end gap-2">
                    <button type="button" @click="customPackageModalOpen = false" class="btn btn-error"><i
                            class="fa-solid fa-times"></i> Batal</button>
                    <button type="button" @click="addPackageToCart()" class="btn btn-primary">
                        <i class="fa-solid fa-cart-plus"></i> Tambah ke Keranjang
                    </button>
                </div>
            </div>
            <form method="dialog" class="modal-backdrop">
                <button @click="customPackageModalOpen = false">close</button>
            </form>
        </div>

        <!-- Therapist Selection Modal -->
        <div class="modal" :class="{ 'modal-open': therapistModalOpen }">
            <div class="modal-box w-11/12 max-w-md p-0 flex flex-col overflow-hidden bg-base-100">
                <div
                    class="flex justify-between items-center px-4 py-3 bg-gradient-to-r from-secondary to-secondary/80 text-white">
                    <h4 class="text-sm font-bold uppercase tracking-widest flex items-center">
                        <i class="fa-solid fa-user-nurse mr-2"></i> Pilih Terapis
                    </h4>
                    <button type="button" @click="therapistModalOpen = false; pendingItem = null"
                        class="btn btn-sm btn-ghost btn-circle text-white">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="flex-1 p-4 overflow-y-auto max-h-[50vh]">
                    <p class="text-xs text-base-content/60 mb-3">
                        Produk: <span class="font-bold text-base-content" x-text="pendingItem?.name"></span>
                    </p>
                    <p class="text-[10px] text-secondary mb-3" x-show="selectedTherapistIds.length > 0">
                        <i class="fa-solid fa-circle-info"></i> <span
                            x-text="selectedTherapistIds.length + ' terapis dipilih'"></span>
                    </p>

                    <div class="space-y-2">
                        <template x-for="ther in therapists" :key="ther.id">
                            <button type="button" @click="toggleTherapist(ther.id)"
                                class="w-full flex items-center gap-3 p-3 rounded-xl border-2 transition-all duration-200 text-left"
                                :class="selectedTherapistIds.includes(ther.id) ?
                                    'border-secondary bg-secondary/10 shadow-sm' :
                                    'border-base-200 hover:border-secondary/50 hover:bg-base-200/50'">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold"
                                    :class="selectedTherapistIds.includes(ther.id) ? 'bg-secondary text-white' :
                                        'bg-base-200 text-base-content/60'">
                                    <i class="fa-solid"
                                        :class="selectedTherapistIds.includes(ther.id) ? 'fa-circle-check' : 'fa-user-nurse'"></i>
                                </div>
                                <div class="flex-1">
                                    <span class="text-sm font-bold block" x-text="ther.name"></span>
                                    <span class="text-[10px] text-base-content/50"
                                        :class="selectedTherapistIds.includes(ther.id) ? 'text-secondary/70' : ''"
                                        x-text="ther.status === 'aktif' ? 'Aktif' : 'Nonaktif'"></span>
                                </div>
                                <i class="fa-solid fa-circle-check text-secondary text-lg"
                                    x-show="selectedTherapistIds.includes(ther.id)"></i>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="p-4 border-t border-base-200 bg-base-100 flex gap-2">
                    <button type="button" @click="therapistModalOpen = false; pendingItem = null"
                        class="btn btn-outline btn-sm flex-1">
                        <i class="fa-solid fa-times"></i> Batal
                    </button>
                    <button type="button" @click="confirmAddToCart()" :disabled="selectedTherapistIds.length === 0"
                        class="btn btn-secondary btn-sm flex-1">
                        <i class="fa-solid fa-check"></i> Konfirmasi
                    </button>
                </div>
            </div>
            <form method="dialog" class="modal-backdrop">
                <button @click="therapistModalOpen = false; pendingItem = null">close</button>
            </form>
        </div>

        <!-- Hold Sessions Modal -->
        <div class="modal" :class="{ 'modal-open': holdSessionsModalOpen }">
            <div class="modal-box w-11/12 max-w-lg p-0 flex flex-col overflow-hidden bg-base-100">
                <!-- Header -->
                <div class="flex justify-between items-center px-4 py-3 bg-base-200 border-b border-base-300">
                    <h4 class="text-sm font-bold text-base-content uppercase tracking-widest flex items-center">
                        <i class="fa-solid fa-bookmark text-emerald-600 mr-2"></i> Sesi Tersimpan
                    </h4>
                    <button type="button" @click="holdSessionsModalOpen = false"
                        class="btn btn-sm btn-ghost btn-circle">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <!-- Body -->
                <div class="flex-1 overflow-y-auto p-4 bg-base-200/30">
                    <div x-show="heldSessions.length === 0" class="text-center py-8 text-base-content/50">
                        <i class="fa-regular fa-folder-open text-4xl mb-3"></i>
                        <p class="text-sm font-semibold">Tidak ada sesi tersimpan.</p>
                    </div>

                    <div class="space-y-3" x-show="heldSessions.length > 0">
                        <template x-for="(session, index) in heldSessions" :key="index">
                            <div
                                class="bg-base-100 border border-base-300 rounded-box p-4 hover:border-emerald-500 transition-colors shadow-sm flex flex-col sm:flex-row justify-between gap-4 items-start sm:items-center">
                                <div>
                                    <h5 class="font-bold text-base-content text-sm mb-1" x-text="session.name"></h5>
                                    <div class="text-xs text-base-content/60 flex items-center space-x-3">
                                        <span><i class="fa-regular fa-clock mr-1"></i> <span
                                                x-text="session.date"></span></span>
                                        <span><i class="fa-solid fa-box mr-1"></i> <span
                                                x-text="session.cart.length + ' item'"></span></span>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2 w-full sm:w-auto">
                                    <button type="button" @click="loadSession(index)"
                                        class="flex-1 sm:flex-none btn btn-sm text-emerald-600 border-emerald-600 hover:bg-emerald-600 hover:text-white">
                                        <i class="fa-solid fa-download mr-1"></i> Lanjutkan
                                    </button>
                                    <button type="button" @click="deleteSession(index)"
                                        class="btn btn-sm btn-error btn-square btn-outline" title="Hapus Sesi">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
            <form method="dialog" class="modal-backdrop">
                <button @click="holdSessionsModalOpen = false">close</button>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        function posApp() {
            return {
                products: @json($products),
                categories: @json($categories),
                customers: @json($customers),
                therapists: @json($therapists),
                packages: @json($packages),
                promos: @json($promos),

                activeTab: 'products',
                search: '',
                activeCategory: 'all',
                cart: [],

                customerId: '',
                selectedPromos: [],
                discount: 0,
                taxRate: {{ $taxRate }},
                taxLabel: '{{ $taxLabel }}',
                clinicSettings: @json($clinicSettings),
                printerWidth: {{ $printerWidth }},
                paymentMethod: 'Cash',
                paidAmount: 0,

                // DP
                useDP: false,
                dpAmount: 0,
                dpMethod: 'Cash',

                // Manual item
                manualItem: {
                    name: '',
                    price: 0,
                    quantity: 1,
                    therapist_id: ''
                },

                isSubmitting: false,
                discountByItem: {},
                cartModalOpen: false,
                paymentModalOpen: false,
                checkoutModalOpen: false,
                customPackageModalOpen: false,
                selectedPackage: null,
                customPackageItems: [],

                lastTransaction: null,
                lastTransactionDiscount: 0,
                receiptItems: [],
                isAutoPrinting: false,

                // Therapist selection modal
                therapistModalOpen: false,
                pendingItem: null,
                selectedTherapistIds: [],
                pendingPackageTherapistIds: [],
                pendingPackageTherapistNames: '',

                // Held sessions
                heldSessions: JSON.parse(localStorage.getItem('pos_held_sessions')) || [],
                holdSessionsModalOpen: false,

                // Edit price
                editPriceModalOpen: false,
                editingItem: null,
                editPriceForm: {
                    price: 0,
                    note: ''
                },

                init() {
                    this.$watch('cart', () => {
                        this.autoSetPaidAmount();
                        this.recalculateDiscount();
                    });
                    this.$watch('paymentMethod', (val) => {
                        if (val !== 'Cash' || this.useDP) {
                            this.paidAmount = this.total();
                        } else {
                            this.autoSetPaidAmount();
                        }
                    });
                    this.$watch('useDP', (val) => {
                        if (val) {
                            this.paidAmount = this.total();
                        } else {
                            this.autoSetPaidAmount();
                        }
                    });
                },

                initCustomerSelect2() {
                    const self = this;
                    if (typeof $ === 'undefined' || typeof $.fn.select2 === 'undefined') return;

                    const $el = $('#customer-select');
                    if (!$el.length) return;

                    // Destroy existing instance first
                    if ($el.data('select2')) {
                        $el.select2('destroy');
                    }

                    $el.select2({
                        theme: 'bootstrap-5',
                        width: '100%',
                        placeholder: '-- Cari pelanggan...',
                        allowClear: true,
                        language: {
                            noResults: () => 'Pelanggan tidak ditemukan',
                            searching: () => 'Mencari...'
                        },
                        templateResult: function(data) {
                            if (!data.id) return data.text;
                            const el = data.element;
                            if (!el) return data.text;
                            const name = el.getAttribute('data-name');
                            const noReg = el.getAttribute('data-no-reg');
                            const phone = el.getAttribute('data-phone');
                            const wrapper = document.createElement('div');
                            wrapper.className = 'd-flex justify-content-between align-items-center w-100';
                            wrapper.innerHTML = `
                                <div>
                                    <div class="fw-semibold">${name}</div>
                                    <div class="text-muted" style="font-size:0.7rem">${noReg ? 'No. Reg: ' + noReg : ''} ${phone ? '| ' + phone : ''}</div>
                                </div>
                            `;
                            return wrapper;
                        },
                        templateSelection: function(data) {
                            if (!data.id) return data.text;
                            const el = data.element;
                            if (!el) return data.text;
                            const name = el.getAttribute('data-name');
                            const noReg = el.getAttribute('data-no-reg');
                            return name + (noReg ? ' (' + noReg + ')' : '');
                        }
                    });

                    $el.off('select2:select select2:clear');

                    $el.on('select2:select', function(e) {
                        self.customerId = e.params.data.id;
                    });

                    $el.on('select2:clear', function() {
                        self.customerId = '';
                    });

                    if (self.customerId) {
                        $el.val(self.customerId).trigger('change');
                    }
                },

                parseNumber(value) {
                    return parseInt(value.toString().replace(/\D/g, '')) || 0;
                },

                toggleTherapist(therapistId) {
                    const idx = this.selectedTherapistIds.indexOf(therapistId);
                    if (idx > -1) {
                        this.selectedTherapistIds.splice(idx, 1);
                    } else {
                        this.selectedTherapistIds.push(therapistId);
                    }
                },

                openPackageModal(pkg) {
                    this.pendingItem = {
                        _pkg: pkg,
                        type: 'package',
                        name: '(Paket) ' + pkg.nama_paket,
                        _therapistIds: [],
                        _therapistNames: ''
                    };
                    this.selectedTherapistIds = [];
                    this.therapistModalOpen = true;
                },

                updateCustomItemName(index) {
                    const item = this.customPackageItems[index];
                    const prod = this.products.find(p => p.id == item.selected_product_id);
                    if (prod) {
                        item.product_name = prod.name;
                    }
                },

                addPackageToCart() {
                    for (let item of this.customPackageItems) {
                        const prod = this.products.find(p => p.id == item.selected_product_id);
                        if (!prod || prod.stock < item.quantity) {
                            Swal.fire('Stok Tidak Cukup!', `Produk ${item.product_name} tidak memiliki stok yang cukup.`,
                                'error');
                            return;
                        }
                    }

                    this.cart.push({
                        id: 'PKG-' + Date.now(),
                        package_id: this.selectedPackage.id,
                        type: 'package',
                        name: '(Paket) ' + this.selectedPackage.nama_paket,
                        price: parseFloat(this.selectedPackage.harga_paket),
                        quantity: 1,
                        therapist_ids: this.pendingPackageTherapistIds || [],
                        therapist_names: this.pendingPackageTherapistNames || '',
                        custom_items: JSON.parse(JSON.stringify(this.customPackageItems))
                    });

                    for (let item of this.customPackageItems) {
                        const prod = this.products.find(p => p.id == item.selected_product_id);
                        if (prod) prod.stock -= item.quantity;
                    }

                    this.customPackageModalOpen = false;

                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Paket ditambahkan ke keranjang',
                        showConfirmButton: false,
                        timer: 1500
                    });
                },

                // Add manual item - opens therapist modal first
                addManualItem() {
                    if (!this.manualItem.name || this.manualItem.price <= 0) return;
                    this.pendingItem = {
                        type: 'manual',
                        name: this.manualItem.name,
                        price: parseFloat(this.manualItem.price),
                        quantity: parseInt(this.manualItem.quantity) || 1
                    };
                    this.selectedTherapistIds = [];
                    this.therapistModalOpen = true;
                },

                // Filter products
                filteredProducts() {
                    return this.products.filter(prod => {
                        const matchesSearch = prod.name.toLowerCase().includes(this.search.toLowerCase()) ||
                            prod.sku.toLowerCase().includes(this.search.toLowerCase()) ||
                            (prod.barcode && prod.barcode.includes(this.search));
                        const matchesCategory = this.activeCategory === 'all' || prod.category_id === this
                            .activeCategory;
                        return matchesSearch && matchesCategory;
                    });
                },

                cartTotalItems() {
                    return this.cart.reduce((sum, item) => sum + item.quantity, 0);
                },

                openPaymentModal() {
                    this.paymentModalOpen = true;
                    this.autoSetPaidAmount();
                    this.$nextTick(() => this.initCustomerSelect2());
                },

                quickCashOptions() {
                    const totalBill = this.total();
                    if (totalBill <= 0) return [50000, 100000];
                    const options = new Set();
                    const denoms = [2000, 5000, 10000, 20000, 50000, 100000];
                    for (let denom of denoms) {
                        if (denom > totalBill) options.add(denom);
                    }
                    const next5k = Math.ceil(totalBill / 5000) * 5000;
                    const next10k = Math.ceil(totalBill / 10000) * 10000;
                    const next50k = Math.ceil(totalBill / 50000) * 50000;
                    const next100k = Math.ceil(totalBill / 100000) * 100000;
                    if (next5k > totalBill) options.add(next5k);
                    if (next10k > totalBill) options.add(next10k);
                    if (next50k > totalBill) options.add(next50k);
                    if (next100k > totalBill) options.add(next100k);
                    return Array.from(options).sort((a, b) => a - b).slice(0, 2);
                },

                selectedCustomerPoints() {
                    if (!this.customerId) return null;
                    const cust = this.customers.find(c => c.id == this.customerId);
                    return cust ? cust.points : null;
                },

                autoSetPaidAmount() {
                    if (this.paymentMethod === 'Cash' && !this.useDP) {
                        const tot = this.total();
                        if (tot > 0) {
                            const quickCash = this.quickCashOptions();
                            this.paidAmount = quickCash[0] || tot;
                        } else {
                            this.paidAmount = 0;
                        }
                    } else {
                        this.paidAmount = this.total();
                    }
                },

                // Promo toggle
                togglePromo(promoId) {
                    const idx = this.selectedPromos.indexOf(promoId);
                    if (idx > -1) {
                        this.selectedPromos.splice(idx, 1);
                    } else {
                        this.selectedPromos.push(promoId);
                    }
                    this.recalculateDiscount();
                },

                // Cart Helpers
                addToCart(product) {
                    if (product.type !== 'treatment' && product.stock <= 0) {
                        Swal.fire({
                            title: 'Stok Habis!',
                            text: `Maaf, stok ${product.name} sudah habis.`,
                            icon: 'warning',
                            confirmButtonColor: '#f59e0b'
                        });
                        return;
                    }
                    this.pendingItem = {
                        ...product,
                        type: 'product'
                    };
                    this.selectedTherapistIds = [];
                    this.therapistModalOpen = true;
                },

                confirmAddToCart() {
                    if (!this.pendingItem || this.selectedTherapistIds.length === 0) return;

                    const selectedThers = this.therapists.filter(t => this.selectedTherapistIds.includes(t.id));
                    const therapistNames = selectedThers.map(t => t.name).join(', ');

                    if (this.pendingItem.type === 'product') {
                        const existing = this.cart.find(item => item.id === this.pendingItem.id && item.type !== 'package');
                        if (existing) {
                            existing.quantity++;
                        } else {
                            this.cart.push({
                                id: this.pendingItem.id,
                                type: 'product',
                                name: this.pendingItem.name,
                                item_type: this.pendingItem.type,
                                price: this.pendingItem.price,
                                quantity: 1,
                                therapist_ids: [...this.selectedTherapistIds],
                                therapist_names: therapistNames
                            });
                        }
                        const prod = this.products.find(p => p.id === this.pendingItem.id);
                        if (prod && prod.type !== 'treatment') prod.stock--;
                    } else if (this.pendingItem.type === 'package') {
                        this.pendingPackageTherapistIds = [...this.selectedTherapistIds];
                        this.pendingPackageTherapistNames = therapistNames;
                        this.selectedPackage = this.pendingItem._pkg;
                        this.customPackageItems = (this.pendingItem._pkg.package_products || this.pendingItem._pkg
                            .packageProducts || []).map(pp => ({
                            original_product_id: pp.product_id,
                            selected_product_id: pp.product_id,
                            product_name: pp.product.name,
                            quantity: pp.quantity
                        }));
                        this.therapistModalOpen = false;
                        this.pendingItem = null;
                        this.customPackageModalOpen = true;
                        return;
                    } else if (this.pendingItem.type === 'manual') {
                        this.cart.push({
                            id: 'MANUAL-' + Date.now(),
                            type: 'manual',
                            name: this.pendingItem.name,
                            price: this.pendingItem.price,
                            quantity: this.pendingItem.quantity,
                            price_note: null,
                            therapist_ids: [...this.selectedTherapistIds],
                            therapist_names: therapistNames
                        });
                        this.manualItem = {
                            name: '',
                            price: 0,
                            quantity: 1,
                            therapist_id: ''
                        };
                    }

                    this.therapistModalOpen = false;
                    this.pendingItem = null;

                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Ditambahkan ke keranjang',
                        showConfirmButton: false,
                        timer: 1200
                    });
                },

                removeFromCart(cartId) {
                    const item = this.cart.find(i => i.id === cartId);
                    if (item) {
                        if (item.type === 'package') {
                            item.custom_items.forEach(ci => {
                                const prod = this.products.find(p => p.id == ci.selected_product_id);
                                if (prod) prod.stock += ci.quantity;
                            });
                        } else if (item.type === 'product' && item.item_type !== 'treatment') {
                            const prod = this.products.find(p => p.id === cartId);
                            if (prod) prod.stock += item.quantity;
                        }
                    }
                    this.cart = this.cart.filter(item => item.id !== cartId);
                },

                increaseQty(item) {
                    if (item.type === 'package') {
                        for (let ci of item.custom_items) {
                            const prod = this.products.find(p => p.id == ci.selected_product_id);
                            if (!prod || prod.stock < ci.quantity) {
                                Swal.fire('Stok Terbatas!', 'Stok produk dalam paket ini tidak mencukupi.', 'warning');
                                return;
                            }
                        }
                        item.quantity++;
                        item.custom_items.forEach(ci => {
                            const prod = this.products.find(p => p.id == ci.selected_product_id);
                            if (prod) prod.stock -= ci.quantity;
                        });
                    } else if (item.type === 'product' && item.item_type !== 'treatment') {
                        const prod = this.products.find(p => p.id === item.id);
                        if (!prod || prod.stock <= 0) {
                            Swal.fire('Stok Terbatas!', 'Maaf, stok tambahan tidak tersedia.', 'warning');
                            return;
                        }
                        item.quantity++;
                        prod.stock--;
                    } else {
                        item.quantity++;
                    }
                },

                decreaseQty(item) {
                    if (item.quantity > 1) {
                        item.quantity--;
                        if (item.type === 'package') {
                            item.custom_items.forEach(ci => {
                                const prod = this.products.find(p => p.id == ci.selected_product_id);
                                if (prod) prod.stock += ci.quantity;
                            });
                        } else if (item.type === 'product' && item.item_type !== 'treatment') {
                            const prod = this.products.find(p => p.id === item.id);
                            if (prod) prod.stock++;
                        }
                    } else {
                        this.removeFromCart(item.id);
                    }
                },

                clearCart(returnStock = true) {
                    if (returnStock) {
                        this.cart.forEach(item => {
                            if (item.type === 'package') {
                                item.custom_items.forEach(ci => {
                                    const prod = this.products.find(p => p.id == ci.selected_product_id);
                                    if (prod) prod.stock += (ci.quantity * item.quantity);
                                });
                            } else if (item.type === 'product' && item.item_type !== 'treatment') {
                                const prod = this.products.find(p => p.id === item.id);
                                if (prod) prod.stock += item.quantity;
                            }
                        });
                    }
                    this.cart = [];
                    this.customerId = '';
                    this.selectedPromos = [];
                    this.discount = 0;
                    this.paidAmount = 0;
                    this.useDP = false;
                    this.dpAmount = 0;
                },

                // Session Hold Methods
                saveSession() {
                    if (this.cart.length === 0) return;
                    let sessionName = 'Draft - Pelanggan Umum';
                    if (this.customerId) {
                        const cust = this.customers.find(c => c.id == this.customerId);
                        if (cust) sessionName = 'Draft - ' + cust.name;
                    }
                    sessionName += ' - ' + new Date().toLocaleTimeString('id-ID', {
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                    this.heldSessions.push({
                        name: sessionName,
                        cart: JSON.parse(JSON.stringify(this.cart)),
                        customerId: this.customerId,
                        selectedPromos: [...this.selectedPromos],
                        discount: this.discount,
                        date: new Date().toLocaleString('id-ID')
                    });
                    this.updateHeldSessionsStorage();
                    this.clearCart(true);
                    this.cartModalOpen = false;
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Sesi keranjang berhasil disimpan.',
                        showConfirmButton: false,
                        timer: 2000
                    });
                },

                updateHeldSessionsStorage() {
                    localStorage.setItem('pos_held_sessions', JSON.stringify(this.heldSessions));
                },

                loadSession(index) {
                    const session = this.heldSessions[index];
                    if (this.cart.length > 0) {
                        Swal.fire({
                            title: 'Timpa Keranjang?',
                            text: 'Keranjang Anda saat ini tidak kosong.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#10b981',
                            confirmButtonText: 'Ya, Muat',
                            cancelButtonText: 'Batal'
                        }).then((result) => {
                            if (result.isConfirmed) this.executeLoadSession(index, session);
                        });
                    } else {
                        this.executeLoadSession(index, session);
                    }
                },

                executeLoadSession(index, session) {
                    if (this.cart.length > 0) this.clearCart(true);
                    let canLoad = true;
                    let errorMsg = '';
                    for (let item of session.cart) {
                        if (item.type === 'package') {
                            for (let ci of item.custom_items) {
                                const prod = this.products.find(p => p.id == ci.selected_product_id);
                                if (!prod || prod.stock < (ci.quantity * item.quantity)) {
                                    canLoad = false;
                                    errorMsg = `Stok produk ${ci.product_name} dalam paket tidak cukup.`;
                                    break;
                                }
                            }
                        } else if (item.type === 'product' && item.item_type !== 'treatment') {
                            const prod = this.products.find(p => p.id === item.id);
                            if (!prod || prod.stock < item.quantity) {
                                canLoad = false;
                                errorMsg = `Stok produk ${item.name} tidak cukup.`;
                                break;
                            }
                        }
                        if (!canLoad) break;
                    }
                    if (!canLoad) {
                        Swal.fire({
                            title: 'Stok Tidak Cukup!',
                            text: errorMsg + ' Sesi ini tidak dapat dimuat.',
                            icon: 'error',
                            confirmButtonColor: '#ef4444'
                        });
                        return;
                    }
                    this.cart = session.cart;
                    this.customerId = session.customerId;
                    this.selectedPromos = session.selectedPromos || [];
                    this.discount = session.discount;
                    // Sync Select2 with loaded customerId
                    this.$nextTick(() => {
                        if (typeof $ !== 'undefined' && typeof $.fn.select2 !== 'undefined') {
                            $('#customer-select').val(this.customerId || '').trigger('change');
                        }
                    });
                    this.cart.forEach(item => {
                        if (item.type === 'package') {
                            item.custom_items.forEach(ci => {
                                const prod = this.products.find(p => p.id == ci.selected_product_id);
                                if (prod) prod.stock -= (ci.quantity * item.quantity);
                            });
                        } else if (item.type === 'product' && item.item_type !== 'treatment') {
                            const prod = this.products.find(p => p.id === item.id);
                            if (prod) prod.stock -= item.quantity;
                        }
                    });
                    this.heldSessions.splice(index, 1);
                    this.updateHeldSessionsStorage();
                    this.holdSessionsModalOpen = false;
                    this.recalculateDiscount();
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Sesi berhasil dimuat kembali',
                        showConfirmButton: false,
                        timer: 1500
                    });
                },

                deleteSession(index) {
                    Swal.fire({
                        title: 'Hapus Sesi?',
                        text: 'Anda yakin ingin menghapus sesi simpanan ini?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#ef4444',
                        confirmButtonText: 'Ya, Hapus',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            this.heldSessions.splice(index, 1);
                            this.updateHeldSessionsStorage();
                        }
                    });
                },

                // Calculations
                recalculateDiscount() {
                    this.discountByItem = {};
                    this.discount = 0;
                    if (this.selectedPromos.length === 0) return;

                    const promoSubtotal = this.subtotalForPromo();
                    let totalItemDiscount = 0;

                    this.selectedPromos.forEach(promoId => {
                        const promo = this.promos.find(p => p.id == promoId);
                        if (!promo) return;

                        // Check usage limit
                        if (promo.batas_penggunaan && promo.terpakai >= promo.batas_penggunaan) return;

                        if (promo.tipe_promo === 'promo_produk') {
                            this.cart.forEach(item => {
                                if (item.type === 'product') {
                                    if (promo.target_product_id && promo.target_product_id != item.id)
                                        return;
                                    const itemTotal = item.price * item.quantity;
                                    if (promo.minimal_transaksi && itemTotal < promo.minimal_transaksi)
                                        return;
                                    let d = this.calcDiscount(item.price, item.quantity, promo);
                                    const key = item.type + ':' + item.id;
                                    this.discountByItem[key] = (this.discountByItem[key] || 0) + d;
                                    totalItemDiscount += d;
                                }
                            });
                        } else if (promo.tipe_promo === 'promo_paket') {
                            this.cart.forEach(item => {
                                if (item.type === 'package') {
                                    if (promo.target_package_id && promo.target_package_id != item
                                        .package_id) return;
                                    const itemTotal = item.price * item.quantity;
                                    if (promo.minimal_transaksi && itemTotal < promo.minimal_transaksi)
                                        return;
                                    let d = this.calcDiscount(item.price, item.quantity, promo);
                                    const key = item.type + ':' + item.id;
                                    this.discountByItem[key] = (this.discountByItem[key] || 0) + d;
                                    totalItemDiscount += d;
                                }
                            });
                        } else if (promo.tipe_promo === 'minimal_pembelian') {
                            const afterItemDiscount = promoSubtotal - totalItemDiscount;
                            if (promo.minimal_transaksi && afterItemDiscount < promo.minimal_transaksi) return;
                            let d = this.calcDiscountFromTotal(afterItemDiscount, promo);
                            totalItemDiscount += d;
                        }
                    });

                    this.discount = totalItemDiscount;
                },

                itemDiscount(item) {
                    const amount = this.discountByItem[item.type + ':' + item.id] || 0;
                    if (!amount) return {
                        amount: 0,
                        percent: 0
                    };
                    const baseTotal = item.price * item.quantity;
                    return {
                        amount,
                        percent: baseTotal > 0 ? Math.round(amount / baseTotal * 100) : 0
                    };
                },

                calcDiscount(price, qty, promo) {
                    const itemTotal = price * qty;
                    if (promo.tipe_diskon === 'nominal') {
                        return Math.min(parseFloat(promo.nilai_diskon), itemTotal);
                    } else {
                        let d = itemTotal * (parseFloat(promo.nilai_diskon) / 100);
                        if (promo.maksimal_diskon > 0 && d > promo.maksimal_diskon) d = promo.maksimal_diskon;
                        return d;
                    }
                },

                calcDiscountFromTotal(total, promo) {
                    if (promo.tipe_diskon === 'nominal') {
                        return Math.min(parseFloat(promo.nilai_diskon), total);
                    } else {
                        let d = total * (parseFloat(promo.nilai_diskon) / 100);
                        if (promo.maksimal_diskon > 0 && d > promo.maksimal_diskon) d = promo.maksimal_diskon;
                        return d;
                    }
                },

                subtotal() {
                    return this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
                },

                subtotalForPromo() {
                    return this.cart.filter(item => item.type !== 'manual').reduce((sum, item) => sum + (item.price * item
                        .quantity), 0);
                },

                taxAmount() {
                    const taxable = this.subtotal() - this.discount;
                    return Math.max(0, roundToTwo(taxable * (this.taxRate / 100)));
                },

                total() {
                    const tot = this.subtotal() - this.discount + this.taxAmount();
                    return Math.max(0, tot);
                },

                change() {
                    if (this.useDP) return 0;
                    const chg = this.paidAmount - this.total();
                    return Math.max(0, chg);
                },

                openEditPriceModal(item) {
                    this.editingItem = item;
                    this.editPriceForm = {
                        price: item.price,
                        note: item.price_note || ''
                    };
                    this.editPriceModalOpen = true;
                },

                saveEditPrice() {
                    if (!this.editingItem) return;
                    const newPrice = parseInt(this.editPriceForm.price) || 0;
                    if (newPrice < 0) {
                        Swal.fire({
                            title: 'Harga Tidak Valid!',
                            text: 'Harga tidak boleh negatif.',
                            icon: 'error',
                            confirmButtonColor: '#ef4444'
                        });
                        return;
                    }
                    const item = this.cart.find(i => i.id === this.editingItem.id);
                    if (item) {
                        item.price = newPrice;
                        item.price_note = this.editPriceForm.note || null;
                    }
                    this.editPriceModalOpen = false;
                    this.editingItem = null;
                    this.recalculateDiscount();
                },

                // Formatters
                formatRupiah(value) {
                    if (value === undefined || value === null) return 'Rp 0';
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
                },

                formatShortRupiah(value) {
                    if (value >= 1000000) return (value / 1000000).toFixed(1).replace('.0', '') + ' Jt';
                    if (value >= 1000) return (value / 1000).toFixed(0) + 'K';
                    return value;
                },

                simulateBarcodeScan() {
                    const available = this.products.filter(p => p.barcode);
                    if (available.length === 0) return;
                    const randomProduct = available[Math.floor(Math.random() * available.length)];
                    this.addToCart(randomProduct);
                    try {
                        const audioCtx = new(window.AudioContext || window.webkitAudioContext)();
                        const oscillator = audioCtx.createOscillator();
                        oscillator.type = 'sine';
                        oscillator.frequency.setValueAtTime(800, audioCtx.currentTime);
                        oscillator.connect(audioCtx.destination);
                        oscillator.start();
                        oscillator.stop(audioCtx.currentTime + 0.1);
                    } catch (e) {}
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: `Barcode scan: ${randomProduct.name}`,
                        showConfirmButton: false,
                        timer: 1500
                    });
                },

                // Submit Checkout
                submitCheckout() {
                    if (this.cart.length === 0) return;
                    if (this.paymentMethod === 'Cash' && !this.useDP && this.paidAmount < this.total()) {
                        Swal.fire({
                            title: 'Pembayaran Kurang!',
                            text: 'Jumlah uang bayar tunai kurang dari total belanja.',
                            icon: 'error',
                            confirmButtonColor: '#ef4444'
                        });
                        return;
                    }

                    this.isSubmitting = true;

                    const payload = {
                        items: this.cart.map(item => {
                            if (item.type === 'package') {
                                return {
                                    type: 'package',
                                    package_id: item.package_id,
                                    quantity: item.quantity,
                                    therapist_ids: item.therapist_ids || [],
                                    custom_items: item.custom_items.map(ci => ({
                                        original_product_id: ci.original_product_id,
                                        selected_product_id: ci.selected_product_id,
                                        quantity: ci.quantity
                                    }))
                                };
                            } else if (item.type === 'manual') {
                                return {
                                    type: 'manual',
                                    name: item.name,
                                    price: item.price,
                                    quantity: item.quantity,
                                    price_note: item.price_note || null,
                                    therapist_ids: item.therapist_ids || []
                                };
                            } else {
                                return {
                                    type: 'product',
                                    product_id: item.id,
                                    quantity: item.quantity,
                                    therapist_ids: item.therapist_ids || []
                                };
                            }
                        }),
                        customer_id: this.customerId || null,
                        selected_promos: this.selectedPromos,
                        payment_method: this.paymentMethod,
                        paid_amount: this.useDP ? this.dpAmount : this.paidAmount,
                        dp_amount: this.useDP ? this.dpAmount : 0,
                        dp_method: this.useDP ? this.dpMethod : null,
                        discount: this.discount || 0,
                        tax: this.taxRate
                    };

                    fetch("{{ route('pos.checkout') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                    'content')
                            },
                            body: JSON.stringify(payload)
                        })
                        .then(response => response.json().then(data => ({
                            status: response.status,
                            body: data
                        })))
                        .then(res => {
                            this.isSubmitting = false;
                            if (res.status === 200 && res.body.success) {
                                this.lastTransaction = res.body.transaction;
                                this.lastTransactionDiscount = this.discount;
                                this.receiptItems = [...this.cart];
                                this.products = this.products.filter(p => p.stock > 0);
                                this.paymentModalOpen = false;
                                this.$nextTick(() => {
                                    this.checkoutModalOpen = true;
                                    this.autoPrintReceipt();
                                });
                            } else {
                                Swal.fire({
                                    title: 'Gagal!',
                                    text: res.body.message || 'Terjadi kesalahan sistem.',
                                    icon: 'error',
                                    confirmButtonColor: '#ef4444'
                                });
                            }
                        })
                        .catch(error => {
                            this.isSubmitting = false;
                            Swal.fire({
                                title: 'Kesalahan Jaringan!',
                                text: 'Silakan periksa koneksi internet Anda.',
                                icon: 'error',
                                confirmButtonColor: '#ef4444'
                            });
                        });
                },

                closeCheckoutModal() {
                    this.checkoutModalOpen = false;
                    this.clearCart(false);
                },

                printReceipt() {
                    const area = document.getElementById('receipt-print-area');
                    const inner = area ? area.querySelector('.font-mono') : null;
                    const savedWidth = area ? area.style.width : null;
                    const savedFont = inner ? inner.style.fontSize : null;
                    const savedLh = inner ? inner.style.lineHeight : null;
                    if (area) area.style.width = '80mm';
                    if (inner) {
                        inner.style.fontSize = '12px';
                        inner.style.lineHeight = '1.7';
                    }
                    let heightMm = 110;
                    if (area) {
                        const base = Math.max(area.scrollHeight, area.offsetHeight);
                        heightMm = Math.min(297, Math.round(base * 0.264583 + 4));
                    }
                    if (area) area.style.width = savedWidth;
                    if (inner) {
                        inner.style.fontSize = savedFont;
                        inner.style.lineHeight = savedLh;
                    }
                    this.setPageHeight(heightMm);
                    const prevTitle = document.title;
                    if (this.lastTransaction?.invoice_number) {
                        document.title = this.lastTransaction.invoice_number;
                    }
                    window.print();
                    document.title = prevTitle;
                },

                buildReceiptData() {
                    const t = this.lastTransaction || {};
                    return {
                        clinicName: this.clinicSettings.name || 'KLINIK KECANTIKAN',
                        clinicAddress: this.clinicSettings.address || '',
                        clinicPhone: this.clinicSettings.phone || '',
                        clinicHeader: this.clinicSettings.header || '',
                        clinicFooter: this.clinicSettings.footer || 'Barang yang dibeli tidak dapat ditukar.',
                        width: this.printerWidth || 80,
                        invoice: t.invoice_number || '',
                        date: t.date || '',
                        cashier: t.cashier || '',
                        customer: (t.customer || 'Walk-in').replace(' Walk-in Customer', ' Walk-in'),
                        method: this.paymentMethodLabel(t.payment_method),
                        items: this.receiptItems.map(item => {
                            const disc = this.itemDiscount(item);
                            return {
                                type: item.type || 'product',
                                name: item.name,
                                qty: item.quantity,
                                price: item.price,
                                discount: disc.amount,
                                discountPercent: disc.amount > 0 ? disc.percent : 0,
                                therapist: item.therapist_names || '',
                                note: item.price_note || ''
                            };
                        }),
                        subtotal: this.receiptSubtotal(),
                        discount: this.lastTransactionDiscount || 0,
                        taxLabel: this.taxLabel,
                        taxRate: this.taxRate,
                        tax: this.receiptTax(),
                        total: t.total || 0,
                        dp: t.dp_amount || 0,
                        remaining: t.remaining_balance || 0,
                        paid: t.paid_amount || 0,
                        change: t.change_amount || 0,
                        status: t.payment_status || ''
                    };
                },

                async autoPrintReceipt() {
                    this.isAutoPrinting = true;

                    try {
                        if (typeof window.BTPrinter === 'undefined') {
                            throw new Error('Modul printer belum dimuat.');
                        }
                        if (!window.BTPrinter.isSupported()) {
                            throw new Error('Web Bluetooth tidak tersedia di browser ini.');
                        }

                        await window.BTPrinter.print(this.buildReceiptData(), { savedOnly: true });
                    } catch (err) {
                        let message = 'Terjadi kesalahan saat mencetak.';
                        if (err && err.message === 'device_not_found') {
                            message = 'Printer belum terhubung atau belum dipilih di Pengaturan Printer.';
                        } else if (err && err.message === 'no_write_char') {
                            message = 'Printer terhubung, tetapi tidak mendukung layanan cetak yang diperlukan.';
                        } else if (err && err.message === 'not_supported') {
                            message = 'Web Bluetooth tidak tersedia di browser ini.';
                        } else if (err && err.message) {
                            message = err.message;
                        }
                        Swal.fire({
                            title: 'Cetak Otomatis Gagal',
                            text: 'Pembayaran berhasil, tetapi struk belum tercetak. ' + message + ' Setelah ditutup, Anda dapat mencetak manual.',
                            icon: 'error',
                            confirmButtonColor: '#10b981',
                            confirmButtonText: 'Tutup'
                        });
                    } finally {
                        this.isAutoPrinting = false;
                    }
                },

                async reprintBluetooth() {
                    if (this.isAutoPrinting || !this.lastTransaction) return;
                    this.isAutoPrinting = true;

                    try {
                        if (typeof window.BTPrinter === 'undefined') {
                            throw new Error('Modul printer belum dimuat.');
                        }
                        if (!window.BTPrinter.isSupported()) {
                            throw new Error('Web Bluetooth tidak tersedia di browser ini.');
                        }

                        await window.BTPrinter.print(this.buildReceiptData(), { savedOnly: true });
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Cetak ulang berhasil',
                            showConfirmButton: false,
                            timer: 1500
                        });
                    } catch (err) {
                        let message = 'Printer belum terhubung atau belum dipilih di Pengaturan Printer.';
                        if (err && err.message === 'no_write_char') {
                            message = 'Printer terhubung, tetapi tidak mendukung layanan cetak yang diperlukan.';
                        } else if (err && err.message === 'not_supported') {
                            message = 'Web Bluetooth tidak tersedia di browser ini.';
                        } else if (err && err.message && err.message !== 'device_not_found') {
                            message = err.message;
                        }

                        Swal.fire({
                            title: 'Cetak Ulang Gagal',
                            text: message + ' Setelah ditutup, Anda dapat mencetak manual.',
                            icon: 'error',
                            confirmButtonColor: '#10b981',
                            confirmButtonText: 'Tutup'
                        });
                    } finally {
                        this.isAutoPrinting = false;
                    }
                },

                downloadReceiptPdf() {
                    const t = this.lastTransaction;
                    if (!t || !t.id) return;
                    const url = "{{ route('pos.receipt.pdf', 'BT_ID') }}".replace('BT_ID', t.id);
                    const a = document.createElement('a');
                    a.href = url;
                    a.target = '_blank';
                    a.rel = 'noopener';
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                },

                setPageHeight(mm) {
                    let el = document.getElementById('dynamic-page-size');
                    if (!el) {
                        el = document.createElement('style');
                        el.id = 'dynamic-page-size';
                        document.head.appendChild(el);
                    }
                    el.textContent = `@media print { @page { size: 80mm ${mm}mm; margin: 0; } }`;
                },

                paymentMethodLabel(m) {
                    const labels = {
                        'Cash': 'Tunai',
                        'Debit Card': 'Debit',
                        'E-Wallet': 'E-Wallet',
                        'QRIS': 'QRIS',
                        'Transfer': 'Transfer'
                    };
                    return labels[m] || m || 'Cash';
                },

                receiptSubtotal() {
                    return this.receiptItems.reduce((sum, item) => sum + (item.price * item.quantity), 0);
                },

                receiptTax() {
                    const taxable = this.receiptSubtotal() - this.lastTransactionDiscount;
                    return Math.max(0, roundToTwo(taxable * (this.taxRate / 100)));
                }
            };
        }

        function roundToTwo(num) {
            return +(Math.round(num + "e+2") + "e-2");
        }
    </script>
@endsection
