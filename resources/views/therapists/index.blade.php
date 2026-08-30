@extends('layouts.app')

@section('title', 'Kelola Terapis')
@section('page_title', 'Kelola Terapis')

@section('content')
    <div class="space-y-6" x-data="therapistCRUD()">
        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-6 flex-row flex-wrap justify-between items-center gap-4">
                <div>
                    <h3 class="card-title text-base-content">Master Terapis</h3>
                    <p class="text-sm text-base-content/60">Daftar terapis klinik. Pilih terapis aktif langsung dari POS saat transaksi.</p>
                </div>
                @if (Auth::user()->hasPermission('therapists.create'))
                    <button type="button" @click="openCreateModal()" class="btn btn-primary shadow-sm">
                        <i class="fa-solid fa-plus"></i> Tambah Terapis
                    </button>
                @endif
            </div>
        </div>

        <div class="card bg-base-100 border border-base-200 shadow-sm">
            <div class="card-body p-0">
                <div class="overflow-x-auto">
                    <table id="therapists-table" class="table table-zebra w-full table-mobile-card">
                        <thead class="bg-base-200 text-base-content/70">
                            <tr>
                                <th>Nama</th>
                                <th>Telepon</th>
                                <th>Alamat</th>
                                <th>Status</th>
                                @if (Auth::user()->hasAnyPermission(['therapists.edit', 'therapists.delete']))
                                    <th class="text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($therapists as $therapist)
                                <tr>
                                    <td data-label="Nama">
                                        <div class="flex items-center gap-3">
                                            <div class="avatar placeholder">
                                                <div class="bg-secondary/10 text-secondary rounded-full w-10 h-10 border border-secondary/20 font-bold flex items-center justify-center">
                                                    <span>{{ strtoupper(substr($therapist->name, 0, 1)) }}</span>
                                                </div>
                                            </div>
                                            <div>
                                                <div class="font-bold text-base-content">{{ $therapist->name }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Telepon" class="font-mono text-sm">{{ $therapist->phone ?? '-' }}</td>
                                    <td data-label="Alamat" class="text-sm text-base-content/60 max-w-[200px] truncate">{{ $therapist->address ?? '-' }}</td>
                                    <td data-label="Status">
                                        @if ($therapist->status == 'aktif')
                                            <span class="badge badge-success">Aktif</span>
                                        @else
                                            <span class="badge badge-error">Nonaktif</span>
                                        @endif
                                    </td>
                                    @if (Auth::user()->hasAnyPermission(['therapists.edit', 'therapists.delete']))
                                        <td data-label="Aksi" class="text-right space-x-1">
                                        @if (Auth::user()->hasPermission('therapists.edit'))
                                            <button type="button" data-therapist="{{ json_encode($therapist) }}"
                                                onclick="window.openTherapistEditModal(JSON.parse(this.getAttribute('data-therapist')))"
                                                class="btn btn-info btn-sm btn-square" title="Edit">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                        @endif
                                        @if (Auth::user()->hasPermission('therapists.delete'))
                                            <button type="button" onclick="submitDeleteTherapist({{ $therapist->id }})"
                                                class="btn btn-error btn-sm btn-square" title="Hapus">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        @endif
                                        <form action="{{ route('therapists.destroy', $therapist->id) }}" method="POST"
                                            id="delete-form-{{ $therapist->id }}" class="hidden">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-12 text-base-content/50">
                                        <i class="fa-solid fa-user-nurse text-4xl mb-3 opacity-30"></i>
                                        <p class="text-base font-bold">Belum Ada Terapis</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Create/Edit Modal -->
        <div class="modal" :class="{ 'modal-open': modalOpen }">
            <div class="modal-box w-11/12 max-w-lg">
                <h3 class="font-bold text-lg" x-text="editMode ? 'Edit Terapis' : 'Tambah Terapis Baru'"></h3>

                <form :action="editMode ? '{{ route('therapists.index') }}/' + form.id : '{{ route('therapists.store') }}'"
                    method="POST">
                    @csrf
                    <template x-if="editMode">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div class="space-y-4 mt-4">
                        <div class="form-control">
                            <p class="font-bold text-xs mb-2">Nama Terapis <span class="text-error">*</span></p>
                            <input type="text" name="name" x-model="form.name" required
                                class="input input-bordered" placeholder="Nama lengkap terapis">
                        </div>
                        <div class="form-control">
                            <p class="font-bold text-xs mb-2">No. HP</p>
                            <input type="text" name="phone" x-model="form.phone"
                                class="input input-bordered" placeholder="0812345...">
                        </div>
                        <div class="form-control">
                            <p class="font-bold text-xs mb-2">Alamat</p>
                            <textarea name="address" x-model="form.address" class="textarea textarea-bordered h-20"
                                placeholder="Alamat terapis..."></textarea>
                        </div>
                        <div class="form-control">
                            <p class="font-bold text-xs mb-2">Status <span class="text-error">*</span></p>
                            <select name="status" x-model="form.status" required class="select select-bordered">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <div class="modal-action mt-6">
                        <button type="button" @click="modalOpen = false" class="btn btn-ghost">Batal</button>
                        <button type="submit" class="btn btn-primary gap-2"
                            x-text="editMode ? 'Simpan Perubahan' : 'Tambah Terapis'"></button>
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
        function therapistCRUD() {
            return {
                modalOpen: false,
                editMode: false,
                form: { id: '', name: '', phone: '', address: '', status: 'aktif' },

                init() {
                    window.openTherapistEditModal = (data) => {
                        this.editMode = true;
                        this.form = JSON.parse(JSON.stringify(data));
                        this.modalOpen = true;
                    };
                },

                openCreateModal() {
                    this.editMode = false;
                    this.form = { id: '', name: '', phone: '', address: '', status: 'aktif' };
                    this.modalOpen = true;
                }
            };
        }

        document.addEventListener('DOMContentLoaded', function() {
            new simpleDatatables.DataTable("#therapists-table", {
                searchable: true,
                perPage: 10,
                labels: {
                    placeholder: "Cari terapis...",
                    perPage: "data per halaman",
                    noRows: "Tidak ada terapis ditemukan",
                    info: "Menampilkan {start} sampai {end} dari {rows} terapis",
                }
            });
        });

        function submitDeleteTherapist(id) {
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: 'Terapis ini akan dihapus secara permanen!',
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
    </script>
@endsection
