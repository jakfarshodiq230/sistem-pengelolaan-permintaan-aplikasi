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
                <div class="rich-html" style="font-size: 0.88rem; line-height: 1.7; color: #27272a;">
                    {!! \App\Support\HtmlSanitizer::clean($permintaan->deskripsi) !!}
                </div>
            </div>

            @if($permintaan->status === 'ditolak' && $permintaan->alasan_penolakan)
                <div class="mt-3 p-3 rounded-2" style="background: #fef2f2; border: 1px solid #fecaca; font-size: 0.84rem;">
                    <div class="fw-semibold text-danger mb-1">Alasan Penolakan</div>
                    <div class="rich-html" style="color: #7f1d1d;">{!! \App\Support\HtmlSanitizer::clean($permintaan->alasan_penolakan) !!}</div>
                </div>
            @endif

            @if($permintaan->status === 'selesai' && $permintaan->catatan_penyelesaian)
                <div class="mt-3 p-3 rounded-2" style="background: #ecfdf5; border: 1px solid #a7f3d0; font-size: 0.84rem;">
                    <div class="fw-semibold text-success mb-1">Catatan Penyelesaian</div>
                    <div class="rich-html" style="color: #064e3b;">{!! \App\Support\HtmlSanitizer::clean($permintaan->catatan_penyelesaian) !!}</div>
                </div>
            @endif
        </div>

        <!-- Tahapan Pekerjaan, Sub-Step Penjadwalan & Bukti Penyelesaian -->
        @php
            $canManageSteps = in_array($permintaan->status, ['disetujui', 'dikerjakan'], true)
                && $user->isAdmin();
            $canExecuteSteps = $permintaan->status === 'dikerjakan'
                && ($user->isAdmin() || ($user->isDeveloper() && (int) $permintaan->developer_id === (int) $user->id));
            $jadwalBadgeClass = match ($statusJadwal['kode'] ?? 'aman') {
                'terlambat' => 'pr-tinggi',
                'mendekati' => 'pr-sedang',
                'tepat_waktu' => 'st-selesai',
                default => 'st-diverifikasi',
            };
        @endphp
        @if($permintaan->tahapan->isNotEmpty() || $canManageSteps)
        <div class="panel p-3 p-md-4 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-semibold mb-1">Tahapan Pekerjaan &amp; Penjadwalan</h2>
                    <div class="d-flex flex-wrap align-items-center gap-2" style="font-size: 0.78rem;">
                        <span class="text-muted">Progres: <strong class="text-dark">{{ $ringkasanTahapan['persen'] }}%</strong> ({{ $ringkasanTahapan['selesai'] }}/{{ $ringkasanTahapan['total'] }} tahap selesai)</span>
                        <span class="tonal-badge {{ $jadwalBadgeClass }}">{{ $statusJadwal['label'] }}</span>
                    </div>
                </div>
                @if($canManageSteps)
                    <button
                        type="button"
                        class="btn btn-neutral btn-sm js-open-add-step"
                        data-parent-id=""
                        data-parent-nama=""
                        data-bs-toggle="modal"
                        data-bs-target="#modalTambahTahapTiket"
                    >
                        <i class="bi bi-plus-lg me-1"></i>Tambah Step
                    </button>
                @endif
            </div>

            <div class="progress mb-3" style="height: 8px; background: #e2e8f0; border-radius: 999px;">
                <div
                    class="progress-bar"
                    style="width: {{ $ringkasanTahapan['persen'] }}%; background-color: {{ $ringkasanTahapan['persen'] === 100 ? '#059669' : '#0052cc' }}; border-radius: 999px;"
                ></div>
            </div>

            @if($permintaan->tahapan->isEmpty())
                <p class="text-muted mb-0" style="font-size: 0.83rem;">Belum ada tahapan terjadwal. Klik <strong>Tambah Step</strong> untuk menyusun jadwal pekerjaan.</p>
            @else
                <div class="d-flex flex-column gap-3">
                    @foreach($permintaan->tahapan as $step)
                        @php
                            $stepHasSub = $step->subTahapan->isNotEmpty();
                            $stepJadwal = $step->status_jadwal;
                            $stepStClass = match ($step->status) {
                                'selesai' => 'st-selesai',
                                'proses' => 'st-dikerjakan',
                                'dilewati' => 'pr-belum',
                                default => 'st-diajukan',
                            };
                            $stepJdClass = match ($stepJadwal['kode']) {
                                'terlambat', 'selesai_terlambat' => 'pr-tinggi',
                                'mendekati' => 'pr-sedang',
                                'tepat_waktu' => 'st-selesai',
                                default => 'pr-belum',
                            };
                        @endphp
                        <div class="border rounded-2 p-3" style="background: #f8fafc;">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                <div class="min-w-0 flex-grow-1">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <span class="mono-code">Step {{ $step->urutan }}</span>
                                        <span class="fw-semibold text-dark">{{ $step->nama_tahapan }}</span>
                                        <span class="tonal-badge {{ $stepStClass }}">{{ $step->status_label }}</span>
                                        @if($step->estimasi_mulai || $step->estimasi_selesai)
                                            <span class="tonal-badge {{ $stepJdClass }}">{{ $stepJadwal['label'] }}</span>
                                        @endif
                                        @if($step->wajib_bukti && !$stepHasSub)
                                            <span class="text-muted" style="font-size: 0.72rem;">· Wajib bukti</span>
                                        @endif
                                    </div>
                                    @if($step->deskripsi)
                                        <div class="text-muted rich-html mb-1" style="font-size: 0.8rem;">{!! \App\Support\HtmlSanitizer::clean($step->deskripsi) !!}</div>
                                    @endif
                                    @if($step->estimasi_mulai || $step->estimasi_selesai)
                                        <div class="text-muted" style="font-size: 0.75rem;">
                                            <i class="bi bi-calendar3 me-1"></i>Jadwal:
                                            {{ $step->estimasi_mulai?->format('d/m/Y') ?? '—' }} s.d. {{ $step->estimasi_selesai?->format('d/m/Y') ?? '—' }}
                                            @if($stepHasSub)
                                                · Progres {{ $step->progres_persen }}%
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                <div class="d-flex flex-wrap gap-1">
                                    @if($canManageSteps)
                                        <button
                                            type="button"
                                            class="btn btn-neutral btn-sm js-open-add-step"
                                            data-parent-id="{{ $step->id }}"
                                            data-parent-nama="{{ $step->nama_tahapan }}"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalTambahTahapTiket"
                                        >
                                            + Sub-Step
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-neutral btn-sm js-open-edit-jadwal"
                                            data-url="{{ route('permintaan.tahapan.update', [$permintaan, $step]) }}"
                                            data-nama="{{ $step->nama_tahapan }}"
                                            data-deskripsi="{{ $step->deskripsi }}"
                                            data-mulai="{{ $step->estimasi_mulai?->format('Y-m-d') }}"
                                            data-selesai="{{ $step->estimasi_selesai?->format('Y-m-d') }}"
                                            data-bobot="{{ $step->bobot }}"
                                            data-wajib="{{ $step->wajib_bukti ? '1' : '0' }}"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditJadwalTiket"
                                        >
                                            Jadwal
                                        </button>
                                    @endif

                                    @if(!$stepHasSub && $canExecuteSteps && $step->status !== 'selesai')
                                        @if($activeLeafStep && (int) $activeLeafStep->id === (int) $step->id)
                                            @if($step->status === 'belum')
                                                <form action="{{ route('permintaan.tahapan.status', [$permintaan, $step]) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="status" value="proses">
                                                    <button type="submit" class="btn btn-neutral btn-sm">Mulai</button>
                                                </form>
                                            @endif
                                            <button
                                                type="button"
                                                class="btn btn-primary btn-sm js-open-selesai-tahap"
                                                data-url="{{ route('permintaan.tahapan.status', [$permintaan, $step]) }}"
                                                data-nama="{{ $step->nama_tahapan }}"
                                                data-wajib="{{ $step->wajib_bukti ? '1' : '0' }}"
                                                data-has-bukti="{{ $step->lampiran_id ? '1' : '0' }}"
                                                data-catatan="{{ $step->catatan_hasil }}"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalSelesaiTahap"
                                            >
                                                Selesai &amp; Bukti
                                            </button>
                                        @else
                                            <span class="text-muted align-self-center" style="font-size: 0.74rem;"><i class="bi bi-lock me-1"></i>Menunggu tahap sebelumnya</span>
                                        @endif
                                    @endif

                                    @if($user->isAdmin() && $canManageSteps)
                                        <form action="{{ route('permintaan.tahapan.destroy', [$permintaan, $step]) }}" method="POST" onsubmit="return confirm('Hapus step {{ $step->nama_tahapan }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-neutral btn-sm text-danger">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            @if(!$stepHasSub && ($step->catatan_hasil || $step->lampiran))
                                <div class="mt-2 p-2 rounded-2 bg-white border d-flex flex-wrap justify-content-between align-items-center gap-2" style="font-size: 0.79rem;">
                                    <div class="text-dark rich-html">
                                        <strong>Hasil:</strong> {!! \App\Support\HtmlSanitizer::clean($step->catatan_hasil ?: '-') !!}
                                    </div>
                                    @if($step->lampiran)
                                        @php
                                            $bPrev = route('permintaan.lampiran.preview', [$permintaan, $step->lampiran]);
                                            $bDl = route('permintaan.lampiran', [$permintaan, $step->lampiran]);
                                        @endphp
                                        <button
                                            type="button"
                                            class="btn btn-neutral btn-sm js-btn-preview"
                                            data-preview-url="{{ $bPrev }}"
                                            data-download-url="{{ $bDl }}"
                                            data-filename="{{ $step->lampiran->nama_file }}"
                                            data-mime="{{ $step->lampiran->tipe }}"
                                        >
                                            <i class="bi bi-file-earmark-check me-1 text-success"></i>Lihat Bukti
                                        </button>
                                    @endif
                                </div>
                            @endif

                            <!-- Sub-Step Penjadwalan Pekerjaan -->
                            @if($stepHasSub)
                                <div class="mt-3 ps-3 border-start" style="border-width: 2px !important; border-color: #bfdbfe !important;">
                                    @foreach($step->subTahapan as $sub)
                                        @php
                                            $subJadwal = $sub->status_jadwal;
                                            $subStClass = match ($sub->status) {
                                                'selesai' => 'st-selesai',
                                                'proses' => 'st-dikerjakan',
                                                'dilewati' => 'pr-belum',
                                                default => 'st-diajukan',
                                            };
                                            $subJdClass = match ($subJadwal['kode']) {
                                                'terlambat', 'selesai_terlambat' => 'pr-tinggi',
                                                'mendekati' => 'pr-sedang',
                                                'tepat_waktu' => 'st-selesai',
                                                default => 'pr-belum',
                                            };
                                        @endphp
                                        <div class="p-2 px-3 rounded-2 bg-white border {{ !$loop->last ? 'mb-2' : '' }}">
                                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                                <div class="min-w-0 flex-grow-1">
                                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                                        <span class="text-primary fw-semibold" style="font-size: 0.76rem;">{{ $step->urutan }}.{{ $sub->urutan }}</span>
                                                        <span class="fw-medium text-dark" style="font-size: 0.84rem;">{{ $sub->nama_tahapan }}</span>
                                                        <span class="tonal-badge {{ $subStClass }}" style="font-size: 0.7rem;">{{ $sub->status_label }}</span>
                                                        @if($sub->estimasi_mulai || $sub->estimasi_selesai)
                                                            <span class="tonal-badge {{ $subJdClass }}" style="font-size: 0.7rem;">{{ $subJadwal['label'] }}</span>
                                                        @endif
                                                    </div>
                                                    @if($sub->deskripsi)
                                                        <div class="text-muted rich-html mt-1" style="font-size: 0.77rem;">{!! \App\Support\HtmlSanitizer::clean($sub->deskripsi) !!}</div>
                                                    @endif
                                                    <div class="text-muted mt-1" style="font-size: 0.74rem;">
                                                        <i class="bi bi-calendar3 me-1"></i>{{ $sub->estimasi_mulai?->format('d/m/Y') ?? '—' }} s.d. {{ $sub->estimasi_selesai?->format('d/m/Y') ?? '—' }}
                                                        @if($sub->wajib_bukti) · Wajib bukti @endif
                                                    </div>
                                                </div>

                                                <div class="d-flex flex-wrap gap-1">
                                                    @if($canManageSteps)
                                                        <button
                                                            type="button"
                                                            class="btn btn-neutral btn-sm js-open-edit-jadwal"
                                                            data-url="{{ route('permintaan.tahapan.update', [$permintaan, $sub]) }}"
                                                            data-nama="{{ $sub->nama_tahapan }}"
                                                            data-deskripsi="{{ $sub->deskripsi }}"
                                                            data-mulai="{{ $sub->estimasi_mulai?->format('Y-m-d') }}"
                                                            data-selesai="{{ $sub->estimasi_selesai?->format('Y-m-d') }}"
                                                            data-bobot="{{ $sub->bobot }}"
                                                            data-wajib="{{ $sub->wajib_bukti ? '1' : '0' }}"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalEditJadwalTiket"
                                                        >
                                                            Jadwal
                                                        </button>
                                                    @endif
                                                    @if($canExecuteSteps && $sub->status !== 'selesai')
                                                        @if($activeLeafStep && (int) $activeLeafStep->id === (int) $sub->id)
                                                            @if($sub->status === 'belum')
                                                                <form action="{{ route('permintaan.tahapan.status', [$permintaan, $sub]) }}" method="POST" class="d-inline">
                                                                    @csrf
                                                                    <input type="hidden" name="status" value="proses">
                                                                    <button type="submit" class="btn btn-neutral btn-sm">Mulai</button>
                                                                </form>
                                                            @endif
                                                            <button
                                                                type="button"
                                                                class="btn btn-primary btn-sm js-open-selesai-tahap"
                                                                data-url="{{ route('permintaan.tahapan.status', [$permintaan, $sub]) }}"
                                                                data-nama="{{ $sub->nama_tahapan }}"
                                                                data-wajib="{{ $sub->wajib_bukti ? '1' : '0' }}"
                                                                data-has-bukti="{{ $sub->lampiran_id ? '1' : '0' }}"
                                                                data-catatan="{{ $sub->catatan_hasil }}"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#modalSelesaiTahap"
                                                            >
                                                                Selesai &amp; Bukti
                                                            </button>
                                                        @else
                                                            <span class="text-muted align-self-center" style="font-size: 0.72rem;"><i class="bi bi-lock me-1"></i>Menunggu tahap sebelumnya</span>
                                                        @endif
                                                    @endif
                                                    @if($user->isAdmin() && $canManageSteps)
                                                        <form action="{{ route('permintaan.tahapan.destroy', [$permintaan, $sub]) }}" method="POST" onsubmit="return confirm('Hapus sub-step {{ $sub->nama_tahapan }}?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-neutral btn-sm text-danger">Hapus</button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </div>

                                            @if($sub->catatan_hasil || $sub->lampiran)
                                                <div class="mt-2 pt-2 border-top d-flex flex-wrap justify-content-between align-items-center gap-2" style="font-size: 0.77rem;">
                                                    <div class="text-dark rich-html">
                                                        <strong>Hasil:</strong> {!! \App\Support\HtmlSanitizer::clean($sub->catatan_hasil ?: '-') !!}
                                                    </div>
                                                    @if($sub->lampiran)
                                                        @php
                                                            $sbPrev = route('permintaan.lampiran.preview', [$permintaan, $sub->lampiran]);
                                                            $sbDl = route('permintaan.lampiran', [$permintaan, $sub->lampiran]);
                                                        @endphp
                                                        <button
                                                            type="button"
                                                            class="btn btn-neutral btn-sm js-btn-preview"
                                                            data-preview-url="{{ $sbPrev }}"
                                                            data-download-url="{{ $sbDl }}"
                                                            data-filename="{{ $sub->lampiran->nama_file }}"
                                                            data-mime="{{ $sub->lampiran->tipe }}"
                                                        >
                                                            <i class="bi bi-file-earmark-check me-1 text-success"></i>Lihat Bukti
                                                        </button>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
        @endif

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
                            <div class="history-note note-{{ $stKe }} rich-html">
                                {!! \App\Support\HtmlSanitizer::clean($riwayat->catatan) !!}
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
                        @if($permintaan->tahapan->isNotEmpty())
                            <div class="mb-2">
                                <label for="selectTahapanProgres" class="form-label" style="font-size: 0.76rem;">Step / Sub-Step yang Dikerjakan <span class="text-danger">*</span></label>
                                <select name="tahapan_id" id="selectTahapanProgres" required class="form-select form-select-sm">
                                    @foreach($permintaan->tahapan as $stOpt)
                                        @if($stOpt->subTahapan->isNotEmpty())
                                            <optgroup label="Step {{ $stOpt->urutan }}: {{ $stOpt->nama_tahapan }}">
                                                @foreach($stOpt->subTahapan as $subOpt)
                                                    @php
                                                        $isAct = $activeLeafStep && (int) $activeLeafStep->id === (int) $subOpt->id;
                                                        $isDone = $subOpt->isSelesaiAtauDilewati();
                                                    @endphp
                                                    <option value="{{ $subOpt->id }}" {{ $isAct ? 'selected' : '' }} {{ (!$isAct && !$isDone) ? 'disabled' : '' }}>
                                                        {{ $stOpt->urutan }}.{{ $subOpt->urutan }} {{ $subOpt->nama_tahapan }} {{ $isAct ? '(Aktif)' : ($isDone ? '(Selesai)' : '(Terkunci)') }}
                                                    </option>
                                                @endforeach
                                            </optgroup>
                                        @else
                                            @php
                                                $isAct = $activeLeafStep && (int) $activeLeafStep->id === (int) $stOpt->id;
                                                $isDone = $stOpt->isSelesaiAtauDilewati();
                                            @endphp
                                            <option value="{{ $stOpt->id }}" {{ $isAct ? 'selected' : '' }} {{ (!$isAct && !$isDone) ? 'disabled' : '' }}>
                                                Step {{ $stOpt->urutan }}: {{ $stOpt->nama_tahapan }} {{ $isAct ? '(Aktif)' : ($isDone ? '(Selesai)' : '(Terkunci)') }}
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="mb-2">
                            <textarea name="catatan" id="inputCatatanProgres" rows="3" required minlength="3" class="form-control form-control-sm" placeholder="Catat perkembangan pengerjaan..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-neutral btn-sm w-100" id="btnSimpanProgres">Simpan Progres</button>
                    </form>
                </div>

                <div>
                    <div class="fw-medium mb-2" style="font-size: 0.83rem;">Penyelesaian Pekerjaan</div>
                    @if($ringkasanTahapan['total'] > 0 && $ringkasanTahapan['belum'] > 0)
                        <div class="p-2 px-3 rounded-2 mb-2" style="background: #fffbeb; border: 1px solid #fde68a; font-size: 0.78rem; color: #92400e;">
                            Masih ada <strong>{{ $ringkasanTahapan['belum'] }} tahap/sub-tahap</strong> yang wajib diselesaikan beserta buktinya sebelum menandai Selesai.
                        </div>
                    @endif
                    <form action="{{ route('permintaan.status', $permintaan) }}" method="POST" class="js-ajax-status-form">
                        @csrf
                        <input type="hidden" name="status" value="selesai">
                        <div class="mb-2">
                            <textarea name="catatan_penyelesaian" rows="3" required class="form-control form-control-sm" placeholder="Ringkasan hasil pekerjaan yang diserahkan (wajib)..."></textarea>
                        </div>
                        <button
                            type="submit"
                            class="btn btn-primary btn-sm w-100"
                            @if($ringkasanTahapan['total'] > 0 && $ringkasanTahapan['belum'] > 0) disabled @endif
                        >
                            Tandai Selesai
                        </button>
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

<!-- Modal Tambah Step / Sub-Step Penjadwalan -->
<div class="modal fade" id="modalTambahTahapTiket" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('permintaan.tahapan.store', $permintaan) }}" method="POST" class="modal-content border-0 shadow">
            @csrf
            <input type="hidden" name="parent_id" id="tiketStepParentId" value="">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title h6 fw-semibold" id="tiketStepModalTitle">Tambah Step Pekerjaan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama Tahapan / Sub-Pekerjaan <span class="text-danger">*</span></label>
                    <input type="text" name="nama_tahapan" required maxlength="150" class="form-control form-control-sm" placeholder="Misal: Pembuatan Modul Laporan">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">Estimasi Mulai</label>
                        <input type="date" name="estimasi_mulai" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Estimasi Selesai</label>
                        <input type="date" name="estimasi_selesai" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="mb-3">
                    @include('components.bobot-progress-input', ['inputId' => 'tiketAddBobot', 'value' => 1])
                </div>
                <div class="mb-3">
                    <label class="form-label">Rincian Tugas</label>
                    <textarea name="deskripsi" rows="2" class="form-control form-control-sm" placeholder="Target keluaran yang dikerjakan..."></textarea>
                </div>
                @if($user->isAdmin())
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="wajib_bukti" id="tiketWajibBukti" value="1" checked>
                        <label class="form-check-label small" for="tiketWajibBukti">Wajib unggah bukti penyelesaian</label>
                    </div>
                @endif
            </div>
            <div class="modal-footer border-top py-2">
                <button type="button" class="btn btn-neutral btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Jadwal Step / Sub-Step -->
<div class="modal fade" id="modalEditJadwalTiket" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formEditJadwalTiket" method="POST" class="modal-content border-0 shadow">
            @csrf
            @method('PUT')
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title h6 fw-semibold">Atur Jadwal &amp; Rincian Tahapan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama Tahapan <span class="text-danger">*</span></label>
                    <input type="text" name="nama_tahapan" id="editJadwalNama" required maxlength="150" class="form-control form-control-sm">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">Estimasi Mulai</label>
                        <input type="date" name="estimasi_mulai" id="editJadwalMulai" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Estimasi Selesai</label>
                        <input type="date" name="estimasi_selesai" id="editJadwalSelesai" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="mb-3">
                    @include('components.bobot-progress-input', ['inputId' => 'editJadwalBobot', 'value' => 1])
                </div>
                <div class="mb-3">
                    <label class="form-label">Rincian Tugas</label>
                    <textarea name="deskripsi" id="editJadwalDeskripsi" rows="2" class="form-control form-control-sm"></textarea>
                </div>
                @if($user->isAdmin())
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="wajib_bukti" id="editJadwalWajib" value="1">
                        <label class="form-check-label small" for="editJadwalWajib">Wajib unggah bukti penyelesaian</label>
                    </div>
                @endif
            </div>
            <div class="modal-footer border-top py-2">
                <button type="button" class="btn btn-neutral btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan Jadwal</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Selesaikan Tahap & Unggah Bukti -->
<div class="modal fade" id="modalSelesaiTahap" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formSelesaiTahap" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow">
            @csrf
            <input type="hidden" name="status" value="selesai">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title h6 fw-semibold">Selesaikan: <span id="selesaiTahapNama" class="text-primary"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Catatan Hasil Penyelesaian <span class="text-danger">*</span></label>
                    <textarea name="catatan_hasil" id="selesaiTahapCatatan" rows="3" required class="form-control form-control-sm" placeholder="Uraikan hasil pekerjaan pada tahap ini..."></textarea>
                </div>
                <div class="mb-1">
                    <label class="form-label">
                        Unggah Bukti Penyelesaian <span id="selesaiBuktiReqTag" class="text-danger">*</span>
                    </label>
                    <input type="file" name="bukti" id="selesaiBuktiFile" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="form-control form-control-sm">
                    <div class="form-text" style="font-size: 0.74rem;">Format PDF, JPG, atau PNG (maks. 2 MB), mis. dokumen SRS, gambar ERD/Flowchart, atau bukti uji coba.</div>
                </div>
            </div>
            <div class="modal-footer border-top py-2">
                <button type="button" class="btn btn-neutral btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan &amp; Tandai Selesai</button>
            </div>
        </form>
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
            if (window.syncRichTextEditors) window.syncRichTextEditors();
            const alertBox = document.getElementById('ajaxActionAlert');
            const btn = document.getElementById('btnSimpanProgres');
            const input = document.getElementById('inputCatatanProgres');
            const tahapanSel = document.getElementById('selectTahapanProgres');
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
                    body: JSON.stringify({
                        tahapan_id: tahapanSel ? tahapanSel.value : null,
                        catatan: input.value
                    })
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
                        <div class="history-note note-dikerjakan rich-html">${json.data.catatan}</div>
                    </div>
                `);
                if (window.setRichTextValue) {
                    window.setRichTextValue(input, '');
                } else {
                    input.value = '';
                }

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

    document.querySelectorAll('.js-open-add-step').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const pId = this.dataset.parentId || '';
            const pNama = this.dataset.parentNama || '';
            document.getElementById('tiketStepParentId').value = pId;
            document.getElementById('tiketStepModalTitle').textContent = pId
                ? ('Tambah Sub-Step — ' + pNama)
                : 'Tambah Step Utama';
        });
    });

    document.querySelectorAll('.js-open-edit-jadwal').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('formEditJadwalTiket').action = this.dataset.url;
            document.getElementById('editJadwalNama').value = this.dataset.nama || '';
            window.setRichTextValue(document.getElementById('editJadwalDeskripsi'), this.dataset.deskripsi || '');
            document.getElementById('editJadwalMulai').value = this.dataset.mulai || '';
            document.getElementById('editJadwalSelesai').value = this.dataset.selesai || '';
            window.setBobotValue(document.getElementById('editJadwalBobot'), this.dataset.bobot || '1');
            const wajibEl = document.getElementById('editJadwalWajib');
            if (wajibEl) {
                wajibEl.checked = this.dataset.wajib === '1';
            }
        });
    });

    document.querySelectorAll('.js-open-selesai-tahap').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('formSelesaiTahap').action = this.dataset.url;
            document.getElementById('selesaiTahapNama').textContent = this.dataset.nama || '';
            window.setRichTextValue(document.getElementById('selesaiTahapCatatan'), this.dataset.catatan || '');
            const needFile = this.dataset.wajib === '1' && this.dataset.hasBukti !== '1';
            const fileInput = document.getElementById('selesaiBuktiFile');
            const reqTag = document.getElementById('selesaiBuktiReqTag');
            fileInput.required = needFile;
            reqTag.classList.toggle('d-none', !needFile);
        });
    });
</script>
@endpush
