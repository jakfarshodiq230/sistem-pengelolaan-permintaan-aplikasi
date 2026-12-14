@extends('layouts.app')

@section('title', 'Master Template Tahapan')
@section('page_title', 'Master Tahapan')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div>
        <h1 class="h5 fw-semibold mb-1">Master Template Tahapan &amp; Sub-Step</h1>
        <p class="text-muted mb-0" style="font-size: 0.83rem;">
            Atur alur langkah bawaan per kategori permintaan yang otomatis dibentuk saat usulan disetujui.
        </p>
    </div>

    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahStep">
        <i class="bi bi-plus-lg me-1"></i>Tambah Step Utama
    </button>
</div>

<!-- Tab Kategori Permintaan -->
<div class="panel p-2 mb-3 d-flex flex-wrap gap-1">
    @foreach($jenisLabels as $jKey => $jLabel)
        <a
            href="{{ route('master.template-tahapan.index', ['jenis' => $jKey]) }}"
            class="btn btn-sm {{ $selectedJenis === $jKey ? 'btn-primary' : 'btn-neutral border-0' }}"
        >
            {{ $jLabel }}
        </a>
    @endforeach
</div>

<div class="d-flex flex-column gap-3">
    @php
        $totalBobotKategori = max(1, (int) $templates->where('aktif', true)->sum('bobot'));
    @endphp
    @forelse($templates as $tpl)
        @php
            $tplBobotPct = min(100, max(5, (int) round(($tpl->bobot / $totalBobotKategori) * 100)));
        @endphp
        <div class="panel p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="mono-code">Step {{ $tpl->urutan }}</span>
                        <span class="fw-semibold text-dark">{{ $tpl->nama_tahapan }}</span>
                        @if($tpl->wajib_bukti)
                            <span class="tonal-badge st-diverifikasi">Wajib Bukti</span>
                        @endif
                        @if(!$tpl->aktif)
                            <span class="tonal-badge st-ditolak">Nonaktif</span>
                        @endif
                    </div>
                    <div class="d-flex align-items-center gap-2 mb-1" style="max-width: 260px;">
                        <div class="progress flex-grow-1" style="height: 6px; background: #e2e8f0; border-radius: 999px;">
                            <div class="progress-bar" style="width: {{ $tplBobotPct }}%; background-color: #0052cc; border-radius: 999px;"></div>
                        </div>
                        <span class="text-muted text-nowrap" style="font-size: 0.74rem;">Bobot {{ $tpl->bobot }} ({{ $tplBobotPct }}%)</span>
                    </div>
                    @if($tpl->deskripsi_panduan)
                        <div class="text-muted rich-html mb-0" style="font-size: 0.82rem;">{!! \App\Support\HtmlSanitizer::clean($tpl->deskripsi_panduan) !!}</div>
                    @endif
                </div>

                <div class="d-flex flex-wrap gap-1">
                    <button
                        type="button"
                        class="btn btn-neutral btn-sm js-add-sub"
                        data-parent-id="{{ $tpl->id }}"
                        data-parent-nama="{{ $tpl->nama_tahapan }}"
                        data-bs-toggle="modal"
                        data-bs-target="#modalTambahSubStep"
                    >
                        + Sub-Step
                    </button>
                    <button
                        type="button"
                        class="btn btn-neutral btn-sm js-edit-tpl"
                        data-url="{{ route('master.template-tahapan.update', $tpl) }}"
                        data-urutan="{{ $tpl->urutan }}"
                        data-nama="{{ $tpl->nama_tahapan }}"
                        data-deskripsi="{{ $tpl->deskripsi_panduan }}"
                        data-bobot="{{ $tpl->bobot }}"
                        data-wajib="{{ $tpl->wajib_bukti ? '1' : '0' }}"
                        data-aktif="{{ $tpl->aktif ? '1' : '0' }}"
                        data-bs-toggle="modal"
                        data-bs-target="#modalEditTpl"
                    >
                        Ubah
                    </button>
                    <form action="{{ route('master.template-tahapan.destroy', $tpl) }}" method="POST" onsubmit="return confirm('Hapus step {{ $tpl->nama_tahapan }} beserta seluruh sub-step di bawahnya?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-neutral btn-sm text-danger">Hapus</button>
                    </form>
                </div>
            </div>

            @if($tpl->subTahapan->isNotEmpty())
                @php
                    $totalSubBobot = max(1, (int) $tpl->subTahapan->where('aktif', true)->sum('bobot'));
                @endphp
                <div class="mt-3 ps-3 border-start" style="border-width: 2px !important; border-color: #dbeafe !important;">
                    @foreach($tpl->subTahapan as $sub)
                        @php
                            $subBobotPct = min(100, max(5, (int) round(($sub->bobot / $totalSubBobot) * 100)));
                        @endphp
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="text-muted fw-semibold" style="font-size: 0.76rem;">{{ $tpl->urutan }}.{{ $sub->urutan }}</span>
                                    <span class="fw-medium text-dark" style="font-size: 0.85rem;">{{ $sub->nama_tahapan }}</span>
                                    @if($sub->wajib_bukti)
                                        <span class="tonal-badge st-diverifikasi" style="font-size: 0.7rem;">Wajib Bukti</span>
                                    @endif
                                    @if(!$sub->aktif)
                                        <span class="tonal-badge st-ditolak" style="font-size: 0.7rem;">Nonaktif</span>
                                    @endif
                                </div>
                                <div class="d-flex align-items-center gap-2 mt-1" style="max-width: 240px;">
                                    <div class="progress flex-grow-1" style="height: 5px; background: #e2e8f0; border-radius: 999px;">
                                        <div class="progress-bar" style="width: {{ $subBobotPct }}%; background-color: #0ea5e9; border-radius: 999px;"></div>
                                    </div>
                                    <span class="text-muted text-nowrap" style="font-size: 0.72rem;">Bobot {{ $sub->bobot }} ({{ $subBobotPct }}%)</span>
                                </div>
                                @if($sub->deskripsi_panduan)
                                    <div class="text-muted rich-html" style="font-size: 0.77rem;">{!! \App\Support\HtmlSanitizer::clean($sub->deskripsi_panduan) !!}</div>
                                @endif
                            </div>

                            <div class="d-flex gap-1">
                                <button
                                    type="button"
                                    class="btn btn-neutral btn-sm js-edit-tpl"
                                    data-url="{{ route('master.template-tahapan.update', $sub) }}"
                                    data-urutan="{{ $sub->urutan }}"
                                    data-nama="{{ $sub->nama_tahapan }}"
                                    data-deskripsi="{{ $sub->deskripsi_panduan }}"
                                    data-bobot="{{ $sub->bobot }}"
                                    data-wajib="{{ $sub->wajib_bukti ? '1' : '0' }}"
                                    data-aktif="{{ $sub->aktif ? '1' : '0' }}"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEditTpl"
                                >
                                    Ubah
                                </button>
                                <form action="{{ route('master.template-tahapan.destroy', $sub) }}" method="POST" onsubmit="return confirm('Hapus sub-step {{ $sub->nama_tahapan }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-neutral btn-sm text-danger">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @empty
        <div class="panel p-4 text-center text-muted" style="font-size: 0.85rem;">
            Belum ada template tahapan untuk kategori <strong>{{ $jenisLabels[$selectedJenis] ?? $selectedJenis }}</strong>. Klik <strong>Tambah Step Utama</strong> untuk memulai.
        </div>
    @endforelse
</div>

<!-- Modal Tambah Step Utama -->
<div class="modal fade" id="modalTambahStep" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('master.template-tahapan.store') }}" method="POST" class="modal-content border-0 shadow">
            @csrf
            <input type="hidden" name="jenis" value="{{ $selectedJenis }}">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title h6 fw-semibold">Tambah Step Utama ({{ $jenisLabels[$selectedJenis] ?? $selectedJenis }})</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama Tahapan <span class="text-danger">*</span></label>
                    <input type="text" name="nama_tahapan" required maxlength="150" class="form-control form-control-sm" placeholder="Misal: Analisa Kebutuhan Sistem">
                </div>
                <div class="mb-3">
                    <label class="form-label">Urutan</label>
                    <input type="number" name="urutan" min="1" value="{{ $templates->count() + 1 }}" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    @include('components.bobot-progress-input', ['inputId' => 'addTplBobot', 'value' => 1])
                </div>
                <div class="mb-3">
                    <label class="form-label">Panduan / Keterangan</label>
                    <textarea name="deskripsi_panduan" rows="2" class="form-control form-control-sm" placeholder="Keluaran yang diharapkan..."></textarea>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="wajib_bukti" id="addWajibBukti" value="1" checked>
                    <label class="form-check-label small" for="addWajibBukti">Wajib unggah bukti penyelesaian (PDF/Gambar)</label>
                </div>
            </div>
            <div class="modal-footer border-top py-2">
                <button type="button" class="btn btn-neutral btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Sub-Step -->
<div class="modal fade" id="modalTambahSubStep" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('master.template-tahapan.store') }}" method="POST" class="modal-content border-0 shadow">
            @csrf
            <input type="hidden" name="jenis" value="{{ $selectedJenis }}">
            <input type="hidden" name="parent_id" id="subParentId" value="">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title h6 fw-semibold">Tambah Sub-Step — <span id="subParentNama" class="text-primary"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama Sub-Step / Fitur <span class="text-danger">*</span></label>
                    <input type="text" name="nama_tahapan" required maxlength="150" class="form-control form-control-sm" placeholder="Misal: Desain ERD Database">
                </div>
                <div class="mb-3">
                    @include('components.bobot-progress-input', ['inputId' => 'subTplBobot', 'value' => 1])
                </div>
                <div class="mb-3">
                    <label class="form-label">Panduan / Keterangan</label>
                    <textarea name="deskripsi_panduan" rows="2" class="form-control form-control-sm" placeholder="Rincian pekerjaan sub-tahap..."></textarea>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="wajib_bukti" id="subWajibBukti" value="1" checked>
                    <label class="form-check-label small" for="subWajibBukti">Wajib unggah bukti penyelesaian (PDF/Gambar)</label>
                </div>
            </div>
            <div class="modal-footer border-top py-2">
                <button type="button" class="btn btn-neutral btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan Sub-Step</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Template -->
<div class="modal fade" id="modalEditTpl" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formEditTpl" method="POST" class="modal-content border-0 shadow">
            @csrf
            @method('PUT')
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title h6 fw-semibold">Ubah Template Tahapan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama Tahapan <span class="text-danger">*</span></label>
                    <input type="text" name="nama_tahapan" id="editTplNama" required maxlength="150" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label">Urutan</label>
                    <input type="number" name="urutan" id="editTplUrutan" required min="1" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    @include('components.bobot-progress-input', ['inputId' => 'editTplBobot', 'value' => 1])
                </div>
                <div class="mb-3">
                    <label class="form-label">Panduan / Keterangan</label>
                    <textarea name="deskripsi_panduan" id="editTplDeskripsi" rows="2" class="form-control form-control-sm"></textarea>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="wajib_bukti" id="editTplWajib" value="1">
                    <label class="form-check-label small" for="editTplWajib">Wajib unggah bukti penyelesaian</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="aktif" id="editTplAktif" value="1">
                    <label class="form-check-label small" for="editTplAktif">Aktif digunakan pada template</label>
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
    document.querySelectorAll('.js-add-sub').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('subParentId').value = this.dataset.parentId;
            document.getElementById('subParentNama').textContent = this.dataset.parentNama;
        });
    });

    document.querySelectorAll('.js-edit-tpl').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('formEditTpl').action = this.dataset.url;
            document.getElementById('editTplNama').value = this.dataset.nama || '';
            document.getElementById('editTplUrutan').value = this.dataset.urutan || '1';
            window.setBobotValue(document.getElementById('editTplBobot'), this.dataset.bobot || '1');
            window.setRichTextValue(document.getElementById('editTplDeskripsi'), this.dataset.deskripsi || '');
            document.getElementById('editTplWajib').checked = this.dataset.wajib === '1';
            document.getElementById('editTplAktif').checked = this.dataset.aktif === '1';
        });
    });
</script>
@endpush
