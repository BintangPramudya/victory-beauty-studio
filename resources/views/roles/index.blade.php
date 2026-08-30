@extends('layouts.app')

@section('title', 'Kelola Role')
@section('page_title', 'Kelola Role & Hak Akses')

@section('content')
    <div class="space-y-6">
        <!-- Top Action Card -->
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-6 flex-row flex-wrap justify-between items-center gap-4">
                <div>
                    <h3 class="card-title text-base-content">Manajemen Role</h3>
                    <p class="text-sm text-base-content/60 mt-1">Kelola role pengguna dan tentukan hak akses (permissions) untuk setiap role.</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('permissions.index') }}" class="btn btn-outline btn-info shadow-sm">
                        <i class="fa-solid fa-key"></i> Lihat Permissions
                    </a>
                    @if (Auth::user()->hasPermission('roles.manage'))
                        <a href="{{ route('roles.create') }}" class="btn btn-primary shadow-sm">
                            <i class="fa-solid fa-plus"></i> Tambah Role
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- Table Card -->
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-0">
                <div class="overflow-x-auto">
                    <table id="roles-table" class="table table-zebra w-full table-mobile-card">
                        <thead class="bg-base-200 text-base-content/70">
                            <tr>
                                <th>Nama Role</th>
                                <th>Slug</th>
                                <th>Deskripsi</th>
                                <th>Jumlah Permissions</th>
                                <th>Jumlah Pengguna</th>
                                @if (Auth::user()->hasPermission('roles.manage'))
                                    <th class="text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($roles as $role)
                                <tr>
                                    <td data-label="Nama">
                                        <div class="font-bold text-base-content">{{ $role->name }}</div>
                                    </td>
                                    <td data-label="Slug">
                                        <code class="text-xs bg-base-200 px-2 py-1 rounded">{{ $role->slug }}</code>
                                    </td>
                                    <td data-label="Deskripsi" class="text-sm text-base-content/70">{{ $role->description ?? '-' }}</td>
                                    <td data-label="Permissions">
                                        <div class="badge badge-primary badge-outline">{{ $role->permissions_count }}</div>
                                    </td>
                                    <td data-label="Pengguna">
                                        <div class="badge badge-info badge-outline">{{ $role->users_count }}</div>
                                    </td>
                                    @if (Auth::user()->hasPermission('roles.manage'))
                                        <td data-label="Aksi" class="text-right space-x-1">
                                        @if (Auth::user()->hasPermission('roles.manage'))
                                            <a href="{{ route('roles.edit', $role->id) }}"
                                                class="btn btn-info btn-sm btn-square" title="Edit">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </a>
                                            <button type="button" onclick="submitDeleteRole({{ $role->id }}, '{{ $role->name }}', {{ $role->users_count }})"
                                                class="btn btn-error btn-sm btn-square" title="Hapus">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        @endif
                                        <form action="{{ route('roles.destroy', $role->id) }}" method="POST"
                                            id="delete-role-form-{{ $role->id }}" class="hidden">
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
    </div>
@endsection

@section('scripts')
    <script>
        function submitDeleteRole(id, name, usersCount) {
            if (usersCount > 0) {
                Swal.fire({
                    title: 'Tidak Bisa Dihapus!',
                    text: `Role "${name}" masih digunakan oleh ${usersCount} pengguna. Ubah role pengguna terlebih dahulu.`,
                    icon: 'warning',
                    confirmButtonColor: '#f59e0b'
                });
                return;
            }

            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: `Role "${name}" akan dihapus permanen!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-role-form-' + id).submit();
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            new simpleDatatables.DataTable("#roles-table", {
                searchable: true,
                perPage: 10,
                labels: {
                    placeholder: "Cari role...",
                    perPage: "data per halaman",
                    noRows: "Tidak ada role ditemukan",
                    info: "Menampilkan {start} sampai {end} dari {rows} role",
                }
            });
        });
    </script>
@endsection
