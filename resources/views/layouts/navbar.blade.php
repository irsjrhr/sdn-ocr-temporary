<header class="top-navbar bg-white border-bottom px-4 d-flex align-items-center justify-content-between" style="min-height: 64px;">
    <div class="navbar-left d-flex align-items-center gap-3">
        <button class="btn btn-light d-lg-none border" id="sidebarToggleBtn" aria-label="Toggle Sidebar">
            <i class="fa-solid fa-bars"></i>
        </button>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 fs-7">
                <li class="breadcrumb-item">
                    <a href="{{ route('ocr.storage.index') }}" class="text-muted text-decoration-none">OCR Storage</a>
                </li>
                @yield('navigasi')
            </ol>
        </nav>
    </div>

    <div class="navbar-right d-flex align-items-center gap-3">
        <!-- Quick Business Unit Shortcuts -->
        <div class="d-none d-lg-flex align-items-center gap-2">
            <a href="{{ route('ocr.storage.business_unit', ['business_unit' => 'JTI']) }}"
               class="btn btn-sm {{ strtoupper((string) request()->route('business_unit')) === 'JTI' ? 'btn-primary' : 'btn-light border' }} fw-semibold rounded-pill px-3">
                <i class="fa-solid fa-building me-1"></i> JTI
            </a>
            <a href="{{ route('ocr.storage.business_unit', ['business_unit' => 'ULI']) }}"
               class="btn btn-sm {{ strtoupper((string) request()->route('business_unit')) === 'ULI' ? 'btn-primary' : 'btn-light border' }} fw-semibold rounded-pill px-3">
                <i class="fa-solid fa-industry me-1"></i> ULI
            </a>
        </div>

        <!-- Local Storage Status Indicator -->
        <div class="d-none d-xl-flex align-items-center gap-2 bg-light px-3 py-1.5 rounded-pill border">
            <span class="pulse-dot"></span>
            <span class="fs-8 fw-semibold text-secondary">Local Storage Ready</span>
        </div>

        <!-- User Session & Logout -->
        @php($authUser = session('ocr_auth_user'))
        @if($authUser)
            <div class="d-flex align-items-center gap-2 px-3 py-1.5 rounded-pill border bg-light">
                <i class="fa-solid fa-user-shield text-success fs-8"></i>
                <span class="fs-8 fw-semibold text-dark">{{ $authUser['name'] ?? $authUser['username'] }}</span>
            </div>
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold">
                    <i class="fa-solid fa-right-from-bracket me-1"></i> Logout
                </button>
            </form>
        @endif
    </div>
</header>
