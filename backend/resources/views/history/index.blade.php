@extends('layouts.app')

@section('title', 'History Selesai')
@section('page_title', 'History Aplikasi')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div>
        <h1 class="h5 fw-semibold mb-1">Daftar History Permintaan Selesai</h1>
        <p class="text-muted mb-0" style="font-size: 0.83rem;">Arsip pengajuan pengembangan aplikasi yang telah diselesaikan beserta riwayat prosesnya.</p>
    </div>

    <div class="d-flex align-items-center gap-2">
        <span id="ajaxLoadingBadge" class="text-muted d-none" style="font-size: 0.78rem;">
            <span class="spinner-border spinner-border-sm me-1" role="status"></span>Memuat...
        </span>
    </div>
</div>

<div class="panel mb-3 p-3">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
            <label for="filterPrioritas" class="form-label">Prioritas</label>
            <select id="filterPrioritas" class="form-select form-select-sm">
                <option value="">Semua prioritas</option>
                @foreach(\App\Models\Permintaan::PRIORITAS_LABELS as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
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
            <div class="col-6 col-md-4">
                <label for="filterOpd" class="form-label">Perangkat Daerah</label>
                <select id="filterOpd" class="form-select form-select-sm">
                    <option value="">Semua perangkat daerah</option>
                    @foreach($perangkatDaerahList as $opd)
                        <option value="{{ $opd->id }}">{{ $opd->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <button type="button" id="btnResetFilter" class="btn btn-neutral btn-sm w-100">Atur Ulang</button>
            </div>
        @else
            <div class="col-12 col-md-3">
                <button type="button" id="btnResetFilter" class="btn btn-neutral btn-sm w-100">Atur Ulang Filter</button>
            </div>
        @endif
    </div>
</div>

<div class="panel p-3">
    <div id="ajaxErrorAlert" class="alert alert-danger border-0 py-2 px-3 d-none mb-3" role="alert"></div>

    <div class="table-responsive">
        <table id="tabelHistory" class="table w-100">
            <thead>
                <tr>
                    <th>Nomor</th>
                    <th>Judul</th>
                    <th>Perangkat Daerah</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Developer</th>
                    <th>Target</th>
                    <th>Selesai Pada</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<!-- Modal Popup Riwayat Timeline -->
<div class="modal fade" id="modalTimelineHistory" tabindex="-1" aria-labelledby="timelineModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom py-3 px-4">
                <div class="min-w-0 pe-3">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="mono-code" id="tlNomor">-</span>
                        <span class="tonal-badge st-selesai" id="tlStatus">Selesai</span>
                    </div>
                    <h5 class="modal-title h6 fw-semibold mb-0 text-truncate" id="timelineModalTitle">Riwayat Timeline Permintaan</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body p-4">
                <div id="tlLoading" class="text-center py-5 text-muted">
                    <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                    Memuat riwayat timeline...
                </div>

                <div id="tlError" class="alert alert-danger border-0 py-2 px-3 d-none mb-0" role="alert"></div>

                <div id="tlContent" class="d-none">
                    <div class="row g-2 p-3 rounded-2 border mb-4" style="background: #f8fafc; font-size: 0.82rem;">
                        <div class="col-12 col-md-4">
                            <div class="text-muted" style="font-size: 0.72rem;">Perangkat Daerah</div>
                            <div class="fw-medium text-dark" id="tlOpd">-</div>
                        </div>
                        <div class="col-6 col-md-4">
                            <div class="text-muted" style="font-size: 0.72rem;">Pemohon</div>
                            <div class="fw-medium text-dark" id="tlPemohon">-</div>
                        </div>
                        <div class="col-6 col-md-4">
                            <div class="text-muted" style="font-size: 0.72rem;">Developer</div>
                            <div class="fw-medium text-dark" id="tlDeveloper">-</div>
                        </div>
                    </div>

                    <div id="tlPenyelesaianWrap" class="p-3 rounded-2 mb-4 d-none" style="background: #ecfdf5; border: 1px solid #a7f3d0; font-size: 0.83rem;">
                        <div class="fw-semibold text-success mb-1">Catatan Penyelesaian</div>
                        <div id="tlPenyelesaianText" style="color: #064e3b;"></div>
                    </div>

                    <h6 class="fw-semibold mb-3" style="font-size: 0.85rem;">Linimasa Perubahan Status</h6>
                    <div class="history-list" id="tlList"></div>
                </div>
            </div>

            <div class="modal-footer border-top py-2 px-4">
                <a href="#" id="tlDetailLink" class="btn btn-neutral btn-sm">Buka Halaman Detail</a>
                <button type="button" class="btn btn-primary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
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

        // Modal Timeline
        const modalEl = document.getElementById('modalTimelineHistory');
        const timelineModal = modalEl ? new bootstrap.Modal(modalEl) : null;
        const tlNomor = document.getElementById('tlNomor');
        const tlStatus = document.getElementById('tlStatus');
        const tlTitle = document.getElementById('timelineModalTitle');
        const tlLoading = document.getElementById('tlLoading');
        const tlError = document.getElementById('tlError');
        const tlContent = document.getElementById('tlContent');
        const tlOpd = document.getElementById('tlOpd');
        const tlPemohon = document.getElementById('tlPemohon');
        const tlDeveloper = document.getElementById('tlDeveloper');
        const tlPenyelesaianWrap = document.getElementById('tlPenyelesaianWrap');
        const tlPenyelesaianText = document.getElementById('tlPenyelesaianText');
        const tlList = document.getElementById('tlList');
        const tlDetailLink = document.getElementById('tlDetailLink');

        async function openTimelinePopup(url, fallbackNomor, fallbackJudul) {
            if (!timelineModal) return;
            tlNomor.textContent = fallbackNomor || '-';
            tlTitle.textContent = fallbackJudul || 'Riwayat Timeline Permintaan';
            tlStatus.textContent = 'Selesai';
            tlLoading.classList.remove('d-none');
            tlError.classList.add('d-none');
            tlContent.classList.add('d-none');
            tlList.innerHTML = '';
            timelineModal.show();

            try {
                const res = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const json = await res.json();
                if (!res.ok || !json.success || !json.data) {
                    throw new Error(json.message || 'Gagal memuat riwayat timeline.');
                }

                const d = json.data;
                tlNomor.textContent = d.nomor;
                tlTitle.textContent = d.judul;
                tlStatus.textContent = d.status_label || 'Selesai';
                tlOpd.textContent = d.perangkat_daerah || '-';
                tlPemohon.textContent = d.pemohon || '-';
                tlDeveloper.textContent = d.developer || '-';
                tlDetailLink.href = d.detail_url || '#';

                if (d.catatan_penyelesaian) {
                    tlPenyelesaianText.textContent = d.catatan_penyelesaian;
                    tlPenyelesaianWrap.classList.remove('d-none');
                } else {
                    tlPenyelesaianWrap.classList.add('d-none');
                }

                const items = Array.isArray(d.riwayat) ? d.riwayat : [];
                if (items.length === 0) {
                    tlList.innerHTML = '<div class="text-muted small">Belum ada catatan riwayat status.</div>';
                } else {
                    tlList.innerHTML = items.map(function (rw) {
                        const stKe = escapeHtml(rw.status_ke || 'diajukan');
                        const stDari = escapeHtml(rw.status_dari || '');
                        let badgesHtml = '';
                        if (rw.is_progres) {
                            badgesHtml = `<span class="tonal-badge st-dikerjakan">Catatan Progres · ${escapeHtml(rw.status_ke_label)}</span>`;
                        } else {
                            const fromBadge = rw.status_dari
                                ? `<span class="tonal-badge st-${stDari}">${escapeHtml(rw.status_dari_label)}</span>`
                                : `<span class="mono-code" style="font-size: 0.72rem;">Pengajuan Awal</span>`;
                            badgesHtml = `${fromBadge} <span class="text-muted mx-1" style="font-size: 0.8rem;">→</span> <span class="tonal-badge st-${stKe}">${escapeHtml(rw.status_ke_label)}</span>`;
                        }

                        const actorRole = rw.peran_pelaku ? ` · ${escapeHtml(rw.peran_pelaku)}` : '';
                        const noteHtml = rw.catatan
                            ? `<div class="history-note note-${stKe}">${escapeHtml(rw.catatan)}</div>`
                            : '';

                        return `
                            <div class="history-item">
                                <div class="history-marker marker-${stKe}"></div>
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                    <div class="d-flex flex-wrap align-items-center gap-1">${badgesHtml}</div>
                                    <span class="text-muted" style="font-size: 0.75rem;">${escapeHtml(rw.waktu_format)}</span>
                                </div>
                                <div class="text-muted" style="font-size: 0.77rem;">
                                    Oleh <span class="text-dark fw-medium">${escapeHtml(rw.oleh)}</span>${actorRole}
                                </div>
                                ${noteHtml}
                            </div>
                        `;
                    }).join('');
                }

                tlLoading.classList.add('d-none');
                tlContent.classList.remove('d-none');
            } catch (err) {
                tlLoading.classList.add('d-none');
                tlError.textContent = err.message || 'Gagal mengambil data riwayat timeline.';
                tlError.classList.remove('d-none');
            }
        }

        // Server-Side DataTables dengan Fetch API (hanya permintaan status Selesai)
        const dt = $('#tabelHistory').DataTable({
            processing: true,
            serverSide: true,
            searchDelay: 350,
            order: [],
            pageLength: 10,
            ajax: async function (dtParams, callback) {
                loadingBadge?.classList.remove('d-none');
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

                const pr = document.getElementById('filterPrioritas')?.value || '';
                const jn = document.getElementById('filterJenis')?.value || '';
                const opd = document.getElementById('filterOpd')?.value || '';

                if (pr) query.set('prioritas', pr);
                if (jn) query.set('jenis', jn);
                if (opd) query.set('perangkat_daerah_id', opd);

                try {
                    const res = await fetch(`{{ route('history.data') }}?${query.toString()}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const json = await res.json();
                    if (!res.ok || !json.success) {
                        throw new Error(json.message || 'Gagal memuat data history.');
                    }
                    callback(json);
                } catch (err) {
                    errorAlert.textContent = err.message || 'Terjadi kendala jaringan saat mengambil data.';
                    errorAlert.classList.remove('d-none');
                    callback({ draw: dtParams.draw, recordsTotal: 0, recordsFiltered: 0, data: [] });
                } finally {
                    loadingBadge?.classList.add('d-none');
                }
            },
            columns: [
                {
                    data: 'nomor',
                    render: function (val, _type, row) {
                        return `<button type="button" class="mono-code border-0 js-btn-timeline" style="cursor:pointer;" title="Klik untuk melihat riwayat timeline" data-url="${escapeHtml(row.timeline_url)}" data-nomor="${escapeHtml(row.nomor)}" data-judul="${escapeHtml(row.judul)}">${escapeHtml(val)}</button>`;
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
                }
            ],
            language: {
                processing: 'Memuat data...',
                search: 'Cari:',
                lengthMenu: '_MENU_ baris',
                info: '_START_–_END_ dari _TOTAL_ data',
                infoEmpty: '0 data',
                infoFiltered: '(disaring dari _MAX_)',
                zeroRecords: 'Belum ada permintaan selesai yang cocok dengan kriteria pencarian.',
                paginate: {
                    first: 'Awal',
                    last: 'Akhir',
                    next: 'Berikutnya',
                    previous: 'Sebelumnya'
                }
            }
        });

        $('#tabelHistory').on('click', '.js-btn-timeline', function () {
            openTimelinePopup(
                this.getAttribute('data-url'),
                this.getAttribute('data-nomor'),
                this.getAttribute('data-judul')
            );
        });

        ['filterPrioritas', 'filterJenis', 'filterOpd'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('change', function () {
                    dt.ajax.reload();
                });
            }
        });

        document.getElementById('btnResetFilter')?.addEventListener('click', function () {
            ['filterPrioritas', 'filterJenis', 'filterOpd'].forEach(function (id) {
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
