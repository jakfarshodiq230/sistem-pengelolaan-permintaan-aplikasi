@extends('layouts.app')

@section('title', 'Daftar Permintaan')
@section('page_title', 'Permintaan Aplikasi')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div>
        <h1 class="h5 fw-semibold mb-1">Daftar Permintaan</h1>
        <p class="text-muted mb-0" style="font-size: 0.83rem;">Telusuri dan saring pengajuan pengembangan aplikasi secara bertahap.</p>
    </div>

    <div class="d-flex align-items-center gap-2">
        <span id="ajaxLoadingBadge" class="text-muted d-none" style="font-size: 0.78rem;">
            <span class="spinner-border spinner-border-sm me-1" role="status"></span>Memuat...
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
            <tbody></tbody>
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
        const loadingBadge = document.getElementById('ajaxLoadingBadge');
        const errorAlert = document.getElementById('ajaxErrorAlert');

        // Server-Side DataTables dengan Fetch API (hanya query LIMIT/OFFSET per halaman ke MySQL)
        const dt = $('#tabelPermintaan').DataTable({
            processing: true,
            serverSide: true,
            searchDelay: 350,
            order: [],
            pageLength: 10,
            ajax: async function (dtParams, callback) {
                loadingBadge.classList.remove('d-none');
                errorAlert.classList.add('d-none');

                const query = new URLSearchParams();
                query.set('draw', dtParams.draw);
                query.set('start', dtParams.start);
                query.set('length', dtParams.length);
                if (dtParams.search && dtParams.search.value) {
                    query.set('search[value]', dtParams.search.value);
                }
                if (dtParams.order && dtParams.order.length > 0) {
                    query.set('order[0][column]', dtParams.order[0].column);
                    query.set('order[0][dir]', dtParams.order[0].dir);
                }

                const st = document.getElementById('filterStatus')?.value || '';
                const pr = document.getElementById('filterPrioritas')?.value || '';
                const jn = document.getElementById('filterJenis')?.value || '';
                const opd = document.getElementById('filterOpd')?.value || '';

                if (st) query.set('status', st);
                if (pr) query.set('prioritas', pr);
                if (jn) query.set('jenis', jn);
                if (opd) query.set('perangkat_daerah_id', opd);

                try {
                    const res = await fetch(`{{ route('permintaan.data') }}?${query.toString()}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const json = await res.json();
                    if (!res.ok || !json.success) {
                        throw new Error(json.message || 'Gagal memuat data permintaan.');
                    }
                    callback(json);
                } catch (err) {
                    errorAlert.textContent = err.message || 'Terjadi kendala jaringan saat mengambil data.';
                    errorAlert.classList.remove('d-none');
                    callback({ draw: dtParams.draw, recordsTotal: 0, recordsFiltered: 0, data: [] });
                } finally {
                    loadingBadge.classList.add('d-none');
                }
            },
            columns: [
                {
                    data: 'nomor',
                    render: function (val) {
                        return `<span class="mono-code">${escapeHtml(val)}</span>`;
                    }
                },
                {
                    data: 'judul',
                    render: function (val, _type, row) {
                        return `<a href="${escapeHtml(row.detail_url)}" class="text-decoration-none text-dark fw-medium">${escapeHtml(val)}</a>` +
                            `<div class="text-muted" style="font-size:0.76rem;">${escapeHtml(row.jenis_label)}</div>`;
                    }
                },
                {
                    data: 'perangkat_daerah',
                    render: function (val) {
                        return `<span class="text-muted">${escapeHtml(val)}</span>`;
                    }
                },
                {
                    data: 'prioritas_label',
                    render: function (val, _type, row) {
                        const prioKey = row.prioritas ? escapeHtml(row.prioritas) : 'belum';
                        return `<span class="tonal-badge pr-${prioKey}">${escapeHtml(val)}</span>`;
                    }
                },
                {
                    data: 'status_label',
                    render: function (val, _type, row) {
                        return `<span class="tonal-badge st-${escapeHtml(row.status)}">${escapeHtml(val)}</span>`;
                    }
                },
                {
                    data: 'developer',
                    render: function (val) {
                        return `<span class="text-muted" style="font-size:0.82rem;">${escapeHtml(val === '-' ? '—' : val)}</span>`;
                    }
                },
                {
                    data: 'target_tanggal',
                    render: function (val) {
                        return `<span class="text-muted text-nowrap" style="font-size:0.8rem;">${escapeHtml(val)}</span>`;
                    }
                },
                {
                    data: 'updated_at',
                    render: function (val) {
                        return `<span class="text-muted text-nowrap" style="font-size:0.8rem;">${escapeHtml(val)}</span>`;
                    }
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'text-end text-nowrap',
                    render: function (_val, _type, row) {
                        const editBtn = row.can_edit
                            ? ` <a href="${escapeHtml(row.edit_url)}" class="btn btn-neutral btn-sm">Ubah</a>`
                            : '';
                        return `<a href="${escapeHtml(row.detail_url)}" class="btn btn-neutral btn-sm">Buka</a>${editBtn}`;
                    }
                }
            ],
            language: {
                processing: 'Memuat data...',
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

        ['filterStatus', 'filterPrioritas', 'filterJenis', 'filterOpd'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('change', function () {
                    dt.ajax.reload();
                });
            }
        });

        document.getElementById('btnResetFilter')?.addEventListener('click', function () {
            ['filterStatus', 'filterPrioritas', 'filterJenis', 'filterOpd'].forEach(function (id) {
                const el = document.getElementById(id);
                if (el) {
                    el.value = '';
                    if (window.jQuery) $(el).trigger('change.select2');
                }
            });
            dt.search('').ajax.reload();
        });
    });
</script>
@endpush
