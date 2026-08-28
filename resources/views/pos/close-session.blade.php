@extends('layouts.app')

@section('title', 'Tutup Kasir')
@section('page_title', 'Tutup Kasir')

@section('content')
<div class="max-w-xl mx-auto mt-6">
    <div class="card bg-base-100 border border-base-200 shadow-sm overflow-hidden">
        <div class="bg-neutral text-neutral-content px-8 py-6 text-center relative overflow-hidden">
            <!-- decorative background -->
            <div class="absolute inset-0 opacity-10 bg-[radial-gradient(circle_at_center,_var(--tw-gradient-stops))] from-base-100 via-transparent to-transparent"></div>
            
            <h2 class="text-2xl font-black relative z-10">Tutup Shift Kasir</h2>
            <p class="text-neutral-content/70 mt-2 text-sm relative z-10">Sesi dibuka pada: {{ $session->opened_at->format('d/m/Y H:i') }}</p>
        </div>

        <div class="card-body p-8">
            <div class="grid grid-cols-2 gap-4 mb-8">
                <div class="bg-base-200 rounded-box p-4 border border-base-300">
                    <span class="text-[10px] font-bold text-base-content/50 uppercase tracking-wider block mb-1">Modal Awal</span>
                    <p class="text-lg font-black">Rp {{ number_format($session->opening_amount, 0, ',', '.') }}</p>
                </div>
                <div class="bg-success/10 rounded-box p-4 border border-success/20">
                    <span class="text-[10px] font-bold text-success uppercase tracking-wider block mb-1">Total Transaksi</span>
                    <p class="text-lg font-black text-success">Rp {{ number_format($transactionsTotal, 0, ',', '.') }}</p>
                </div>
            </div>

            <div class="bg-info/10 rounded-box p-5 border border-info/20 mb-8 flex justify-between items-center">
                <div>
                    <span class="text-xs font-bold text-info uppercase tracking-wider block mb-1">Ekspektasi Uang di Laci (Sistem)</span>
                    <p class="text-2xl font-black text-info">Rp {{ number_format($systemExpected, 0, ',', '.') }}</p>
                </div>
                <div class="w-12 h-12 bg-info text-info-content rounded-full flex items-center justify-center">
                    <i class="fa-solid fa-calculator text-xl"></i>
                </div>
            </div>

            <form action="{{ route('pos.session.update') }}" method="POST">
                @csrf
                
                <div class="space-y-4">
                    <div x-data="{ 
                        amount: '{{ old('closing_amount', '') }}',
                        formatNumber(value) {
                            if (!value) return '';
                            const integerPart = value.toString().split('.')[0];
                            const num = parseInt(integerPart.replace(/\D/g, '')) || 0;
                            return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                        }
                    }">
                        <label for="closing_amount_display" class="block text-sm font-bold text-base-content mb-2">Total Aktual Uang di Laci (Rp) <span class="text-error">*</span></label>
                        <p class="text-xs text-base-content/60 mb-3">Hitung uang fisik yang ada di laci kasir saat ini dan masukkan jumlahnya di bawah ini.</p>
                        
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-base-content/50">Rp</span>
                            <input type="text" id="closing_amount_display" required
                                inputmode="numeric"
                                :value="formatNumber(amount)"
                                @input="amount = $event.target.value.replace(/\D/g, '')"
                                class="input input-bordered w-full pl-12 h-16 text-2xl font-black bg-base-100 focus:border-error focus:ring-error/20 transition-colors"
                                placeholder="0">
                            <input type="hidden" name="closing_amount" :value="amount || 0">
                        </div>
                        @error('closing_amount')
                            <p class="text-error text-xs font-bold mt-2">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-between mt-8 pt-6 border-t border-base-200 gap-4">
                    <a href="{{ route('pos.index') }}" class="btn btn-ghost">
                        Batal
                    </a>
                    <button type="submit" class="btn btn-error flex-1 text-error-content shadow-sm">
                        <i class="fa-solid fa-lock"></i> Konfirmasi & Tutup Kasir
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
