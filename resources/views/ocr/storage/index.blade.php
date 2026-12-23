@extends('layouts.app')

@section('titlepage', 'OCR Storage')

@section('navigasi')
<li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Storage</li>
@endsection

@section('content')
<!-- Page Header (.project-header from SDN_BarcodeWarehouse) -->
<section class="project-header p-4 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="rounded-3 d-flex align-items-center justify-content-center text-white bg-primary shadow-xs" style="width: 48px; height: 48px;">
            <i class="fa-solid fa-folder-tree fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h4 fw-extrabold mb-0 text-dark">SDN-OCR Storage Explorer</h1>
            <span class="text-muted fs-7">Daftar direktori Business Unit pada penyimpanan lokal (tanpa autentikasi)</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <button class="btn btn-light border px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2" type="button" id="refresh">
            <i class="fa-solid fa-rotate"></i> Refresh
        </button>

        <div class="dropdown">
            <button class="btn btn-primary dropdown-toggle px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-xs"
                type="button" id="filterDropdown" data-bs-toggle="dropdown" aria-expanded="false" data-bs-auto-close="outside">
                <i class="fa-solid fa-filter"></i> Filter
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow-sm border p-3 w-px-300" aria-labelledby="filterDropdown">
                <form id="filterForm" action="{{ route('ocr.storage.index') }}" method="GET">
                    <div class="mb-3">
                        <label for="search" class="form-label fs-8 fw-semibold">Pencarian</label>
                        <input type="text" class="form-control form-control-sm" id="search" name="search" placeholder="Cari Business Unit..." value="{{ request('search') }}">
                    </div>
                    <div class="mb-3">
                        <label for="startDate" class="form-label fs-8 fw-semibold">Tanggal Mulai</label>
                        <input type="date" class="form-control form-control-sm" id="startDate" name="startDate" value="{{ request('startDate') }}">
                    </div>
                    <div class="mb-3">
                        <label for="endDate" class="form-label fs-8 fw-semibold">Tanggal Akhir</label>
                        <input type="date" class="form-control form-control-sm" id="endDate" name="endDate" value="{{ request('endDate') }}">
                    </div>
                    <div class="mb-3">
                        <label for="limit" class="form-label fs-8 fw-semibold">Baris per halaman</label>
                        <select class="form-select form-select-sm" id="limit" name="limit">
                            <option value="5" {{ request('limit') == 5 ? 'selected' : '' }}>5</option>
                            <option value="10" {{ request('limit') == 10 ? 'selected' : '' }}>10</option>
                            <option value="25" {{ request('limit') == 25 ? 'selected' : '' }}>25</option>
                            <option value="50" {{ request('limit') == 50 ? 'selected' : '' }}>50</option>
                            <option value="100" {{ request('limit', 100) == 100 ? 'selected' : '' }}>100</option>
                        </select>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">Terapkan</button>
                        <a href="#" id="resetFilter" class="btn btn-light border btn-sm w-100">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="btn-group" id="btn_toggle_grid" role="group" aria-label="Toggle View">
            <button type="button" class="btn btn-outline-primary view_toggle" data-view="grid" id="label_view_grid" title="Grid View">
                <i class="fa-solid fa-grip"></i>
            </button>
            <button type="button" class="btn btn-outline-primary view_toggle" data-view="table" id="label_view_table" title="Table View">
                <i class="fa-solid fa-list"></i>
            </button>
        </div>
    </div>
</section>

<!-- Content Wrapper -->
<div class="view-wrapper flex-grow-1 p-4 bg-main">
    <div class="card border rounded-4 shadow-xs bg-white">
        <div class="card-body p-4" id="table-container" style="position: relative; min-height: 280px;">
            <div id="load_data_async">
                <!-- Async content loaded via AJAX -->
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/ocr/core.js') }}"></script>
<script>
    initHook(@json(route('ocr.storage.index_async')), true);
</script>
<script src="{{ asset('assets/js/ocr/grid_container.js') }}"></script>
@endpush
