@extends('layouts.app')

@section('title', 'Pengaturan Struk')
@section('page_title', 'Pengaturan Klinik & Struk')

@section('styles')
<style>
    .form-group { margin-bottom: 1rem; }
    .form-label {
        display: block;
        font-weight: 700;
        font-size: 0.8rem;
        color: #374151;
        margin-bottom: 0.375rem;
    }
    .form-hint {
        display: block;
        font-size: 0.7rem;
        color: #9ca3af;
        margin-top: 0.25rem;
        line-height: 1.4;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }

    @media (max-width: 768px) {
        .card-body { padding: 1rem; }
        .card-title { font-size: 0.9rem; }

        .preview-receipt {
            width: 100% !important;
            max-width: 260px;
            font-size: 8px;
            padding: 12px;
        }
        .preview-receipt .clinic-name { font-size: 0.7rem; }
        .preview-receipt .flex { font-size: 7px; }

        .page-header h2 { font-size: 1.1rem; }
        .page-header p { font-size: 0.7rem; }
    }

    @media (max-width: 380px) {
        .preview-receipt {
            max-width: 220px;
            font-size: 7px;
            padding: 8px;
        }
    }
</style>
@endsection

@section('content')
<div class="mb-6">
    <div class="page-header">
        <h2 class="text-2xl font-bold text-base-content">Pengaturan Klinik & Struk</h2>
        <p class="text-sm text-base-content/60">Atur informasi klinik dan tampilan struk kasir.</p>
    </div>
</div>

<form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    @if(session('success'))
    <div class="alert alert-success mb-6">
        <i class="fa-solid fa-circle-check"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Card: Informasi Klinik -->
        <div class="card bg-base-100 shadow-xl">
            <div class="card-body">
                <h3 class="card-title text-base font-bold mb-4">
                    <i class="fa-solid fa-store text-primary mr-2"></i> Informasi Klinik
                </h3>

                <div class="form-group">
                    <label class="form-label" for="clinic_name">Nama Klinik</label>
                    <input type="text" name="clinic_name" id="clinic_name" value="{{ old('clinic_name', $settings['clinic_name']) }}" class="input input-bordered w-full" required />
                    <span class="form-hint">Nama klinik tampil di sidebar dan struk.</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="clinic_address">Alamat Klinik</label>
                    <textarea name="clinic_address" id="clinic_address" class="textarea textarea-bordered w-full" rows="3">{{ old('clinic_address', $settings['clinic_address']) }}</textarea>
                    <span class="form-hint">Akan dicetak di bawah nama klinik pada struk.</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="clinic_phone">No. Telepon</label>
                    <input type="text" name="clinic_phone" id="clinic_phone" value="{{ old('clinic_phone', $settings['clinic_phone']) }}" class="input input-bordered w-full" placeholder="Contoh: 0812-3456-7890" />
                </div>

                <div class="form-group">
                    <label class="form-label">Logo Klinik</label>

                    @if($settings['clinic_logo'])
                    <div class="mb-3 flex items-center gap-3">
                        <img src="{{ asset($settings['clinic_logo']) }}" alt="Logo" class="w-16 h-16 object-contain rounded-lg border border-base-300 bg-white p-1">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="remove_logo" value="1" class="checkbox checkbox-error checkbox-sm">
                            <span class="text-error text-xs font-bold">Hapus Logo</span>
                        </label>
                    </div>
                    @endif

                    <input type="file" name="clinic_logo" accept="image/png,image/jpeg,image/jpg,image/svg+xml" class="file-input file-input-bordered w-full" onchange="previewLogo(this)">
                    <span class="form-hint">Format: PNG, JPG, SVG. Maks: 2MB. Logo tampil di sidebar & struk.</span>

                    <div id="logo-preview-container" style="display: none;" class="mt-3">
                        <img id="logo-preview" class="w-16 h-16 object-contain rounded-lg border border-success bg-white p-1">
                        <span class="text-xs text-success font-bold mt-1 block">Logo baru</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card: Pengaturan Struk -->
        <div class="card bg-base-100 shadow-xl">
            <div class="card-body">
                <h3 class="card-title text-base font-bold mb-4">
                    <i class="fa-solid fa-receipt text-primary mr-2"></i> Pengaturan Struk
                </h3>

                <div class="form-group">
                    <label class="form-label" for="receipt_header">Teks Header (Opsional)</label>
                    <textarea name="receipt_header" id="receipt_header" class="textarea textarea-bordered w-full" rows="2" placeholder="Contoh: Selamat Datang di Klinik Kami">{{ old('receipt_header', $settings['receipt_header'] ?? '') }}</textarea>
                    <span class="form-hint">Teks yang muncul di atas detail transaksi.</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="clinic_footer">Pesan Penutup (Footer)</label>
                    <textarea name="clinic_footer" id="clinic_footer" class="textarea textarea-bordered w-full" rows="2">{{ old('clinic_footer', $settings['clinic_footer']) }}</textarea>
                    <span class="form-hint">Contoh: "Terima Kasih, Barang yang sudah dibeli tidak dapat ditukar."</span>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="form-group">
                        <label class="form-label" for="printer_width">Ukuran Kertas</label>
                        <select name="printer_width" id="printer_width" class="select select-bordered w-full">
                            <option value="58" {{ ($settings['printer_width'] ?? '80') == '58' ? 'selected' : '' }}>58mm (32 Karakter)</option>
                            <option value="80" {{ ($settings['printer_width'] ?? '') == '80' ? 'selected' : '' }}>80mm (48 Karakter)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="tax_rate">Pajak (%)</label>
                        <input type="number" name="tax_rate" id="tax_rate" value="{{ old('tax_rate', $settings['tax_rate']) }}" class="input input-bordered w-full" min="0" max="100" step="0.5" required />
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="tax_label">Label Pajak</label>
                    <input type="text" name="tax_label" id="tax_label" value="{{ old('tax_label', $settings['tax_label']) }}" class="input input-bordered w-full" placeholder="Contoh: PPN" />
                    <span class="form-hint">Nama pajak yang tampil di struk.</span>
                </div>

                <div class="form-group mt-2">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="show_logo" value="1" class="checkbox checkbox-primary checkbox-sm" {{ ($settings['show_logo'] ?? '1') == '1' ? 'checked' : '' }} />
                        <span class="font-bold text-sm">Tampilkan Logo di Struk</span>
                    </label>
                </div>

                <div class="form-group">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="show_qr" value="1" class="checkbox checkbox-primary checkbox-sm" {{ ($settings['show_qr'] ?? '1') == '1' ? 'checked' : '' }} />
                        <span class="font-bold text-sm">Tampilkan QR Code di Struk</span>
                    </label>
                </div>
            </div>
        </div>

    </div>

    <!-- Preview Section -->
    <div class="card bg-base-100 shadow-xl mt-6">
        <div class="card-body">
            <h3 class="card-title text-base font-bold mb-4">
                <i class="fa-solid fa-eye text-primary mr-2"></i> Preview Struk
            </h3>
            <div class="flex justify-center">
                <div class="bg-white text-black p-4 font-mono text-[10px] leading-tight border rounded-lg preview-receipt" style="width: 280px;" id="receipt-preview">
                    <div class="text-center space-y-1">
                        @if(($settings['show_logo'] ?? '1') == '1')
                        <div class="flex justify-center mb-1">
                            @if($settings['clinic_logo'])
                                <img src="{{ asset($settings['clinic_logo']) }}" alt="Logo" class="w-8 h-8 object-contain rounded">
                            @else
                                <span class="flex items-center justify-center w-7 h-7 rounded-lg bg-black text-white font-bold text-sm shadow">{{ substr($settings['clinic_name'], 0, 1) }}</span>
                            @endif
                        </div>
                        @endif
                        <h3 class="text-xs font-extrabold clinic-name">{{ strtoupper($settings['clinic_name']) }}</h3>
                        @if(!empty($settings['receipt_header'] ?? ''))
                        <p class="text-gray-600">{{ $settings['receipt_header'] }}</p>
                        @endif
                        @if($settings['clinic_address'])
                        <p class="text-gray-600">{{ $settings['clinic_address'] }}</p>
                        @endif
                        @if($settings['clinic_phone'])
                        <p class="text-gray-600">Telp: {{ $settings['clinic_phone'] }}</p>
                        @endif
                        <div class="border-b border-dashed border-gray-400 my-2"></div>
                        <div class="text-left space-y-1">
                            <div class="flex justify-between"><span>No. Invoice:</span><span class="font-bold">INV-20260724-0001</span></div>
                            <div class="flex justify-between"><span>Tanggal:</span><span>{{ now()->format('d/m/Y H:i') }}</span></div>
                            <div class="flex justify-between"><span>Kasir:</span><span>Admin</span></div>
                        </div>
                        <div class="border-b border-dashed border-gray-400 my-2"></div>
                        <div class="text-left space-y-1">
                            <div class="flex justify-between"><span>Contoh Produk</span><span>Rp 15.000</span></div>
                            <div class="text-gray-500 text-[9px]">1 pcs x Rp 15.000</div>
                        </div>
                        <div class="border-b border-dashed border-gray-400 my-2"></div>
                        <div class="text-right space-y-1">
                            <div class="flex justify-between"><span>Subtotal:</span><span>Rp 15.000</span></div>
                            @if(($settings['tax_rate'] ?? 0) > 0)
                            <div class="flex justify-between"><span>{{ $settings['tax_label'] }} ({{ $settings['tax_rate'] }}%):</span><span>Rp 1.650</span></div>
                            @endif
                            <div class="flex justify-between font-bold border-t border-dotted border-gray-400 pt-1 mt-1"><span>TOTAL:</span><span>Rp 16.650</span></div>
                            <div class="flex justify-between"><span>Tunai:</span><span>Rp 20.000</span></div>
                            <div class="flex justify-between"><span>Kembalian:</span><span class="font-bold">Rp 3.350</span></div>
                        </div>
                        <div class="border-b border-dashed border-gray-400 my-3"></div>
                        @if(($settings['show_qr'] ?? '1') == '1')
                        <div class="flex flex-col items-center space-y-1">
                            <i class="fa-solid fa-qrcode text-4xl text-black"></i>
                            <span class="text-[7px] text-gray-500 uppercase font-bold tracking-wider">Pindai Struk</span>
                        </div>
                        @endif
                        <p class="text-[9px] font-bold uppercase tracking-widest mt-2">TERIMA KASIH</p>
                        <p class="text-[9px] text-gray-500">{{ $settings['clinic_footer'] }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if (Auth::user()->hasPermission('settings.edit'))
        <div class="flex justify-end mt-6">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-save"></i> Simpan Pengaturan
            </button>
        </div>
    @endif
</form>

<script>
function previewLogo(input) {
    const container = document.getElementById('logo-preview-container');
    const preview = document.getElementById('logo-preview');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            container.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        container.style.display = 'none';
    }
}
</script>
@endsection
