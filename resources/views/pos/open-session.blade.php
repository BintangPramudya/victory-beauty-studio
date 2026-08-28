@extends('layouts.app')

@section('title', 'Buka Kasir')
@section('page_title', 'Buka Kasir')

@section('content')
<div class="max-w-md mx-auto mt-10">
    <div class="card bg-base-100 border border-base-200 shadow-sm">
        <div class="card-body p-8">
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-primary/10 text-primary rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i class="fa-solid fa-cash-register text-3xl"></i>
                </div>
                <h2 class="card-title justify-center text-xl font-black">Buka Kasir (Shift Baru)</h2>
                <p class="text-sm text-base-content/60 mt-1">Silakan masukkan jumlah modal awal yang ada di laci kasir saat ini sebelum memulai transaksi.</p>
            </div>

            @if(session('error'))
                <div role="alert" class="alert alert-error mb-4">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <form action="{{ route('pos.session.store') }}" method="POST">
                @csrf
                
                <div class="space-y-4" x-data="{ 
                    amount: '{{ old('opening_amount', '') }}',
                    formatNumber(value) {
                        if (!value) return '';
                        const integerPart = value.toString().split('.')[0];
                        const num = parseInt(integerPart.replace(/\D/g, '')) || 0;
                        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                    }
                }">
                    <div class="form-control w-full">
                        <label for="opening_amount_display" class="label">
                            <span class="label-text font-bold uppercase tracking-wider">Modal Awal (Rp)</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-base-content/50">Rp</span>
                            <input type="text" id="opening_amount_display" required
                                inputmode="numeric"
                                :value="formatNumber(amount)"
                                @input="amount = $event.target.value.replace(/\D/g, '')"
                                class="input input-bordered w-full pl-12 h-14 text-lg font-bold bg-base-200 focus:bg-base-100 transition-colors"
                                placeholder="0">
                            <input type="hidden" name="opening_amount" :value="amount || 0">
                        </div>
                        @error('opening_amount')
                            <label class="label">
                                <span class="label-text-alt text-error font-bold">{{ $message }}</span>
                            </label>
                        @enderror
                    </div>
                </div>

                <div class="mt-8">
                    <button type="submit" class="btn btn-primary w-full h-12 text-base shadow-sm">
                        <i class="fa-solid fa-door-open"></i> Buka Kasir & Mulai Transaksi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
