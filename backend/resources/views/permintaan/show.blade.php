@extends('layouts.app')

@section('title', 'Detail ' . $permintaan->nomor)
@section('page_title', 'Detail Permintaan ' . $permintaan->nomor)

@section('content')
<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <a href="{{ route('permintaan.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Permintaan
    </a>

    <div class="d-flex flex-wrap gap-2">
        @can('update', $permintaan)
            <a href="{{ route('permintaan.edit', $permintaan) }}" class="btn btn-warning btn-sm fw-semibold">
                <i class="bi bi-pencil-square me-1"></i> Ubah Permintaan
            </a>
        @endcan
        @can('delete', $permintaan)
            <form action="{{ route('permintaan.destroy', $permintaan) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus permintaan {{ $permintaan->nomor }}?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-trash me-1"></i> Hapus
                </button>
            </form>
        @endcan
    </div>
</div>

<div id="ajaxActionAlert" class="alert d-none shadow-sm" role="alert"></div>

<div class="row g-4">
    <!-- Kolom Kiri: Informasi Utama, Lampiran, dan Riwayat Status -->
    <div class="col-12 col-lg-8">
        <div class="card-clean p-3 p-md-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 pb-3 mb-3 border-bottom">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="badge text-bg-dark font-monospace">{{ $permintaan->nomor }}</span>
                        <span class="badge text-bg-light border">{{ $permintaan->jenis_label }}</span>
                        <span id="headerStatusBadge" class="badge text-bg-{{ $permintaan->status_badge }}">{{ $permintaan->status_label }}</span>
                        <span id="headerPrioritasBadge" class="badge text-bg-{{ $permintaan->prioritas_badge }}">Prioritas: {{ $permintaan->prioritas_label }}</span>
                    </div>
                    <h2 class="h5 fw-bold text-dark mb-0 mt-2">{{ $permintaan->judul }}</h2>
                </div>
            </div>

            <div class="row g-3 small mb-3">
                <div class="col-12 col-sm-6">
                    <div class="text-muted">Perangkat Daerah Pengusul</div>
                    <div class="fw-semibold">{{ $permintaan->perangkatDaerah?->nama ?? '-' }}</div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="text-muted">Operator Pemohon</div>
                    <div class="fw-semibold">{{ $permintaan->pemohon?->nama ?? '-' }}</div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="text-muted">Target Waktu Penyelesaian</div>
                    <div class="fw-semibold">{{ $permintaan->target_tanggal?->format('d F Y') ?? '-' }}</div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="text-muted">Developer yang Ditugaskan</div>
                    <div class="fw-semibold" id="infoDeveloperName">{{ $permintaan->developer?->nama ?? 'Belum Ditugaskan' }}</div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="text-muted">Tanggal Diajukan</div>
                    <div>{{ $permintaan->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="text-muted">Pembaruan Terakhir</div>
                    <div>{{ $permintaan->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</div>
                </div>
            </div>

            <div class="pt-3 border-top">
                <h3 class="h6 fw-bold mb-2">Deskripsi Kebutuhan</h3>
                <div class="p-3 bg-light rounded border small" style="line-height: 1.65;">
                    {!! nl2br(e($permintaan->deskripsi)) !!}
                </div>
            </div>

            @if($permintaan->status === 'ditolak' && $permintaan->alasan_penolakan)
                <div class="alert alert-danger mt-3 mb-0 small">
                    <div class="fw-bold mb-1"><i class="bi bi-x-octagon-fill me-1"></i>Alasan Penolakan:</div>
                    {{ $permintaan->alasan_penolakan }}
                </div>
            @endif

            @if($permintaan->status === 'selesai' && $permintaan->catatan_penyelesaian)
                <div class="alert alert-success mt-3 mb-0 small">
                    <div class="fw-bold mb-1"><i class="bi bi-check-circle-fill me-1"></i>Catatan Penyelesaian:</div>
                    {{ $permintaan->catatan_penyelesaian }}
                </div>
            @endif
        </div>

        <!-- Lampiran Pendukung -->
        <div class="card-clean p-3 p-md-4 mb-4">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-paperclip text-primary me-2"></i>Lampiran Pendukung ({{ $permintaan->lampiran->count() }})</h3>
            @if($permintaan->lampiran->isEmpty())
                <p class="text-muted small mb-0">Tidak ada berkas lampiran pada permintaan ini.</p>
            @else
                <div class="list-group">
                    @foreach($permintaan->lampiran as $lamp)
                        <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="small">
                                <i class="bi {{ str_contains($lamp->tipe, 'pdf') ? 'bi-file-earmark-pdf text-danger' : 'bi-file-earmark-image text-primary' }} fs-5 align-middle me-2"></i>
                                <span class="fw-semibold">{{ $lamp->nama_file }}</span>
                                <span class="text-muted ms-1">({{ $lamp->ukuran_format }} • {{ $lamp->tipe }})</span>
                            </div>
                            <a href="{{ route('permintaan.lampiran', [$permintaan, $lamp]) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-download me-1"></i> Unduh
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Riwayat Status (Bagian 2 & 3.4) -->
        <div class="card-clean p-3 p-md-4">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Riwayat Perubahan Status & Progres</h3>
            <div class="timeline" id="timelineContainer">
                @foreach($permintaan->riwayatStatus as $riwayat)
                    <div class="timeline-item">
                        <div class="timeline-dot"></div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
                            <div class="small fw-bold">
                                @if($riwayat->status_dari === $riwayat->status_ke)
                                    <span class="badge text-bg-warning">Catatan Progres ({{ $riwayat->status_ke_label }})</span>
                                @else
                                    <span class="text-muted">{{ $riwayat->status_dari_label }}</span>
                                    <i class="bi bi-arrow-right mx-1 text-primary"></i>
                                    <span class="badge text-bg-{{ \App\Models\Permintaan::STATUS_BADGES[$riwayat->status_ke] ?? 'secondary' }}">
                                        {{ $riwayat->status_ke_label }}
                                    </span>
                                @endif
                            </div>
                            <small class="text-muted">{{ $riwayat->waktu?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</small>
                        </div>
                        <div class="small text-secondary mb-1">
                            Oleh: <strong>{{ $riwayat->user?->nama ?? '-' }}</strong>
                            @if($riwayat->user)
                                ({{ $riwayat->user->peran_label }})
                            @endif
                        </div>
                        @if($riwayat->catatan)
                            <div class="p-2 bg-light border rounded small text-dark">{{ $riwayat->catatan }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Panel Tindakan Sesuai Peran & Status (Bagian 3.1 & 3.2) -->
    <div class="col-12 col-lg-4">
        <div class="card-clean p-3 p-md-4 sticky-lg-top" style="top: 4.5rem;">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-sliders text-primary me-2"></i>Tindakan Permintaan</h3>

            {{-- ADMIN: Status DIAJUKAN -> Diverifikasi atau Ditolak --}}
            @if($user->isAdmin() && $permintaan->status === 'diajukan')
                <div class="mb-4 pb-3 border-bottom">
                    <h4 class="small fw-bold text-success mb-2"><i class="bi bi-check2-circle me-1"></i>Verifikasi Permintaan</h4>
                    <form action="{{ route('permintaan.status', $permintaan) }}" method="POST" class="js-ajax-status-form">
                        @csrf
                        <input type="hidden" name="status" value="diverifikasi">
                        <div class="mb-2">
                            <label class="form-label small">Catatan Verifikasi (Opsional)</label>
                            <textarea name="catatan" rows="2" class="form-control form-control-sm" placeholder="Contoh: Berkas dan deskripsi kebutuhan lengkap."></textarea>
                        </div>
                        <button type="submit" class="btn btn-info text-white btn-sm w-100 fw-semibold">
                            <i class="bi bi-patch-check me-1"></i> Ubah ke Diverifikasi
                        </button>
                    </form>
                </div>

                <div>
                    <h4 class="small fw-bold text-danger mb-2"><i class="bi bi-x-circle me-1"></i>Tolak Permintaan</h4>
                    <form action="{{ route('permintaan.status', $permintaan) }}" method="POST" class="js-ajax-status-form">
                        @csrf
                        <input type="hidden" name="status" value="ditolak">
                        <div class="mb-2">
                            <label class="form-label small">Alasan Penolakan <span class="text-danger">*</span></label>
                            <textarea name="alasan_penolakan" rows="3" required class="form-control form-control-sm" placeholder="Wajib diisi alasan penolakan yang jelas..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100 fw-semibold">
                            <i class="bi bi-x-octagon me-1"></i> Tolak Permintaan
                        </button>
                    </form>
                </div>

            {{-- ADMIN: Status DIVERIFIKASI -> Disetujui (Wajib Prioritas & Developer) --}}
            @elseif($user->isAdmin() && $permintaan->status === 'diverifikasi')
                <form action="{{ route('permintaan.status', $permintaan) }}" method="POST" class="js-ajax-status-form">
                    @csrf
                    <input type="hidden" name="status" value="disetujui">

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tetapkan Prioritas <span class="text-danger">*</span></label>
                        <select name="prioritas" required class="form-select form-select-sm">
                            <option value="">-- Pilih Prioritas --</option>
                            <option value="tinggi">Tinggi (Mendesak)</option>
                            <option value="sedang">Sedang</option>
                            <option value="rendah">Rendah</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tugaskan Developer <span class="text-danger">*</span></label>
                        <select name="developer_id" required class="form-select form-select-sm">
                            <option value="">-- Pilih Developer --</option>
                            @foreach($developers as $dev)
                                <option value="{{ $dev->id }}">{{ $dev->nama }} ({{ $dev->username }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan Persetujuan / Penugasan</label>
                        <textarea name="catatan" rows="2" class="form-control form-control-sm" placeholder="Instruksi tambahan untuk developer (opsional)..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                        <i class="bi bi-person-check me-1"></i> Setujui & Tugaskan Developer
                    </button>
                </form>

            {{-- DEVELOPER YANG DITUGASKAN: Status DISETUJUI -> Dikerjakan --}}
            @elseif($user->isDeveloper() && (int) $permintaan->developer_id === (int) $user->id && $permintaan->status === 'disetujui')
                <p class="small text-muted">Permintaan ini telah disetujui dan ditugaskan kepada Anda. Klik tombol di bawah saat mulai mengerjakan.</p>
                <form action="{{ route('permintaan.status', $permintaan) }}" method="POST" class="js-ajax-status-form">
                    @csrf
                    <input type="hidden" name="status" value="dikerjakan">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan Awal Pengerjaan (Opsional)</label>
                        <textarea name="catatan" rows="2" class="form-control form-control-sm" placeholder="Contoh: Mulai menyiapkan repositori dan desain skema modul."></textarea>
                    </div>
                    <button type="submit" class="btn btn-warning btn-sm w-100 fw-semibold">
                        <i class="bi bi-play-circle me-1"></i> Mulai Kerjakan (Status: Dikerjakan)
                    </button>
                </form>

            {{-- DEVELOPER YANG DITUGASKAN: Status DIKERJAKAN -> Tambah Progres (AJAX tanpa reload) atau Selesai --}}
            @elseif($user->isDeveloper() && (int) $permintaan->developer_id === (int) $user->id && $permintaan->status === 'dikerjakan')
                <div class="mb-4 pb-3 border-bottom">
                    <h4 class="small fw-bold text-dark mb-2"><i class="bi bi-journal-plus text-warning me-1"></i>Tambah Catatan Progres (AJAX)</h4>
                    <form action="{{ route('permintaan.progres', $permintaan) }}" method="POST" id="formProgresAjax">
                        @csrf
                        <div class="mb-2">
                            <textarea name="catatan" id="inputCatatanProgres" rows="3" required minlength="3" class="form-control form-control-sm" placeholder="Tuliskan perkembangan pengerjaan saat ini..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-outline-dark btn-sm w-100 fw-semibold" id="btnSimpanProgres">
                            <i class="bi bi-plus-circle me-1"></i> Simpan Catatan Progres
                        </button>
                    </form>
                </div>

                <div>
                    <h4 class="small fw-bold text-success mb-2"><i class="bi bi-check2-all me-1"></i>Serahkan & Tandai Selesai</h4>
                    <form action="{{ route('permintaan.status', $permintaan) }}" method="POST" class="js-ajax-status-form">
                        @csrf
                        <input type="hidden" name="status" value="selesai">
                        <div class="mb-2">
                            <label class="form-label small">Catatan Penyelesaian <span class="text-danger">*</span></label>
                            <textarea name="catatan_penyelesaian" rows="3" required class="form-control form-control-sm" placeholder="Wajib diisi ringkasan hasil pekerjaan / tautan rilis..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">
                            <i class="bi bi-check-circle me-1"></i> Tandai Selesai
                        </button>
                    </form>
                </div>

            @else
                <div class="p-3 bg-light rounded border small text-muted">
                    <i class="bi bi-info-circle text-primary me-1"></i>
                    @if($permintaan->status === 'selesai')
                        Permintaan ini telah <strong>Selesai</strong> dikerjakan dan ditutup.
                    @elseif($permintaan->status === 'ditolak')
                        Permintaan ini berstatus <strong>Ditolak</strong> dan tidak memerlukan tindakan lanjutan.
                    @elseif($user->isOperator() && $permintaan->status === 'diajukan')
                        Permintaan sedang menunggu verifikasi dari <strong>Admin Diskominfo</strong>. Selama masih berstatus <em>Diajukan</em>, pemohon dapat mengubah atau menghapusnya.
                    @elseif($user->isOperator())
                        Permintaan sedang diproses pada tahap <strong>{{ $permintaan->status_label }}</strong>. Pantau perkembangan pada riwayat status.
                    @elseif($user->isAdmin() && in_array($permintaan->status, ['disetujui', 'dikerjakan']))
                        Permintaan sedang ditangani oleh developer <strong>{{ $permintaan->developer?->nama }}</strong>.
                    @else
                        Tidak ada aksi perubahan status yang tersedia untuk peran Anda pada status saat ini.
                    @endif
                </div>
            @endif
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

    // 1. Fetch API tanpa reload halaman untuk Catatan Progres Developer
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
                const itemHtml = `
                    <div class="timeline-item">
                        <div class="timeline-dot"></div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
                            <div class="small fw-bold"><span class="badge text-bg-warning">Catatan Progres (Dikerjakan)</span></div>
                            <small class="text-muted">${escapeHtml(json.data.waktu)}</small>
                        </div>
                        <div class="small text-secondary mb-1">Oleh: <strong>${escapeHtml(json.data.oleh)}</strong> (Developer)</div>
                        <div class="p-2 bg-light border rounded small text-dark">${escapeHtml(json.data.catatan)}</div>
                    </div>
                `;
                timeline.insertAdjacentHTML('beforeend', itemHtml);
                input.value = '';

                alertBox.className = 'alert alert-success shadow-sm small';
                alertBox.textContent = json.message;
            } catch (err) {
                alertBox.className = 'alert alert-danger shadow-sm small';
                alertBox.textContent = err.message;
            } finally {
                btn.disabled = false;
            }
        });
    }

    // 2. Fetch API untuk Perubahan Status dengan umpan balik galat validasi instan tanpa kehilangan input
    document.querySelectorAll('.js-ajax-status-form').forEach(function (formEl) {
        formEl.addEventListener('submit', async function (e) {
            e.preventDefault();
            const alertBox = document.getElementById('ajaxActionAlert');
            const submitBtn = formEl.querySelector('button[type="submit"]');
            const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const formData = new FormData(formEl);
            const payload = Object.fromEntries(formData.entries());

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

                alertBox.className = 'alert alert-success shadow-sm small';
                alertBox.textContent = json.message + ' Memperbarui tampilan...';
                setTimeout(() => window.location.reload(), 450);
            } catch (err) {
                alertBox.className = 'alert alert-danger shadow-sm small';
                alertBox.textContent = err.message;
                submitBtn.disabled = false;
            }
        });
    });
</script>
@endpush
