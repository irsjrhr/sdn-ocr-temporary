<div class="mb-3 d-flex justify-content-between align-items-center">
    <small class="text-muted">Daftar direktori Business Unit (Storage Lokal)</small>
    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill">
        Total: {{ isset($pagination) ? ($pagination['total'] ?? count($data_businessUnits)) : count($data_businessUnits) }} direktori
    </span>
</div>

@php
    $view_mode = request('view_mode');
    if (! in_array($view_mode, ['grid', 'table'])) {
        $view_mode = 'grid';
    }
@endphp

@if($view_mode === 'grid')
<!-- GRID VIEW CONTAINER -->
<div id="grid-view-container">
    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4 mb-2">
        @forelse($data_businessUnits as $row_bu)
            @php
                $total_documents = $row_bu['total_documents'];
                $total_file_all = $total_documents['total_file_all'] ?? 0;
                $total_file_active = $total_documents['total_file_active'] ?? 0;
                $total_file_versioning = $total_documents['total_file_versioning'] ?? 0;
                $nama_dirBusinessUnit = $row_bu['name'];
            @endphp
            <div class="col">
                <div class="card h-100 border rounded-4 shadow-xs cursor-pointer ocr-card-hover text-center"
                     onclick="window.location.href='{{ route('ocr.storage.business_unit', ['business_unit' => $nama_dirBusinessUnit]) }}'">
                    <div class="card-body p-4">
                        <div class="rounded-3 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                            <i class="fa-solid fa-folder-open fs-2"></i>
                        </div>
                        <h6 class="card-title fw-bold text-dark text-truncate mb-1" title="{{ $nama_dirBusinessUnit }}">
                            {{ $nama_dirBusinessUnit }}
                        </h6>
                        <span class="text-muted fs-9 font-mono d-block mb-3">/ocr/storage/{{ $nama_dirBusinessUnit }}</span>
                        <hr class="my-2">
                        <div class="d-flex flex-column gap-1 mt-2 text-start fs-8">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted"><i class="fa-regular fa-copy me-1"></i> Semua</span>
                                <strong>{{ $total_file_all }}</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted"><i class="fa-solid fa-code-branch me-1"></i> Versioning</span>
                                <strong>{{ $total_file_versioning }}</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted"><i class="fa-regular fa-file-lines me-1"></i> Aktif</span>
                                <strong class="text-success">{{ $total_file_active }}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-center py-5 text-muted">
                <i class="fa-regular fa-folder-open fs-1 d-block mb-2"></i>
                Belum ada Business Unit pada storage lokal.
            </div>
        @endforelse
    </div>
</div>
@else
<!-- TABLE VIEW CONTAINER -->
<div id="table-view-container">
    <div class="table-responsive" style="max-height: 460px; overflow-y: auto;">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light" style="position: sticky; top: 0; z-index: 2;">
                <tr>
                    <th>Nama Business Unit</th>
                    <th>Total Dokumen</th>
                    <th>Terakhir Diubah</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data_businessUnits as $row_bu)
                    @php
                        $total_documents = $row_bu['total_documents'];
                        $total_file_all = $total_documents['total_file_all'] ?? 0;
                        $total_file_active = $total_documents['total_file_active'] ?? 0;
                        $total_file_versioning = $total_documents['total_file_versioning'] ?? 0;
                        $nama_dirBusinessUnit = $row_bu['name'];
                    @endphp
                    <tr class="cursor-pointer" onclick="if(!event.target.closest('.dropdown')) window.location.href='{{ route('ocr.storage.business_unit', ['business_unit' => $nama_dirBusinessUnit]) }}'">
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-2 bg-primary-subtle text-primary p-2">
                                    <i class="fa-solid fa-building"></i>
                                </div>
                                <div>
                                    <strong class="text-dark d-block">{{ $nama_dirBusinessUnit }}</strong>
                                    <span class="text-muted fs-9 font-mono">/ocr/storage/{{ $nama_dirBusinessUnit }}</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Semua: {{ $total_file_all }}</span>
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Versioning: {{ $total_file_versioning }}</span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif: {{ $total_file_active }}</span>
                            </div>
                        </td>
                        <td class="text-muted fs-8 font-mono">{{ $row_bu['last_modified'] ?? '-' }}</td>
                        <td class="text-end">
                            <div class="dropdown">
                                <button type="button" class="btn btn-sm btn-light border dropdown-toggle" data-bs-toggle="dropdown">
                                    Aksi
                                </button>
                                <div class="dropdown-menu dropdown-menu-end">
                                    <a class="dropdown-item" href="{{ route('ocr.storage.business_unit', ['business_unit' => $nama_dirBusinessUnit]) }}">
                                        <i class="fa-solid fa-arrow-up-right-from-square me-2 text-primary"></i> Buka Direktori
                                    </a>
                                    <a class="dropdown-item" href="{{ route('ocr.storage.download_bu', ['business_unit' => $nama_dirBusinessUnit]) }}">
                                        <i class="fa-solid fa-file-zipper me-2 text-success"></i> Download ZIP
                                    </a>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center py-5 text-muted">Belum ada Business Unit pada storage lokal.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

@if(isset($pagination) && isset($pagination['last_page']) && $pagination['last_page'] > 1)
<div class="d-flex justify-content-end mt-4">
    <nav aria-label="Page navigation">
        <ul class="pagination pagination-sm mb-0">
            <li class="page-item {{ $pagination['current_page'] == 1 ? 'disabled' : '' }}">
                <a class="page-link pagination-link" href="#" data-page="{{ $pagination['current_page'] - 1 }}">Previous</a>
            </li>
            @for ($i = 1; $i <= $pagination['last_page']; $i++)
            <li class="page-item {{ $pagination['current_page'] == $i ? 'active' : '' }}">
                <a class="page-link pagination-link" href="#" data-page="{{ $i }}">{{ $i }}</a>
            </li>
            @endfor
            <li class="page-item {{ $pagination['current_page'] == $pagination['last_page'] ? 'disabled' : '' }}">
                <a class="page-link pagination-link" href="#" data-page="{{ $pagination['current_page'] + 1 }}">Next</a>
            </li>
        </ul>
    </nav>
</div>
@endif
