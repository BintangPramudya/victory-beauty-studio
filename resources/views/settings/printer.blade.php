@extends('layouts.app')

@section('title', 'Pengaturan Printer')
@section('page_title', 'Pengaturan Printer Bluetooth')

@section('styles')
<style>
    .printer-info-card {
        background: linear-gradient(135deg, #ecfdf5 0%, #f0fdf4 100%);
        border: 2px solid #bbf7d0;
    }
    .printer-status-dot {
        width: 10px; height: 10px; border-radius: 50%;
        display: inline-block; margin-right: 6px;
    }
    .printer-status-dot.connected { background: #10b981; animation: pulse 2s infinite; }
    .printer-status-dot.disconnected { background: #94a3b8; }
    .printer-status-dot.error { background: #ef4444; }

    @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }

    @media (max-width: 768px) {
        .card-body { padding: 1rem; }
        .page-header h2 { font-size: 1.1rem; }
        .page-header p { font-size: 0.7rem; }
    }
</style>
@endsection

@section('content')
<div class="mb-6">
    <div class="page-header">
        <h2 class="text-2xl font-bold text-base-content">Pengaturan Printer Bluetooth</h2>
        <p class="text-sm text-base-content/60">Kelola printer Bluetooth untuk cetak struk.</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    <!-- Card: Printer Aktif -->
    <div class="card bg-base-100 shadow-xl">
        <div class="card-body">
            <h3 class="card-title text-base font-bold mb-4">
                <i class="fa-solid fa-print text-primary mr-2"></i> Printer Aktif
            </h3>

            <div id="printerInfo" class="printer-info-card rounded-xl p-5">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-12 h-12 rounded-xl bg-white shadow-sm flex items-center justify-center">
                        <i class="fa-solid fa-print text-xl text-emerald-600"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-base-content" id="printerName">Memuat...</h4>
                        <p class="text-xs text-base-content/50" id="printerAddress">--</p>
                    </div>
                </div>
                <div class="flex items-center text-sm" id="printerStatus">
                    <span class="printer-status-dot disconnected"></span>
                    <span class="text-base-content/60">Memuat status...</span>
                </div>
                <div class="mt-3 text-xs text-base-content/40" id="printerLastUsed">Terakhir digunakan: --</div>
            </div>

            <div x-data="{ loading: false }" class="mt-4 space-y-2">
                <button @click="testPrint()" :disabled="loading" class="btn btn-primary w-full btn-sm">
                    <i class="fa-solid fa-vial mr-1"></i> Tes Cetak
                </button>
                <div class="grid grid-cols-2 gap-2">
                    <button @click="changePrinter()" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-right-left mr-1"></i> Ganti Printer
                    </button>
                    <button @click="forgetPrinter()" class="btn btn-error btn-outline btn-sm">
                        <i class="fa-solid fa-trash-can mr-1"></i> Lupakan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Card: Daftar Printer -->
    <div class="card bg-base-100 shadow-xl">
        <div class="card-body">
            <h3 class="card-title text-base font-bold mb-4">
                <i class="fa-solid fa-list text-primary mr-2"></i> Daftar Printer
            </h3>

            <div id="btPrinterList" class="space-y-2">
                <div class="text-center py-6 text-base-content/40">
                    <div class="loading loading-spinner loading-md mx-auto mb-2"></div>
                    <p class="text-sm">Memuat daftar printer...</p>
                </div>
            </div>

            <button onclick="scanPrinters()" id="btnRefreshPrinters" class="btn btn-outline btn-sm w-full mt-4">
                <i class="fa-solid fa-rotate-right mr-1"></i> Scan Ulang
            </button>
        </div>
    </div>

</div>

<!-- Modal: Loading -->
<div id="loadingOverlay" class="modal" style="z-index: 100;">
    <div class="modal-box w-64 text-center">
        <div class="loading loading-spinner loading-md text-primary"></div>
        <p id="loadingMsg" class="text-sm font-bold mt-4 text-base-content">Memproses...</p>
    </div>
</div>

@endsection

@section('scripts')
<script src="{{ asset('js/bluetooth-service.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', async function() {
        if (!BluetoothService.isNative()) {
            document.getElementById('printerInfo').innerHTML = `
                <div class="text-center py-6 text-base-content/50">
                    <i class="fa-solid fa-mobile-screen text-4xl mb-3 block text-base-content/20"></i>
                    <p class="text-sm font-semibold">Halaman ini hanya tersedia di aplikasi mobile.</p>
                    <p class="text-xs text-base-content/40 mt-1">Buka aplikasi POS Mobile untuk mengatur printer.</p>
                </div>
            `;
            document.getElementById('btPrinterList').innerHTML = '';
            document.getElementById('btnRefreshPrinters').style.display = 'none';
            return;
        }

        await loadSavedPrinter();
        await loadPrinterList();
    });

    async function loadSavedPrinter() {
        const printer = await BluetoothService.getSavedPrinter();
        const nameEl = document.getElementById('printerName');
        const addrEl = document.getElementById('printerAddress');
        const statusEl = document.getElementById('printerStatus');
        const lastEl = document.getElementById('printerLastUsed');

        if (printer) {
            nameEl.textContent = printer.name;
            addrEl.textContent = printer.address;

            try {
                statusEl.innerHTML = '<span class="printer-status-dot connected"></span><span class="text-emerald-600 font-semibold">Tersimpan</span>';
            } catch (e) {
                statusEl.innerHTML = '<span class="printer-status-dot disconnected"></span><span class="text-base-content/60">Tidak diketahui</span>';
            }

            if (printer.lastUsed) {
                const date = new Date(printer.lastUsed);
                lastEl.textContent = 'Terakhir digunakan: ' + date.toLocaleString('id-ID');
            }
        } else {
            nameEl.textContent = 'Tidak ada printer';
            addrEl.textContent = 'Belum ada printer yang tersimpan';
            statusEl.innerHTML = '<span class="printer-status-dot disconnected"></span><span class="text-base-content/60">Belum diatur</span>';
            lastEl.textContent = '';
        }
    }

    async function loadPrinterList(requestDevice = false) {
        const listEl = document.getElementById('btPrinterList');

        try {
            const printers = await BluetoothService.listPrinters({ requestDevice });
            const saved = await BluetoothService.getSavedPrinter();

            if (printers.length === 0) {
                listEl.innerHTML = `
                    <div class="text-center py-6 text-base-content/40">
                        <i class="fa-solid fa-print text-3xl mb-2 block text-base-content/20"></i>
                        <p class="text-sm font-semibold">Tidak ada printer ditemukan</p>
                        <p class="text-xs text-base-content/40 mt-1">Pastikan printer menyala dan sudah di-pairing di HP</p>
                    </div>
                `;
                return;
            }

            listEl.innerHTML = printers.map(p => `
                <div class="flex items-center justify-between p-3 border-2 rounded-xl transition-all ${saved && saved.address === p.address ? 'border-primary bg-primary/5' : 'border-base-300'}">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-lg bg-primary/10 flex items-center justify-center flex-shrink-0">
                            <i class="fa-solid fa-print text-primary text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-base-content truncate">${p.name || 'Unknown Device'}</div>
                            <div class="text-xs text-base-content/50">${p.address}</div>
                        </div>
                    </div>
                    ${saved && saved.address === p.address
                        ? '<span class="badge badge-primary badge-sm">Aktif</span>'
                        : `<button onclick="setAsDefault('${p.address}', '${(p.name || '').replace(/'/g, "\\'")}')" class="btn btn-xs btn-outline">Pilih</button>`
                    }
                </div>
            `).join('');
        } catch (e) {
            listEl.innerHTML = `
                <div class="text-center py-6 text-error/60">
                    <i class="fa-solid fa-circle-exclamation text-3xl mb-2"></i>
                    <p class="text-sm font-semibold">Gagal memuat daftar printer</p>
                    <p class="text-xs mt-1">${e.message || 'Error'}</p>
                </div>
            `;
        }
    }

    async function scanPrinters() {
        const btn = document.getElementById('btnRefreshPrinters');
        btn.disabled = true;
        btn.innerHTML = '<span class="loading loading-spinner loading-xs"></span> Scanning...';
        await loadPrinterList(true);
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-rotate-right mr-1"></i> Scan Ulang';
    }

    async function setAsDefault(address, name) {
        showLoading('Menyimpan printer...');
        await BluetoothService.savePrinter({ name, address });
        hideLoading();
        await loadSavedPrinter();
        await loadPrinterList();
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Printer berhasil diatur', showConfirmButton: false, timer: 1500 });
    }

    async function testPrint() {
        const saved = await BluetoothService.getSavedPrinter();
        if (!saved) {
            Swal.fire('Peringatan', 'Belum ada printer yang dipilih. Silakan pilih printer terlebih dahulu.', 'warning');
            return;
        }

        showLoading('Mencetak tes...');
        try {
            const text = '\x1B\x40' + // Init
                '\x1B\x61\x01' + // Center
                '================================\r\n' +
                '    TES CETAK PRINTER\r\n' +
                '================================\r\n' +
                '\r\n' +
                'Printer berhasil terhubung!\r\n' +
                '\r\n' +
                'Tanggal: ' + new Date().toLocaleString('id-ID') + '\r\n' +
                '\r\n' +
                '================================\r\n' +
                'Terima Kasih\r\n' +
                '\r\n\r\n\r\n\r\n' +
                '\x1B\x64\x04'; // Feed

            await BluetoothService.connectAndPrint(saved.address, text);
            hideLoading();
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Tes cetak berhasil', showConfirmButton: false, timer: 2000 });
        } catch (e) {
            hideLoading();
            Swal.fire('Gagal', 'Gagal mencetak tes: ' + e.message, 'error');
        }
    }

    async function changePrinter() {
        const listEl = document.getElementById('btPrinterList');
        listEl.scrollIntoView({ behavior: 'smooth' });
        await scanPrinters();
    }

    async function forgetPrinter() {
        const result = await Swal.fire({
            title: 'Lupakan Printer?',
            text: 'Printer akan dihapus dari memori. Anda harus memilih printer lagi saat cetak berikutnya.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Ya, Lupakan',
            cancelButtonText: 'Batal'
        });

        if (result.isConfirmed) {
            await BluetoothService.removeSavedPrinter();
            await loadSavedPrinter();
            await loadPrinterList();
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Printer dilupakan', showConfirmButton: false, timer: 1500 });
        }
    }

    function showLoading(msg) {
        document.getElementById('loadingMsg').textContent = msg;
        document.getElementById('loadingOverlay').classList.add('modal-open');
    }

    function hideLoading() {
        document.getElementById('loadingOverlay').classList.remove('modal-open');
    }
</script>
@endsection
