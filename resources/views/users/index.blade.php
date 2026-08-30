@extends('layouts.app')

@section('title', 'Kelola Staf')
@section('page_title', 'Kelola Akun Staf / Kasir')

@section('content')
    <div class="space-y-6" x-data="userCRUD()">
        <!-- Top Action Card -->
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-6 flex-row flex-wrap justify-between items-center gap-4">
                <div>
                    <h3 class="card-title text-base-content">Daftar Akun Staf Toko</h3>
                    <p class="text-sm text-base-content/60 mt-1">Kelola data login staf, tentukan level hak akses sesuai
                        role yang tersedia.</p>
                </div>
                @if (Auth::user()->hasPermission('users.create'))
                    <button type="button" @click="openCreateModal()" class="btn btn-primary shadow-sm">
                        <i class="fa-solid fa-plus"></i> Tambah Staf
                    </button>
                @endif
            </div>
        </div>

        <!-- Table Card -->
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-0">
                <!-- Table View -->
                <div class="overflow-x-auto">
                    <table id="users-table" class="table table-zebra w-full table-mobile-card">
                        <thead class="bg-base-200 text-base-content/70">
                            <tr>
                                <th>Nama Staf</th>
                                <th>Alamat Email</th>
                                <th>No. Telepon</th>
                                <th>Hak Akses / Role</th>
                                @if (Auth::user()->hasAnyPermission(['users.edit', 'users.delete']))
                                    <th class="text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $usr)
                                <tr>
                                    <!-- Name -->
                                    <td data-label="Nama">
                                        <div class="flex items-center gap-3">
                                            <div class="avatar placeholder">
                                                <div class="bg-neutral text-neutral-content rounded-full w-10 h-10 flex items-center justify-center">
                                                    <span class="font-bold leading-none">{{ strtoupper(substr($usr->name, 0, 1)) }}</span>
                                                </div>
                                            </div>
                                            <div>
                                                <div class="font-bold text-base-content flex items-center gap-2">
                                                    <span>{{ $usr->name }}</span>
                                                    @if($usr->id === Auth::id())
                                                        <span class="badge badge-primary badge-outline badge-xs font-bold">Akun Anda</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <!-- Email -->
                                    <td data-label="Email" class="font-mono text-sm text-base-content/70">{{ $usr->email }}</td>
                                    <!-- Phone -->
                                    <td data-label="Telepon" class="font-bold text-base-content/80">{{ $usr->phone ?? '-' }}</td>
                                    <!-- Role Badge -->
                                    <td data-label="Role">
                                        <div class="badge font-bold text-xs {{ $usr->displayRole() === 'Admin' ? 'badge-success badge-outline' : ($usr->displayRole() === 'Manager' ? 'badge-warning badge-outline' : 'badge-info badge-outline') }}">
                                            {{ $usr->displayRole() }}
                                        </div>
                                    </td>
                                    <!-- Actions -->
                                    @if (Auth::user()->hasAnyPermission(['users.edit', 'users.delete']))
                                        <td data-label="Aksi" class="text-right space-x-1">
                                        @if (Auth::user()->hasPermission('users.edit'))
                                            <button type="button" @click="openEditModal({{ Js::from($usr) }})"
                                                class="btn btn-info btn-sm btn-square" title="Edit">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                        @endif
                                        @if (Auth::user()->hasPermission('users.delete'))
                                            <button type="button" @click="submitDelete({{ Js::from($usr) }})"
                                                class="btn btn-error btn-sm btn-square"
                                                {{ $usr->id === Auth::id() ? 'disabled' : '' }} title="Hapus">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        @endif
                                        <form action="{{ route('users.destroy', $usr->id) }}" method="POST"
                                            id="delete-form-{{ $usr->id }}" class="hidden">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Create/Edit Modals (DaisyUI + Alpine.js) -->
        <div class="modal" :class="{ 'modal-open': modalOpen }">
            <div class="modal-box w-11/12 max-w-lg">
                <h3 class="font-bold text-lg" x-text="editMode ? 'Edit Staf' : 'Tambah Staf Baru'"></h3>
                <p class="py-4 text-sm text-base-content/70">Masukkan informasi kredensial staf.</p>

                <!-- Form -->
                <form :action="editMode ? '{{ route('users.index') }}/' + form.id : '{{ route('users.store') }}'"
                    method="POST" class="space-y-4">
                    @csrf
                    <template x-if="editMode">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div class="form-control w-full">
                        <label class="label">
                            <span class="label-text font-bold">Nama Staf</span>
                        </label>
                        <input type="text" id="name" name="name" x-model="form.name" required
                            class="input input-bordered w-full" placeholder="Nama lengkap staf">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="form-control w-full">
                            <label class="label">
                                <span class="label-text font-bold">Email Login</span>
                            </label>
                            <input type="email" id="email" name="email" x-model="form.email" required
                                class="input input-bordered w-full font-mono" placeholder="staf@email.com">
                        </div>

                        <div class="form-control w-full">
                            <label class="label">
                                <span class="label-text font-bold">No. HP (Opsional)</span>
                            </label>
                            <input type="text" id="phone" name="phone" x-model="form.phone"
                                class="input input-bordered w-full font-mono" placeholder="08123...">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="form-control w-full">
                            <label class="label">
                                <span class="label-text font-bold">Hak Akses / Role</span>
                            </label>
                            <select id="role" name="role" x-model="form.role" required
                                class="select select-bordered w-full">
                                @foreach ($roles as $role)
                                    <option value="{{ $role->name }}">{{ ucfirst($role->name) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-control w-full">
                            <label class="label">
                                <span class="label-text font-bold">Password</span>
                            </label>
                            <input type="password" id="password" name="password"
                                class="input input-bordered w-full font-mono"
                                :placeholder="editMode ? 'Kosongkan jika tak diubah' : 'Min. 6 karakter'"
                                :required="!editMode">
                        </div>
                    </div>

                    <div class="modal-action mt-6">
                        <button type="button" @click="modalOpen = false" class="btn">Batal</button>
                        <button type="submit" class="btn btn-primary"
                            x-text="editMode ? 'Simpan Perubahan' : 'Tambah Staf'"></button>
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
        function userCRUD() {
            return {
                modalOpen: false,
                editMode: false,

                form: {
                    id: '',
                    name: '',
                    email: '',
                    phone: '',
                    role: 'Cashier',
                    password: ''
                },

                openCreateModal() {
                    this.editMode = false;
                    this.form = {
                        id: '',
                        name: '',
                        email: '',
                        phone: '',
                        role: 'Cashier',
                        password: ''
                    };
                    this.modalOpen = true;
                },

                openEditModal(usr) {
                    this.editMode = true;
                    this.form = {
                        id: usr.id,
                        name: usr.name,
                        email: usr.email,
                        phone: usr.phone || '',
                        role: usr.role,
                        password: ''
                    };
                    this.modalOpen = true;
                },

                submitDelete(usr) {
                    if (usr.id === {{ Auth::id() }}) {
                        Swal.fire({
                            title: 'Aksi Ditolak!',
                            text: 'Anda tidak dapat menghapus akun Anda sendiri.',
                            icon: 'error',
                            confirmButtonColor: '#ef4444'
                        });
                        return;
                    }

                    Swal.fire({
                        title: 'Apakah Anda yakin?',
                        text: `Akun staf ${usr.name} akan dihapus permanently!`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#ef4444',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, Hapus!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            document.getElementById('delete-form-' + usr.id).submit();
                        }
                    });
                }
            };
        }

        document.addEventListener('DOMContentLoaded', function() {
            const dataTable = new simpleDatatables.DataTable("#users-table", {
                searchable: true,
                perPage: 10,
                labels: {
                    placeholder: "Cari staf...",
                    perPage: "data per halaman",
                    noRows: "Tidak ada staf ditemukan",
                    info: "Menampilkan {start} sampai {end} dari {rows} staf",
                }
            });
        });
    </script>
@endsection
