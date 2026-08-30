@extends('layouts.app')

@section('title', 'Kelola Promo')
@section('page_title', 'Kelola Promo & Diskon')

@section('content')
    <div class="space-y-6" x-data="promoCRUD()">
        <!-- Expired Promo Alert -->
        @php
            $expiredPromos = $promos->filter(function ($promo) {
                return \Carbon\Carbon::parse($promo->tanggal_selesai)->isPast() && $promo->status === 'aktif';
            });
        @endphp
        @if ($expiredPromos->count() > 0)
            <div class="alert alert-warning shadow-sm">
                <i class="fa-solid fa-triangle-exclamation text-lg"></i>
                <div>
                    <h3 class="font-bold text-sm">Ada {{ $expiredPromos->count() }} promo yang sudah kadaluarsa!</h3>
                    <p class="text-xs opacity-80">Promo berikut masa aktifnya sudah berakhir. Pertimbangkan untuk menonaktifkan atau memperpanjang masa aktifnya.</p>
                </div>
                <div class="flex flex-wrap gap-1">
                    @foreach ($expiredPromos as $ep)
                        <span class="badge badge-outline badge-sm">{{ $ep->nama_promo }}</span>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Top Action Card -->
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-6 flex-row flex-wrap justify-between items-center gap-4">
                <div>
                    <h3 class="card-title text-base-content">Promo & Diskon</h3>
                    <p class="text-sm text-base-content/60">Kelola promosi: Minimal Pembelian, Promo Produk, Promo Paket.</p>
                </div>
                @if (Auth::user()->hasPermission('promos.create'))
                    <button type="button" @click="openCreateModal()" class="btn btn-primary shadow-sm">
                        <i class="fa-solid fa-plus"></i> Tambah Promo
                    </button>
                @endif
            </div>
        </div>

        <!-- Table Card -->
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-0">
                <div class="overflow-x-auto">
                    <table id="promos-table" class="table table-zebra w-full table-mobile-card">
                        <thead class="bg-base-200 text-base-content/70">
                            <tr>
                                <th>Nama Promo</th>
                                <th>Tipe</th>
                                <th>Diskon</th>
                                <th>Periode</th>
                                <th>Stackable</th>
                                <th>Status</th>
                                @if (Auth::user()->hasAnyPermission(['promos.edit', 'promos.delete']))
                                    <th class="text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($promos as $promo)
                                <tr>
                                    <td data-label="Nama Promo">
                                        <div class="font-bold">{{ $promo->nama_promo }}</div>
                                        <div class="text-xs text-base-content/60">{{ $promo->deskripsi }}</div>
                                        @if ($promo->kode_promo)
                                            <div class="badge badge-outline font-mono text-[10px] mt-1">{{ $promo->kode_promo }}</div>
                                        @endif
                                    </td>
                                    <td data-label="Tipe">
                                        @php
                                            $tipeLabels = [
                                                'minimal_pembelian' => ['Minimal Pembelian', 'badge-info'],
                                                'promo_produk' => ['Promo Produk', 'badge-success'],
                                                'promo_paket' => ['Promo Paket', 'badge-warning'],
                                            ];
                                            $label = $tipeLabels[$promo->tipe_promo] ?? ['Lainnya', 'badge-neutral'];
                                        @endphp
                                        <span class="badge {{ $label[1] }}">{{ $label[0] }}</span>
                                        @if ($promo->targetProduct)
                                            <div class="text-[10px] text-base-content/50 mt-1">Target: {{ $promo->targetProduct->name }}</div>
                                        @endif
                                        @if ($promo->targetPackage)
                                            <div class="text-[10px] text-base-content/50 mt-1">Target: {{ $promo->targetPackage->nama_paket }}</div>
                                        @endif
                                    </td>
                                    <td data-label="Diskon">
                                        <div class="font-bold text-success">
                                            @if ($promo->tipe_diskon == 'persentase')
                                                {{ (int) $promo->nilai_diskon }}%
                                                @if ($promo->maksimal_diskon)
                                                    <span class="text-xs font-normal">(Max: Rp {{ number_format($promo->maksimal_diskon, 0, ',', '.') }})</span>
                                                @endif
                                            @else
                                                Rp {{ number_format($promo->nilai_diskon, 0, ',', '.') }}
                                            @endif
                                        </div>
                                        @if ($promo->minimal_transaksi)
                                            <div class="text-xs text-base-content/60">Min: Rp {{ number_format($promo->minimal_transaksi, 0, ',', '.') }}</div>
                                        @endif
                                        @if ($promo->batas_penggunaan)
                                            <div class="text-xs text-base-content/60">Limit: {{ $promo->terpakai }}/{{ $promo->batas_penggunaan }}</div>
                                        @endif
                                    </td>
                                    <td data-label="Periode" class="text-sm">
                                        @php
                                            $endDate = \Carbon\Carbon::parse($promo->tanggal_selesai);
                                            $isExpired = $endDate->isPast();
                                        @endphp
                                        <span class="{{ $isExpired ? 'line-through text-base-content/40' : '' }}">
                                            {{ \Carbon\Carbon::parse($promo->tanggal_mulai)->format('d/m/Y') }} -<br>
                                            {{ $endDate->format('d/m/Y') }}
                                        @if ($isExpired)
                                            <span class="badge badge-error badge-sm mt-1 gap-1">
                                                <i class="fa-solid fa-clock text-[8px]"></i> Kadaluarsa
                                            </span>
                                        @endif
                                    </td>
                                    <td data-label="Stackable">
                                        @if ($promo->stackable)
                                            <span class="badge badge-success badge-sm">Ya</span>
                                        @else
                                            <span class="badge badge-ghost badge-sm">Tidak</span>
                                        @endif
                                    </td>
                                    <td data-label="Status">
                                        @php
                                            $endDate = \Carbon\Carbon::parse($promo->tanggal_selesai);
                                            $isExpired = $endDate->isPast();
                                        @endphp
                                        @if ($isExpired)
                                            <span class="badge badge-error gap-1">
                                                <i class="fa-solid fa-clock text-[8px]"></i> Kadaluarsa
                                            </span>
                                        @elseif ($promo->status == 'aktif')
                                            <span class="badge badge-success">Aktif</span>
                                        @else
                                            <span class="badge badge-error">Nonaktif</span>
                                        @endif
                                    </td>
                                    @if (Auth::user()->hasAnyPermission(['promos.edit', 'promos.delete']))
                                        <td data-label="Aksi" class="text-right space-x-1">
                                        @if (Auth::user()->hasPermission('promos.edit'))
                                            <button type="button" data-promo="{{ json_encode($promo) }}"
                                                onclick="window.openPromoEditModal(JSON.parse(this.getAttribute('data-promo')))"
                                                class="btn btn-info btn-sm btn-square" title="Edit">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                        @endif
                                        @if (Auth::user()->hasPermission('promos.delete'))
                                            <button type="button" onclick="submitDeletePromo({{ $promo->id }})"
                                                class="btn btn-error btn-sm btn-square" title="Hapus">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        @endif
                                        <form action="{{ route('promos.destroy', $promo->id) }}" method="POST"
                                            id="delete-form-{{ $promo->id }}" class="hidden">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-12 text-base-content/50">
                                        <i class="fa-solid fa-tags text-4xl mb-3 opacity-30"></i>
                                        <p class="text-base font-bold">Belum Ada Promo</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Create/Edit Modal -->
        <div class="modal" :class="{ 'modal-open': modalOpen }">
            <div class="modal-box w-11/12 max-w-2xl max-h-[90vh] overflow-y-auto">
                <h3 class="font-bold text-lg" x-text="editMode ? 'Edit Promo' : 'Tambah Promo Baru'"></h3>

                <form :action="editMode ? '{{ route('promos.index') }}/' + promo.id : '{{ route('promos.store') }}'"
                    method="POST">
                    @csrf
                    <template x-if="editMode">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div class="space-y-4 mt-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="form-control">
                                <p class="font-bold text-xs mb-2">Nama Promo <span class="text-error">*</span></p>
                                <input type="text" name="nama_promo" x-model="promo.nama_promo" required
                                    class="input input-bordered" placeholder="cth: Promo Lebaran">
                            </div>
                            <div class="form-control">
                                <p class="font-bold text-xs mb-2">Kode Promo <span class="text-base-content/40 text-[10px]">(Opsional)</span></p>
                                <input type="text" name="kode_promo" x-model="promo.kode_promo"
                                    class="input input-bordered" placeholder="Kosongkan jika otomatis">
                            </div>
                        </div>

                        <div class="form-control">
                            <p class="font-bold text-xs mb-2">Deskripsi</p>
                            <textarea name="deskripsi" x-model="promo.deskripsi" class="textarea textarea-bordered h-20"
                                placeholder="Deskripsi singkat promo..."></textarea>
                        </div>

                        <!-- Tipe Promo -->
                        <div class="form-control">
                            <p class="font-bold text-xs mb-2">Tipe Promo <span class="text-error">*</span></p>
                            <select name="tipe_promo" x-model="promo.tipe_promo" required class="select select-bordered">
                                <option value="minimal_pembelian">Minimal Pembelian</option>
                                <option value="promo_produk">Promo Produk</option>
                                <option value="promo_paket">Promo Paket/Bundling</option>
                            </select>
                        </div>

                        <!-- Target Produk (shown if tipe_promo == promo_produk) -->
                        <div class="form-control" x-show="promo.tipe_promo === 'promo_produk'" x-transition>
                            <p class="font-bold text-xs mb-2">Target Produk <span class="text-error">*</span></p>
                            <select name="target_product_id" x-model="promo.target_product_id"
                                class="select select-bordered">
                                <option value="">Semua Produk</option>
                                @foreach ($products as $prod)
                                    <option value="{{ $prod->id }}">{{ $prod->name }} ({{ $prod->sku }})</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Target Paket (shown if tipe_promo == promo_paket) -->
                        <div class="form-control" x-show="promo.tipe_promo === 'promo_paket'" x-transition>
                            <p class="font-bold text-xs mb-2">Target Paket <span class="text-error">*</span></p>
                            <select name="target_package_id" x-model="promo.target_package_id"
                                class="select select-bordered">
                                <option value="">Semua Paket</option>
                                @foreach ($packages as $pkg)
                                    <option value="{{ $pkg->id }}">{{ $pkg->nama_paket }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="form-control">
                                <p class="font-bold text-xs mb-2">Tipe Diskon <span class="text-error">*</span></p>
                                <select name="tipe_diskon" x-model="promo.tipe_diskon" required
                                    class="select select-bordered">
                                    <option value="persentase">Persentase (%)</option>
                                    <option value="nominal">Nominal (Rp)</option>
                                </select>
                            </div>
                            <div class="form-control">
                                <p class="font-bold text-xs mb-2">Nilai Diskon <span class="text-error">*</span></p>
                                <template x-if="promo.tipe_diskon === 'nominal'">
                                    <div class="flex">
                                        <label class="input input-bordered flex items-center gap-2 w-full">
                                            <span class="text-base-content/50 font-bold text-sm">Rp</span>
                                            <input type="text" class="grow font-bold" placeholder="0" inputmode="numeric"
                                                :value="formatNumber(promo.nilai_diskon)"
                                                @input="promo.nilai_diskon = parseNumber($event.target.value)">
                                        </label>
                                        <input type="hidden" name="nilai_diskon" :value="promo.nilai_diskon">
                                    </div>
                                </template>
                                <template x-if="promo.tipe_diskon === 'persentase'">
                                    <div class="flex">
                                        <input type="number" name="nilai_diskon" x-model.number="promo.nilai_diskon"
                                            required class="input input-bordered w-full" min="0" max="100"
                                            step="1" placeholder="0" inputmode="numeric">
                                        <span class="text-base-content/50 font-bold text-sm ml-2">%</span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <template x-if="promo.tipe_diskon === 'persentase'">
                                <div class="form-control">
                                    <p class="font-bold text-xs mb-2">Maksimal Diskon <span class="text-base-content/40 text-[10px]">(Opsional)</span></p>
                                    <label class="input input-bordered flex items-center gap-2 w-full">
                                        <span class="text-base-content/50 font-bold text-sm">Rp</span>
                                        <input type="text" class="grow font-bold" placeholder="0" inputmode="numeric"
                                            :value="formatNumber(promo.maksimal_diskon)"
                                            @input="promo.maksimal_diskon = parseNumber($event.target.value)">
                                    </label>
                                    <input type="hidden" name="maksimal_diskon" :value="promo.maksimal_diskon">
                                </div>
                            </template>
                            <div class="form-control">
                                <p class="font-bold text-xs mb-2">Minimal Transaksi <span class="text-base-content/40 text-[10px]">(Opsional)</span></p>
                                <label class="input input-bordered flex items-center gap-2 w-full">
                                    <span class="text-base-content/50 font-bold text-sm">Rp</span>
                                    <input type="text" class="grow font-bold" placeholder="0" inputmode="numeric"
                                        :value="formatNumber(promo.minimal_transaksi)"
                                        @input="promo.minimal_transaksi = parseNumber($event.target.value)">
                                </label>
                                <input type="hidden" name="minimal_transaksi" :value="promo.minimal_transaksi">
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-4">
                            <div class="form-control">
                                <p class="font-bold text-xs mb-2">Tanggal Mulai <span class="text-error">*</span></p>
                                <input type="date" name="tanggal_mulai" x-model="promo.tanggal_mulai" required
                                    class="input input-bordered">
                            </div>
                            <div class="form-control">
                                <p class="font-bold text-xs mb-2">Tanggal Selesai <span class="text-error">*</span></p>
                                <input type="date" name="tanggal_selesai" x-model="promo.tanggal_selesai" required
                                    class="input input-bordered">
                            </div>
                            <div class="form-control">
                                <p class="font-bold text-xs mb-2">Status <span class="text-error">*</span></p>
                                <select name="status" x-model="promo.status" required class="select select-bordered">
                                    <option value="aktif">Aktif</option>
                                    <option value="nonaktif">Nonaktif</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-4">
                            <div class="form-control">
                                <label class="label cursor-pointer justify-start gap-2">
                                    <input type="checkbox" name="stackable" value="1"
                                        :checked="promo.stackable" class="checkbox checkbox-primary checkbox-sm">
                                    <span class="label-text font-bold text-xs">Stackable</span>
                                </label>
                            </div>
                            <div class="form-control">
                                <p class="font-bold text-xs mb-2">Prioritas</p>
                                <input type="number" name="prioritas" x-model.number="promo.prioritas"
                                    class="input input-bordered input-sm" min="0" placeholder="0">
                            </div>
                            <div class="form-control">
                                <p class="font-bold text-xs mb-2">Batas Penggunaan</p>
                                <input type="number" name="batas_penggunaan" x-model.number="promo.batas_penggunaan"
                                    class="input input-bordered input-sm" min="0" placeholder="Unlimited">
                            </div>
                        </div>
                    </div>

                    <div class="modal-action mt-6">
                        <button type="button" @click="modalOpen = false" class="btn btn-ghost">Batal</button>
                        <button type="submit" class="btn btn-primary gap-2"
                            x-text="editMode ? 'Simpan Perubahan' : 'Tambah Promo'"></button>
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
        function promoCRUD() {
            return {
                modalOpen: false,
                editMode: false,
                promo: {},

                formatNumber(value) {
                    if (value === null || value === undefined || value === '') return '';
                    const integerPart = value.toString().split('.')[0];
                    const num = parseInt(integerPart.replace(/\D/g, '')) || 0;
                    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
                },

                parseNumber(value) {
                    return parseInt(value.toString().replace(/\D/g, '')) || 0;
                },

                init() {
                    window.openPromoEditModal = (data) => {
                        this.editMode = true;
                        this.promo = JSON.parse(JSON.stringify(data));
                        if (this.promo.tanggal_mulai) {
                            this.promo.tanggal_mulai = this.promo.tanggal_mulai.substring(0, 10);
                        }
                        if (this.promo.tanggal_selesai) {
                            this.promo.tanggal_selesai = this.promo.tanggal_selesai.substring(0, 10);
                        }
                        this.promo.nilai_diskon = parseInt(this.promo.nilai_diskon) || 0;
                        this.promo.maksimal_diskon = parseInt(this.promo.maksimal_diskon) || '';
                        this.promo.minimal_transaksi = parseInt(this.promo.minimal_transaksi) || '';
                        this.promo.prioritas = parseInt(this.promo.prioritas) || 0;
                        this.promo.batas_penggunaan = parseInt(this.promo.batas_penggunaan) || '';
                        this.promo.target_product_id = this.promo.target_product_id || '';
                        this.promo.target_package_id = this.promo.target_package_id || '';
                        this.modalOpen = true;
                    };
                },

                openCreateModal() {
                    this.editMode = false;
                    this.promo = {
                        id: '',
                        nama_promo: '',
                        kode_promo: '',
                        deskripsi: '',
                        tipe_promo: 'minimal_pembelian',
                        tipe_diskon: 'persentase',
                        nilai_diskon: 0,
                        maksimal_diskon: '',
                        minimal_transaksi: '',
                        tanggal_mulai: '',
                        tanggal_selesai: '',
                        status: 'aktif',
                        stackable: false,
                        prioritas: 0,
                        batas_penggunaan: '',
                        target_product_id: '',
                        target_package_id: '',
                    };
                    this.modalOpen = true;
                }
            };
        }

        document.addEventListener('DOMContentLoaded', function() {
            const dataTable = new simpleDatatables.DataTable("#promos-table", {
                searchable: true,
                perPage: 10,
                labels: {
                    placeholder: "Cari promo...",
                    perPage: "data per halaman",
                    noRows: "Tidak ada promo ditemukan",
                    info: "Menampilkan {start} sampai {end} dari {rows} promo",
                }
            });

            @if ($errors->any())
                Swal.fire({
                    title: 'Validasi Gagal!',
                    html: `{!! implode('<br>', $errors->all()) !!}`,
                    icon: 'error',
                    confirmButtonColor: '#ef4444'
                });
            @endif
        });

        function submitDeletePromo(id) {
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: 'Promo ini akan dihapus secara permanen!',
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
    </script>
@endsection
