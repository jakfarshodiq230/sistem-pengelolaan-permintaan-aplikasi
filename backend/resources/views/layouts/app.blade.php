<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SIPP-APP Diskominfo Lampung Utara</title>

    <!-- Bootstrap 5.3 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- DataTables Bootstrap 5 CSS -->
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" rel="stylesheet">

    <style>
        :root {
            --brand-navy: #0f2942;
            --brand-teal: #0d9488;
            --sidebar-width: 265px;
        }
        body {
            background-color: #f4f7fa;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #1e293b;
            overflow-x: hidden;
        }
        .sidebar-desktop {
            width: var(--sidebar-width);
            min-height: 100vh;
            background: linear-gradient(180deg, #0f2942 0%, #15395b 100%);
            color: #f8fafc;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1030;
        }
        .main-wrapper {
            margin-left: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        @media (min-width: 992px) {
            .main-wrapper {
                margin-left: var(--sidebar-width);
            }
        }
        .nav-sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            border-radius: 0.5rem;
            padding: 0.65rem 0.9rem;
            margin-bottom: 0.25rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            transition: all 0.15s ease;
        }
        .nav-sidebar .nav-link:hover,
        .nav-sidebar .nav-link.active {
            color: #ffffff;
            background-color: rgba(255, 255, 255, 0.14);
        }
        .nav-sidebar .nav-link.active {
            border-left: 3px solid #2dd4bf;
        }
        .topbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 0.75rem 1.25rem;
        }
        .card-clean {
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            background: #ffffff;
        }
        .stat-card {
            transition: transform 0.15s ease, box-shadow 0.15s ease;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.08);
        }
        .timeline {
            position: relative;
            padding-left: 1.75rem;
        }
        .timeline::before {
            content: '';
            position: absolute;
            left: 0.55rem;
            top: 0.35rem;
            bottom: 0.35rem;
            width: 2px;
            background: #cbd5e1;
        }
        .timeline-item {
            position: relative;
            padding-bottom: 1.25rem;
        }
        .timeline-item:last-child {
            padding-bottom: 0;
        }
        .timeline-dot {
            position: absolute;
            left: -1.52rem;
            top: 0.28rem;
            width: 0.8rem;
            height: 0.8rem;
            border-radius: 50%;
            background: #0d9488;
            border: 2px solid #ffffff;
            box-shadow: 0 0 0 2px #0d9488;
        }
        .offcanvas-sidebar {
            background: linear-gradient(180deg, #0f2942 0%, #15395b 100%);
            color: #ffffff;
            max-width: 280px;
        }
    </style>
    @stack('styles')
</head>
<body>
    @php
        $authUser = auth()->user();
    @endphp

    <!-- Sidebar Desktop (>= 992px) -->
    <aside class="sidebar-desktop d-none d-lg-flex flex-column p-3">
        @include('layouts.partials.sidebar-nav', ['authUser' => $authUser])
    </aside>

    <!-- Offcanvas Sidebar Mobile (< 992px, mendukung layar 360px) -->
    <div class="offcanvas offcanvas-start offcanvas-sidebar d-lg-none" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
        <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
            <h6 class="offcanvas-title fw-bold text-white mb-0" id="mobileSidebarLabel">
                <i class="bi bi-layers-half text-info me-1"></i> SIPP-APP Diskominfo
            </h6>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-3">
            @include('layouts.partials.sidebar-nav', ['authUser' => $authUser])
        </div>
    </div>

    <!-- Main Wrapper -->
    <div class="main-wrapper">
        <header class="topbar sticky-top d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Buka menu navigasi">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h1 class="h6 fw-bold mb-0 text-dark">@yield('page_title', 'Dashboard')</h1>
                    <small class="text-muted d-none d-sm-inline">Sistem Pengelolaan Permintaan Pengembangan Aplikasi Perangkat Daerah</small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <div class="text-end d-none d-md-block">
                    <div class="fw-semibold small text-dark">{{ $authUser->nama }}</div>
                    <div class="text-muted" style="font-size: 0.75rem;">
                        {{ $authUser->peran_label }}
                        @if($authUser->perangkatDaerah)
                            • {{ $authUser->perangkatDaerah->nama }}
                        @endif
                    </div>
                </div>
                <span class="badge rounded-pill text-bg-primary d-md-none">{{ ucfirst($authUser->peran) }}</span>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Keluar Sistem">
                        <i class="bi bi-box-arrow-right"></i>
                        <span class="d-none d-sm-inline ms-1">Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="container-fluid p-3 p-md-4 flex-grow-1">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="bg-white border-top py-2 px-3 text-center text-muted small">
            &copy; 2026 Dinas Komunikasi dan Informatika Kabupaten Lampung Utara — Prototipe Seleksi Tenaga Ahli Full Stack Developer
        </footer>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
    @stack('scripts')
</body>
</html>
