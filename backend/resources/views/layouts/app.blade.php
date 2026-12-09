<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SIPP Diskominfo</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">

    <style>
        :root {
            --sidebar-w: 248px;
            --bg-canvas: #fafafa;
            --bg-surface: #ffffff;
            --border-subtle: #e4e4e7;
            --border-input: #d4d4d8;
            --text-main: #18181b;
            --text-muted: #71717a;
            --accent-ink: #18181b;
            --accent-ink-hover: #27272a;
        }

        body {
            background-color: var(--bg-canvas);
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: var(--text-main);
            font-size: 0.9rem;
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        h1, h2, h3, h4, h5, h6 {
            letter-spacing: -0.015em;
            color: var(--text-main);
        }

        /* Sidebar */
        .app-sidebar {
            width: var(--sidebar-w);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: var(--bg-surface);
            border-right: 1px solid var(--border-subtle);
            z-index: 1030;
        }

        .app-shell {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        @media (min-width: 992px) {
            .app-shell {
                margin-left: var(--sidebar-w);
            }
        }

        .brand-mark {
            width: 30px;
            height: 30px;
            border-radius: 7px;
            background: var(--accent-ink);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            letter-spacing: 0.02em;
            flex-shrink: 0;
        }

        .menu-group-label {
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #a1a1aa;
            padding: 0 0.75rem;
            margin-bottom: 0.35rem;
        }

        .side-nav .nav-link {
            color: #52525b;
            font-size: 0.875rem;
            font-weight: 500;
            padding: 0.52rem 0.75rem;
            border-radius: 7px;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 2px;
            transition: background-color 0.12s ease, color 0.12s ease;
        }

        .side-nav .nav-link i {
            font-size: 1rem;
            color: #71717a;
        }

        .side-nav .nav-link:hover {
            background-color: #f4f4f5;
            color: var(--text-main);
        }

        .side-nav .nav-link.active {
            background-color: #f4f4f5;
            color: var(--text-main);
            font-weight: 600;
        }

        .side-nav .nav-link.active i {
            color: var(--text-main);
        }

        /* Topbar */
        .app-topbar {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border-subtle);
            padding: 0.75rem 1.25rem;
        }

        /* Surfaces & Cards */
        .panel {
            background: var(--bg-surface);
            border: 1px solid var(--border-subtle);
            border-radius: 10px;
        }

        .metric-card {
            background: var(--bg-surface);
            border: 1px solid var(--border-subtle);
            border-radius: 10px;
            padding: 1rem 1.1rem;
            text-decoration: none;
            color: inherit;
            display: block;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .metric-card:hover {
            border-color: #a1a1aa;
            background-color: #fcfcfc;
        }

        .metric-label {
            font-size: 0.78rem;
            font-weight: 500;
            color: var(--text-muted);
        }

        .metric-value {
            font-size: 1.55rem;
            font-weight: 600;
            letter-spacing: -0.02em;
            color: var(--text-main);
            line-height: 1.2;
            margin-top: 0.35rem;
        }

        /* Buttons */
        .btn {
            border-radius: 7px;
            font-weight: 500;
            font-size: 0.85rem;
            padding: 0.45rem 0.9rem;
            box-shadow: none !important;
        }

        .btn-sm {
            font-size: 0.8rem;
            padding: 0.32rem 0.7rem;
            border-radius: 6px;
        }

        .btn-primary {
            background-color: var(--accent-ink);
            border-color: var(--accent-ink);
            color: #ffffff;
        }

        .btn-primary:hover,
        .btn-primary:focus,
        .btn-primary:active {
            background-color: var(--accent-ink-hover) !important;
            border-color: var(--accent-ink-hover) !important;
        }

        .btn-neutral {
            background-color: #ffffff;
            border: 1px solid var(--border-input);
            color: #3f3f46;
        }

        .btn-neutral:hover {
            background-color: #f4f4f5;
            border-color: #a1a1aa;
            color: var(--text-main);
        }

        /* Inputs */
        .form-control,
        .form-select {
            border-color: var(--border-input);
            border-radius: 7px;
            font-size: 0.875rem;
            padding: 0.48rem 0.75rem;
            color: var(--text-main);
        }

        .form-control-sm,
        .form-select-sm {
            font-size: 0.82rem;
            padding: 0.36rem 0.65rem;
            border-radius: 6px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #52525b;
            box-shadow: 0 0 0 3px rgba(24, 24, 27, 0.06);
        }

        .form-label {
            font-size: 0.82rem;
            font-weight: 500;
            color: #3f3f46;
            margin-bottom: 0.35rem;
        }

        /* Tonal Status & Priority Badges */
        .tonal-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.38rem;
            padding: 0.2rem 0.58rem;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 500;
            line-height: 1.3;
            white-space: nowrap;
        }

        .tonal-badge::before {
            content: '';
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background-color: currentColor;
            opacity: 0.75;
        }

        .st-diajukan { background: #f4f4f5; color: #3f3f46; }
        .st-diverifikasi { background: #f0f9ff; color: #0369a1; }
        .st-ditolak { background: #fef2f2; color: #b91c1c; }
        .st-disetujui { background: #eef2ff; color: #3730a3; }
        .st-dikerjakan { background: #fffbeb; color: #b45309; }
        .st-selesai { background: #ecfdf5; color: #047857; }

        .pr-tinggi { background: #fef2f2; color: #b91c1c; }
        .pr-sedang { background: #fffbeb; color: #b45309; }
        .pr-rendah { background: #f4f4f5; color: #52525b; }
        .pr-belum { background: #fafafa; color: #a1a1aa; border: 1px solid #e4e4e7; }
        .pr-belum::before { display: none; }

        /* Tables & DataTables */
        .table {
            --bs-table-hover-bg: #fafafa;
            margin-bottom: 0;
        }

        .table thead th {
            background-color: #fafafa;
            color: var(--text-muted);
            font-size: 0.73rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            border-bottom: 1px solid var(--border-subtle);
            padding: 0.65rem 0.85rem;
            white-space: nowrap;
        }

        .table tbody td {
            padding: 0.78rem 0.85rem;
            border-bottom: 1px solid #f4f4f5;
            font-size: 0.86rem;
            vertical-align: middle;
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        .dataTables_wrapper .dataTables_filter input,
        .dataTables_wrapper .dataTables_length select {
            border: 1px solid var(--border-input);
            border-radius: 6px;
            padding: 0.28rem 0.55rem;
            font-size: 0.82rem;
        }

        .dataTables_wrapper .dataTables_info {
            font-size: 0.8rem;
            color: var(--text-muted);
            padding-top: 0.85rem;
        }

        .page-link {
            color: #3f3f46;
            border-color: var(--border-subtle);
            font-size: 0.8rem;
            padding: 0.32rem 0.65rem;
        }

        .active > .page-link,
        .page-link.active {
            background-color: var(--accent-ink);
            border-color: var(--accent-ink);
            color: #ffffff;
        }

        /* Timeline */
        .history-list {
            position: relative;
            padding-left: 1.5rem;
        }

        .history-list::before {
            content: '';
            position: absolute;
            left: 0.35rem;
            top: 0.45rem;
            bottom: 0.45rem;
            width: 1px;
            background: var(--border-subtle);
        }

        .history-item {
            position: relative;
            padding-bottom: 1.25rem;
        }

        .history-item:last-child {
            padding-bottom: 0;
        }

        .history-marker {
            position: absolute;
            left: -1.36rem;
            top: 0.38rem;
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #ffffff;
            border: 2px solid #52525b;
        }

        .history-item:last-child .history-marker {
            background: var(--accent-ink);
            border-color: var(--accent-ink);
        }

        .mono-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.8rem;
            color: #3f3f46;
            background: #f4f4f5;
            padding: 0.15rem 0.45rem;
            border-radius: 5px;
        }

        .alert {
            border-radius: 8px;
            font-size: 0.85rem;
        }
    </style>
    @stack('styles')
</head>
<body>
    @php
        $authUser = auth()->user();
    @endphp

    <aside class="app-sidebar d-none d-lg-flex flex-column p-3">
        @include('layouts.partials.sidebar-nav', ['authUser' => $authUser])
    </aside>

    <div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="mobileNav" aria-labelledby="mobileNavLabel" style="max-width: 268px;">
        <div class="offcanvas-header border-bottom py-3">
            <div class="d-flex align-items-center gap-2" id="mobileNavLabel">
                <span class="brand-mark">SP</span>
                <span class="fw-semibold">SIPP Diskominfo</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-3">
            @include('layouts.partials.sidebar-nav', ['authUser' => $authUser])
        </div>
    </div>

    <div class="app-shell">
        <header class="app-topbar sticky-top d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-neutral btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNav" aria-label="Menu">
                    <i class="bi bi-list"></i>
                </button>
                <span class="fw-semibold text-dark">@yield('page_title', 'Dashboard')</span>
            </div>

            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block lh-sm">
                    <div class="fw-medium text-dark" style="font-size: 0.83rem;">{{ $authUser->nama }}</div>
                    <div class="text-muted" style="font-size: 0.74rem;">
                        {{ $authUser->peran_label }}@if($authUser->perangkatDaerah) · {{ $authUser->perangkatDaerah->nama }}@endif
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-neutral btn-sm">Keluar</button>
                </form>
            </div>
        </header>

        <main class="container-fluid px-3 px-md-4 py-4 flex-grow-1" style="max-width: 1360px;">
            @if(session('success'))
                <div class="alert alert-light border d-flex align-items-center justify-content-between py-2 px-3 mb-3" role="alert">
                    <span><i class="bi bi-check2 text-success me-2"></i>{{ session('success') }}</span>
                    <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger border-0 py-2 px-3 mb-3" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="border-top bg-white py-3 px-4 text-muted d-flex flex-wrap justify-content-between gap-2" style="font-size: 0.76rem;">
            <span>Dinas Komunikasi dan Informatika Kabupaten Lampung Utara</span>
            <span>Sistem Pengelolaan Permintaan Aplikasi</span>
        </footer>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
    @stack('scripts')
</body>
</html>
