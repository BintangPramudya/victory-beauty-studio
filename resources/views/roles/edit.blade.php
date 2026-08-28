@extends('layouts.app')

@section('title', 'Edit Role')
@section('page_title', 'Edit Role: ' . $role->name)

@section('content')
    <div class="max-w-4xl mx-auto">
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-6">
                <h3 class="card-title text-base-content mb-4">Edit Role: {{ $role->name }}</h3>

                <form action="{{ route('roles.update', $role->id) }}" method="POST" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="form-control w-full">
                            <label class="label">
                                <span class="label-text font-bold">Nama Role</span>
                            </label>
                            <input type="text" name="name" value="{{ old('name', $role->name) }}" required
                                class="input input-bordered w-full" placeholder="Contoh: Staff Gudang"
                                oninput="document.getElementById('slug').value = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')">
                        </div>

                        <div class="form-control w-full">
                            <label class="label">
                                <span class="label-text font-bold">Slug</span>
                            </label>
                            <input type="text" id="slug" name="slug" value="{{ old('slug', $role->slug) }}" required
                                class="input input-bordered w-full font-mono" placeholder="contoh: staff-gudang">
                        </div>
                    </div>

                    <div class="form-control w-full">
                        <label class="label">
                            <span class="label-text font-bold">Deskripsi (Opsional)</span>
                        </label>
                        <textarea name="description" class="textarea textarea-bordered w-full"
                            placeholder="Deskripsi singkat tentang role ini">{{ old('description', $role->description) }}</textarea>
                    </div>

                    <div class="divider">Permissions / Hak Akses</div>

                    <div class="space-y-4">
                        @foreach ($permissions as $group => $groupPermissions)
                            <div class="card bg-base-200/50 border border-base-200">
                                <div class="card-body p-4">
                                    <div class="flex items-center justify-between mb-3">
                                        <h4 class="font-bold text-base-content capitalize">{{ ucfirst($group) }}</h4>
                                        <label class="cursor-pointer label gap-2">
                                            <span class="label-text text-xs">Pilih Semua</span>
                                            <input type="checkbox" class="checkbox checkbox-primary checkbox-sm group-toggle"
                                                data-group="{{ $group }}">
                                        </label>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                                        @foreach ($groupPermissions as $perm)
                                            <label class="cursor-pointer label gap-2 hover:bg-base-300/50 rounded-lg px-3 py-2 transition">
                                                <input type="checkbox" name="permissions[]"
                                                    value="{{ $perm->id }}"
                                                    class="checkbox checkbox-primary checkbox-sm perm-{{ $group }}"
                                                    {{ in_array($perm->id, old('permissions', $rolePermissionIds)) ? 'checked' : '' }}>
                                                <div>
                                                    <span class="label-text text-sm">{{ $perm->name }}</span>
                                                    @if($perm->description)
                                                        <span class="text-xs text-base-content/50 block">{{ $perm->description }}</span>
                                                    @endif
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="flex justify-end gap-2 mt-6">
                        <a href="{{ route('roles.index') }}" class="btn">Batal</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-save"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Check/uncheck group toggles based on current state
            document.querySelectorAll('.group-toggle').forEach(toggle => {
                const group = toggle.dataset.group;
                const checkboxes = document.querySelectorAll('.perm-' + group);
                const allChecked = Array.from(checkboxes).length > 0 && Array.from(checkboxes).every(cb => cb.checked);
                toggle.checked = allChecked;

                toggle.addEventListener('change', function() {
                    checkboxes.forEach(cb => cb.checked = this.checked);
                });
            });
        });
    </script>
@endsection
