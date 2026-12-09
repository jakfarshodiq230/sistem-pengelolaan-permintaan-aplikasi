<div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom border-secondary border-opacity-25">
    <div class="rounded-3 bg-info bg-opacity-25 p-2 text-info d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
        <i class="bi bi-layers-half fs-5"></i>
    </div>
    <div class="lh-sm">
        <div class="fw-bold text-white">SIPP-APP</div>
        <small class="text-white-50" style="font-size: 0.74rem;">Diskominfo Lampung Utara</small>
    </div>
</div>

<div class="small text-uppercase text-white-50 fw-semibold px-2 mb-2" style="font-size: 0.7rem; letter-spacing: 0.06em;">Menu Utama</div>
<nav class="nav flex-column nav-sidebar">
    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <i class="bi bi-speedometer2"></i>
        <span>Dashboard</span>
    </a>
    <a href="{{ route('permintaan.index') }}" class="nav-link {{ request()->routeIs('permintaan.index', 'permintaan.show', 'permintaan.edit') ? 'active' : '' }}">
        <i class="bi bi-kanban"></i>
        <span>Daftar Permintaan</span>
    </a>
    @if($authUser->isOperator())
        <a href="{{ route('permintaan.create') }}" class="nav-link {{ request()->routeIs('permintaan.create') ? 'active' : '' }}">
            <i class="bi bi-plus-circle"></i>
            <span>Ajukan Permintaan</span>
        </a>
    @endif
</nav>

@if($authUser->isAdmin())
    <div class="small text-uppercase text-white-50 fw-semibold px-2 mt-4 mb-2" style="font-size: 0.7rem; letter-spacing: 0.06em;">Data Master (Admin)</div>
    <nav class="nav flex-column nav-sidebar">
        <a href="{{ route('master.perangkat-daerah.index') }}" class="nav-link {{ request()->routeIs('master.perangkat-daerah.*') ? 'active' : '' }}">
            <i class="bi bi-building"></i>
            <span>Perangkat Daerah</span>
        </a>
        <a href="{{ route('master.users.index') }}" class="nav-link {{ request()->routeIs('master.users.*') ? 'active' : '' }}">
            <i class="bi bi-people"></i>
            <span>Pengguna Sistem</span>
        </a>
    </nav>
@endif

<div class="mt-auto pt-3 border-top border-secondary border-opacity-25 small text-white-50">
    <div class="fw-semibold text-white text-truncate">{{ $authUser->nama }}</div>
    <div class="text-truncate">{{ $authUser->peran_label }}</div>
    @if($authUser->perangkatDaerah)
        <div class="text-info text-truncate"><i class="bi bi-building me-1"></i>{{ $authUser->perangkatDaerah->nama }}</div>
    @endif
</div>
