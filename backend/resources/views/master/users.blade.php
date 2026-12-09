@extends('layouts.app')

@section('title', 'Pengguna')
@section('page_title', 'Pengguna')

@section('content')
@if($errors->any())
    <div class="alert alert-danger border-0 py-2 px-3 mb-3">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div>
        <h1 class="h5 fw-semibold mb-1">Pengguna Sistem</h1>
        <p class="text-muted mb-0" style="font-size: 0.83rem;">Kelola akun Admin Diskominfo, Developer, dan Operator Perangkat Daerah.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahUser">
        Tambah Pengguna
    </button>
</div>

<div class="panel p-3">
    <div class="table-responsive">
        <table id="tabelUsers" class="table w-100">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Perangkat Daerah</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                    @php
                        $roleCls = match($u->peran) {
                            'admin' => 'st-disetujui',
                            'developer' => 'st-diverifikasi',
                            default => 'st-diajukan',
                        };
                    @endphp
                    <tr>
                        <td class="fw-medium">{{ $u->nama }}</td>
                        <td><span class="mono-code">{{ $u->username }}</span></td>
                        <td class="text-muted">{{ $u->email }}</td>
                        <td><span class="tonal-badge {{ $roleCls }}">{{ $u->peran_label }}</span></td>
                        <td class="text-muted">{{ $u->perangkatDaerah?->nama ?? '—' }}</td>
                        <td class="text-end text-nowrap">
                            <button
                                type="button"
                                class="btn btn-neutral btn-sm btn-edit-user"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEditUser"
                                data-url="{{ route('master.users.update', $u) }}"
                                data-nama="{{ $u->nama }}"
                                data-username="{{ $u->username }}"
                                data-email="{{ $u->email }}"
                                data-peran="{{ $u->peran }}"
                                data-opd="{{ $u->perangkat_daerah_id }}"
                            >
                                Ubah
                            </button>

                            @if(auth()->id() !== $u->id)
                                <form action="{{ route('master.users.destroy', $u) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus pengguna {{ $u->nama }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-neutral btn-sm text-danger">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalTambahUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('master.users.store') }}" method="POST" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title h6 fw-semibold">Tambah Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" required maxlength="150" class="form-control form-control-sm">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" required maxlength="50" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" required maxlength="150" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">Kata Sandi <span class="text-danger">*</span></label>
                        <input type="password" name="password" required minlength="8" class="form-control form-control-sm" placeholder="Min. 8 karakter">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Peran <span class="text-danger">*</span></label>
                        <select name="peran" required class="form-select form-select-sm">
                            <option value="operator">Operator Perangkat Daerah</option>
                            <option value="developer">Developer</option>
                            <option value="admin">Admin Diskominfo</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="form-label">Perangkat Daerah <span class="text-muted fw-normal">(wajib bagi operator)</span></label>
                    <select name="perangkat_daerah_id" class="form-select form-select-sm">
                        <option value="">Pilih perangkat daerah</option>
                        @foreach($perangkatDaerahList as $opd)
                            <option value="{{ $opd->id }}">{{ $opd->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer border-top py-2">
                <button type="button" class="btn btn-neutral btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formEditUser" class="modal-content border-0 shadow">
            @csrf
            @method('PUT')
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title h6 fw-semibold">Ubah Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" id="editUserNama" required maxlength="150" class="form-control form-control-sm">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" id="editUserUsername" required maxlength="50" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="editUserEmail" required maxlength="150" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">Kata Sandi Baru</label>
                        <input type="password" name="password" minlength="8" class="form-control form-control-sm" placeholder="Kosongkan jika tetap">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Peran <span class="text-danger">*</span></label>
                        <select name="peran" id="editUserPeran" required class="form-select form-select-sm">
                            <option value="operator">Operator Perangkat Daerah</option>
                            <option value="developer">Developer</option>
                            <option value="admin">Admin Diskominfo</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="form-label">Perangkat Daerah</label>
                    <select name="perangkat_daerah_id" id="editUserOpd" class="form-select form-select-sm">
                        <option value="">Pilih perangkat daerah</option>
                        @foreach($perangkatDaerahList as $opd)
                            <option value="{{ $opd->id }}">{{ $opd->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer border-top py-2">
                <button type="button" class="btn btn-neutral btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        $('#tabelUsers').DataTable({
            pageLength: 10,
            language: {
                search: 'Cari:',
                lengthMenu: '_MENU_ baris',
                info: '_START_–_END_ dari _TOTAL_ pengguna',
                paginate: { next: 'Berikutnya', previous: 'Sebelumnya' }
            }
        });

        document.querySelectorAll('.btn-edit-user').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('formEditUser').action = this.dataset.url;
                document.getElementById('editUserNama').value = this.dataset.nama || '';
                document.getElementById('editUserUsername').value = this.dataset.username || '';
                document.getElementById('editUserEmail').value = this.dataset.email || '';
                document.getElementById('editUserPeran').value = this.dataset.peran || 'operator';
                document.getElementById('editUserOpd').value = this.dataset.opd || '';
            });
        });
    });
</script>
@endpush
