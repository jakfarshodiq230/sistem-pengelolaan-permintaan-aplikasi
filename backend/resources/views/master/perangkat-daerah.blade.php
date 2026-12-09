@extends('layouts.app')

@section('title', 'Perangkat Daerah')
@section('page_title', 'Perangkat Daerah')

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
        <h1 class="h5 fw-semibold mb-1">Perangkat Daerah</h1>
        <p class="text-muted mb-0" style="font-size: 0.83rem;">Data dinas, badan, dan kecamatan pengusul layanan aplikasi.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahOpd">
        Tambah Perangkat Daerah
    </button>
</div>

<div class="panel p-3">
    <div class="table-responsive">
        <table id="tabelOpd" class="table w-100">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Perangkat Daerah</th>
                    <th>Kategori</th>
                    <th>Alamat & Telepon</th>
                    <th class="text-center">Pengguna</th>
                    <th class="text-center">Permintaan</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $opd)
                    <tr>
                        <td><span class="mono-code">{{ $opd->kode }}</span></td>
                        <td class="fw-medium">{{ $opd->nama }}</td>
                        <td class="text-muted">{{ $opd->jenis_label }}</td>
                        <td class="text-muted" style="font-size: 0.8rem;">
                            {{ $opd->alamat ?? '—' }}
                            @if($opd->telepon)
                                <div>{{ $opd->telepon }}</div>
                            @endif
                        </td>
                        <td class="text-center text-muted">{{ $opd->users_count }}</td>
                        <td class="text-center fw-medium">{{ $opd->permintaan_count }}</td>
                        <td class="text-end text-nowrap">
                            <button
                                type="button"
                                class="btn btn-neutral btn-sm btn-edit-opd"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEditOpd"
                                data-url="{{ route('master.perangkat-daerah.update', $opd) }}"
                                data-kode="{{ $opd->kode }}"
                                data-nama="{{ $opd->nama }}"
                                data-jenis="{{ $opd->jenis }}"
                                data-alamat="{{ $opd->alamat }}"
                                data-telepon="{{ $opd->telepon }}"
                            >
                                Ubah
                            </button>

                            <form action="{{ route('master.perangkat-daerah.destroy', $opd) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus perangkat daerah {{ $opd->nama }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-neutral btn-sm text-danger" {{ ($opd->users_count > 0 || $opd->permintaan_count > 0) ? 'disabled' : '' }}>
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalTambahOpd" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('master.perangkat-daerah.store') }}" method="POST" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title h6 fw-semibold">Tambah Perangkat Daerah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-5">
                        <label class="form-label">Kode <span class="text-danger">*</span></label>
                        <input type="text" name="kode" required maxlength="20" class="form-control form-control-sm" placeholder="DINAS-X">
                    </div>
                    <div class="col-7">
                        <label class="form-label">Kategori <span class="text-danger">*</span></label>
                        <select name="jenis" required class="form-select form-select-sm">
                            <option value="dinas">Dinas</option>
                            <option value="badan">Badan</option>
                            <option value="kecamatan">Kecamatan</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Perangkat Daerah <span class="text-danger">*</span></label>
                    <input type="text" name="nama" required maxlength="150" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <input type="text" name="alamat" maxlength="255" class="form-control form-control-sm">
                </div>
                <div>
                    <label class="form-label">Telepon</label>
                    <input type="text" name="telepon" maxlength="30" class="form-control form-control-sm">
                </div>
            </div>
            <div class="modal-footer border-top py-2">
                <button type="button" class="btn btn-neutral btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditOpd" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formEditOpd" class="modal-content border-0 shadow">
            @csrf
            @method('PUT')
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title h6 fw-semibold">Ubah Perangkat Daerah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-5">
                        <label class="form-label">Kode <span class="text-danger">*</span></label>
                        <input type="text" name="kode" id="editKode" required maxlength="20" class="form-control form-control-sm">
                    </div>
                    <div class="col-7">
                        <label class="form-label">Kategori <span class="text-danger">*</span></label>
                        <select name="jenis" id="editJenis" required class="form-select form-select-sm">
                            <option value="dinas">Dinas</option>
                            <option value="badan">Badan</option>
                            <option value="kecamatan">Kecamatan</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Perangkat Daerah <span class="text-danger">*</span></label>
                    <input type="text" name="nama" id="editNama" required maxlength="150" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <input type="text" name="alamat" id="editAlamat" maxlength="255" class="form-control form-control-sm">
                </div>
                <div>
                    <label class="form-label">Telepon</label>
                    <input type="text" name="telepon" id="editTelepon" maxlength="30" class="form-control form-control-sm">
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
        $('#tabelOpd').DataTable({
            pageLength: 10,
            language: {
                search: 'Cari:',
                lengthMenu: '_MENU_ baris',
                info: '_START_–_END_ dari _TOTAL_ data',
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
