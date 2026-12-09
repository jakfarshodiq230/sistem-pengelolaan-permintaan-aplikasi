<div class="d-flex align-items-center gap-2 px-2 pb-3 mb-3 border-bottom d-none d-lg-flex">
    <span class="brand-mark">SP</span>
    <div class="lh-sm">
        <div class="fw-semibold text-dark" style="font-size: 0.88rem;">SIPP Aplikasi</div>
        <div class="text-muted" style="font-size: 0.72rem;">Diskominfo Lampung Utara</div>
    </div>
</div>

<div class="menu-group-label">Menu</div>
<nav class="nav flex-column side-nav">
    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <i class="bi bi-grid-1x2"></i>
        <span>Ringkasan</span>
    </a>
    <a href="{{ route('permintaan.index') }}" class="nav-link {{ request()->routeIs('permintaan.index', 'permintaan.show', 'permintaan.edit') ? 'active' : '' }}">
        <i class="bi bi-folder2"></i>
        <span>Permintaan</span>
    </a>
    @if($authUser->isOperator())
        <a href="{{ route('permintaan.create') }}" class="nav-link {{ request()->routeIs('permintaan.create') ? 'active' : '' }}">
            <i class="bi bi-plus-square"></i>
            <span>Pengajuan Baru</span>
        </a>
    @endif
</nav>

@if($authUser->isAdmin())
    <div class="menu-group-label mt-4">Administrasi</div>
    <nav class="nav flex-column side-nav">
        <a href="{{ route('master.perangkat-daerah.index') }}" class="nav-link {{ request()->routeIs('master.perangkat-daerah.*') ? 'active' : '' }}">
            <i class="bi bi-buildings"></i>
            <span>Perangkat Daerah</span>
        </a>
        <a href="{{ route('master.users.index') }}" class="nav-link {{ request()->routeIs('master.users.*') ? 'active' : '' }}">
            <i class="bi bi-people"></i>
            <span>Pengguna</span>
        </a>
    </nav>
@endif

<div class="mt-auto pt-3 border-top px-2">
    <div class="fw-medium text-dark text-truncate" style="font-size: 0.82rem;">{{ $authUser->nama }}</div>
    <div class="text-muted text-truncate" style="font-size: 0.74rem;">
        {{ $authUser->peran_label }}
    </div>
    @if($authUser->perangkatDaerah)
        <div class="text-muted text-truncate" style="font-size: 0.72rem;">{{ $authUser->perangkatDaerah->nama }}</div>
    @endif
</div>
