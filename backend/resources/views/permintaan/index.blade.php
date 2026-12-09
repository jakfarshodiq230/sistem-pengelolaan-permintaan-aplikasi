@extends('layouts.app')

@section('title', 'Daftar Permintaan')
@section('page_title', 'Permintaan Aplikasi')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div>
        <h1 class="h5 fw-semibold mb-1">Daftar Permintaan</h1>
        <p class="text-muted mb-0" style="font-size: 0.83rem;">Telusuri dan saring pengajuan pengembangan aplikasi.</p>
    </div>

    <div class="d-flex align-items-center gap-2">
        <span id="ajaxLoadingBadge" class="text-muted d-none" style="font-size: 0.78rem;">
            <span class="spinner-border spinner-border-sm me-1" role="status"></span>Memperbarui...
        </span>
        @if($user->isOperator())
            <a href="{{ route('permintaan.create') }}" class="btn btn-primary">
                Pengajuan Baru
            </a>
        @endif
    </div>
</div>

<div class="panel mb-3 p-3">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
            <label for="filterStatus" class="form-label">Status</label>
            <select id="filterStatus" class="form-select form-select-sm">
                <option value="">Semua status</option>
                @foreach(\App\Models\Permintaan::STATUS_LABELS as $val => $label)
                    <option value="{{ $val }}" {{ request('status') === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-md-3">
            <label for="filterPrioritas" class="form-label">Prioritas</label>
            <select id="filterPrioritas" class="form-select form-select-sm">
                <option value="">Semua prioritas</option>
                @foreach(\App\Models\Permintaan::PRIORITAS_LABELS as $val => $label)
                    <option value="{{ $val }}" {{ request('prioritas') === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-md-3">
            <label for="filterJenis" class="form-label">Kategori</label>
            <select id="filterJenis" class="form-select form-select-sm">
                <option value="">Semua kategori</option>
                @foreach(\App\Models\Permintaan::JENIS_LABELS as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        @if($user->isAdmin())
            <div class="col-6 col-md-2">
                <label for="filterOpd" class="form-label">Perangkat Daerah</label>
                <select id="filterOpd" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach($perangkatDaerahList as $opd)
                        <option value="{{ $opd->id }}" {{ (string) request('perangkat_daerah_id') === (string) $opd->id ? 'selected' : '' }}>
                            {{ $opd->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-1">
                <button type="button" id="btnResetFilter" class="btn btn-neutral btn-sm w-100">Reset</button>
            </div>
        @else
            <div class="col-6 col-md-3">
                <button type="button" id="btnResetFilter" class="btn btn-neutral btn-sm w-100">Atur Ulang Filter</button>
            </div>
        @endif
    </div>
</div>

<div class="panel p-3">
    <div id="ajaxErrorAlert" class="alert alert-danger border-0 py-2 px-3 d-none mb-3" role="alert"></div>

    <div class="table-responsive">
        <table id="tabelPermintaan" class="table w-100">
            <thead>
                <tr>
                    <th>Nomor</th>
                    <th>Judul</th>
                    <th>Perangkat Daerah</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Developer</th>
                    <th>Target</th>
                    <th>Diperbarui</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                    <tr>
                        <td><span class="mono-code">{{ $item->nomor }}</span></td>
                        <td>
                            <a href="{{ route('permintaan.show', $item) }}" class="text-decoration-none text-dark fw-medium">
                                {{ $item->judul }}
                            </a>
                            <div class="text-muted" style="font-size: 0.76rem;">{{ $item->jenis_label }}</div>
                        </td>
                        <td class="text-muted">{{ $item->perangkatDaerah?->nama ?? '-' }}</td>
                        <td><span class="tonal-badge pr-{{ $item->prioritas ?? 'belum' }}">{{ $item->prioritas_label }}</span></td>
                        <td><span class="tonal-badge st-{{ $item->status }}">{{ $item->status_label }}</span></td>
                        <td class="text-muted" style="font-size: 0.82rem;">{{ $item->developer?->nama ?? '—' }}</td>
                        <td class="text-muted text-nowrap" style="font-size: 0.8rem;">{{ $item->target_tanggal?->format('d/m/Y') ?? '-' }}</td>
                        <td class="text-muted text-nowrap" style="font-size: 0.8rem;">{{ $item->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('permintaan.show', $item) }}" class="btn btn-neutral btn-sm">Buka</a>
                            @can('update', $item)
                                <a href="{{ route('permintaan.edit', $item) }}" class="btn btn-neutral btn-sm">Ubah</a>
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
                lengthMenu: '_MENU_ baris',
                info: '_START_–_END_ dari _TOTAL_ data',
                infoEmpty: '0 data',
                infoFiltered: '(disaring dari _MAX_)',
                zeroRecords: 'Tidak ada permintaan yang cocok dengan kriteria pencarian.',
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
                    const prioKey = row.prioritas ? escapeHtml(row.prioritas) : 'belum';
                    const editBtn = row.can_edit
                        ? ` <a href="${escapeHtml(row.edit_url)}" class="btn btn-neutral btn-sm">Ubah</a>`
                        : '';

                    dt.row.add([
                        `<span class="mono-code">${escapeHtml(row.nomor)}</span>`,
                        `<a href="${escapeHtml(row.detail_url)}" class="text-decoration-none text-dark fw-medium">${escapeHtml(row.judul)}</a><div class="text-muted" style="font-size:0.76rem;">${escapeHtml(row.jenis_label)}</div>`,
                        `<span class="text-muted">${escapeHtml(row.perangkat_daerah)}</span>`,
                        `<span class="tonal-badge pr-${prioKey}">${escapeHtml(row.prioritas_label)}</span>`,
                        `<span class="tonal-badge st-${escapeHtml(row.status)}">${escapeHtml(row.status_label)}</span>`,
                        `<span class="text-muted" style="font-size:0.82rem;">${escapeHtml(row.developer === '-' ? '—' : row.developer)}</span>`,
                        `<span class="text-muted text-nowrap" style="font-size:0.8rem;">${escapeHtml(row.target_tanggal)}</span>`,
                        `<span class="text-muted text-nowrap" style="font-size:0.8rem;">${escapeHtml(row.updated_at)}</span>`,
                        `<div class="text-end text-nowrap"><a href="${escapeHtml(row.detail_url)}" class="btn btn-neutral btn-sm">Buka</a>${editBtn}</div>`
                    ]);
                });

                dt.draw();
            } catch (err) {
                errorAlert.textContent = err.message || 'Terjadi kendala saat memperbarui tabel.';
                errorAlert.classList.remove('d-none');
            } finally {
                loadingBadge.classList.add('d-none');
            }
        }

        ['filterStatus', 'filterPrioritas', 'filterJenis', 'filterOpd'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) el.addEventListener('change', muatDataViaFetch);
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
