@extends('layouts.app')

@section('title', 'Ringkasan')
@section('page_title', 'Ringkasan')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h5 fw-semibold mb-1">Permintaan Pengembangan Aplikasi</h1>
        <p class="text-muted mb-0" style="font-size: 0.83rem;">
            @if($user->isAdmin())
                Rekapitulasi seluruh usulan perangkat daerah Kabupaten Lampung Utara.
            @elseif($user->isDeveloper())
                Daftar penugasan pengembangan yang menjadi tanggung jawab Anda.
            @else
                Rekapitulasi pengajuan milik {{ $user->perangkatDaerah?->nama }}.
            @endif
        </p>
    </div>

    @if($user->isOperator())
        <a href="{{ route('permintaan.create') }}" class="btn btn-primary">
            Ajukan Permintaan
        </a>
    @endif
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl">
        <a href="{{ route('permintaan.index') }}" class="metric-card h-100">
            <div class="metric-label">Total</div>
            <div class="metric-value">{{ $totalPermintaan }}</div>
        </a>
    </div>

    @foreach(\App\Models\Permintaan::STATUS_LABELS as $key => $label)
        <div class="col-6 col-md-4 col-xl">
            <a href="{{ route('permintaan.index', ['status' => $key]) }}" class="metric-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="metric-label">{{ $label }}</span>
                    <span class="tonal-badge st-{{ $key }}" style="padding: 0.1rem 0.45rem; font-size: 0.68rem;"></span>
                </div>
                <div class="metric-value">{{ $statusCounts[$key] ?? 0 }}</div>
            </a>
        </div>
    @endforeach
</div>

@if($user->isAdmin())
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-7">
            <div class="panel h-100">
                <div class="d-flex justify-content-between align-items-center px-3 px-md-4 py-3 border-bottom">
                    <h2 class="h6 fw-semibold mb-0">Jumlah Permintaan per Perangkat Daerah</h2>
                    <a href="{{ route('master.perangkat-daerah.index') }}" class="text-decoration-none text-muted" style="font-size: 0.8rem;">Kelola →</a>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Perangkat Daerah</th>
                                <th>Kategori</th>
                                <th class="text-end">Usulan</th>
                                <th style="width: 26%;">Distribusi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($perOpd as $opdItem)
                                @php
                                    $pct = $totalPermintaan > 0 ? round(($opdItem->permintaan_count / $totalPermintaan) * 100) : 0;
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('permintaan.index', ['perangkat_daerah_id' => $opdItem->id]) }}" class="text-decoration-none text-dark fw-medium">
                                            {{ $opdItem->nama }}
                                        </a>
                                        <div class="text-muted" style="font-size: 0.74rem;">{{ $opdItem->kode }}</div>
                                    </td>
                                    <td class="text-muted">{{ $opdItem->jenis_label }}</td>
                                    <td class="text-end fw-semibold">{{ $opdItem->permintaan_count }}</td>
                                    <td>
                                        <div class="progress bg-light" style="height: 5px;">
                                            <div class="progress-bar bg-dark" role="progressbar" style="width: {{ $pct }}%;"></div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5 d-flex flex-column gap-3">
            <div class="panel p-3 p-md-4">
                <h2 class="h6 fw-semibold mb-3">Jumlah Permintaan per Prioritas</h2>
                @php
                    $prioRows = [
                        ['key' => 'tinggi', 'label' => 'Tinggi', 'cls' => 'pr-tinggi', 'bar' => '#dc2626'],
                        ['key' => 'sedang', 'label' => 'Sedang', 'cls' => 'pr-sedang', 'bar' => '#d97706'],
                        ['key' => 'rendah', 'label' => 'Rendah', 'cls' => 'pr-rendah', 'bar' => '#71717a'],
                        ['key' => 'belum', 'label' => 'Belum ditetapkan', 'cls' => 'pr-belum', 'bar' => '#d4d4d8'],
                    ];
                @endphp
                @foreach($prioRows as $pr)
                    @php
                        $val = $prioritasCounts[$pr['key']] ?? 0;
                        $pct = $totalPermintaan > 0 ? round(($val / $totalPermintaan) * 100) : 0;
                    @endphp
                    <div class="{{ !$loop->last ? 'mb-3' : '' }}">
                        <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 0.82rem;">
                            <span class="text-dark">{{ $pr['label'] }}</span>
                            <span class="text-muted">{{ $val }} <span style="font-size: 0.74rem;">({{ $pct }}%)</span></span>
                        </div>
                        <div class="progress bg-light" style="height: 5px;">
                            <div class="progress-bar" style="width: {{ $pct }}%; background-color: {{ $pr['bar'] }};"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="panel flex-grow-1">
                <div class="px-3 px-md-4 py-3 border-bottom">
                    <h2 class="h6 fw-semibold mb-0">Penugasan Developer</h2>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th class="text-center">Aktif</th>
                                <th class="text-center">Selesai</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($bebanDeveloper as $dev)
                                <tr>
                                    <td class="fw-medium">{{ $dev->nama }}</td>
                                    <td class="text-center text-muted">{{ $dev->tugas_aktif }}</td>
                                    <td class="text-center text-muted">{{ $dev->tugas_selesai }}</td>
                                    <td class="text-end fw-semibold">{{ $dev->total_tugas }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endif

<div class="panel">
    <div class="d-flex justify-content-between align-items-center px-3 px-md-4 py-3 border-bottom">
        <h2 class="h6 fw-semibold mb-0">Aktivitas Permintaan Terbaru</h2>
        <a href="{{ route('permintaan.index') }}" class="text-decoration-none text-muted" style="font-size: 0.8rem;">Semua permintaan →</a>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Nomor</th>
                    <th>Judul</th>
                    <th>Perangkat Daerah</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Diperbarui</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($terbaru as $item)
                    <tr>
                        <td><span class="mono-code">{{ $item->nomor }}</span></td>
                        <td>
                            <a href="{{ route('permintaan.show', $item) }}" class="text-decoration-none text-dark fw-medium">
                                {{ $item->judul }}
                            </a>
                            <div class="text-muted" style="font-size: 0.76rem;">{{ $item->jenis_label }}</div>
                        </td>
                        <td class="text-muted">{{ $item->perangkatDaerah?->nama ?? '-' }}</td>
                        <td>
                            <span class="tonal-badge pr-{{ $item->prioritas ?? 'belum' }}">{{ $item->prioritas_label }}</span>
                        </td>
                        <td>
                            <span class="tonal-badge st-{{ $item->status }}">{{ $item->status_label }}</span>
                        </td>
                        <td class="text-muted text-nowrap" style="font-size: 0.8rem;">{{ $item->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                        <td class="text-end">
                            <a href="{{ route('permintaan.show', $item) }}" class="btn btn-neutral btn-sm">Buka</a>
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
