@php
    $currentBu = request()->route('business_unit');
    $isStorageIndex = request()->routeIs('ocr.storage.index');
    $isStorageActive = request()->routeIs('ocr.storage.*') || request()->routeIs('ocr.logs.*');
    $isLogsActive = request()->routeIs('ocr.logs.*');
    $isJti = strtoupper((string) $currentBu) === 'JTI';
    $isUli = strtoupper((string) $currentBu) === 'ULI';
    $authUser = session('ocr_auth_user', []);
    $isSuperAdmin = strtolower((string) ($authUser['username'] ?? '')) === 'superadmin'
        || strtolower((string) ($authUser['role'] ?? '')) === 'super admin';
@endphp

<!-- MOBILE BACKDROP -->
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<!-- 1. ICON RAIL NAVIGATION -->
<aside class="sidebar-rail d-flex flex-column align-items-center py-3 border-end" id="sidebarRail">
    <a href="{{ route('ocr.storage.index') }}" class="brand-rail-logo mb-4 text-white text-decoration-none d-flex flex-column align-items-center gap-1" title="SDN OCR Storage">
        <div class="rail-logo-box rounded-3 d-flex align-items-center justify-content-center shadow-sm">
            <i class="fa-solid fa-folder-tree fs-5"></i>
        </div>
        <span class="rail-wms-label">OCR</span>
    </a>

    <nav class="rail-nav d-flex flex-column gap-2 flex-grow-1 w-100 px-2">
        <a href="{{ route('ocr.storage.index') }}"
            class="rail-item d-flex flex-column align-items-center justify-content-center text-decoration-none {{ $isStorageActive ? 'active' : '' }}"
            title="Storage">
            <i class="fa-solid fa-hard-drive fs-5 mb-1"></i>
            <span class="rail-label text-truncate" style="max-width: 58px;">Storage</span>
        </a>
    </nav>
</aside>

<!-- 2. SUB-MENU SIDEBAR PANEL -->
<aside class="sidebar-sub bg-white border-end d-flex flex-column" id="sidebarSub">
    <div class="sidebar-header border-bottom d-flex align-items-center justify-content-between gap-2">
        <div class="min-w-0">
            <h6 class="mb-0 text-truncate">OCR Storage</h6>
            <span class="sidebar-subtitle d-block text-truncate">Manajemen Dokumen Lokal</span>
        </div>
        <div class="d-flex align-items-center gap-1 flex-shrink-0">
            <span class="badge bg-light text-secondary border fs-9">v1.0</span>
            <button type="button" class="btn btn-sm btn-light border d-lg-none px-2 py-1" id="sidebarCloseBtn" aria-label="Tutup Sidebar">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    </div>

    <div class="sidebar-content flex-grow-1 overflow-y-auto p-3">
        <div class="menu-section mb-3">
            <span class="menu-section-title text-uppercase px-2 d-block mb-2">
                Storage Explorer
            </span>
            <ul class="nav flex-column gap-1">
                <li class="nav-item">
                    <a href="{{ route('ocr.storage.index') }}"
                        class="nav-link d-flex align-items-center justify-content-between {{ $isStorageIndex ? 'active' : '' }}">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <i class="fa-solid fa-folder-open flex-shrink-0"></i>
                            <span class="text-truncate">List Business Unit</span>
                        </div>
                    </a>
                </li>
            </ul>
        </div>

        <div class="menu-section mb-3">
            <span class="menu-section-title text-uppercase px-2 d-block mb-2">
                Business Unit
            </span>
            <ul class="nav flex-column gap-1">
                <li class="nav-item">
                    <a href="{{ route('ocr.storage.business_unit', ['business_unit' => 'JTI']) }}"
                        class="nav-link d-flex align-items-center justify-content-between {{ $isJti ? 'active' : '' }}">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <i class="fa-solid fa-building flex-shrink-0"></i>
                            <span class="text-truncate">Storage JTI</span>
                        </div>
                        <span class="badge {{ $isJti ? 'bg-white text-primary' : 'bg-primary-subtle text-primary' }} fs-9 flex-shrink-0 ms-1">JTI</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('ocr.storage.business_unit', ['business_unit' => 'ULI']) }}"
                        class="nav-link d-flex align-items-center justify-content-between {{ $isUli ? 'active' : '' }}">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <i class="fa-solid fa-industry flex-shrink-0"></i>
                            <span class="text-truncate">Storage ULI</span>
                        </div>
                        <span class="badge {{ $isUli ? 'bg-white text-primary' : 'bg-info-subtle text-info' }} fs-9 flex-shrink-0 ms-1">ULI</span>
                    </a>
                </li>
            </ul>
        </div>

        @if($isSuperAdmin)
            <div class="menu-section mb-3">
                <span class="menu-section-title text-uppercase px-2 d-block mb-2">
                    Monitoring
                </span>
                <ul class="nav flex-column gap-1">
                    <li class="nav-item">
                        <a href="{{ route('ocr.logs.index') }}"
                            class="nav-link d-flex align-items-center justify-content-between {{ $isLogsActive ? 'active' : '' }}">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <i class="fa-solid fa-wave-square flex-shrink-0"></i>
                                <span class="text-truncate">Webhook Logs</span>
                            </div>
                            <span class="badge {{ $isLogsActive ? 'bg-white text-success' : 'bg-success-subtle text-success' }} fs-9 flex-shrink-0 ms-1">PG</span>
                        </a>
                    </li>
                </ul>
            </div>
        @endif
    </div>

    <div class="sidebar-footer border-top">
        <div class="d-flex align-items-center gap-2">
            <div class="footer-warehouse-icon rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px;">
                <i class="fa-solid fa-server fs-7"></i>
            </div>
            <div class="min-w-0">
                <span class="fw-bold text-dark d-block text-truncate" style="font-size: 12px;">SDN-OCR Local</span>
                <span class="text-secondary d-flex align-items-center gap-1 text-truncate" style="font-size: 10.5px;">
                    <span class="pulse-dot" style="width: 6px; height: 6px;"></span> Storage Lokal Aktif
                </span>
            </div>
        </div>
    </div>
</aside>
