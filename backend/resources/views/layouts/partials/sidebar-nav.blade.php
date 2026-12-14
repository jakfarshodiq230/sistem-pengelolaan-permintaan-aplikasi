@php
    $isMobile = $isMobile ?? false;
    $initials = collect(explode(' ', trim($authUser->nama)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->implode('');
@endphp

@if(!$isMobile)
    <a href="{{ route('dashboard') }}" class="sidebar-brand text-decoration-none" data-sidebar-tooltip="SIPP Diskominfo Lampung Utara">
        <img src="{{ asset('logo-mark.png') }}" alt="Logo Diskominfo" class="brand-logo">
        <div class="lh-sm sidebar-text overflow-hidden">
            <div class="fw-semibold text-dark text-truncate" style="font-size: 0.88rem;">SIPP Aplikasi</div>
            <div class="text-truncate" style="font-size: 0.72rem; color: #0284c7; font-weight: 500;">Diskominfo Lampung Utara</div>
        </div>
    </a>
@endif

<div class="sidebar-body">
    <div class="menu-group-label">Menu</div>
    <nav class="nav flex-column side-nav">
        <a
            href="{{ route('dashboard') }}"
            class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
            data-sidebar-tooltip="Ringkasan"
        >
            <i class="bi bi-grid-1x2"></i>
            <span class="sidebar-text">Ringkasan</span>
        </a>

        <a
            href="{{ route('permintaan.index') }}"
            class="nav-link {{ request()->routeIs('permintaan.index', 'permintaan.show', 'permintaan.edit') ? 'active' : '' }}"
            data-sidebar-tooltip="Permintaan"
        >
            <i class="bi bi-folder2"></i>
            <span class="sidebar-text">Permintaan</span>
        </a>

        <a
            href="{{ route('history.index') }}"
            class="nav-link {{ request()->routeIs('history.index') ? 'active' : '' }}"
            data-sidebar-tooltip="History"
        >
            <i class="bi bi-clock-history"></i>
            <span class="sidebar-text">History</span>
        </a>

        @if($authUser->isOperator())
            <a
                href="{{ route('permintaan.create') }}"
                class="nav-link {{ request()->routeIs('permintaan.create') ? 'active' : '' }}"
                data-sidebar-tooltip="Pengajuan Baru"
            >
                <i class="bi bi-plus-square"></i>
                <span class="sidebar-text">Pengajuan Baru</span>
            </a>
        @endif
    </nav>

    @if($authUser->isAdmin())
        <div class="menu-group-divider"></div>
        <div class="menu-group-label mt-4">Administrasi</div>
        <nav class="nav flex-column side-nav">
            <a
                href="{{ route('master.perangkat-daerah.index') }}"
                class="nav-link {{ request()->routeIs('master.perangkat-daerah.*') ? 'active' : '' }}"
                data-sidebar-tooltip="Perangkat Daerah"
            >
                <i class="bi bi-buildings"></i>
                <span class="sidebar-text">Perangkat Daerah</span>
            </a>

            <a
                href="{{ route('master.users.index') }}"
                class="nav-link {{ request()->routeIs('master.users.*') ? 'active' : '' }}"
                data-sidebar-tooltip="Pengguna"
            >
                <i class="bi bi-people"></i>
                <span class="sidebar-text">Pengguna</span>
            </a>

            <a
                href="{{ route('master.template-tahapan.index') }}"
                class="nav-link {{ request()->routeIs('master.template-tahapan.*') ? 'active' : '' }}"
                data-sidebar-tooltip="Master Tahapan"
            >
                <i class="bi bi-list-check"></i>
                <span class="sidebar-text">Master Tahapan</span>
            </a>
        </nav>
    @endif

    @if(!$isMobile)
        <div class="mt-auto pt-3">
            <nav class="nav flex-column side-nav">
                <button
                    type="button"
                    class="nav-link border-0 bg-transparent w-100 text-start js-toggle-sidebar mb-0"
                    data-sidebar-tooltip="Perluas sidebar"
                >
                    <i class="bi bi-chevron-bar-left js-icon-sidebar-bottom"></i>
                    <span class="sidebar-text">Sembunyikan menu</span>
                </button>
            </nav>
        </div>
    @endif
</div>

<div
    class="sidebar-user"
    data-sidebar-tooltip="{{ $authUser->nama }} · {{ $authUser->peran_label }}"
>
    <span class="user-avatar">{{ $initials ?: 'U' }}</span>
    <div class="sidebar-text overflow-hidden lh-sm">
        <div class="fw-medium text-dark text-truncate" style="font-size: 0.81rem;">{{ $authUser->nama }}</div>
        <div class="text-muted text-truncate" style="font-size: 0.72rem;">
            {{ $authUser->peran_label }}
        </div>
    </div>
</div>
