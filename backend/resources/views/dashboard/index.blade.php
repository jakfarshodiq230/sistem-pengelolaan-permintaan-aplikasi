@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Ringkasan')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h5 fw-bold mb-1">Ringkasan Permintaan Pengembangan Aplikasi</h2>
        <p class="text-muted small mb-0">
            @if($user->isAdmin())
                Menampilkan seluruh data permintaan lintas perangkat daerah Kabupaten Lampung Utara.
            @elseif($user->isDeveloper())
                Menampilkan daftar permintaan yang ditugaskan kepada Anda ({{ $user->nama }}).
            @else
                Menampilkan daftar permintaan milik <strong>{{ $user->perangkatDaerah?->nama }}</strong>.
            @endif
        </p>
    </div>

    @if($user->isOperator())
        <a href="{{ route('permintaan.create') }}" class="btn btn-primary btn-sm fw-semibold">
            <i class="bi bi-plus-lg me-1"></i> Ajukan Permintaan Baru
        </a>
    @endif
</div>

<!-- Kartu Jumlah Permintaan per Status (Bagian 3.4) -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl">
        <a href="{{ route('permintaan.index') }}" class="card-clean stat-card p-3 h-100 border-start border-4 border-dark">
            <div class="text-muted small fw-semibold">Total Permintaan</div>
            <div class="fs-3 fw-bold text-dark mt-1">{{ $totalPermintaan }}</div>
            <small class="text-muted">Semua status</small>
        </a>
    </div>

    @php
        $statusMeta = [
            'diajukan' => ['label' => 'Diajukan', 'border' => 'border-secondary', 'text' => 'text-secondary', 'icon' => 'bi-inbox'],
            'diverifikasi' => ['label' => 'Diverifikasi', 'border' => 'border-info', 'text' => 'text-info', 'icon' => 'bi-patch-check'],
            'ditolak' => ['label' => 'Ditolak', 'border' => 'border-danger', 'text' => 'text-danger', 'icon' => 'bi-x-octagon'],
            'disetujui' => ['label' => 'Disetujui', 'border' => 'border-primary', 'text' => 'text-primary', 'icon' => 'bi-person-check'],
            'dikerjakan' => ['label' => 'Dikerjakan', 'border' => 'border-warning', 'text' => 'text-warning', 'icon' => 'bi-gear-wide-connected'],
            'selesai' => ['label' => 'Selesai', 'border' => 'border-success', 'text' => 'text-success', 'icon' => 'bi-check2-all'],
        ];
    @endphp

    @foreach($statusMeta as $key => $meta)
        <div class="col-6 col-md-4 col-xl">
            <a href="{{ route('permintaan.index', ['status' => $key]) }}" class="card-clean stat-card p-3 h-100 border-start border-4 {{ $meta['border'] }}">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted small fw-semibold">{{ $meta['label'] }}</span>
                    <i class="bi {{ $meta['icon'] }} {{ $meta['text'] }}"></i>
                </div>
                <div class="fs-3 fw-bold text-dark mt-1">{{ $statusCounts[$key] ?? 0 }}</div>
                <small class="text-muted">Klik untuk filter</small>
            </a>
        </div>
    @endforeach
</div>

@if($user->isAdmin())
    <!-- Statistik Khusus Admin: Per Perangkat Daerah & Per Prioritas (Bagian 3.4) -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-7">
            <div class="card-clean p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="h6 fw-bold mb-0"><i class="bi bi-building text-primary me-2"></i>Jumlah Permintaan per Perangkat Daerah</h3>
                    <a href="{{ route('master.perangkat-daerah.index') }}" class="btn btn-outline-primary btn-sm">Kelola OPD</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kode</th>
                                <th>Perangkat Daerah</th>
                                <th>Jenis</th>
                                <th class="text-end">Jumlah</th>
                                <th style="width: 28%;">Proporsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($perOpd as $opdItem)
                                @php
                                    $pct = $totalPermintaan > 0 ? round(($opdItem->permintaan_count / $totalPermintaan) * 100) : 0;
                                @endphp
                                <tr>
                                    <td><code class="small">{{ $opdItem->kode }}</code></td>
                                    <td class="fw-medium">
                                        <a href="{{ route('permintaan.index', ['perangkat_daerah_id' => $opdItem->id]) }}" class="text-decoration-none">
                                            {{ $opdItem->nama }}
                                        </a>
                                    </td>
                                    <td><span class="badge text-bg-light border">{{ $opdItem->jenis_label }}</span></td>
                                    <td class="text-end fw-bold">{{ $opdItem->permintaan_count }}</td>
                                    <td>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $pct }}%;" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card-clean p-3 p-md-4 mb-4">
                <h3 class="h6 fw-bold mb-3"><i class="bi bi-flag-fill text-danger me-2"></i>Jumlah Permintaan per Prioritas</h3>
                @php
                    $prioRows = [
                        ['key' => 'tinggi', 'label' => 'Prioritas Tinggi', 'bar' => 'bg-danger', 'badge' => 'text-bg-danger'],
                        ['key' => 'sedang', 'label' => 'Prioritas Sedang', 'bar' => 'bg-warning', 'badge' => 'text-bg-warning'],
                        ['key' => 'rendah', 'label' => 'Prioritas Rendah', 'bar' => 'bg-secondary', 'badge' => 'text-bg-secondary'],
                        ['key' => 'belum', 'label' => 'Belum Ditetapkan', 'bar' => 'bg-info', 'badge' => 'text-bg-light border'],
                    ];
                @endphp
                @foreach($prioRows as $pr)
                    @php
                        $val = $prioritasCounts[$pr['key']] ?? 0;
                        $pct = $totalPermintaan > 0 ? round(($val / $totalPermintaan) * 100) : 0;
                    @endphp
                    <div class="mb-3 last:mb-0">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-medium">{{ $pr['label'] }}</span>
                            <span class="badge {{ $pr['badge'] }}">{{ $val }} permintaan ({{ $pct }}%)</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar {{ $pr['bar'] }}" style="width: {{ $pct }}%;"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="card-clean p-3 p-md-4">
                <h3 class="h6 fw-bold mb-3"><i class="bi bi-code-slash text-teal me-2"></i>Beban Kerja Developer</h3>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Developer</th>
                                <th class="text-center">Aktif</th>
                                <th class="text-center">Selesai</th>
                                <th class="text-center">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($bebanDeveloper as $dev)
                                <tr>
                                    <td class="fw-medium">{{ $dev->nama }}</td>
                                    <td class="text-center"><span class="badge text-bg-warning">{{ $dev->tugas_aktif }}</span></td>
                                    <td class="text-center"><span class="badge text-bg-success">{{ $dev->tugas_selesai }}</span></td>
                                    <td class="text-center fw-bold">{{ $dev->total_tugas }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endif

<!-- Daftar Pembaruan Terakhir -->
<div class="card-clean p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="h6 fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Pembaruan Permintaan Terkini</h3>
        <a href="{{ route('permintaan.index') }}" class="btn btn-outline-secondary btn-sm">Lihat Semua</a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nomor</th>
                    <th>Judul</th>
                    <th>Perangkat Daerah</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Diperbarui</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($terbaru as $item)
                    <tr>
                        <td class="fw-semibold text-nowrap">{{ $item->nomor }}</td>
                        <td>
                            <div class="fw-medium">{{ $item->judul }}</div>
                            <small class="text-muted">{{ $item->jenis_label }}</small>
                        </td>
                        <td>{{ $item->perangkatDaerah?->nama ?? '-' }}</td>
                        <td><span class="badge text-bg-{{ $item->prioritas_badge }}">{{ $item->prioritas_label }}</span></td>
                        <td><span class="badge text-bg-{{ $item->status_badge }}">{{ $item->status_label }}</span></td>
                        <td class="small text-muted text-nowrap">{{ $item->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                        <td class="text-end">
                            <a href="{{ route('permintaan.show', $item) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada data permintaan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
