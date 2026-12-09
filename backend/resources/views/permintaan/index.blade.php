@extends('layouts.app')

@section('title', 'Daftar Permintaan')
@section('page_title', 'Daftar Permintaan Aplikasi')

@section('content')
<div class="card-clean p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Filter & Pencarian Data Permintaan</h2>
            <small class="text-muted">Filter di bawah memuat ulang isi tabel secara instan menggunakan <strong>Fetch API (AJAX)</strong> tanpa me-reload halaman.</small>
        </div>

        <div class="d-flex align-items-center gap-2">
            <span id="ajaxLoadingBadge" class="badge text-bg-info d-none">
                <span class="spinner-border spinner-border-sm me-1" role="status"></span>Memuat data...
            </span>
            @if($user->isOperator())
                <a href="{{ route('permintaan.create') }}" class="btn btn-primary btn-sm fw-semibold">
                    <i class="bi bi-plus-lg me-1"></i> Ajukan Permintaan
                </a>
            @endif
        </div>
    </div>

    <div class="row g-2 align-items-end">
        <div class="col-12 col-sm-6 col-lg-3">
            <label for="filterStatus" class="form-label small fw-semibold mb-1">Status</label>
            <select id="filterStatus" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                @foreach(\App\Models\Permintaan::STATUS_LABELS as $val => $label)
                    <option value="{{ $val }}" {{ request('status') === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <label for="filterPrioritas" class="form-label small fw-semibold mb-1">Prioritas</label>
            <select id="filterPrioritas" class="form-select form-select-sm">
                <option value="">Semua Prioritas</option>
                @foreach(\App\Models\Permintaan::PRIORITAS_LABELS as $val => $label)
                    <option value="{{ $val }}" {{ request('prioritas') === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <label for="filterJenis" class="form-label small fw-semibold mb-1">Jenis Permintaan</label>
            <select id="filterJenis" class="form-select form-select-sm">
                <option value="">Semua Jenis</option>
                @foreach(\App\Models\Permintaan::JENIS_LABELS as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        @if($user->isAdmin())
            <div class="col-12 col-sm-6 col-lg-3">
                <label for="filterOpd" class="form-label small fw-semibold mb-1">Perangkat Daerah</label>
                <select id="filterOpd" class="form-select form-select-sm">
                    <option value="">Semua Perangkat Daerah</option>
                    @foreach($perangkatDaerahList as $opd)
                        <option value="{{ $opd->id }}" {{ (string) request('perangkat_daerah_id') === (string) $opd->id ? 'selected' : '' }}>
                            {{ $opd->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
        @else
            <div class="col-12 col-sm-6 col-lg-3">
                <button type="button" id="btnResetFilter" class="btn btn-outline-secondary btn-sm w-100">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Filter
                </button>
            </div>
        @endif
    </div>

    @if($user->isAdmin())
        <div class="mt-2 text-end">
            <button type="button" id="btnResetFilter" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Filter
            </button>
        </div>
    @endif
</div>

<div class="card-clean p-3 p-md-4">
    <div id="ajaxErrorAlert" class="alert alert-danger d-none small" role="alert"></div>

    <div class="table-responsive">
        <table id="tabelPermintaan" class="table table-hover align-middle w-100">
            <thead class="table-light">
                <tr>
                    <th>Nomor</th>
                    <th>Judul & Jenis</th>
                    <th>Perangkat Daerah</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Developer</th>
                    <th>Target</th>
                    <th>Diperbarui</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                    <tr>
                        <td class="fw-semibold text-nowrap">{{ $item->nomor }}</td>
                        <td>
                            <div class="fw-medium">{{ $item->judul }}</div>
                            <small class="text-muted">{{ $item->jenis_label }}</small>
                        </td>
                        <td>{{ $item->perangkatDaerah?->nama ?? '-' }}</td>
                        <td><span class="badge text-bg-{{ $item->prioritas_badge }}">{{ $item->prioritas_label }}</span></td>
                        <td><span class="badge text-bg-{{ $item->status_badge }}">{{ $item->status_label }}</span></td>
                        <td class="small">{{ $item->developer?->nama ?? '-' }}</td>
                        <td class="small text-nowrap">{{ $item->target_tanggal?->format('d/m/Y') ?? '-' }}</td>
                        <td class="small text-muted text-nowrap">{{ $item->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('permintaan.show', $item) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye"></i> Detail
                            </a>
                            @can('update', $item)
                                <a href="{{ route('permintaan.edit', $item) }}" class="btn btn-sm btn-outline-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    $(document).ready(function () {
        const dt = $('#tabelPermintaan').DataTable({
            responsive: false,
            order: [[7, 'desc']],
            pageLength: 10,
            language: {
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_ - _END_ dari _TOTAL_ permintaan',
                infoEmpty: 'Tidak ada data tersedia',
                infoFiltered: '(difilter dari _MAX_ total data)',
                zeroRecords: 'Tidak ditemukan data permintaan yang sesuai filter.',
                paginate: {
                    first: 'Awal',
                    last: 'Akhir',
                    next: 'Berikutnya',
                    previous: 'Sebelumnya'
                }
            }
        });

        const loadingBadge = document.getElementById('ajaxLoadingBadge');
        const errorAlert = document.getElementById('ajaxErrorAlert');

        async function muatDataViaFetch() {
            const params = new URLSearchParams();
            const st = document.getElementById('filterStatus')?.value || '';
            const pr = document.getElementById('filterPrioritas')?.value || '';
            const jn = document.getElementById('filterJenis')?.value || '';
            const opd = document.getElementById('filterOpd')?.value || '';

            if (st) params.set('status', st);
            if (pr) params.set('prioritas', pr);
            if (jn) params.set('jenis', jn);
            if (opd) params.set('perangkat_daerah_id', opd);

            loadingBadge.classList.remove('d-none');
            errorAlert.classList.add('d-none');

            try {
                const res = await fetch(`{{ route('permintaan.data') }}?${params.toString()}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const json = await res.json();
                if (!res.ok || !json.success) {
                    throw new Error(json.message || 'Gagal memuat data permintaan.');
                }

                dt.clear();

                json.data.forEach(function (row) {
                    const editBtn = row.can_edit
                        ? ` <a href="${escapeHtml(row.edit_url)}" class="btn btn-sm btn-outline-warning"><i class="bi bi-pencil"></i></a>`
                        : '';

                    dt.row.add([
                        `<span class="fw-semibold text-nowrap">${escapeHtml(row.nomor)}</span>`,
                        `<div class="fw-medium">${escapeHtml(row.judul)}</div><small class="text-muted">${escapeHtml(row.jenis_label)}</small>`,
                        escapeHtml(row.perangkat_daerah),
                        `<span class="badge text-bg-${escapeHtml(row.prioritas_badge)}">${escapeHtml(row.prioritas_label)}</span>`,
                        `<span class="badge text-bg-${escapeHtml(row.status_badge)}">${escapeHtml(row.status_label)}</span>`,
                        `<span class="small">${escapeHtml(row.developer)}</span>`,
                        `<span class="small text-nowrap">${escapeHtml(row.target_tanggal)}</span>`,
                        `<span class="small text-muted text-nowrap">${escapeHtml(row.updated_at)}</span>`,
                        `<div class="text-end text-nowrap"><a href="${escapeHtml(row.detail_url)}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i> Detail</a>${editBtn}</div>`
                    ]);
                });

                dt.draw();
            } catch (err) {
                errorAlert.textContent = err.message || 'Terjadi kesalahan jaringan saat memuat filter.';
                errorAlert.classList.remove('d-none');
            } finally {
                loadingBadge.classList.add('d-none');
            }
        }

        ['filterStatus', 'filterPrioritas', 'filterJenis', 'filterOpd'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('change', muatDataViaFetch);
            }
        });

        document.getElementById('btnResetFilter')?.addEventListener('click', function () {
            ['filterStatus', 'filterPrioritas', 'filterJenis', 'filterOpd'].forEach(function (id) {
                const el = document.getElementById(id);
                if (el) el.value = '';
            });
            muatDataViaFetch();
        });
    });
</script>
@endpush
