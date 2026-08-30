@extends('layouts.app')

@section('title', 'Supplier')
@section('page_title', 'Manajemen Supplier / Pemasok')

@section('content')
<div class="space-y-6" x-data="supplierCRUD()">
    <div class="card bg-base-100 border border-base-200 shadow-sm">
        <div class="card-body p-6 flex-row flex-wrap justify-between items-center gap-4">
            <div>
                <h3 class="card-title text-base-content">Daftar Pemasok</h3>
                <p class="text-sm text-base-content/60 mt-1">Kelola data supplier dan pemasok barang.</p>
            </div>
            @if (Auth::user()->hasPermission('suppliers.create'))
                <button type="button" @click="openCreateModal()" class="btn btn-primary shadow-sm">
                    <i class="fa-solid fa-plus"></i> Tambah Supplier
                </button>
            @endif
        </div>
    </div>

    <div class="card bg-base-100 border border-base-200 shadow-sm">
        <div class="card-body p-0">
            <div class="overflow-x-auto">
                <table id="suppliers-table" class="table table-zebra w-full table-mobile-card">
                    <thead class="bg-base-200 text-base-content/70">
                        <tr>
                            <th>Nama Supplier</th>
                            <th>Kontak Person</th>
                            <th>Telepon</th>
                            <th>Email</th>
                            <th>Alamat</th>
                            <th>Status</th>
                            @if (Auth::user()->hasAnyPermission(['suppliers.edit', 'suppliers.delete']))
                                <th class="text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($suppliers as $s)
                            <tr>
                                <td data-label="Nama" class="font-bold">{{ $s->name }}</td>
                                <td data-label="Kontak" class="text-base-content/70">{{ $s->contact_person ?? '-' }}</td>
                                <td data-label="Telepon" class="font-mono text-sm">{{ $s->phone ?? '-' }}</td>
                                <td data-label="Email" class="text-sm">{{ $s->email ?? '-' }}</td>
                                <td data-label="Alamat" class="text-base-content/70 text-sm max-w-[200px] truncate">{{ $s->address ?? '-' }}</td>
                                <td data-label="Status">
                                    <div class="badge font-bold text-xs {{ $s->status === 'aktif' ? 'badge-success badge-outline' : 'badge-error badge-outline' }}">
                                        {{ $s->status }}
                                    </div>
                                </td>
                                @if (Auth::user()->hasAnyPermission(['suppliers.edit', 'suppliers.delete']))
                                    <td data-label="Aksi" class="text-right space-x-1">
                                    @if (Auth::user()->hasPermission('suppliers.edit'))
                                        <button type="button" @click="openEditModal({{ Js::from($s) }})"
                                            class="btn btn-info btn-sm btn-square" title="Edit">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                    @endif
                                    @if (Auth::user()->hasPermission('suppliers.delete'))
                                        <button type="button" @click="submitDelete({{ $s->id }})"
                                            class="btn btn-error btn-sm btn-square" title="Hapus">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    @endif
                                    <form action="{{ route('suppliers.destroy', $s->id) }}" method="POST"
                                        id="delete-form-{{ $s->id }}" class="hidden">
                                        @csrf @method('DELETE')
                                    </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-12 text-base-content/50">
                                    <i class="fa-solid fa-truck text-4xl mb-3 opacity-30"></i>
                                    <p class="text-base font-bold">Belum Ada Supplier</p>
                                    <p class="text-sm">Tambahkan supplier/pemasok barang.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal" :class="{ 'modal-open': modalOpen }">
        <div class="modal-box w-11/12 max-w-lg max-h-[90vh] overflow-hidden flex flex-col p-0">
            <div class="flex justify-between items-center p-6 border-b border-base-200">
                <h3 class="font-bold text-lg" x-text="editMode ? 'Edit Supplier' : 'Tambah Supplier Baru'"></h3>
                <button type="button" @click="modalOpen = false" class="btn btn-sm btn-circle btn-ghost">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form :action="editMode ? '{{ route('suppliers.index') }}/' + form.id : '{{ route('suppliers.store') }}'"
                method="POST" class="p-6 overflow-y-auto space-y-4">
                @csrf
                <template x-if="editMode">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="form-control w-full">
                    <label class="label"><span class="label-text font-bold">Nama Supplier</span></label>
                    <input type="text" name="name" x-model="form.name" required class="input input-bordered w-full">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="form-control w-full">
                        <label class="label"><span class="label-text font-bold">Kontak Person</span></label>
                        <input type="text" name="contact_person" x-model="form.contact_person" class="input input-bordered w-full">
                    </div>
                    <div class="form-control w-full">
                        <label class="label"><span class="label-text font-bold">Telepon</span></label>
                        <input type="text" name="phone" x-model="form.phone" class="input input-bordered w-full">
                    </div>
                </div>

                <div class="form-control w-full">
                    <label class="label"><span class="label-text font-bold">Email</span></label>
                    <input type="email" name="email" x-model="form.email" class="input input-bordered w-full">
                </div>

                <div class="form-control w-full">
                    <label class="label"><span class="label-text font-bold">Alamat</span></label>
                    <textarea name="address" x-model="form.address" rows="2" class="textarea textarea-bordered w-full"></textarea>
                </div>

                <div class="form-control w-full" x-show="editMode">
                    <label class="label"><span class="label-text font-bold">Status</span></label>
                    <select name="status" x-model="form.status" class="select select-bordered w-full">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>

                <div class="form-control w-full">
                    <label class="label"><span class="label-text font-bold">Catatan</span></label>
                    <textarea name="notes" x-model="form.notes" rows="2" class="textarea textarea-bordered w-full" placeholder="Catatan tambahan..."></textarea>
                </div>

                <div class="modal-action border-t border-base-200 pt-4 mt-2">
                    <button type="button" @click="modalOpen = false" class="btn">Batal</button>
                    <button type="submit" class="btn btn-primary" x-text="editMode ? 'Simpan Perubahan' : 'Tambah Supplier'"></button>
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
    function supplierCRUD() {
        return {
            modalOpen: false,
            editMode: false,
            form: {
                id: '',
                name: '',
                contact_person: '',
                phone: '',
                email: '',
                address: '',
                notes: '',
                status: 'aktif',
            },
            openCreateModal() {
                this.editMode = false;
                this.form = { id: '', name: '', contact_person: '', phone: '', email: '', address: '', notes: '', status: 'aktif' };
                this.modalOpen = true;
            },
            openEditModal(s) {
                this.editMode = true;
                this.form = {
                    id: s.id,
                    name: s.name,
                    contact_person: s.contact_person || '',
                    phone: s.phone || '',
                    email: s.email || '',
                    address: s.address || '',
                    notes: s.notes || '',
                    status: s.status || 'aktif',
                };
                this.modalOpen = true;
            },
            submitDelete(id) {
                Swal.fire({
                    title: 'Hapus Supplier?',
                    text: 'Data supplier akan dihapus secara permanen.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ef4444',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('delete-form-' + id).submit();
                    }
                });
            }
        };
    }

    document.addEventListener('DOMContentLoaded', function() {
        new simpleDatatables.DataTable("#suppliers-table", {
            searchable: true,
            perPage: 10,
            labels: {
                placeholder: "Cari supplier...",
                perPage: "data per halaman",
                noRows: "Tidak ada supplier ditemukan",
                info: "Menampilkan {start} sampai {end} dari {rows} supplier",
            }
        });
    });
</script>
@endsection
