@extends('layouts.app')

@section('title', 'Pengaturan Struk')
@section('page_title', 'Pengaturan Struk & Identitas Klinik')

@section('content')
    <div class="space-y-6" x-data="receiptPreview()">
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-6">
                <h3 class="card-title text-base-content">
                    <i class="fa-solid fa-gear text-secondary"></i> Pengaturan Struk
                </h3>
                <p class="text-sm text-base-content/60">Atur identitas klinik yang tampil pada struk cetak dan PDF.</p>

                @if(session('success'))
                    <div class="alert alert-success mt-4">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data" class="mt-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="form-control">
                            <label class="label">
                                <span class="label-text font-bold">Nama Klinik / Toko</span>
                            </label>
                            <input type="text" name="clinic_name" value="{{ $settings['clinic_name'] }}" required
                                class="input input-bordered w-full" placeholder="Nama klinik atau toko"
                                x-model="clinicName">
                        </div>

                        <div class="form-control">
                            <label class="label">
                                <span class="label-text font-bold">No. Telepon</span>
                            </label>
                            <input type="text" name="clinic_phone" value="{{ $settings['clinic_phone'] }}"
                                class="input input-bordered w-full" placeholder="Contoh: 0812-3456-7890"
                                x-model="clinicPhone">
                        </div>
                    </div>

                    <div class="form-control mt-4">
                        <label class="label">
                            <span class="label-text font-bold">Alamat</span>
                        </label>
                        <textarea name="clinic_address" rows="2" class="textarea textarea-bordered w-full"
                            placeholder="Alamat lengkap klinik" x-model="clinicAddress">{{ $settings['clinic_address'] }}</textarea>
                    </div>

                    <div class="form-control mt-4">
                        <label class="label">
                            <span class="label-text font-bold">Pesan Footer Struk</span>
                        </label>
                        <input type="text" name="clinic_footer" value="{{ $settings['clinic_footer'] }}"
                            class="input input-bordered w-full" placeholder="Contoh: Barang yang dibeli tidak dapat ditukar."
                            x-model="clinicFooter">
                    </div>

                    <div class="form-control mt-4">
                        <label class="label">
                            <span class="label-text font-bold">Logo Klinik</span>
                        </label>
                        <div class="flex items-center gap-4">
                            <input type="file" name="clinic_logo" accept="image/*"
                                class="file-input file-input-bordered w-full max-w-xs"
                                @change="handleLogo($event)">
                            <input type="hidden" name="remove_logo" value="1" x-show="logoRemoved" x-model="logoRemovedChecked">
                            @if($settings['clinic_logo'])
                                <div class="avatar" x-show="!logoRemoved">
                                    <div class="w-12 h-12 rounded">
                                        <img src="{{ asset($settings['clinic_logo']) }}" alt="Logo" id="current-logo">
                                    </div>
                                </div>
                                <button type="button" class="btn btn-error btn-xs gap-1" x-show="!logoRemoved"
                                    @click="logoRemoved = true; logoUrl = ''">
                                    <i class="fa-solid fa-trash"></i> Hapus
                                </button>
                            @endif
                            <div x-show="logoRemoved" class="text-sm text-error">
                                <i class="fa-solid fa-circle-info"></i> Logo akan dihapus saat disimpan
                            </div>
                        </div>
                        <label class="label">
                            <span class="label-text-alt text-base-content/50">Format: PNG, JPG, SVG. Maks 2MB.</span>
                        </label>
                    </div>

                    <div class="divider text-base-content/40 text-xs mt-6 mb-2">PENGATURAN PAJAK</div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="form-control">
                            <label class="label">
                                <span class="label-text font-bold">Tarif Pajak (%)</span>
                            </label>
                            <input type="number" name="tax_rate" value="{{ $settings['tax_rate'] }}" required
                                min="0" max="100" step="0.5"
                                class="input input-bordered w-full" placeholder="Contoh: 11"
                                x-model="taxRate">
                            <label class="label">
                                <span class="label-text-alt text-base-content/50">Persentase pajak yang dikenakan.</span>
                            </label>
                        </div>

                        <div class="form-control">
                            <label class="label">
                                <span class="label-text font-bold">Label Pajak</span>
                            </label>
                            <input type="text" name="tax_label" value="{{ $settings['tax_label'] }}"
                                class="input input-bordered w-full" placeholder="Contoh: PPN"
                                x-model="taxLabel">
                            <label class="label">
                                <span class="label-text-alt text-base-content/50">Nama pajak yang tampil di struk.</span>
                            </label>
                        </div>
                    </div>

                    <div class="divider text-base-content/40 text-xs mt-6 mb-2">PRINTER BLUETOOTH</div>

                    <div class="form-control">
                        <label class="label">
                            <span class="label-text font-bold">Lebar Kertas Printer Thermal</span>
                        </label>
                        <select name="printer_width" class="select select-bordered w-full max-w-xs"
                            x-model="printerWidth">
                            <option value="80">80 mm (48 karakter)</option>
                            <option value="58">58 mm (32 karakter)</option>
                        </select>
                        <label class="label">
                            <span class="label-text-alt text-base-content/50">Menentukan jumlah karakter per baris struk saat mencetak via Bluetooth. Pastikan printer dalam mode BLE dan halaman dibuka via Chrome/Edge dengan HTTPS.</span>
                        </label>
                    </div>

                    <div class="mt-6">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Preview Struk --}}
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-6">
                <h3 class="card-title text-base-content">
                    <i class="fa-solid fa-eye text-secondary"></i> Preview Struk
                </h3>
                <p class="text-sm text-base-content/60">Pratinjau tampilan struk cetak berdasarkan pengaturan di atas.</p>

                <div class="flex justify-center mt-4">
                    <div class="receipt-preview bg-white shadow-lg" style="width: 300px; font-family: 'Courier New', Courier, monospace; padding: 16px; font-size: 12px; line-height: 1.5;">
                        {{-- Header --}}
                        <div style="text-align: center;">
                            <template x-if="logoUrl">
                                <img :src="logoUrl" alt="Logo" style="max-width: 60px; max-height: 60px; margin: 0 auto 8px; display: block;">
                            </template>
                            <div style="font-weight: bold; font-size: 14px; letter-spacing: 0.5px; margin-bottom: 2px;" x-text="clinicName ? clinicName.toUpperCase() : 'NAMA KLINIK'"></div>
                            <template x-if="clinicAddress">
                                <div style="font-size: 10px; color: #6b7280; line-height: 1.4;" x-text="clinicAddress"></div>
                            </template>
                            <template x-if="clinicPhone">
                                <div style="font-size: 10px; color: #6b7280;">Telp: <span x-text="clinicPhone"></span></div>
                            </template>
                        </div>

                        <div style="border-top: 2px double #9ca3af; margin: 10px 0;"></div>

                        <div style="text-align: center; font-size: 10px; font-weight: bold; letter-spacing: 1px; color: #374151;">STRUK PEMBELIAN</div>

                        {{-- Info Transaksi (Contoh) --}}
                        <div style="margin-top: 8px;">
                            <div style="display: flex; justify-content: space-between; font-size: 10px;">
                                <span>No. Invoice</span>
                                <span style="font-weight: bold;">INV-20260728-001</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-size: 10px;">
                                <span>Tanggal</span>
                                <span x-text="currentDate"></span>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-size: 10px;">
                                <span>Kasir</span>
                                <span>Admin</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-size: 10px;">
                                <span>Pelanggan</span>
                                <span>Walk-in</span>
                            </div>
                        </div>

                        <div style="border-bottom: 1px dashed #9ca3af; margin: 10px 0;"></div>

                        {{-- Items (Contoh) --}}
                        <div>
                            <div style="margin: 6px 0;">
                                <div style="display: flex; justify-content: space-between; font-size: 10px;">
                                    <span style="font-weight: bold;">Facial Brightening</span>
                                    <span style="font-weight: bold;">Rp 350.000</span>
                                </div>
                                <div style="color: #6b7280; font-size: 9px; margin-top: 2px;">1 x Rp 350.000</div>
                            </div>
                            <div style="margin: 6px 0;">
                                <div style="display: flex; justify-content: space-between; font-size: 10px;">
                                    <span style="font-weight: bold;">Hair Serum</span>
                                    <span style="font-weight: bold;">Rp 125.000</span>
                                </div>
                                <div style="color: #6b7280; font-size: 9px; margin-top: 2px;">1 x Rp 125.000</div>
                            </div>
                        </div>

                        <div style="border-bottom: 1px dashed #9ca3af; margin: 10px 0;"></div>

                        {{-- Summary --}}
                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 10px; margin: 3px 0;">
                                <span>Subtotal</span>
                                <span>Rp 475.000</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-size: 10px; margin: 3px 0;" x-show="taxRate > 0">
                                <span x-text="taxLabel + ' (' + taxRate + '%)'"></span>
                                <span x-text="'Rp ' + formatNumber(475000 * taxRate / 100)"></span>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-size: 12px; font-weight: bold; border-top: 1px dotted #9ca3af; padding-top: 4px; margin-top: 6px;">
                                <span>TOTAL</span>
                                <span x-text="'Rp ' + formatNumber(475000 + (475000 * taxRate / 100))"></span>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-size: 10px; margin-top: 6px;">
                                <span>Tunai (Tunai)</span>
                                <span x-text="'Rp ' + formatNumber(500000)"></span>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-size: 10px; font-weight: bold;">
                                <span>Kembalian</span>
                                <span x-text="'Rp ' + formatNumber(500000 - (475000 + (475000 * taxRate / 100)))"></span>
                            </div>
                        </div>

                        <div style="border-top: 2px double #9ca3af; margin: 12px 0;"></div>

                        {{-- Footer --}}
                        <div style="text-align: center; font-size: 9px; color: #6b7280; margin-top: 12px; line-height: 1.4;">
                            <div style="font-weight: bold; font-size: 11px; margin-bottom: 4px;">TERIMA KASIH</div>
                            <div x-text="clinicFooter || 'Barang yang dibeli tidak dapat ditukar.'"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function receiptPreview() {
            const now = new Date();
            const day = String(now.getDate()).padStart(2, '0');
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const year = now.getFullYear();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');

            return {
                clinicName: '{{ $settings["clinic_name"] }}',
                clinicPhone: '{{ $settings["clinic_phone"] }}',
                clinicAddress: '{!! str_replace("'", "\\'", $settings["clinic_address"]) !!}',
                clinicFooter: '{{ $settings["clinic_footer"] }}',
                taxRate: {{ $settings["tax_rate"] }},
                taxLabel: '{{ $settings["tax_label"] }}',
                printerWidth: '{{ $settings["printer_width"] }}',
                logoUrl: @if($settings['clinic_logo']) '{{ asset($settings["clinic_logo"]) }}' @else '' @endif,
                logoRemoved: false,
                logoRemovedChecked: '1',
                currentDate: `${day}/${month}/${year} ${hours}:${minutes}`,
                handleLogo(event) {
                    const file = event.target.files[0];
                    if (file) {
                        this.logoUrl = URL.createObjectURL(file);
                        this.logoRemoved = false;
                    }
                },
                formatNumber(num) {
                    return Math.round(num).toLocaleString('id-ID');
                }
            }
        }
    </script>
@endsection
