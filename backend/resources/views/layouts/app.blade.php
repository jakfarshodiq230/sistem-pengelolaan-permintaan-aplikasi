<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ringkasan') — SIPP Diskominfo</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    <script>
        (function () {
            try {
                if (localStorage.getItem('sipp_sidebar_collapsed') === '1') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-lite.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">

    <style>
        :root {
            --sidebar-w: 248px;
            --sidebar-collapsed-w: 68px;
            --header-h: 58px;
            --footer-h: 52px;
            --bg-canvas: #f6f9fc;
            --bg-surface: #ffffff;
            --border-subtle: #e2e8f0;
            --border-input: #cbd5e1;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --accent-ink: #0052cc;
            --accent-ink-hover: #003fa3;
            --brand-soft: #eff6ff;
            --brand-soft-border: #bfdbfe;
            --brand-cerulean: #0284c7;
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

        /* Desktop Collapsible Sidebar */
        .app-sidebar {
            width: var(--sidebar-w);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: var(--bg-surface);
            border-right: 1px solid var(--border-subtle);
            z-index: 1030;
            padding: 0;
            overflow: hidden;
        }

        .sidebar-body {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 0.85rem 0.75rem;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .app-shell {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .sidebar-ready .app-sidebar {
            transition: width 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .sidebar-ready .app-shell {
            transition: margin-left 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @media (min-width: 992px) {
            .app-shell {
                margin-left: var(--sidebar-w);
            }

            html.sidebar-collapsed .app-sidebar {
                width: var(--sidebar-collapsed-w);
            }

            html.sidebar-collapsed .app-sidebar .sidebar-body {
                padding-left: 0.5rem;
                padding-right: 0.5rem;
            }

            html.sidebar-collapsed .app-shell {
                margin-left: var(--sidebar-collapsed-w);
            }
        }

        .sidebar-brand {
            height: var(--header-h);
            box-sizing: border-box;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0 1.1rem;
            margin: 0;
            border-bottom: 1px solid var(--border-subtle);
        }

        .brand-logo {
            width: 30px;
            height: 30px;
            object-fit: contain;
            flex-shrink: 0;
        }

        .menu-group-label {
            font-size: 0.68rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #94a3b8;
            padding: 0 0.65rem;
            margin-bottom: 0.35rem;
            white-space: nowrap;
        }

        .menu-group-divider {
            display: none;
            height: 1px;
            background: var(--border-subtle);
            margin: 0.65rem 0.5rem;
        }

        .side-nav .nav-link {
            color: #475569;
            font-size: 0.865rem;
            font-weight: 500;
            height: 38px;
            padding: 0 0.68rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 0.68rem;
            margin-bottom: 3px;
            white-space: nowrap;
            transition: background-color 0.12s ease, color 0.12s ease;
        }

        .side-nav .nav-link i {
            font-size: 1.05rem;
            color: #64748b;
            width: 20px;
            text-align: center;
            flex-shrink: 0;
            transition: color 0.12s ease;
        }

        .side-nav .nav-link:hover {
            background-color: #f1f5f9;
            color: var(--text-main);
        }

        .side-nav .nav-link:hover i {
            color: var(--accent-ink);
        }

        .side-nav .nav-link.active {
            background-color: var(--brand-soft);
            color: var(--accent-ink);
            font-weight: 600;
            box-shadow: none;
        }

        .side-nav .nav-link.active i {
            color: var(--accent-ink);
        }

        .sidebar-user {
            height: var(--footer-h);
            box-sizing: border-box;
            flex-shrink: 0;
            padding: 0 1rem;
            margin: 0;
            border-top: 1px solid var(--border-subtle);
            background: var(--bg-surface);
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: var(--brand-soft);
            border: 1px solid var(--brand-soft-border);
            color: var(--accent-ink);
            font-size: 0.78rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* Icon-Only Rail Rules on Desktop (>= 992px) */
        @media (min-width: 992px) {
            html.sidebar-collapsed .app-sidebar .sidebar-text {
                display: none !important;
            }

            html.sidebar-collapsed .app-sidebar .sidebar-brand {
                justify-content: center;
                padding-left: 0;
                padding-right: 0;
            }

            html.sidebar-collapsed .app-sidebar .menu-group-label {
                display: none;
            }

            html.sidebar-collapsed .app-sidebar .menu-group-divider {
                display: block;
            }

            html.sidebar-collapsed .app-sidebar .side-nav .nav-link {
                justify-content: center;
                width: 42px;
                height: 40px;
                padding: 0;
                margin: 0 auto 4px;
            }

            html.sidebar-collapsed .app-sidebar .sidebar-user {
                justify-content: center;
                padding-left: 0;
                padding-right: 0;
            }
        }

        /* Topbar, Footer & Toggle Button */
        .app-topbar {
            height: var(--header-h);
            box-sizing: border-box;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border-subtle);
            padding: 0 1.25rem;
        }

        .app-footer {
            min-height: var(--footer-h);
            box-sizing: border-box;
            background: var(--bg-surface);
            border-top: 1px solid var(--border-subtle);
            padding: 0.5rem 1.25rem;
            font-size: 0.76rem;
        }

        @media (min-width: 768px) {
            .app-footer {
                height: var(--footer-h);
                padding: 0 1.5rem;
            }
        }

        .mobile-drawer-header {
            height: var(--header-h);
            box-sizing: border-box;
            padding: 0 1rem;
            border-bottom: 1px solid var(--border-subtle);
        }

        .btn-sidebar-toggle {
            width: 32px;
            height: 32px;
            padding: 0;
            border-radius: 7px;
            border: 1px solid var(--border-subtle);
            background: #ffffff;
            color: #475569;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.12s ease, color 0.12s ease, border-color 0.12s ease;
        }

        .btn-sidebar-toggle:hover {
            background: var(--brand-soft);
            color: var(--accent-ink);
            border-color: var(--brand-soft-border);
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
            border-color: #93c5fd;
            background-color: #ffffff;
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
            color: #334155;
        }

        .btn-neutral:hover {
            background-color: var(--brand-soft);
            border-color: #93c5fd;
            color: var(--accent-ink);
        }

        /* Inputs */
        .form-control {
            border-color: var(--border-input);
            border-radius: 7px;
            font-size: 0.875rem;
            padding: 0.48rem 0.75rem;
            color: var(--text-main);
        }

        .form-select {
            border-color: var(--border-input);
            border-radius: 7px;
            font-size: 0.875rem;
            padding: 0.48rem 2.25rem 0.48rem 0.75rem;
            background-position: right 0.65rem center;
            color: var(--text-main);
        }

        .form-control-sm {
            font-size: 0.82rem;
            padding: 0.36rem 0.65rem;
            border-radius: 6px;
        }

        .form-select-sm {
            font-size: 0.82rem;
            padding: 0.36rem 2.1rem 0.36rem 0.65rem;
            background-position: right 0.55rem center;
            border-radius: 6px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--brand-cerulean);
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.12);
        }

        .form-check-input:checked {
            background-color: var(--accent-ink);
            border-color: var(--accent-ink);
        }

        .form-label {
            font-size: 0.82rem;
            font-weight: 500;
            color: #334155;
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
            --bs-table-hover-bg: #f8fafc;
            margin-bottom: 0;
        }

        .table thead th {
            background-color: #f8fafc;
            color: #475569;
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
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.86rem;
            vertical-align: middle;
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        .dataTables_wrapper .dataTables_length label,
        .dataTables_wrapper .dataTables_filter label {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.82rem;
            color: var(--text-muted);
            margin-bottom: 0;
        }

        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid var(--border-input);
            border-radius: 6px;
            padding: 0.32rem 0.65rem;
            font-size: 0.82rem;
            margin-left: 0 !important;
        }

        .dataTables_wrapper .dataTables_length select {
            border: 1px solid var(--border-input);
            border-radius: 6px;
            padding: 0.32rem 2.1rem 0.32rem 0.65rem !important;
            background-position: right 0.55rem center !important;
            min-width: 68px;
            width: auto !important;
            font-size: 0.82rem;
        }

        .dataTables_wrapper .dataTables_info {
            font-size: 0.8rem;
            color: var(--text-muted);
            padding-top: 0.85rem;
        }

        .page-link {
            color: #334155;
            border-color: var(--border-subtle);
            font-size: 0.8rem;
            padding: 0.32rem 0.65rem;
        }

        .page-link:hover {
            background-color: var(--brand-soft);
            border-color: var(--brand-soft-border);
            color: var(--accent-ink);
        }

        .active > .page-link,
        .page-link.active {
            background-color: var(--accent-ink);
            border-color: var(--accent-ink);
            color: #ffffff;
        }

        /* Timeline Berwarna Sesuai Status */
        .history-list {
            position: relative;
            padding-left: 1.65rem;
        }

        .history-list::before {
            content: '';
            position: absolute;
            left: 0.42rem;
            top: 0.5rem;
            bottom: 0.5rem;
            width: 2px;
            background: #e4e4e7;
        }

        .history-item {
            position: relative;
            padding-bottom: 1.35rem;
        }

        .history-item:last-child {
            padding-bottom: 0;
        }

        .history-marker {
            position: absolute;
            left: -1.52rem;
            top: 0.32rem;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #71717a;
            border: 2px solid #ffffff;
            box-shadow: 0 0 0 2px #d4d4d8;
        }

        .marker-diajukan { background: #64748b; box-shadow: 0 0 0 3px #e2e8f0; }
        .marker-diverifikasi { background: #0284c7; box-shadow: 0 0 0 3px #bae6fd; }
        .marker-ditolak { background: #dc2626; box-shadow: 0 0 0 3px #fecaca; }
        .marker-disetujui { background: #4f46e5; box-shadow: 0 0 0 3px #c7d2fe; }
        .marker-dikerjakan { background: #d97706; box-shadow: 0 0 0 3px #fde68a; }
        .marker-selesai { background: #059669; box-shadow: 0 0 0 3px #a7f3d0; }

        .history-note {
            margin-top: 0.45rem;
            padding: 0.55rem 0.78rem;
            border-radius: 7px;
            font-size: 0.83rem;
            border: 1px solid #e4e4e7;
            border-left-width: 3px;
            background: #fafafa;
            color: #27272a;
        }

        .note-diajukan { border-left-color: #64748b; background: #f8fafc; }
        .note-diverifikasi { border-left-color: #0284c7; background: #f0f9ff; }
        .note-ditolak { border-left-color: #dc2626; background: #fef2f2; }
        .note-disetujui { border-left-color: #4f46e5; background: #eef2ff; }
        .note-dikerjakan { border-left-color: #d97706; background: #fffbeb; }
        .note-selesai { border-left-color: #059669; background: #ecfdf5; }

        .mono-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.8rem;
            color: #1d4ed8;
            background: #eff6ff;
            border: 1px solid #dbeafe;
            padding: 0.14rem 0.45rem;
            border-radius: 5px;
            white-space: nowrap;
            display: inline-block;
        }

        .alert {
            border-radius: 8px;
            font-size: 0.85rem;
        }

        /* Rich Text Editor (Summernote Lite Minimalis) */
        .note-editor.note-frame {
            border: 1px solid var(--border-input) !important;
            border-radius: 7px !important;
            overflow: hidden;
            background: #ffffff;
        }
        .note-editor.note-frame.note-focus {
            border-color: var(--brand-cerulean) !important;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.12);
        }
        .note-editor .note-toolbar {
            background: #f8fafc !important;
            border-bottom: 1px solid var(--border-subtle) !important;
            padding: 0.28rem 0.4rem !important;
        }
        .note-editor .note-btn {
            border-color: transparent !important;
            background: transparent !important;
            color: #334155 !important;
            font-size: 0.78rem !important;
            padding: 0.22rem 0.42rem !important;
            border-radius: 5px !important;
        }
        .note-editor .note-btn:hover,
        .note-editor .note-btn.active {
            background: #e2e8f0 !important;
            color: var(--text-main) !important;
        }
        .note-editor .note-editing-area .note-editable {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
            font-size: 0.85rem !important;
            line-height: 1.6 !important;
            color: var(--text-main) !important;
            background: #ffffff !important;
            padding: 0.55rem 0.75rem !important;
        }
        .note-editor .note-statusbar {
            background: #f8fafc !important;
            border-top: 1px solid var(--border-subtle) !important;
        }
        .rich-html p:last-child,
        .rich-html ul:last-child,
        .rich-html ol:last-child {
            margin-bottom: 0;
        }

        /* Searchable Dropdown (Select2 Bootstrap 5 Minimalis) */
        .select2-container--bootstrap-5 .select2-selection {
            border-color: var(--border-input) !important;
            border-radius: 7px !important;
            font-size: 0.85rem !important;
            min-height: 36px !important;
            color: var(--text-main) !important;
            background-color: #ffffff !important;
        }
        .select2-container--bootstrap-5.select2-container--sm .select2-selection,
        .form-select-sm + .select2-container--bootstrap-5 .select2-selection {
            min-height: 31px !important;
            font-size: 0.82rem !important;
            border-radius: 6px !important;
            padding: 0.22rem 0.65rem !important;
        }
        .select2-container--bootstrap-5.select2-container--focus .select2-selection,
        .select2-container--bootstrap-5.select2-container--open .select2-selection {
            border-color: var(--brand-cerulean) !important;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.12) !important;
        }
        .select2-container--bootstrap-5 .select2-dropdown {
            border-color: var(--border-input) !important;
            border-radius: 8px !important;
            box-shadow: 0 10px 25px -8px rgba(15, 23, 42, 0.12) !important;
            font-size: 0.83rem !important;
        }
        .select2-container--bootstrap-5 .select2-dropdown .select2-search .select2-search__field {
            border-color: var(--border-input) !important;
            border-radius: 6px !important;
            font-size: 0.82rem !important;
            padding: 0.3rem 0.55rem !important;
        }
        .select2-container--bootstrap-5 .select2-dropdown .select2-results__options .select2-results__option.select2-results__option--highlighted {
            background-color: var(--brand-soft) !important;
            color: var(--accent-ink) !important;
        }
        .select2-container--bootstrap-5 .select2-dropdown .select2-results__options .select2-results__option.select2-results__option--selected {
            background-color: var(--accent-ink) !important;
            color: #ffffff !important;
        }
    </style>
    @stack('styles')
</head>
<body>
    @include('layouts.partials.page-loader')
    @php
        $authUser = auth()->user();
    @endphp

    <!-- Desktop Sidebar (Expanded 248px / Collapsed 68px Icon-Only) -->
    <aside class="app-sidebar d-none d-lg-flex flex-column" id="desktopSidebar">
        @include('layouts.partials.sidebar-nav', ['authUser' => $authUser, 'isMobile' => false])
    </aside>

    <!-- Mobile Drawer (< 992px) -->
    <div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="mobileNav" aria-labelledby="mobileNavLabel" style="max-width: 268px;">
        <div class="offcanvas-header mobile-drawer-header">
            <div class="d-flex align-items-center gap-2" id="mobileNavLabel">
                <img src="{{ asset('logo-mark.png') }}" alt="Logo Diskominfo" class="brand-logo">
                <div class="lh-sm">
                    <div class="fw-semibold text-dark" style="font-size: 0.88rem;">SIPP Aplikasi</div>
                    <div style="font-size: 0.72rem; color: #0284c7; font-weight: 500;">Diskominfo Lampung Utara</div>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-0">
            @include('layouts.partials.sidebar-nav', ['authUser' => $authUser, 'isMobile' => true])
        </div>
    </div>

    <div class="app-shell">
        <header class="app-topbar sticky-top d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <!-- Mobile Drawer Toggle -->
                <button class="btn-sidebar-toggle d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNav" aria-label="Buka navigasi">
                    <i class="bi bi-layout-sidebar"></i>
                </button>

                <!-- Desktop Collapse/Expand Toggle (Show / Hide to Icon-Only) -->
                <button class="btn-sidebar-toggle d-none d-lg-inline-flex js-toggle-sidebar" type="button" title="Sembunyikan / tampilkan sidebar" aria-label="Sembunyikan atau tampilkan sidebar">
                    <i class="bi bi-layout-sidebar-inset js-icon-sidebar-top"></i>
                </button>

                <span class="text-muted d-none d-lg-inline" style="color: #e4e4e7 !important;">|</span>
                <span class="fw-semibold text-dark ms-1">@yield('page_title', 'Ringkasan')</span>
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

        <main class="container-fluid px-3 px-md-4 py-4 flex-grow-1 w-100">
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

        <footer class="app-footer text-muted d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span>Dinas Komunikasi dan Informatika Kabupaten Lampung Utara</span>
            <span>Sistem Pengelolaan Permintaan Aplikasi</span>
        </footer>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-lite.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        (function () {
            function initSearchableDropdowns() {
                if (!window.jQuery || !$.fn.select2) return;

                $('main select:not(.no-search)').each(function () {
                    var $sel = $(this);
                    if ($sel.hasClass('js-select2-ready') || $sel.closest('.dataTables_length').length) {
                        return;
                    }

                    var $modal = $sel.closest('.modal');
                    var isSm = $sel.hasClass('form-select-sm');

                    $sel.addClass('js-select2-ready').select2({
                        theme: 'bootstrap-5',
                        width: '100%',
                        minimumResultsForSearch: 0,
                        dropdownParent: $modal.length ? $modal : $(document.body),
                        selectionCssClass: isSm ? 'select2--small' : '',
                        dropdownCssClass: isSm ? 'select2--small' : '',
                        language: {
                            noResults: function () { return 'Data tidak ditemukan'; },
                            searching: function () { return 'Mencari...'; }
                        }
                    });

                    // Teruskan event change native agar listener vanilla JS (filter DataTables) tetap terpanggil
                    $sel.on('select2:select select2:clear', function () {
                        this.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                });

                // Sinkronkan tampilan Select2 setiap kali modal Bootstrap dibuka (termasuk modal Edit)
                $(document).on('shown.bs.modal', '.modal', function () {
                    $(this).find('select.js-select2-ready').trigger('change.select2');
                });
            }

            $(initSearchableDropdowns);
        })();
    </script>
    <script>
        (function () {
            function isEmptyRichHtml(html) {
                if (!html) return true;
                var tmp = document.createElement('div');
                tmp.innerHTML = html;
                var text = (tmp.textContent || tmp.innerText || '').replace(/\u00a0/g, ' ').trim();
                return text.length === 0;
            }

            window.syncRichTextEditors = function () {
                if (!window.jQuery || !$.fn.summernote) return;
                $('textarea.js-rte-ready').each(function () {
                    var $ta = $(this);
                    var code = $ta.summernote('code');
                    $ta.val(isEmptyRichHtml(code) ? '' : code);
                });
            };

            window.setBobotValue = function (inputEl, val) {
                if (!inputEl) return;
                var num = Math.min(20, Math.max(1, parseInt(val || '1', 10) || 1));
                inputEl.value = String(num);
                var wrap = inputEl.closest('.js-bobot-control');
                if (!wrap) return;
                var pct = Math.round((num / 20) * 100);
                var bar = wrap.querySelector('.js-bobot-bar');
                var badge = wrap.querySelector('.js-bobot-badge');
                if (bar) {
                    bar.style.width = pct + '%';
                    bar.setAttribute('aria-valuenow', String(num));
                }
                if (badge) {
                    badge.textContent = num + ' / 20 (' + pct + '%)';
                }
            };

            document.addEventListener('input', function (e) {
                if (e.target && e.target.classList && e.target.classList.contains('js-bobot-range')) {
                    window.setBobotValue(e.target, e.target.value);
                }
            });

            window.setRichTextValue = function (el, htmlValue) {
                if (!el) return;
                var val = htmlValue || '';
                el.value = val;
                if (window.jQuery && $.fn.summernote && $(el).hasClass('js-rte-ready')) {
                    $(el).summernote('code', val);
                }
            };

            $(function () {
                if (!window.jQuery || !$.fn.summernote) return;

                $('textarea:not(.no-rte)').each(function () {
                    var $ta = $(this);
                    if ($ta.hasClass('js-rte-ready')) return;

                    var isCompact = $ta.hasClass('form-control-sm') || Number($ta.attr('rows') || 3) <= 3;
                    var minH = isCompact ? 82 : 160;
                    var toolbar = isCompact
                        ? [
                            ['style', ['bold', 'italic', 'underline']],
                            ['para', ['ul', 'ol']],
                            ['insert', ['link']],
                            ['misc', ['undo', 'redo']]
                        ]
                        : [
                            ['style', ['style']],
                            ['font', ['bold', 'italic', 'underline', 'clear']],
                            ['para', ['ul', 'ol', 'paragraph']],
                            ['insert', ['link']],
                            ['view', ['codeview']]
                        ];

                    $ta.addClass('js-rte-ready').summernote({
                        placeholder: $ta.attr('placeholder') || '',
                        tabsize: 2,
                        minHeight: minH,
                        disableDragAndDrop: true,
                        toolbar: toolbar,
                        callbacks: {
                            onChange: function (contents) {
                                $ta.val(isEmptyRichHtml(contents) ? '' : contents);
                            }
                        }
                    });
                });

                document.addEventListener('submit', function () {
                    window.syncRichTextEditors();
                }, true);
            });
        })();
    </script>
    <script>
        (function () {
            const root = document.documentElement;
            const toggleBtns = document.querySelectorAll('.js-toggle-sidebar');
            const topIcons = document.querySelectorAll('.js-icon-sidebar-top');
            const bottomIcons = document.querySelectorAll('.js-icon-sidebar-bottom');
            const tooltipEls = document.querySelectorAll('#desktopSidebar [data-sidebar-tooltip]');
            let tooltips = [];

            function syncSidebarUi() {
                const isCollapsed = root.classList.contains('sidebar-collapsed');
                topIcons.forEach(function (ic) {
                    ic.className = isCollapsed
                        ? 'bi bi-layout-sidebar js-icon-sidebar-top'
                        : 'bi bi-layout-sidebar-inset js-icon-sidebar-top';
                });
                bottomIcons.forEach(function (ic) {
                    ic.className = isCollapsed
                        ? 'bi bi-chevron-bar-right js-icon-sidebar-bottom'
                        : 'bi bi-chevron-bar-left js-icon-sidebar-bottom';
                });

                // Aktifkan tooltip kanan hanya ketika sidebar dalam mode icon-only
                tooltips.forEach(function (t) { t.dispose(); });
                tooltips = [];

                if (isCollapsed && window.innerWidth >= 992) {
                    tooltipEls.forEach(function (el) {
                        tooltips.push(new bootstrap.Tooltip(el, {
                            title: el.getAttribute('data-sidebar-tooltip'),
                            placement: 'right',
                            trigger: 'hover'
                        }));
                    });
                }
            }

            syncSidebarUi();
            requestAnimationFrame(function () {
                document.body.classList.add('sidebar-ready');
            });

            toggleBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const collapsed = root.classList.toggle('sidebar-collapsed');
                    try {
                        localStorage.setItem('sipp_sidebar_collapsed', collapsed ? '1' : '0');
                    } catch (e) {}
                    syncSidebarUi();

                    setTimeout(function () {
                        if (window.jQuery && $.fn.dataTable) {
                            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
                        }
                    }, 220);
                });
            });

            window.addEventListener('resize', syncSidebarUi);
        })();
    </script>
    @stack('scripts')
</body>
</html>
