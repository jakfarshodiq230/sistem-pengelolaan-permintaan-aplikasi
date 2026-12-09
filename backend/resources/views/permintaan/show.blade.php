@extends('layouts.app')

@section('title', $permintaan->nomor)
@section('page_title', 'Detail Permintaan')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="{{ route('permintaan.index') }}" class="text-decoration-none text-muted" style="font-size: 0.83rem;">
        ← Kembali ke daftar permintaan
    </a>

    <div class="d-flex gap-2">
        @can('update', $permintaan)
            <a href="{{ route('permintaan.edit', $permintaan) }}" class="btn btn-neutral btn-sm">
                Ubah
            </a>
        @endcan
        @can('delete', $permintaan)
            <form action="{{ route('permintaan.destroy', $permintaan) }}" method="POST" onsubmit="return confirm('Hapus permintaan {{ $permintaan->nomor }}?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-neutral btn-sm text-danger">
                    Hapus
                </button>
            </form>
        @endcan
    </div>
</div>

<div id="ajaxActionAlert" class="alert d-none py-2 px-3 mb-3" role="alert"></div>

<div class="row g-4">
    <div class="col-12 col-lg-8">
        <!-- Informasi Utama Permintaan -->
        <div class="panel p-3 p-md-4 mb-3">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="mono-code">{{ $permintaan->nomor }}</span>
                <span class="tonal-badge st-{{ $permintaan->status }}">{{ $permintaan->status_label }}</span>
                <span class="tonal-badge pr-{{ $permintaan->prioritas ?? 'belum' }}">Prioritas {{ strtolower($permintaan->prioritas_label) }}</span>
                <span class="text-muted" style="font-size: 0.78rem;">· {{ $permintaan->jenis_label }}</span>
            </div>

            <h1 class="h5 fw-semibold mb-3">{{ $permintaan->judul }}</h1>

            <div class="row g-3 py-3 border-top border-bottom" style="font-size: 0.84rem;">
                <div class="col-6 col-sm-4">
                    <div class="text-muted" style="font-size: 0.75rem;">Perangkat Daerah</div>
                    <div class="fw-medium">{{ $permintaan->perangkatDaerah?->nama ?? '-' }}</div>
                </div>
                <div class="col-6 col-sm-4">
                    <div class="text-muted" style="font-size: 0.75rem;">Pemohon</div>
                    <div class="fw-medium">{{ $permintaan->pemohon?->nama ?? '-' }}</div>
                </div>
                <div class="col-6 col-sm-4">
                    <div class="text-muted" style="font-size: 0.75rem;">Target Selesai</div>
                    <div class="fw-medium">{{ $permintaan->target_tanggal?->format('d M Y') ?? '-' }}</div>
                </div>
                <div class="col-6 col-sm-4">
                    <div class="text-muted" style="font-size: 0.75rem;">Developer</div>
                    <div class="fw-medium">{{ $permintaan->developer?->nama ?? 'Belum ditugaskan' }}</div>
                </div>
                <div class="col-6 col-sm-4">
                    <div class="text-muted" style="font-size: 0.75rem;">Diajukan</div>
                    <div class="text-muted">{{ $permintaan->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</div>
                </div>
                <div class="col-6 col-sm-4">
                    <div class="text-muted" style="font-size: 0.75rem;">Diperbarui</div>
                    <div class="text-muted">{{ $permintaan->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</div>
                </div>
            </div>

            <div class="pt-3">
                <div class="text-muted fw-medium mb-2" style="font-size: 0.78rem;">Deskripsi Kebutuhan</div>
                <div style="font-size: 0.88rem; line-height: 1.7; color: #27272a;">
                    {!! nl2br(e($permintaan->deskripsi)) !!}
                </div>
            </div>

            @if($permintaan->status === 'ditolak' && $permintaan->alasan_penolakan)
                <div class="mt-3 p-3 rounded-2" style="background: #fef2f2; border: 1px solid #fecaca; font-size: 0.84rem;">
                    <div class="fw-semibold text-danger mb-1">Alasan Penolakan</div>
                    <div style="color: #7f1d1d;">{{ $permintaan->alasan_penolakan }}</div>
                </div>
            @endif

            @if($permintaan->status === 'selesai' && $permintaan->catatan_penyelesaian)
                <div class="mt-3 p-3 rounded-2" style="background: #ecfdf5; border: 1px solid #a7f3d0; font-size: 0.84rem;">
                    <div class="fw-semibold text-success mb-1">Catatan Penyelesaian</div>
                    <div style="color: #064e3b;">{{ $permintaan->catatan_penyelesaian }}</div>
                </div>
            @endif
        </div>

        <!-- Lampiran dengan Fitur Preview PDF & Gambar -->
        <div class="panel p-3 p-md-4 mb-3">
            <h2 class="h6 fw-semibold mb-3">Lampiran ({{ $permintaan->lampiran->count() }})</h2>
            @if($permintaan->lampiran->isEmpty())
                <p class="text-muted mb-0" style="font-size: 0.83rem;">Tidak ada lampiran pada pengajuan ini.</p>
            @else
                <div class="border rounded-2">
                    @foreach($permintaan->lampiran as $lamp)
                        @php
                            $isPdf = str_contains(strtolower($lamp->tipe), 'pdf');
                            $isImg = str_starts_with(strtolower($lamp->tipe), 'image/');
                            $previewUrl = route('permintaan.lampiran.preview', [$permintaan, $lamp]);
                            $downloadUrl = route('permintaan.lampiran', [$permintaan, $lamp]);
                        @endphp
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                            <div class="d-flex align-items-center gap-3 min-w-0">
                                @if($isImg)
                                    <button
                                        type="button"
                                        class="p-0 border rounded-2 overflow-hidden bg-light flex-shrink-0 js-btn-preview"
                                        style="width: 42px; height: 42px; cursor: pointer;"
                                        data-preview-url="{{ $previewUrl }}"
                                        data-download-url="{{ $downloadUrl }}"
                                        data-filename="{{ $lamp->nama_file }}"
                                        data-mime="{{ $lamp->tipe }}"
                                        title="Klik untuk pratinjau gambar"
                                    >
                                        <img src="{{ $previewUrl }}" alt="{{ $lamp->nama_file }}" style="width: 100%; height: 100%; object-fit: cover;">
                                    </button>
                                @else
                                    <span
                                        class="d-inline-flex align-items-center justify-content-center rounded-2 flex-shrink-0"
                                        style="width: 42px; height: 42px; background: {{ $isPdf ? '#fef2f2' : '#f4f4f5' }}; color: {{ $isPdf ? '#dc2626' : '#52525b' }}; font-size: 1.15rem;"
                                    >
                                        <i class="bi {{ $isPdf ? 'bi-file-earmark-pdf' : 'bi-file-earmark' }}"></i>
                                    </span>
                                @endif

                                <div class="text-truncate" style="font-size: 0.84rem;">
                                    <div class="fw-medium text-dark text-truncate">{{ $lamp->nama_file }}</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        {{ $isPdf ? 'Dokumen PDF' : ($isImg ? 'Gambar' : $lamp->tipe) }} · {{ $lamp->ukuran_format }}
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center gap-2">
                                @if($isPdf || $isImg)
                                    <button
                                        type="button"
                                        class="btn btn-neutral btn-sm js-btn-preview"
                                        data-preview-url="{{ $previewUrl }}"
                                        data-download-url="{{ $downloadUrl }}"
                                        data-filename="{{ $lamp->nama_file }}"
                                        data-mime="{{ $lamp->tipe }}"
                                    >
                                        <i class="bi bi-eye me-1"></i>Pratinjau
                                    </button>
                                @endif
                                <a href="{{ $downloadUrl }}" class="btn btn-neutral btn-sm">
                                    <i class="bi bi-download me-1"></i>Unduh
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Riwayat Status Berwarna -->
        <div class="panel p-3 p-md-4">
            <h2 class="h6 fw-semibold mb-3">Riwayat Status</h2>
            <div class="history-list" id="timelineContainer">
                @foreach($permintaan->riwayatStatus as $riwayat)
                    @php
                        $stKe = $riwayat->status_ke;
                        $stDari = $riwayat->status_dari;
                    @endphp
                    <div class="history-item">
                        <div class="history-marker marker-{{ $stKe }}"></div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                            <div class="d-flex flex-wrap align-items-center gap-1">
                                @if($stDari === $stKe)
                                    <span class="tonal-badge st-dikerjakan">Catatan Progres · {{ $riwayat->status_ke_label }}</span>
                                @else
                                    @if($stDari)
                                        <span class="tonal-badge st-{{ $stDari }}">{{ $riwayat->status_dari_label }}</span>
                                    @else
                                        <span class="mono-code" style="font-size: 0.72rem;">Pengajuan Awal</span>
                                    @endif
                                    <span class="text-muted mx-1" style="font-size: 0.8rem;">→</span>
                                    <span class="tonal-badge st-{{ $stKe }}">{{ $riwayat->status_ke_label }}</span>
                                @endif
                            </div>
                            <span class="text-muted" style="font-size: 0.75rem;">
                                {{ $riwayat->waktu?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                            </span>
                        </div>

                        <div class="text-muted" style="font-size: 0.77rem;">
                            Oleh <span class="text-dark fw-medium">{{ $riwayat->user?->nama ?? '-' }}</span>@if($riwayat->user) · {{ $riwayat->user->peran_label }}@endif
                        </div>

                        @if($riwayat->catatan)
                            <div class="history-note note-{{ $stKe }}">
                                {{ $riwayat->catatan }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Panel Kanan: Tindak Lanjut Sesuai Peran -->
    <div class="col-12 col-lg-4">
        <div class="panel p-3 p-md-4 sticky-lg-top" style="top: 4.5rem;">
            <h2 class="h6 fw-semibold mb-3">Tindak Lanjut</h2>

            @if($user->isAdmin() && $permintaan->status === 'diajukan')
                <div class="pb-3 mb-3 border-bottom">
                    <div class="fw-medium mb-2" style="font-size: 0.83rem;">Verifikasi Usulan</div>
                    <form action="{{ route('permintaan.status', $permintaan) }}" method="POST" class="js-ajax-status-form">
                        @csrf
                        <input type="hidden" name="status" value="diverifikasi">
                        <div class="mb-2">
                            <textarea name="catatan" rows="2" class="form-control form-control-sm" placeholder="Catatan verifikasi (opsional)"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Tandai Diverifikasi</button>
                    </form>
                </div>

                <div>
                    <div class="fw-medium text-danger mb-2" style="font-size: 0.83rem;">Tolak Usulan</div>
                    <form action="{{ route('permintaan.status', $permintaan) }}" method="POST" class="js-ajax-status-form">
                        @csrf
                        <input type="hidden" name="status" value="ditolak">
                        <div class="mb-2">
                            <textarea name="alasan_penolakan" rows="3" required class="form-control form-control-sm" placeholder="Tuliskan alasan penolakan (wajib)..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-neutral btn-sm text-danger w-100">Tolak Permintaan</button>
                    </form>
                </div>

            @elseif($user->isAdmin() && $permintaan->status === 'diverifikasi')
                <form action="{{ route('permintaan.status', $permintaan) }}" method="POST" class="js-ajax-status-form">
                    @csrf
                    <input type="hidden" name="status" value="disetujui">

                    <div class="mb-3">
                        <label class="form-label">Prioritas <span class="text-danger">*</span></label>
                        <select name="prioritas" required class="form-select form-select-sm">
                            <option value="">Pilih prioritas</option>
                            <option value="tinggi">Tinggi</option>
                            <option value="sedang">Sedang</option>
                            <option value="rendah">Rendah</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Developer <span class="text-danger">*</span></label>
                        <select name="developer_id" required class="form-select form-select-sm">
                            <option value="">Pilih developer</option>
                            @foreach($developers as $dev)
                                <option value="{{ $dev->id }}">{{ $dev->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Catatan Penugasan</label>
                        <textarea name="catatan" rows="2" class="form-control form-control-sm" placeholder="Arahan teknis singkat (opsional)"></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-100">Setujui & Tugaskan</button>
                </form>

            @elseif($user->isDeveloper() && (int) $permintaan->developer_id === (int) $user->id && $permintaan->status === 'disetujui')
                <p class="text-muted mb-3" style="font-size: 0.82rem;">
                    Usulan ini telah disetujui dan ditugaskan kepada Anda.
                </p>
                <form action="{{ route('permintaan.status', $permintaan) }}" method="POST" class="js-ajax-status-form">
                    @csrf
                    <input type="hidden" name="status" value="dikerjakan">
                    <div class="mb-2">
                        <textarea name="catatan" rows="2" class="form-control form-control-sm" placeholder="Catatan awal pengerjaan (opsional)"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Mulai Kerjakan</button>
                </form>

            @elseif($user->isDeveloper() && (int) $permintaan->developer_id === (int) $user->id && $permintaan->status === 'dikerjakan')
                <div class="pb-3 mb-3 border-bottom">
                    <div class="fw-medium mb-2" style="font-size: 0.83rem;">Catatan Progres</div>
                    <form action="{{ route('permintaan.progres', $permintaan) }}" method="POST" id="formProgresAjax">
                        @csrf
                        <div class="mb-2">
                            <textarea name="catatan" id="inputCatatanProgres" rows="3" required minlength="3" class="form-control form-control-sm" placeholder="Catat perkembangan pengerjaan..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-neutral btn-sm w-100" id="btnSimpanProgres">Simpan Progres</button>
                    </form>
                </div>

                <div>
                    <div class="fw-medium mb-2" style="font-size: 0.83rem;">Penyelesaian Pekerjaan</div>
                    <form action="{{ route('permintaan.status', $permintaan) }}" method="POST" class="js-ajax-status-form">
                        @csrf
                        <input type="hidden" name="status" value="selesai">
                        <div class="mb-2">
                            <textarea name="catatan_penyelesaian" rows="3" required class="form-control form-control-sm" placeholder="Ringkasan hasil pekerjaan yang diserahkan (wajib)..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Tandai Selesai</button>
                    </form>
                </div>

            @else
                <p class="text-muted mb-0" style="font-size: 0.82rem; line-height: 1.6;">
                    @if($permintaan->status === 'selesai')
                        Pekerjaan telah diselesaikan dan diserahterimakan.
                    @elseif($permintaan->status === 'ditolak')
                        Pengajuan ini telah ditutup dengan status ditolak.
                    @elseif($user->isOperator() && $permintaan->status === 'diajukan')
                        Menunggu pemeriksaan awal oleh Admin Diskominfo. Anda masih dapat mengubah atau membatalkan pengajuan ini.
                    @elseif($user->isOperator())
                        Permintaan sedang berada pada tahap <strong>{{ strtolower($permintaan->status_label) }}</strong>.
                    @elseif($user->isAdmin() && in_array($permintaan->status, ['disetujui', 'dikerjakan']))
                        Sedang dikerjakan oleh {{ $permintaan->developer?->nama }}.
                    @else
                        Tidak ada tindakan perubahan status untuk akun Anda pada tahap ini.
                    @endif
                </p>
            @endif
        </div>
    </div>
</div>

<!-- Modal Pratinjau Lampiran (PDF & Gambar) -->
<div class="modal fade" id="modalPreviewLampiran" tabindex="-1" aria-labelledby="previewModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom py-2 px-3 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2 text-truncate pe-2">
                    <i class="bi bi-eye text-muted"></i>
                    <span class="fw-semibold text-dark text-truncate" id="previewModalTitle" style="font-size: 0.9rem;">Pratinjau Lampiran</span>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <a href="#" target="_blank" rel="noopener" id="previewOpenNewTab" class="btn btn-neutral btn-sm">
                        Buka Tab Baru
                    </a>
                    <a href="#" id="previewDownloadBtn" class="btn btn-primary btn-sm">
                        Unduh
                    </a>
                    <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
            </div>
            <div class="modal-body p-0 bg-light d-flex align-items-center justify-content-center" style="min-height: 74vh;">
                <!-- Container Gambar -->
                <div id="previewImageWrap" class="p-3 text-center d-none w-100">
                    <img id="previewImageEl" src="" alt="Pratinjau Gambar" class="img-fluid rounded border bg-white shadow-sm" style="max-height: 72vh; object-fit: contain;">
                </div>
                <!-- Container PDF -->
                <iframe id="previewPdfFrame" src="about:blank" title="Pratinjau PDF" class="w-100 d-none" style="height: 76vh; border: 0;"></iframe>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // 1. Pratinjau Lampiran PDF & Gambar di dalam Modal
    (function () {
        const modalEl = document.getElementById('modalPreviewLampiran');
        if (!modalEl) return;

        const bsModal = new bootstrap.Modal(modalEl);
        const titleEl = document.getElementById('previewModalTitle');
        const openTabBtn = document.getElementById('previewOpenNewTab');
        const downloadBtn = document.getElementById('previewDownloadBtn');
        const imgWrap = document.getElementById('previewImageWrap');
        const imgEl = document.getElementById('previewImageEl');
        const pdfFrame = document.getElementById('previewPdfFrame');

        document.querySelectorAll('.js-btn-preview').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const previewUrl = this.dataset.previewUrl;
                const downloadUrl = this.dataset.downloadUrl;
                const filename = this.dataset.filename || 'Lampiran';
                const mime = (this.dataset.mime || '').toLowerCase();

                titleEl.textContent = filename;
                openTabBtn.href = previewUrl;
                downloadBtn.href = downloadUrl;

                if (mime.startsWith('image/')) {
                    pdfFrame.classList.add('d-none');
                    pdfFrame.src = 'about:blank';
                    imgEl.src = previewUrl;
                    imgWrap.classList.remove('d-none');
                } else {
                    imgWrap.classList.add('d-none');
                    imgEl.src = '';
                    pdfFrame.src = previewUrl;
                    pdfFrame.classList.remove('d-none');
                }

                bsModal.show();
            });
        });

        modalEl.addEventListener('hidden.bs.modal', function () {
            pdfFrame.src = 'about:blank';
            imgEl.src = '';
        });
    })();

    // 2. Fetch API untuk Catatan Progres (langsung tampil berwarna tanpa reload)
    const formProgres = document.getElementById('formProgresAjax');
    if (formProgres) {
        formProgres.addEventListener('submit', async function (e) {
            e.preventDefault();
            const alertBox = document.getElementById('ajaxActionAlert');
            const btn = document.getElementById('btnSimpanProgres');
            const input = document.getElementById('inputCatatanProgres');
            const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            btn.disabled = true;
            alertBox.className = 'alert d-none';

            try {
                const res = await fetch(formProgres.action, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ catatan: input.value })
                });

                const json = await res.json();
                if (!res.ok || !json.success) {
                    throw new Error(json.message || 'Gagal menyimpan catatan progres.');
                }

                const timeline = document.getElementById('timelineContainer');
                timeline.insertAdjacentHTML('beforeend', `
                    <div class="history-item">
                        <div class="history-marker marker-dikerjakan"></div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                            <div>
                                <span class="tonal-badge st-dikerjakan">Catatan Progres · Dikerjakan</span>
                            </div>
                            <span class="text-muted" style="font-size: 0.75rem;">${escapeHtml(json.data.waktu)}</span>
                        </div>
                        <div class="text-muted" style="font-size: 0.77rem;">
                            Oleh <span class="text-dark fw-medium">${escapeHtml(json.data.oleh)}</span> · Developer
                        </div>
                        <div class="history-note note-dikerjakan">${escapeHtml(json.data.catatan)}</div>
                    </div>
                `);
                input.value = '';

                alertBox.className = 'alert alert-light border py-2 px-3 mb-3';
                alertBox.textContent = json.message;
            } catch (err) {
                alertBox.className = 'alert alert-danger border-0 py-2 px-3 mb-3';
                alertBox.textContent = err.message;
            } finally {
                btn.disabled = false;
            }
        });
    }

    // 3. Fetch API untuk Perubahan Status
    document.querySelectorAll('.js-ajax-status-form').forEach(function (formEl) {
        formEl.addEventListener('submit', async function (e) {
            e.preventDefault();
            const alertBox = document.getElementById('ajaxActionAlert');
            const submitBtn = formEl.querySelector('button[type="submit"]');
            const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const payload = Object.fromEntries(new FormData(formEl).entries());

            submitBtn.disabled = true;
            alertBox.className = 'alert d-none';

            try {
                const res = await fetch(formEl.action, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(payload)
                });

                const json = await res.json();
                if (!res.ok || !json.success) {
                    throw new Error(json.message || 'Perubahan status ditolak oleh server.');
                }

                alertBox.className = 'alert alert-light border py-2 px-3 mb-3';
                alertBox.textContent = json.message;
                setTimeout(() => window.location.reload(), 350);
            } catch (err) {
                alertBox.className = 'alert alert-danger border-0 py-2 px-3 mb-3';
                alertBox.textContent = err.message;
                submitBtn.disabled = false;
            }
        });
    });
</script>
@endpush
