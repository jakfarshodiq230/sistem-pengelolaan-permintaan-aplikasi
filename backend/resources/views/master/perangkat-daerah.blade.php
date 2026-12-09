@extends('layouts.app')

@section('title', 'Master Perangkat Daerah')
@section('page_title', 'Data Master Perangkat Daerah')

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
            <h2 class="h6 fw-bold mb-0">Daftar Perangkat Daerah & Kecamatan</h2>
            <small class="text-muted">Kelola master perangkat daerah pengusul aplikasi.</small>
        </div>
        <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahOpd">
            <i class="bi bi-plus-lg me-1"></i> Tambah Perangkat Daerah
        </button>
    </div>

    <div class="table-responsive">
        <table id="tabelOpd" class="table table-hover align-middle w-100">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    <th>Nama Perangkat Daerah</th>
                    <th>Jenis</th>
                    <th>Kontak & Alamat</th>
                    <th class="text-center">Pengguna</th>
                    <th class="text-center">Permintaan</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $opd)
                    <tr>
                        <td><code class="fw-bold">{{ $opd->kode }}</code></td>
                        <td class="fw-semibold">{{ $opd->nama }}</td>
                        <td><span class="badge text-bg-light border">{{ $opd->jenis_label }}</span></td>
                        <td class="small text-muted">
                            {{ $opd->alamat ?? '-' }}
                            @if($opd->telepon)
                                <div><i class="bi bi-telephone me-1"></i>{{ $opd->telepon }}</div>
                            @endif
                        </td>
                        <td class="text-center"><span class="badge text-bg-secondary">{{ $opd->users_count }}</span></td>
                        <td class="text-center"><span class="badge text-bg-primary">{{ $opd->permintaan_count }}</span></td>
                        <td class="text-end text-nowrap">
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-warning btn-edit-opd"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEditOpd"
                                data-url="{{ route('master.perangkat-daerah.update', $opd) }}"
                                data-kode="{{ $opd->kode }}"
                                data-nama="{{ $opd->nama }}"
                                data-jenis="{{ $opd->jenis }}"
                                data-alamat="{{ $opd->alamat }}"
                                data-telepon="{{ $opd->telepon }}"
                            >
                                <i class="bi bi-pencil"></i>
                            </button>

                            <form action="{{ route('master.perangkat-daerah.destroy', $opd) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus perangkat daerah {{ $opd->nama }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" {{ ($opd->users_count > 0 || $opd->permintaan_count > 0) ? 'disabled title=Masih_memiliki_relasi' : '' }}>
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah OPD -->
<div class="modal fade" id="modalTambahOpd" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('master.perangkat-daerah.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">Tambah Perangkat Daerah Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Kode <span class="text-danger">*</span></label>
                        <input type="text" name="kode" required maxlength="20" class="form-control form-control-sm" placeholder="DINAS-X">
                    </div>
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Jenis <span class="text-danger">*</span></label>
                        <select name="jenis" required class="form-select form-select-sm">
                            <option value="dinas">Dinas</option>
                            <option value="badan">Badan</option>
                            <option value="kecamatan">Kecamatan</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Perangkat Daerah <span class="text-danger">*</span></label>
                    <input type="text" name="nama" required maxlength="150" class="form-control form-control-sm" placeholder="Contoh: Dinas Pendidikan Contoh">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alamat</label>
                    <input type="text" name="alamat" maxlength="255" class="form-control form-control-sm" placeholder="Alamat kantor (opsional)">
                </div>
                <div>
                    <label class="form-label small fw-semibold">Telepon</label>
                    <input type="text" name="telepon" maxlength="30" class="form-control form-control-sm" placeholder="(0724) ...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit OPD -->
<div class="modal fade" id="modalEditOpd" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="formEditOpd" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">Ubah Perangkat Daerah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Kode <span class="text-danger">*</span></label>
                        <input type="text" name="kode" id="editKode" required maxlength="20" class="form-control form-control-sm">
                    </div>
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Jenis <span class="text-danger">*</span></label>
                        <select name="jenis" id="editJenis" required class="form-select form-select-sm">
                            <option value="dinas">Dinas</option>
                            <option value="badan">Badan</option>
                            <option value="kecamatan">Kecamatan</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Perangkat Daerah <span class="text-danger">*</span></label>
                    <input type="text" name="nama" id="editNama" required maxlength="150" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alamat</label>
                    <input type="text" name="alamat" id="editAlamat" maxlength="255" class="form-control form-control-sm">
                </div>
                <div>
                    <label class="form-label small fw-semibold">Telepon</label>
                    <input type="text" name="telepon" id="editTelepon" maxlength="30" class="form-control form-control-sm">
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
        $('#tabelOpd').DataTable({
            pageLength: 10,
            language: {
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_ - _END_ dari _TOTAL_ perangkat daerah',
                paginate: { next: 'Berikutnya', previous: 'Sebelumnya' }
            }
        });

        document.querySelectorAll('.btn-edit-opd').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('formEditOpd').action = this.dataset.url;
                document.getElementById('editKode').value = this.dataset.kode || '';
                document.getElementById('editNama').value = this.dataset.nama || '';
                document.getElementById('editJenis').value = this.dataset.jenis || 'dinas';
                document.getElementById('editAlamat').value = this.dataset.alamat || '';
                document.getElementById('editTelepon').value = this.dataset.telepon || '';
            });
        });
    });
</script>
@endpush
