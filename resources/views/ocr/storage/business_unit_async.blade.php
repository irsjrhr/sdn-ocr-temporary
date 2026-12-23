<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <small class="text-muted">Daftar dokumen pada direktori <strong>{{ $business_unit }}</strong> (Storage Lokal)</small>
    <div class="d-flex align-items-center gap-2">
        <form id="form-urls" action="{{ route('ocr.storage.download_multiple') }}" method="POST" class="d-inline">
            @csrf
            <input type="hidden" name="url_download_multiple" id="temporary_urls_input">
            <button type="submit" id="btn-submit" class="btn btn-sm btn-success d-none">
                <i class="fa-solid fa-file-zipper me-1"></i> Download ZIP (<span id="selected-count">0</span>)
            </button>
        </form>
        @php
            $displayed_count = 0;
            foreach ($data_files as $f) {
                $displayed_count += (isset($f['list_file_version']) && count($f['list_file_version']) > 0) ? count($f['list_file_version']) : 1;
            }
        @endphp
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill">
            @if(isset($pagination) && isset($pagination['total']))
                Menampilkan {{ $displayed_count }} versi dari {{ $pagination['total'] }} dokumen
            @else
                Total: {{ $displayed_count }} baris
            @endif
        </span>
    </div>
</div>

@php
    $view_mode = request('view_mode');
    if (! in_array($view_mode, ['grid', 'table'])) {
        $view_mode = 'grid';
    }

    $currentSortParts = explode('|', (string) ($sorting_keyword ?? ''));
    $sortCol = $currentSortParts[0] ?? '';
    $sortDir = $currentSortParts[1] ?? 'ASC';
@endphp

@if($view_mode === 'grid')
<!-- GRID VIEW CONTAINER -->
<div id="grid-view-container">
    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4 mb-2">
        @forelse($data_files as $index => $file)
            @php
                $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $url_route_downloadFiles = route('ocr.storage.download', [
                    'url' => create_url_downloadFileVersion($file['temporary_url'], $file['version_label'] ?? 'v1'),
                ]);
                $hasVersions = isset($file['list_file_version']) && count($file['list_file_version']) > 1;
            @endphp
            <div class="col d-flex flex-column">
                <div class="card flex-grow-1 border rounded-4 shadow-xs ocr-card-hover btn_modal_view cursor-pointer"
                     data-embed-url="{{ $file['temporary_url'] }}"
                     data-download-url="{{ $url_route_downloadFiles }}"
                     data-name="{{ $file['name'] }}"
                     data-version="{{ $file['version_label'] ?? 'v1' }}"
                     data-size="{{ $file['size'] }}"
                     data-type="{{ strtoupper($extension) }}"
                     data-modified="{{ $file['last_modified'] }}">
                    <div class="card-body text-center position-relative p-4">
                        <div class="position-absolute top-0 start-0 m-3">
                            <input class="form-check-input row-checkbox parent-checkbox"
                                   data-child-target=".version-row-{{ $index }} .row-checkbox"
                                   type="checkbox"
                                   value="{{ create_url_downloadFileVersion($file['temporary_url'], $file['version_label'] ?? 'v1') }}"
                                   onclick="event.stopPropagation();">
                        </div>
                        <div class="dropdown position-absolute top-0 end-0 m-3">
                            <button class="btn btn-sm btn-light border-0 text-muted" data-bs-toggle="dropdown" onclick="event.stopPropagation();">
                                <i class="fa-solid fa-ellipsis-vertical"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                <a data-download-url="{{ $url_route_downloadFiles }}" class="dropdown-item btn_download" href="javascript:void(0);" onclick="event.stopPropagation();">
                                    <i class="fa-solid fa-download me-2 text-primary"></i> Download
                                </a>
                            </div>
                        </div>

                        <div class="mt-3 mb-3">
                            @switch($extension)
                                @case('pdf')
                                    <i class="fa-solid fa-file-pdf text-danger" style="font-size: 3rem;"></i>
                                    @break
                                @case('doc')
                                @case('docx')
                                    <i class="fa-solid fa-file-word text-primary" style="font-size: 3rem;"></i>
                                    @break
                                @case('xls')
                                @case('xlsx')
                                @case('csv')
                                    <i class="fa-solid fa-file-excel text-success" style="font-size: 3rem;"></i>
                                    @break
                                @case('png')
                                @case('jpg')
                                @case('jpeg')
                                    <i class="fa-solid fa-file-image text-info" style="font-size: 3rem;"></i>
                                    @break
                                @default
                                    <i class="fa-solid fa-file-lines text-secondary" style="font-size: 3rem;"></i>
                            @endswitch
                        </div>

                        <h6 class="card-title fw-bold text-dark text-truncate mb-2" title="{{ $file['name'] }}">{{ $file['name'] }}</h6>
                        <div class="mb-2">
                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle">{{ $file['version_label'] ?? 'v1' }}</span>
                            @if($file['is_latest'] ?? false)
                                <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">Latest</span>
                            @endif
                        </div>
                        <p class="card-text text-muted fs-8 mb-0 font-mono">{{ $file['size'] }}</p>
                        <p class="card-text text-muted fs-9 font-mono mb-0">{{ $file['last_modified'] }}</p>

                        @if($hasVersions)
                            <div class="text-start mt-3 pt-2 border-top">
                                <span class="text-primary toggle-versions fs-8 fw-semibold"
                                      data-target=".version-row-{{ $index }}"
                                      style="cursor: pointer;"
                                      onclick="event.stopPropagation(); $(this).find('i').toggleClass('fa-chevron-right fa-chevron-down'); $($(this).data('target')).fadeToggle(150);">
                                    <i class="fa-solid fa-chevron-right me-1"></i> Lihat Versi Lain ({{ count($file['list_file_version']) - 1 }})
                                </span>
                            </div>

                            <div class="version-row-{{ $index }} mt-2 text-start" style="display: none;" onclick="event.stopPropagation();">
                                @foreach($file['list_file_version'] as $version)
                                    @if(($file['version_id'] ?? null) === ($version['version_id'] ?? null))
                                        @continue
                                    @endif
                                    @php
                                        $vDownloadUrl = route('ocr.storage.download', [
                                            'url' => create_url_downloadFileVersion($version['temporary_url'], $version['version_label']),
                                        ]);
                                    @endphp
                                    <div class="d-flex align-items-center justify-content-between bg-light rounded-2 p-2 mb-1 fs-8">
                                        <div class="d-flex align-items-center gap-2 min-w-0">
                                            <input class="form-check-input row-checkbox"
                                                   type="checkbox"
                                                   value="{{ create_url_downloadFileVersion($version['temporary_url'], $version['version_label']) }}">
                                            <span class="badge bg-secondary-subtle text-secondary">{{ $version['version_label'] }}</span>
                                            <span class="text-muted text-truncate font-mono">{{ $version['size'] }}</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-1">
                                            <button type="button"
                                                    class="btn btn-xs btn-light border btn_modal_view px-2 py-0"
                                                    data-embed-url="{{ $version['temporary_url'] }}"
                                                    data-download-url="{{ $vDownloadUrl }}"
                                                    data-name="{{ $file['name'] }}"
                                                    data-version="{{ $version['version_label'] }}"
                                                    data-size="{{ $version['size'] }}"
                                                    data-type="{{ strtoupper($extension) }}"
                                                    data-modified="{{ $version['last_modified'] }}"
                                                    title="Preview">
                                                <i class="fa-regular fa-eye"></i>
                                            </button>
                                            <a href="javascript:void(0);" data-download-url="{{ $vDownloadUrl }}" class="btn btn-xs btn-light border btn_download px-2 py-0" title="Download">
                                                <i class="fa-solid fa-download"></i>
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-center py-5 text-muted">
                <i class="fa-regular fa-folder-open fs-1 d-block mb-2"></i>
                Belum ada file dokumen di direktori {{ $business_unit }}.
            </div>
        @endforelse
    </div>
</div>
@else
<!-- TABLE VIEW CONTAINER -->
<div id="table-view-container">
    <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light" style="position: sticky; top: 0; z-index: 2;">
                <tr>
                    <th style="width: 40px;">
                        <input class="form-check-input" type="checkbox" id="check-all">
                    </th>
                    <th class="sortable-col cursor-pointer" data-sort-col="name" data-sort-dir="{{ $sortCol === 'name' ? $sortDir : 'DESC' }}">
                        Nama Dokumen <i class="fa-solid {{ $sortCol === 'name' ? ($sortDir === 'ASC' ? 'fa-sort-up text-primary' : 'fa-sort-down text-primary') : 'fa-sort text-muted' }} ms-1"></i>
                    </th>
                    <th>Versi</th>
                    <th class="sortable-col cursor-pointer" data-sort-col="extension" data-sort-dir="{{ $sortCol === 'extension' ? $sortDir : 'DESC' }}">
                        Tipe <i class="fa-solid {{ $sortCol === 'extension' ? ($sortDir === 'ASC' ? 'fa-sort-up text-primary' : 'fa-sort-down text-primary') : 'fa-sort text-muted' }} ms-1"></i>
                    </th>
                    <th class="sortable-col cursor-pointer" data-sort-col="size" data-sort-dir="{{ $sortCol === 'size' ? $sortDir : 'DESC' }}">
                        Ukuran <i class="fa-solid {{ $sortCol === 'size' ? ($sortDir === 'ASC' ? 'fa-sort-up text-primary' : 'fa-sort-down text-primary') : 'fa-sort text-muted' }} ms-1"></i>
                    </th>
                    <th class="sortable-col cursor-pointer" data-sort-col="last_modified" data-sort-dir="{{ $sortCol === 'last_modified' ? $sortDir : 'DESC' }}">
                        Terakhir Diubah <i class="fa-solid {{ $sortCol === 'last_modified' ? ($sortDir === 'ASC' ? 'fa-sort-up text-primary' : 'fa-sort-down text-primary') : 'fa-sort text-muted' }} ms-1"></i>
                    </th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data_files as $index => $file)
                    @php
                        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                        $url_route_downloadFiles = route('ocr.storage.download', [
                            'url' => create_url_downloadFileVersion($file['temporary_url'], $file['version_label'] ?? 'v1'),
                        ]);
                        $hasVersions = isset($file['list_file_version']) && count($file['list_file_version']) > 1;
                    @endphp
                    <tr class="btn_modal_view cursor-pointer"
                        data-embed-url="{{ $file['temporary_url'] }}"
                        data-download-url="{{ $url_route_downloadFiles }}"
                        data-name="{{ $file['name'] }}"
                        data-version="{{ $file['version_label'] ?? 'v1' }}"
                        data-size="{{ $file['size'] }}"
                        data-type="{{ strtoupper($extension) }}"
                        data-modified="{{ $file['last_modified'] }}">
                        <td onclick="event.stopPropagation();">
                            <input class="form-check-input row-checkbox parent-checkbox"
                                   data-child-target=".version-row-{{ $index }} .row-checkbox"
                                   type="checkbox"
                                   value="{{ create_url_downloadFileVersion($file['temporary_url'], $file['version_label'] ?? 'v1') }}">
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa-regular fa-file-lines text-primary"></i>
                                <span class="fw-semibold text-dark">{{ $file['name'] }}</span>
                            </div>
                            @if($hasVersions)
                                <div class="mt-1" onclick="event.stopPropagation();">
                                    <span class="text-primary toggle-versions fs-8"
                                          data-target=".version-row-{{ $index }}"
                                          style="cursor: pointer;"
                                          onclick="$(this).find('i').toggleClass('fa-chevron-right fa-chevron-down'); $($(this).data('target')).fadeToggle(150);">
                                        <i class="fa-solid fa-chevron-right me-1"></i> Lihat Versi Lain ({{ count($file['list_file_version']) - 1 }})
                                    </span>
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle">{{ $file['version_label'] ?? 'v1' }}</span>
                            @if($file['is_latest'] ?? false)
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Latest</span>
                            @endif
                        </td>
                        <td><span class="badge bg-light text-dark border font-mono">{{ strtoupper($extension) }}</span></td>
                        <td class="font-mono fs-8">{{ $file['size'] }}</td>
                        <td class="font-mono fs-8 text-muted">{{ $file['last_modified'] }}</td>
                        <td class="text-end" onclick="event.stopPropagation();">
                            <a href="javascript:void(0);" data-download-url="{{ $url_route_downloadFiles }}" class="btn btn-sm btn-light border btn_download">
                                <i class="fa-solid fa-download me-1 text-primary"></i> Download
                            </a>
                        </td>
                    </tr>
                    @if($hasVersions)
                        @foreach($file['list_file_version'] as $version)
                            @if(($file['version_id'] ?? null) === ($version['version_id'] ?? null))
                                @continue
                            @endif
                            @php
                                $vDownloadUrl = route('ocr.storage.download', [
                                    'url' => create_url_downloadFileVersion($version['temporary_url'], $version['version_label']),
                                ]);
                            @endphp
                            <tr class="version-row-{{ $index }} bg-light" style="display: none;">
                                <td>
                                    <input class="form-check-input row-checkbox"
                                           type="checkbox"
                                           value="{{ create_url_downloadFileVersion($version['temporary_url'], $version['version_label']) }}">
                                </td>
                                <td class="ps-4 text-muted fs-8">
                                    <i class="fa-solid fa-code-branch me-1"></i> {{ $file['name'] }}
                                </td>
                                <td><span class="badge bg-secondary-subtle text-secondary">{{ $version['version_label'] }}</span></td>
                                <td><span class="badge bg-light text-muted border font-mono">{{ strtoupper($extension) }}</span></td>
                                <td class="font-mono fs-8 text-muted">{{ $version['size'] }}</td>
                                <td class="font-mono fs-8 text-muted">{{ $version['last_modified'] }}</td>
                                <td class="text-end">
                                    <button type="button"
                                            class="btn btn-sm btn-light border btn_modal_view me-1"
                                            data-embed-url="{{ $version['temporary_url'] }}"
                                            data-download-url="{{ $vDownloadUrl }}"
                                            data-name="{{ $file['name'] }}"
                                            data-version="{{ $version['version_label'] }}"
                                            data-size="{{ $version['size'] }}"
                                            data-type="{{ strtoupper($extension) }}"
                                            data-modified="{{ $version['last_modified'] }}">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                    <a href="javascript:void(0);" data-download-url="{{ $vDownloadUrl }}" class="btn btn-sm btn-light border btn_download">
                                        <i class="fa-solid fa-download"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    @endif
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">Belum ada file dokumen di direktori {{ $business_unit }}.</td>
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

<script>
    $(function () {
        function toggleMakeZipBtn() {
            let count = $('.row-checkbox:checked').length;
            $('#selected-count').text(count);
            if (count > 0) {
                $('#btn-submit').removeClass('d-none');
            } else {
                $('#btn-submit').addClass('d-none');
            }
        }

        $('#check-all').off('change').on('change', function () {
            let checked = $(this).is(':checked');
            $('.row-checkbox:visible').prop('checked', checked);
            toggleMakeZipBtn();
        });

        $('.row-checkbox').off('change').on('change', function () {
            let totalCheckboxes = $('.row-checkbox:visible').length;
            let checkedCheckboxes = $('.row-checkbox:visible:checked').length;
            $('#check-all').prop('checked', totalCheckboxes === checkedCheckboxes && totalCheckboxes > 0);
            toggleMakeZipBtn();
        });

        function highlightJsonHtml(jsonObj) {
            let formatted = JSON.stringify(jsonObj, null, 2);
            let escaped = formatted
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
            return escaped.replace(/("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?)/g, function (match) {
                let cls = 'color: #f59e0b;'; // number
                if (/^"/.test(match)) {
                    cls = /:$/.test(match) ? 'color: #38bdf8; font-weight: 600;' : 'color: #86efac;';
                } else if (/true|false/.test(match)) {
                    cls = 'color: #c084fc;';
                } else if (/null/.test(match)) {
                    cls = 'color: #94a3b8;';
                }
                return '<span style="' + cls + '">' + match + '</span>';
            });
        }

        function buildOcrSummaryHtml(data) {
            let res = (data && Array.isArray(data.results) && data.results.length > 0) ? data.results[0] : null;
            if (!res) return '';

            let fields = {};
            (res.content || []).forEach(function (sec) {
                (sec.children || []).forEach(function (item) {
                    if (item && item.schema_id && item.value !== undefined && item.value !== '') {
                        fields[item.schema_id] = item.value;
                    }
                });
            });

            let docName = (res.document && res.document.file_name) ? res.document.file_name : (data.document_name || '-');
            let docUrl = (res.document && res.document.file) ? res.document.file : (data.url || '');
            let badges = [
                { label: 'Invoice ID', val: fields.invoice_id || '-' },
                { label: 'Order / PO', val: fields.order_id || '-' },
                { label: 'Vendor', val: fields.sender_name || '-' },
                { label: 'Total', val: fields.amount_total || '-' },
                { label: 'Dokumen', val: docName }
            ];

            let html = '<div class="row g-2">';
            badges.forEach(function (b) {
                let safeVal = $('<div>').text(String(b.val)).html();
                html += '<div class="col-6 col-md-4 col-lg"><div class="p-2 rounded-3" style="background: rgba(255,255,255,0.06); border: 1px solid rgba(148,163,184,0.2);">' +
                    '<div style="font-size: 10.5px; color: #94a3b8; text-transform: uppercase;">' + b.label + '</div>' +
                    '<div class="fw-semibold text-truncate font-mono" style="font-size: 12.5px; color: #f8fafc;" title="' + safeVal + '">' + safeVal + '</div>' +
                    '</div></div>';
            });
            html += '</div>';

            if (docUrl && docUrl !== 'https://dummy.url/file.pdf') {
                let safeUrl = $('<div>').text(docUrl).html();
                html += '<div class="mt-2 px-2 py-1 rounded-2 d-flex align-items-center justify-content-between gap-2" style="background: rgba(16,185,129,0.12); border: 1px solid rgba(16,185,129,0.3); font-size: 12px;">' +
                    '<span class="text-truncate font-mono" style="color: #86efac;"><i class="fa-solid fa-link me-1"></i> ' + safeUrl + '</span>' +
                    '<a href="' + safeUrl + '" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-success px-2 py-0 flex-shrink-0">Buka File</a>' +
                    '</div>';
            }

            return html;
        }

        $('.btn_modal_view').off('click').on('click', function () {
            let $el = $(this);
            let embedUrl = $el.data('embed-url');
            let downloadUrl = $el.data('download-url');
            let name = $el.data('name');
            let version = $el.data('version');
            let size = $el.data('size');
            let type = String($el.data('type') || '').toUpperCase();
            let modified = $el.data('modified');

            $('#modalPreviewLabel').text(name + ' (' + version + ')');
            $('#modalPreviewMeta').text(type + ' • ' + size + ' • ' + modified);
            $('#modalPreviewDownloadBtn').attr('href', downloadUrl);

            let $frame = $('#modalPreviewFrame');
            let $jsonBox = $('#modalPreviewJsonContainer');
            let $jsonPre = $('#modalJsonPre');
            let $jsonSummary = $('#modalJsonSummary');
            let $copyBtn = $('#modalCopyJsonBtn');

            if (type === 'JSON') {
                $frame.addClass('d-none').attr('src', 'about:blank');
                $jsonBox.removeClass('d-none');
                $jsonSummary.addClass('d-none').empty();
                $jsonPre.html('<span style="color:#94a3b8;"><i class="fas fa-spinner fa-spin me-1"></i> Memuat JSON...</span>');
                $copyBtn.removeClass('d-none').prop('disabled', true);

                fetch(embedUrl, { credentials: 'same-origin' })
                    .then(function (res) { return res.text(); })
                    .then(function (rawText) {
                        try {
                            let parsed = JSON.parse(rawText);
                            let pretty = JSON.stringify(parsed, null, 2);
                            let summaryHtml = buildOcrSummaryHtml(parsed);
                            if (summaryHtml) {
                                $jsonSummary.html(summaryHtml).removeClass('d-none');
                            }
                            $jsonPre.html(highlightJsonHtml(parsed));
                            $copyBtn.prop('disabled', false).off('click').on('click', function () {
                                navigator.clipboard.writeText(pretty).then(function () {
                                    toast_toggle('success', 'JSON berhasil disalin!');
                                });
                            });
                        } catch (e) {
                            $jsonPre.text(rawText);
                            $copyBtn.prop('disabled', false).off('click').on('click', function () {
                                navigator.clipboard.writeText(rawText).then(function () {
                                    toast_toggle('success', 'Teks berhasil disalin!');
                                });
                            });
                        }
                    })
                    .catch(function () {
                        $jsonPre.html('<span style="color:#f87171;">Gagal memuat isi JSON.</span>');
                    });
            } else {
                $jsonBox.addClass('d-none');
                $copyBtn.addClass('d-none');
                $frame.removeClass('d-none').attr('src', embedUrl);
            }

            let modal = new bootstrap.Modal(document.getElementById('modalPreviewDokumen'));
            modal.show();
        });

        $('#form-urls').off('submit').on('submit', function (e) {
            e.preventDefault();

            let listUrls = [];
            $('.row-checkbox:checked').each(function () {
                listUrls.push($(this).val());
            });

            if (listUrls.length === 0) {
                toast_toggle('error', 'Pilih minimal satu file!');
                return;
            }

            $('#temporary_urls_input').val(JSON.stringify(listUrls));

            let $form = $(this);
            let $btnSubmit = $('#btn-submit');
            let originalHtml = $btnSubmit.html();

            $btnSubmit.html('<i class="fas fa-spinner fa-spin me-1"></i> Memproses...').prop('disabled', true);

            $.ajax({
                url: $form.attr('action'),
                type: 'POST',
                data: $form.serialize(),
                xhrFields: { responseType: 'blob' },
                success: function (response, status, xhr) {
                    let filename = 'dokumen_ocr.zip';
                    let disposition = xhr.getResponseHeader('Content-Disposition');
                    if (disposition && disposition.indexOf('attachment') !== -1) {
                        let matches = /filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/.exec(disposition);
                        if (matches != null && matches[1]) {
                            filename = matches[1].replace(/['"]/g, '');
                        }
                    }

                    let blob = new Blob([response], { type: 'application/zip' });
                    let link = document.createElement('a');
                    link.href = window.URL.createObjectURL(blob);
                    link.download = filename;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    window.URL.revokeObjectURL(link.href);

                    $btnSubmit.html(originalHtml).prop('disabled', false);
                    toast_toggle('success', 'Download ZIP berhasil dimulai!');
                },
                error: function () {
                    $btnSubmit.html(originalHtml).prop('disabled', false);
                    toast_toggle('error', 'Gagal membuat file ZIP.');
                }
            });
        });

        $('.btn_download').off('click').on('click', function (e) {
            e.preventDefault();
            e.stopPropagation();

            let $btn = $(this);
            let downloadUrl = $btn.data('download-url');
            let originalHtml = $btn.html();

            $btn.html('<i class="fas fa-spinner fa-spin me-1"></i> Mengunduh...').addClass('disabled');
            window.location.href = downloadUrl;

            setTimeout(function () {
                $btn.html(originalHtml).removeClass('disabled');
            }, 1500);
        });
    });
</script>
