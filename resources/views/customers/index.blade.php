@extends('layouts.app')

@section('title', 'Kelola Pelanggan')
@section('page_title', 'Kelola Pelanggan')

@section('content')
    <div class="space-y-6" x-data="customerCRUD()">
        <!-- Top Action Card -->
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-6 flex-row flex-wrap justify-between items-center gap-4">
                <div>
                    <h3 class="card-title text-base-content">Daftar Pelanggan</h3>
                    <p class="text-sm text-base-content/60 mt-1">Kelola data pelanggan.</p>
                </div>
                @if (Auth::user()->hasPermission('customers.create'))
                    <button type="button" @click="openCreateModal()" class="btn btn-primary shadow-sm">
                        <i class="fa-solid fa-plus"></i> Tambah Pelanggan
                    </button>
                @endif
            </div>
        </div>

        <!-- Table Card -->
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-0">
                <!-- Table View -->
                <div class="overflow-x-auto">
                    <table id="customers-table" class="table table-zebra w-full table-mobile-card">
                        <thead class="bg-base-200 text-base-content/70">
                            <tr>
                                <th>Nama Pelanggan</th>
                                <th>No. HP</th>
                                <th>Tanggal Lahir</th>
                                <th>No. Registrasi</th>
                                @if (Auth::user()->hasAnyPermission(['customers.edit', 'customers.delete']))
                                    <th class="text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($customers as $cust)
                                <tr>
                                    <!-- Name -->
                                    <td data-label="Nama">
                                        <div class="flex items-center gap-3">
                                            <div class="avatar placeholder">
                                                <div
                                                    class="bg-primary/10 text-primary rounded-full w-10 h-10 border border-primary/20 font-bold flex items-center justify-center">
                                                    <span>{{ strtoupper(substr($cust->name, 0, 1)) }}</span>
                                                </div>
                                            </div>
                                            <div>
                                                <div class="font-bold text-base-content">{{ $cust->name }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <!-- No HP -->
                                    <td data-label="No. HP" class="font-mono text-sm">{{ $cust->phone ?? '-' }}</td>
                                    <!-- Tanggal Lahir -->
                                    <td data-label="Tgl Lahir" class="text-sm">{{ $cust->tanggal_lahir ? \Carbon\Carbon::parse($cust->tanggal_lahir)->format('d/m/Y') : '-' }}</td>
                                    <!-- No Registrasi -->
                                    <td data-label="No. Reg" class="font-mono text-sm">{{ $cust->no_registrasi ?? '-' }}</td>
                                    <!-- Actions -->
                                    @if (Auth::user()->hasAnyPermission(['customers.edit', 'customers.delete']))
                                        <td data-label="Aksi" class="text-right space-x-1">
                                        @if (Auth::user()->hasPermission('customers.edit'))
                                            <button type="button" @click="openEditModal({{ Js::from($cust) }})"
                                                class="btn btn-info btn-sm btn-square" title="Edit">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                        @endif
                                        @if (Auth::user()->hasPermission('customers.delete'))
                                            <button type="button" @click="submitDelete({{ $cust->id }})"
                                                class="btn btn-error btn-sm btn-square" title="Hapus">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        @endif
                                        <form action="{{ route('customers.destroy', $cust->id) }}" method="POST"
                                            id="delete-form-{{ $cust->id }}" class="hidden">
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
                <h3 class="font-bold text-lg" x-text="editMode ? 'Edit Pelanggan' : 'Tambah Pelanggan Baru'"></h3>
                <p class="py-4 text-sm text-base-content/70">Silakan masukkan data pelanggan yang diperlukan.</p>

                <form :action="editMode ? '{{ route('customers.index') }}/' + form.id : '{{ route('customers.store') }}'"
                    method="POST">
                    @csrf
                    <template x-if="editMode">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div class="form-control w-full">
                        <label class="label">
                            <span class="label-text font-bold">Nama Pelanggan</span>
                        </label>
                        <input type="text" id="name" name="name" x-model="form.name" required
                            class="input input-bordered w-full" placeholder="Nama lengkap pelanggan">
                    </div>

                    <div class="form-control w-full mt-2">
                        <label class="label">
                            <span class="label-text font-bold">No. Registrasi</span>
                        </label>
                        <input type="text" id="no_registrasi" name="no_registrasi" x-model="form.no_registrasi"
                            class="input input-bordered w-full font-mono" placeholder="Contoh: REG-001">
                    </div>

                    <div class="grid grid-cols-2 gap-4 mt-2">
                        <div class="form-control w-full">
                            <label class="label">
                                <span class="label-text font-bold">No HP / WhatsApp</span>
                            </label>
                            <input type="text" id="phone" name="phone" x-model="form.phone"
                                class="input input-bordered w-full font-mono" placeholder="Contoh: 0812345...">
                        </div>

                        <div class="form-control w-full">
                            <label class="label">
                                <span class="label-text font-bold">Tanggal Lahir</span>
                            </label>
                            <input type="date" id="tanggal_lahir" name="tanggal_lahir" x-model="form.tanggal_lahir"
                                class="input input-bordered w-full">
                        </div>
                    </div>

                    <div class="modal-action mt-6">
                        <button type="button" @click="modalOpen = false" class="btn">Batal</button>
                        <button type="submit" class="btn btn-primary"
                            x-text="editMode ? 'Simpan Perubahan' : 'Tambah Pelanggan'"></button>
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
        function customerCRUD() {
            return {
                modalOpen: false,
                editMode: false,

                form: {
                    id: '',
                    name: '',
                    no_registrasi: '',
                    phone: '',
                    tanggal_lahir: '',
                },

                openCreateModal() {
                    this.editMode = false;
                    this.form = {
                        id: '',
                        name: '',
                        no_registrasi: '',
                        phone: '',
                        tanggal_lahir: '',
                    };
                    this.modalOpen = true;
                },

                openEditModal(cust) {
                    this.editMode = true;
                    this.form = {
                        id: cust.id,
                        name: cust.name,
                        no_registrasi: cust.no_registrasi || '',
                        phone: cust.phone || '',
                        tanggal_lahir: cust.tanggal_lahir ? cust.tanggal_lahir.substring(0, 10) : '',
                    };
                    this.modalOpen = true;
                },

                submitDelete(id) {
                    Swal.fire({
                        title: 'Apakah Anda yakin?',
                        text: 'Pelanggan ini akan dihapus secara permanen!',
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
            const dataTable = new simpleDatatables.DataTable("#customers-table", {
                searchable: true,
                perPage: 10,
                labels: {
                    placeholder: "Cari pelanggan...",
                    perPage: "data per halaman",
                    noRows: "Tidak ada pelanggan ditemukan",
                    info: "Menampilkan {start} sampai {end} dari {rows} pelanggan",
                }
            });
        });
    </script>
@endsection
