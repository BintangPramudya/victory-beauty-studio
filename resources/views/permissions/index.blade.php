@extends('layouts.app')

@section('title', 'Permissions')
@section('page_title', 'Daftar Permissions / Hak Akses')

@section('content')
    <div class="space-y-6">
        <!-- Top Action Card -->
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-6 flex-row flex-wrap justify-between items-center gap-4">
                <div>
                    <h3 class="card-title text-base-content">Daftar Permissions</h3>
                    <p class="text-sm text-base-content/60 mt-1">Berikut adalah semua hak akses (permissions) yang tersedia di sistem. Permissions diatur melalui Role.</p>
                </div>
                <a href="{{ route('roles.index') }}" class="btn btn-outline btn-primary shadow-sm">
                    <i class="fa-solid fa-arrow-left"></i> Kembali ke Roles
                </a>
            </div>
        </div>

        <!-- Permissions by Group -->
        @foreach ($permissions as $group => $groupPermissions)
            <div class="card bg-base-100 border border-base-200 shadow-sm">
                <div class="card-body p-6">
                    <h3 class="card-title text-base-content capitalize text-lg mb-4">
                        <i class="fa-solid fa-folder-open text-primary"></i>
                        {{ ucfirst($group) }}
                    </h3>
                    <div class="overflow-x-auto">
                        <table class="table table-zebra w-full table-mobile-card">
                            <thead class="bg-base-200 text-base-content/70">
                                <tr>
                                    <th>Nama Permission</th>
                                    <th>Slug</th>
                                    <th>Deskripsi</th>
                                    <th>Digunakan oleh Role</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($groupPermissions as $perm)
                                    <tr>
                                        <td data-label="Nama" class="font-bold">{{ $perm->name }}</td>
                                        <td data-label="Slug">
                                            <code class="text-xs bg-base-200 px-2 py-1 rounded">{{ $perm->slug }}</code>
                                        </td>
                                        <td data-label="Deskripsi" class="text-sm text-base-content/70">{{ $perm->description ?? '-' }}</td>
                                        <td data-label="Role">
                                            <div class="badge badge-primary badge-outline">{{ $perm->roles_count }}</div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
