@extends('layouts.app')

@section('title', 'Master Pengguna')
@section('page_title', 'Data Master Pengguna Sistem')

@section('content')
@if($errors->any())
    <div class="alert alert-danger small shadow-sm">
        <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Terdapat kesalahan input:</div>
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card-clean p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Daftar Pengguna & Hak Akses</h2>
            <small class="text-muted">Kelola akun Admin Diskominfo, Developer, dan Operator Perangkat Daerah.</small>
        </div>
        <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahUser">
            <i class="bi bi-person-plus me-1"></i> Tambah Pengguna
        </button>
    </div>

    <div class="table-responsive">
        <table id="tabelUsers" class="table table-hover align-middle w-100">
            <thead class="table-light">
                <tr>
                    <th>Nama Lengkap</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Perangkat Daerah</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                    @php
                        $roleBadge = match($u->peran) {
                            'admin' => 'dark',
                            'developer' => 'info',
                            default => 'secondary',
                        };
                    @endphp
                    <tr>
                        <td class="fw-semibold">{{ $u->nama }}</td>
                        <td><code>{{ $u->username }}</code></td>
                        <td class="small">{{ $u->email }}</td>
                        <td><span class="badge text-bg-{{ $roleBadge }}">{{ $u->peran_label }}</span></td>
                        <td>{{ $u->perangkatDaerah?->nama ?? '-' }}</td>
                        <td class="text-end text-nowrap">
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-warning btn-edit-user"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEditUser"
                                data-url="{{ route('master.users.update', $u) }}"
                                data-nama="{{ $u->nama }}"
                                data-username="{{ $u->username }}"
                                data-email="{{ $u->email }}"
                                data-peran="{{ $u->peran }}"
                                data-opd="{{ $u->perangkat_daerah_id }}"
                            >
                                <i class="bi bi-pencil"></i>
                            </button>

                            @if(auth()->id() !== $u->id)
                                <form action="{{ route('master.users.destroy', $u) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus pengguna {{ $u->nama }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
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

<!-- Modal Tambah Pengguna -->
<div class="modal fade" id="modalTambahUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('master.users.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">Tambah Pengguna Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" required maxlength="150" class="form-control form-control-sm">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" required maxlength="50" class="form-control form-control-sm" placeholder="operator.baru">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" required maxlength="150" class="form-control form-control-sm" placeholder="user@lampungutara.test">
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Kata Sandi <span class="text-danger">*</span></label>
                        <input type="password" name="password" required minlength="8" class="form-control form-control-sm" placeholder="Minimal 8 karakter">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Peran <span class="text-danger">*</span></label>
                        <select name="peran" required class="form-select form-select-sm">
                            <option value="operator">Operator Perangkat Daerah</option>
                            <option value="developer">Developer</option>
                            <option value="admin">Admin Diskominfo</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Perangkat Daerah (Wajib untuk Operator)</label>
                    <select name="perangkat_daerah_id" class="form-select form-select-sm">
                        <option value="">-- Pilih Perangkat Daerah --</option>
                        @foreach($perangkatDaerahList as $opd)
                            <option value="{{ $opd->id }}">{{ $opd->nama }} ({{ $opd->kode }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Pengguna -->
<div class="modal fade" id="modalEditUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="formEditUser" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">Ubah Data Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" id="editUserNama" required maxlength="150" class="form-control form-control-sm">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" id="editUserUsername" required maxlength="50" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="editUserEmail" required maxlength="150" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Kata Sandi Baru (Opsional)</label>
                        <input type="password" name="password" minlength="8" class="form-control form-control-sm" placeholder="Kosongkan bila tetap">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Peran <span class="text-danger">*</span></label>
                        <select name="peran" id="editUserPeran" required class="form-select form-select-sm">
                            <option value="operator">Operator Perangkat Daerah</option>
                            <option value="developer">Developer</option>
                            <option value="admin">Admin Diskominfo</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Perangkat Daerah</label>
                    <select name="perangkat_daerah_id" id="editUserOpd" class="form-select form-select-sm">
                        <option value="">-- Pilih Perangkat Daerah --</option>
                        @foreach($perangkatDaerahList as $opd)
                            <option value="{{ $opd->id }}">{{ $opd->nama }} ({{ $opd->kode }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">Simpan Perubahan</button>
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
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_ - _END_ dari _TOTAL_ pengguna',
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
