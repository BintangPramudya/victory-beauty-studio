@extends('layouts.app')

@section('title', 'Export Ulang Tahun')
@section('page_title', 'Export Data Ulang Tahun Pelanggan')

@section('content')
    <div class="space-y-6">
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-6">
                <h3 class="card-title text-base-content">
                    <i class="fa-solid fa-cake-candles text-secondary"></i> Export Ulang Tahun
                </h3>
                <p class="text-sm text-base-content/60">Filter pelanggan berdasarkan bulan ulang tahun dan export ke Excel atau CSV.</p>

                <form action="{{ route('birthday.export') }}" method="GET" class="mt-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="form-control">
                            <label class="label">
                                <span class="label-text font-bold">Bulan</span>
                            </label>
                            <select name="bulan" required class="select select-bordered w-full">
                                @php
                                    $months = [
                                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                                    ];
                                @endphp
                                @foreach ($months as $num => $name)
                                    <option value="{{ $num }}" {{ $num == (int)date('m') ? 'selected' : '' }}>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="label">
                                <span class="label-text font-bold">Format</span>
                            </label>
                            <select name="format" required class="select select-bordered w-full">
                                <option value="xlsx">Excel (.xls)</option>
                                <option value="csv">CSV (.csv)</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="label">
                                <span class="label-text font-bold">&nbsp;</span>
                            </label>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-download"></i> Export
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Preview -->
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-6">
                <h3 class="card-title text-sm text-base-content">
                    <i class="fa-solid fa-eye text-primary"></i> Preview Data
                </h3>
                <p class="text-xs text-base-content/60 mb-4">Data pelanggan yang lahir di bulan yang dipilih.</p>

                <div id="preview-section" x-data="birthdayPreview()">
                    <div class="flex gap-2 mb-4">
                        <select x-model="selectedMonth" @change="loadPreview()" class="select select-bordered select-sm">
                            @foreach ($months as $num => $name)
                                <option value="{{ $num }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        <span x-show="loading" class="loading loading-spinner loading-sm"></span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="table table-zebra table-sm table-mobile-card">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>No. Registrasi</th>
                                    <th>No. HP</th>
                                    <th>Tanggal Lahir</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-if="!loading && previewData.length === 0">
                                    <tr>
                                        <td colspan="5" class="text-center text-base-content/50 py-8">
                                            Tidak ada data ulang tahun di bulan ini.
                                        </td>
                                    </tr>
                                </template>
                                <template x-for="(item, index) in previewData" :key="index">
                                    <tr>
                                        <td data-label="No" x-text="index + 1"></td>
                                        <td data-label="Nama" x-text="item.name"></td>
                                        <td data-label="No. Reg" x-text="item.no_registrasi" class="font-mono"></td>
                                        <td data-label="No. HP" x-text="item.phone"></td>
                                        <td data-label="Tgl Lahir" x-text="item.tanggal_lahir"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <template x-if="!loading && previewData.length > 0">
                        <p class="text-xs text-base-content/50 mt-2">Total: <span x-text="previewData.length"></span> pelanggan</p>
                    </template>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        function birthdayPreview() {
            return {
                loading: false,
                previewData: [],
                selectedMonth: {{ (int)date('m') }},
                init() {
                    this.loadPreview();
                },
                async loadPreview() {
                    this.loading = true;
                    this.previewData = [];
                    try {
                        const response = await fetch('{{ route("birthday.export.preview") }}?bulan=' + this.selectedMonth);
                        const result = await response.json();
                        this.previewData = result.data;
                    } catch (error) {
                        console.error('Gagal memuat preview:', error);
                    } finally {
                        this.loading = false;
                    }
                }
            };
        }
    </script>
@endsection
