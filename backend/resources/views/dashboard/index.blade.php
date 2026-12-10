@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Ringkasan Eksekutif')

@push('styles')
<style>
    .kpi-card {
        background: #ffffff;
        border: 1px solid var(--border-subtle);
        border-radius: 10px;
        padding: 1.15rem 1.25rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        text-decoration: none;
        color: inherit;
        transition: border-color 0.15s ease;
    }
    .kpi-card:hover {
        border-color: #93c5fd;
        box-shadow: 0 6px 16px -8px rgba(0, 82, 204, 0.12);
    }
    .kpi-icon {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.98rem;
        flex-shrink: 0;
    }
    .kpi-number {
        font-size: 1.75rem;
        font-weight: 700;
        letter-spacing: -0.025em;
        line-height: 1.15;
        color: var(--text-main);
    }
    .kpi-caption {
        font-size: 0.76rem;
        color: var(--text-muted);
        margin-top: 0.45rem;
    }
    .status-chip-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    .status-filter-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.4rem 0.8rem;
        border-radius: 8px;
        border: 1px solid var(--border-subtle);
        background: #ffffff;
        text-decoration: none;
        color: #3f3f46;
        font-size: 0.8rem;
        font-weight: 500;
        transition: border-color 0.12s ease, background-color 0.12s ease;
    }
    .status-filter-pill:hover {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #0052cc;
    }
    .status-filter-count {
        font-weight: 600;
        color: #1e3a8a;
        background: #eff6ff;
        padding: 0.08rem 0.45rem;
        border-radius: 5px;
        font-size: 0.75rem;
    }
    .chart-box {
        position: relative;
        width: 100%;
    }
    .legend-dot {
        width: 8px;
        height: 8px;
        border-radius: 2px;
        display: inline-block;
        flex-shrink: 0;
    }
</style>
@endpush

@section('content')
<!-- Header Halaman -->
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h5 fw-semibold mb-1">Ringkasan Permintaan Aplikasi</h1>
        <p class="text-muted mb-0" style="font-size: 0.83rem;">
            @if($user->isAdmin())
                Pemantauan seluruh usulan pembuatan dan pengembangan aplikasi perangkat daerah.
            @elseif($user->isDeveloper())
                Ringkasan progres penugasan aplikasi yang ditugaskan kepada {{ $user->nama }}.
            @else
                Ringkasan status pengajuan aplikasi milik {{ $user->perangkatDaerah?->nama }}.
            @endif
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('apk.download') }}" download="sipp-app-diskominfo-v1.0.0.apk" class="btn btn-neutral">
            <i class="bi bi-android2 me-1 text-success"></i>Download APK Android
        </a>
        <a href="{{ route('permintaan.index') }}" class="btn btn-neutral">Lihat Tabel Lengkap</a>
        @if($user->isOperator())
            <a href="{{ route('permintaan.create') }}" class="btn btn-primary">Ajukan Permintaan</a>
        @endif
    </div>
</div>

<!-- Baris 1: 4 Kartu KPI Utama yang Mudah Dipahami -->
<div class="row g-3 mb-3">
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('permintaan.index') }}" class="kpi-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Total Permintaan</div>
                    <div class="kpi-number mt-2">{{ $totalPermintaan }}</div>
                </div>
                <span class="kpi-icon" style="background: #eff6ff; color: #0052cc;">
                    <i class="bi bi-layers"></i>
                </span>
            </div>
            <div class="kpi-caption">
                {{ $jenisCounts['aplikasi_baru'] }} aplikasi baru · {{ $jenisCounts['pengembangan_fitur'] }} fitur · {{ $jenisCounts['perbaikan_bug'] }} bug
            </div>
        </a>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('permintaan.index', ['status' => 'diajukan']) }}" class="kpi-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Antrean Verifikasi</div>
                    <div class="kpi-number mt-2">{{ $kpiAntrean }}</div>
                </div>
                <span class="kpi-icon" style="background: #f0f9ff; color: #0369a1;">
                    <i class="bi bi-inbox"></i>
                </span>
            </div>
            <div class="kpi-caption">
                {{ $statusCounts['diajukan'] }} menunggu cek · {{ $statusCounts['diverifikasi'] }} siap ditugaskan
            </div>
        </a>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('permintaan.index', ['status' => 'dikerjakan']) }}" class="kpi-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Sedang Dikerjakan</div>
                    <div class="kpi-number mt-2">{{ $kpiDiproses }}</div>
                </div>
                <span class="kpi-icon" style="background: #fffbeb; color: #b45309;">
                    <i class="bi bi-code-square"></i>
                </span>
            </div>
            <div class="kpi-caption">
                {{ $statusCounts['dikerjakan'] }} aktif dikerjakan · {{ $prioritasCounts['tinggi'] }} prioritas tinggi
            </div>
        </a>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('permintaan.index', ['status' => 'selesai']) }}" class="kpi-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Selesai Diserahkan</div>
                    <div class="d-flex align-items-baseline gap-2 mt-2">
                        <span class="kpi-number">{{ $kpiSelesai }}</span>
                        <span class="tonal-badge st-selesai">{{ $rasioSelesai }}%</span>
                    </div>
                </div>
                <span class="kpi-icon" style="background: #ecfdf5; color: #047857;">
                    <i class="bi bi-check2-circle"></i>
                </span>
            </div>
            <div class="kpi-caption">
                Tingkat penyelesaian · {{ $kpiDitolak }} usulan ditolak
            </div>
        </a>
    </div>
</div>

<!-- Strip Filter Cepat 6 Status -->
<div class="status-chip-bar mb-4">
    @foreach(\App\Models\Permintaan::STATUS_LABELS as $stKey => $stLabel)
        <a href="{{ route('permintaan.index', ['status' => $stKey]) }}" class="status-filter-pill">
            <span class="tonal-badge st-{{ $stKey }}" style="padding: 0; background: transparent;">{{ $stLabel }}</span>
            <span class="status-filter-count">{{ $statusCounts[$stKey] ?? 0 }}</span>
        </a>
    @endforeach
</div>

<!-- Baris 2: Visualisasi Grafik Utama -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-7">
        <div class="panel p-3 p-md-4 h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <h2 class="h6 fw-semibold mb-1">Alur Tahapan Status Permintaan</h2>
                    <p class="text-muted mb-0" style="font-size: 0.78rem;">Sebaran jumlah permintaan dari pengajuan awal hingga selesai.</p>
                </div>
            </div>
            <div class="chart-box flex-grow-1" style="min-height: 250px;">
                <canvas id="chartStatusTahapan"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="panel p-3 p-md-4 h-100 d-flex flex-column">
            <div class="mb-3">
                <h2 class="h6 fw-semibold mb-1">
                    {{ $user->isAdmin() ? 'Jumlah Permintaan per Prioritas' : 'Komposisi Kategori Permintaan' }}
                </h2>
                <p class="text-muted mb-0" style="font-size: 0.78rem;">
                    {{ $user->isAdmin() ? 'Proporsi tingkat urgensi seluruh permintaan masuk.' : 'Perbandingan aplikasi baru, fitur tambahan, dan perbaikan bug.' }}
                </p>
            </div>

            <div class="row align-items-center my-auto g-3">
                <div class="col-12 col-sm-6">
                    <div class="chart-box mx-auto" style="max-width: 195px; height: 195px;">
                        <canvas id="chartKomposisiDonat"></canvas>
                    </div>
                </div>
                <div class="col-12 col-sm-6">
                    @if($user->isAdmin())
                        @php
                            $legendItems = [
                                ['label' => 'Tinggi', 'val' => $prioritasCounts['tinggi'], 'color' => '#dc2626'],
                                ['label' => 'Sedang', 'val' => $prioritasCounts['sedang'], 'color' => '#f59e0b'],
                                ['label' => 'Rendah', 'val' => $prioritasCounts['rendah'], 'color' => '#0284c7'],
                                ['label' => 'Belum ditetapkan', 'val' => $prioritasCounts['belum'], 'color' => '#cbd5e1'],
                            ];
                        @endphp
                    @else
                        @php
                            $legendItems = [
                                ['label' => 'Aplikasi Baru', 'val' => $jenisCounts['aplikasi_baru'], 'color' => '#0052cc'],
                                ['label' => 'Pengembangan Fitur', 'val' => $jenisCounts['pengembangan_fitur'], 'color' => '#0ea5e9'],
                                ['label' => 'Perbaikan Bug', 'val' => $jenisCounts['perbaikan_bug'], 'color' => '#f59e0b'],
                            ];
                        @endphp
                    @endif

                    <div class="d-flex flex-column gap-2">
                        @foreach($legendItems as $lg)
                            @php
                                $pct = $totalPermintaan > 0 ? round(($lg['val'] / $totalPermintaan) * 100) : 0;
                            @endphp
                            <div class="d-flex justify-content-between align-items-center py-1 border-bottom" style="font-size: 0.81rem;">
                                <span class="d-flex align-items-center gap-2 text-dark">
                                    <span class="legend-dot" style="background: {{ $lg['color'] }};"></span>
                                    {{ $lg['label'] }}
                                </span>
                                <span class="fw-semibold text-dark">
                                    {{ $lg['val'] }} <span class="text-muted fw-normal" style="font-size: 0.74rem;">({{ $pct }}%)</span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if($user->isAdmin())
    <!-- Baris 3 Khusus Admin: Grafik Perangkat Daerah & Beban Kerja Developer -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-7">
            <div class="panel p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h2 class="h6 fw-semibold mb-1">Jumlah Permintaan per Perangkat Daerah</h2>
                        <p class="text-muted mb-0" style="font-size: 0.78rem;">Perbandingan volume pengajuan dari tiap dinas, badan, dan kecamatan.</p>
                    </div>
                    <a href="{{ route('master.perangkat-daerah.index') }}" class="btn btn-neutral btn-sm">Data OPD</a>
                </div>
                <div class="chart-box" style="height: 245px;">
                    <canvas id="chartPerOpd"></canvas>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="panel p-3 p-md-4 h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h2 class="h6 fw-semibold mb-1">Distribusi Tugas Developer</h2>
                        <p class="text-muted mb-0" style="font-size: 0.78rem;">Perbandingan pekerjaan aktif terhadap yang telah diselesaikan.</p>
                    </div>
                    <a href="{{ route('master.users.index') }}" class="btn btn-neutral btn-sm">Tim</a>
                </div>

                <div class="d-flex flex-column gap-3 my-auto">
                    @foreach($bebanDeveloper as $dev)
                        @php
                            $donePct = $dev->total_tugas > 0 ? round(($dev->tugas_selesai / $dev->total_tugas) * 100) : 0;
                            $activePct = $dev->total_tugas > 0 ? round(($dev->tugas_aktif / $dev->total_tugas) * 100) : 0;
                        @endphp
                        <div class="p-3 rounded-2 border" style="background: #f8fafc;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <div class="fw-semibold text-dark" style="font-size: 0.86rem;">{{ $dev->nama }}</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        {{ $dev->tugas_aktif }} aktif ({{ $dev->tugas_dikerjakan }} dikerjakan, {{ $dev->tugas_disetujui }} antre) · {{ $dev->tugas_selesai }} selesai
                                    </div>
                                </div>
                                <span class="mono-code">{{ $dev->total_tugas }} tugas</span>
                            </div>
                            <div class="progress bg-white border" style="height: 7px;">
                                <div class="progress-bar" style="width: {{ $donePct }}%; background-color: #059669;" title="Selesai: {{ $dev->tugas_selesai }}"></div>
                                <div class="progress-bar" style="width: {{ $activePct }}%; background-color: #d97706;" title="Aktif: {{ $dev->tugas_aktif }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endif

<!-- Baris 4: Pembaruan Permintaan Terbaru -->
<div class="panel">
    <div class="d-flex justify-content-between align-items-center px-3 px-md-4 py-3 border-bottom">
        <div>
            <h2 class="h6 fw-semibold mb-0">Permintaan Terakhir Diperbarui</h2>
        </div>
        <a href="{{ route('permintaan.index') }}" class="text-decoration-none fw-medium" style="font-size: 0.8rem; color: #0052cc;">Lihat semua →</a>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Nomor</th>
                    <th>Judul Permintaan</th>
                    <th>Perangkat Daerah</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Pembaruan</th>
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
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $item->jenis_label }}</div>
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

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    (function () {
        Chart.defaults.font.family = "'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif";
        Chart.defaults.color = '#71717a';

        // 1. Grafik Batang Tahapan 6 Status
        const ctxStatus = document.getElementById('chartStatusTahapan');
        if (ctxStatus) {
            new Chart(ctxStatus, {
                type: 'bar',
                data: {
                    labels: ['Diajukan', 'Diverifikasi', 'Disetujui', 'Dikerjakan', 'Selesai', 'Ditolak'],
                    datasets: [{
                        label: 'Jumlah Permintaan',
                        data: [
                            {{ $statusCounts['diajukan'] ?? 0 }},
                            {{ $statusCounts['diverifikasi'] ?? 0 }},
                            {{ $statusCounts['disetujui'] ?? 0 }},
                            {{ $statusCounts['dikerjakan'] ?? 0 }},
                            {{ $statusCounts['selesai'] ?? 0 }},
                            {{ $statusCounts['ditolak'] ?? 0 }}
                        ],
                        backgroundColor: [
                            '#64748b',
                            '#0ea5e9',
                            '#0052cc',
                            '#f59e0b',
                            '#059669',
                            '#dc2626'
                        ],
                        borderRadius: 6,
                        barThickness: 32,
                        maxBarThickness: 40
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 6
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { color: '#e4e4e7' }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 },
                            grid: { color: '#f4f4f5' },
                            border: { display: false }
                        }
                    }
                }
            });
        }

        // 2. Grafik Donat (Prioritas untuk Admin / Jenis Permintaan untuk Operator & Developer)
        const ctxDonat = document.getElementById('chartKomposisiDonat');
        if (ctxDonat) {
            @if($user->isAdmin())
                const donatLabels = ['Tinggi', 'Sedang', 'Rendah', 'Belum ditetapkan'];
                const donatData = [
                    {{ $prioritasCounts['tinggi'] }},
                    {{ $prioritasCounts['sedang'] }},
                    {{ $prioritasCounts['rendah'] }},
                    {{ $prioritasCounts['belum'] }}
                ];
                const donatColors = ['#dc2626', '#f59e0b', '#0284c7', '#cbd5e1'];
            @else
                const donatLabels = ['Aplikasi Baru', 'Pengembangan Fitur', 'Perbaikan Bug'];
                const donatData = [
                    {{ $jenisCounts['aplikasi_baru'] }},
                    {{ $jenisCounts['pengembangan_fitur'] }},
                    {{ $jenisCounts['perbaikan_bug'] }}
                ];
                const donatColors = ['#0052cc', '#0ea5e9', '#f59e0b'];
            @endif

            new Chart(ctxDonat, {
                type: 'doughnut',
                data: {
                    labels: donatLabels,
                    datasets: [{
                        data: donatData,
                        backgroundColor: donatColors,
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 6
                        }
                    }
                }
            });
        }

        // 3. Grafik Batang Horizontal Per Perangkat Daerah (Khusus Admin)
        @if($user->isAdmin())
        const ctxOpd = document.getElementById('chartPerOpd');
        if (ctxOpd) {
            new Chart(ctxOpd, {
                type: 'bar',
                data: {
                    labels: {!! json_encode($perOpd->pluck('nama')->values()) !!},
                    datasets: [{
                        label: 'Jumlah Permintaan',
                        data: {!! json_encode($perOpd->pluck('permintaan_count')->values()) !!},
                        backgroundColor: '#0052cc',
                        hoverBackgroundColor: '#0284c7',
                        borderRadius: 5,
                        barThickness: 18
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 6
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: { precision: 0 },
                            grid: { color: '#f4f4f5' },
                            border: { display: false }
                        },
                        y: {
                            grid: { display: false },
                            border: { color: '#e4e4e7' }
                        }
                    }
                }
            });
        }
        @endif
    })();
</script>
@endpush
