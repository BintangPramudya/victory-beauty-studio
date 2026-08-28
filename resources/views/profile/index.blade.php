@extends('layouts.app')

@section('title', 'Profil Saya')
@section('page_title', 'Profil Saya')

@section('content')
    <div class="max-w-2xl mx-auto space-y-6">

        <!-- Profile Card -->
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-6">
                <div class="flex items-center gap-4 mb-6 pb-6 border-b border-base-200">
                    <div class="avatar placeholder">
                        <div class="bg-primary text-primary-content rounded-full w-16 h-16 flex items-center justify-center">
                            <span class="text-2xl font-bold leading-none">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </span>
                        </div>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-base-content">{{ $user->name }}</h2>
                        <p class="text-sm text-base-content/60 font-mono">{{ $user->email }}</p>
                        <div class="badge badge-primary badge-outline text-xs font-bold mt-1 uppercase">
                            {{ $user->displayRole() }}
                        </div>
                    </div>
                </div>

                <!-- Edit Profile Form -->
                <form action="{{ route('profile.update') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="form-control w-full">
                        <label class="label">
                            <span class="label-text font-bold">Nama Lengkap</span>
                        </label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                            class="input input-bordered w-full" placeholder="Nama lengkap Anda">
                    </div>

                    <div class="form-control w-full">
                        <label class="label">
                            <span class="label-text font-bold">Alamat Email</span>
                        </label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                            class="input input-bordered w-full font-mono" placeholder="email@domain.com">
                    </div>

                    <div class="divider text-xs text-base-content/50">UBAH PASSWORD (opsional)</div>

                    <div class="form-control w-full">
                        <label class="label">
                            <span class="label-text font-bold">Password Saat Ini</span>
                            <span class="label-text-alt text-xs text-base-content/50">Wajib diisi untuk konfirmasi</span>
                        </label>
                        <input type="password" name="current_password" required
                            class="input input-bordered w-full font-mono" placeholder="Masukkan password saat ini">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="form-control w-full">
                            <label class="label">
                                <span class="label-text font-bold">Password Baru</span>
                            </label>
                            <input type="password" name="password"
                                class="input input-bordered w-full font-mono" placeholder="Kosongkan jika tak diubah">
                        </div>

                        <div class="form-control w-full">
                            <label class="label">
                                <span class="label-text font-bold">Konfirmasi Password Baru</span>
                            </label>
                            <input type="password" name="password_confirmation"
                                class="input input-bordered w-full font-mono" placeholder="Ulangi password baru">
                        </div>
                    </div>

                    <div class="flex justify-end mt-6">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Account Info -->
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-6">
                <h3 class="card-title text-sm font-bold text-base-content/70 mb-4">
                    <i class="fa-solid fa-circle-info"></i> Informasi Akun
                </h3>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-base-content/50">ID Pengguna</span>
                        <p class="font-mono font-bold text-base-content">#{{ $user->id }}</p>
                    </div>
                    <div>
                        <span class="text-base-content/50">Hak Akses</span>
                        <p class="font-bold text-base-content">{{ $user->displayRole() }}</p>
                    </div>
                    <div>
                        <span class="text-base-content/50">Terdaftar Sejak</span>
                        <p class="font-bold text-base-content">{{ $user->created_at->format('d/m/Y') }}</p>
                    </div>
                    <div>
                        <span class="text-base-content/50">Terakhir Diperbarui</span>
                        <p class="font-bold text-base-content">{{ $user->updated_at->format('d/m/Y H:i') }}</p>
                    </div>
                </div>
            </div>
        </div>

    </div>
@endsection
