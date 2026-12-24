@extends('layouts.app')

@section('titlepage', 'OCR Webhook Logs')

@section('navigasi')
<li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Webhook Logs</li>
@endsection

@section('content')
<section class="project-header p-4 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="rounded-3 d-flex align-items-center justify-content-center text-white bg-success shadow-xs" style="width: 48px; height: 48px;">
            <i class="fa-solid fa-wave-square fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h4 fw-extrabold mb-0 text-dark">OCR Webhook Logs</h1>
            <span class="text-muted fs-7">Riwayat lengkap request masuk, header, payload, dan hasil proses (PostgreSQL <code>ocr_webhook_logs</code>)</span>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <button class="btn btn-light border px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2" type="button" id="btnRefreshLogs">
            <i class="fa-solid fa-rotate"></i> Refresh
        </button>

        <div class="dropdown">
            <button class="btn btn-primary dropdown-toggle px-3 py-2 fw-semibold rounded-3 d-flex align-items-center gap-2 shadow-xs"
                type="button" id="logFilterDropdown" data-bs-toggle="dropdown" aria-expanded="false" data-bs-auto-close="outside">
                <i class="fa-solid fa-filter"></i> Filter
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow-lg border p-3 w-px-300" aria-labelledby="logFilterDropdown">
                <form id="logFilterForm">
                    <div class="mb-2">
                        <label for="logSearch" class="form-label fs-8 fw-semibold">Pencarian</label>
                        <input type="text" class="form-control form-control-sm" id="logSearch" name="search" placeholder="Transaction ID, file, IP, pesan...">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label for="logStatus" class="form-label fs-8 fw-semibold">Status</label>
                            <select class="form-select form-select-sm" id="logStatus" name="status">
                                <option value="">Semua</option>
                                <option value="Received">Received</option>
                                <option value="Processing">Processing</option>
                                <option value="Responded">Responded</option>
                                <option value="Completed">Completed</option>
                                <option value="Failed">Failed</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="logExecType" class="form-label fs-8 fw-semibold">Eksekusi</label>
                            <select class="form-select form-select-sm" id="logExecType" name="execution_type">
                                <option value="">Semua</option>
                                <option value="Synchronous">Synchronous</option>
                                <option value="Asynchronous">Asynchronous</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label for="logSourceType" class="form-label fs-8 fw-semibold">Business Unit</label>
                        <input type="text" class="form-control form-control-sm" id="logSourceType" name="source_type" placeholder="Contoh: ULI, JTI">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label for="logStartDate" class="form-label fs-8 fw-semibold">Tgl Mulai</label>
                            <input type="date" class="form-control form-control-sm" id="logStartDate" name="startDate">
                        </div>
                        <div class="col-6">
                            <label for="logEndDate" class="form-label fs-8 fw-semibold">Tgl Akhir</label>
                            <input type="date" class="form-control form-control-sm" id="logEndDate" name="endDate">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="logLimit" class="form-label fs-8 fw-semibold">Baris per halaman</label>
                        <select class="form-select form-select-sm" id="logLimit" name="limit">
                            <option value="10">10</option>
                            <option value="25" selected>25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">Terapkan</button>
                        <button type="button" id="btnResetLogFilter" class="btn btn-light border btn-sm w-100">Reset</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4 bg-main">
    <div class="card border rounded-4 shadow-xs bg-white">
        <div class="card-body p-4" id="logs-table-container" style="position: relative; min-height: 320px;">
            <div id="load_logs_async">
                <!-- Async content loaded via AJAX -->
            </div>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div class="modal fade" id="modalLogDetail" tabindex="-1" aria-labelledby="modalLogDetailLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white">
                <div>
                    <h6 class="modal-title fw-bold mb-0" id="modalLogDetailLabel">Detail Webhook Log</h6>
                    <small class="text-white-50 font-mono" id="modalLogDetailMeta"></small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" id="btnCopyActiveLogJson" class="btn btn-sm btn-outline-light" disabled>
                        <i class="fa-regular fa-copy me-1"></i> Copy JSON
                    </button>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body p-3" style="background: #0f172a; color: #e2e8f0; max-height: 75vh;">
                <div id="modalLogDetailSummary" class="mb-3"></div>
                <ul class="nav nav-pills nav-fill gap-1 mb-3" id="logDetailTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active py-1 fs-8" data-bs-toggle="pill" data-bs-target="#tabRequestPayload" type="button">Request Payload</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-1 fs-8" data-bs-toggle="pill" data-bs-target="#tabHeaders" type="button">Headers & Sender</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-1 fs-8" data-bs-toggle="pill" data-bs-target="#tabTransformed" type="button">Transformed Result</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-1 fs-8" data-bs-toggle="pill" data-bs-target="#tabLocalFileJson" type="button">Isi File JSON</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-1 fs-8" data-bs-toggle="pill" data-bs-target="#tabResponseError" type="button">Response / Error</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-1 fs-8" data-bs-toggle="pill" data-bs-target="#tabRawBody" type="button">Raw Body</button>
                    </li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tabRequestPayload">
                        <pre id="preRequestPayload" class="p-3 rounded-3 font-mono mb-0" style="background:#020617; font-size:12px; white-space:pre-wrap; word-break:break-word;"></pre>
                    </div>
                    <div class="tab-pane fade" id="tabHeaders">
                        <pre id="preHeaders" class="p-3 rounded-3 font-mono mb-0" style="background:#020617; font-size:12px; white-space:pre-wrap; word-break:break-word;"></pre>
                    </div>
                    <div class="tab-pane fade" id="tabTransformed">
                        <pre id="preTransformed" class="p-3 rounded-3 font-mono mb-0" style="background:#020617; font-size:12px; white-space:pre-wrap; word-break:break-word;"></pre>
                    </div>
                    <div class="tab-pane fade" id="tabLocalFileJson">
                        <div id="localFileStatusBanner" class="mb-2"></div>
                        <pre id="preLocalFileJson" class="p-3 rounded-3 font-mono mb-0" style="background:#020617; font-size:12px; white-space:pre-wrap; word-break:break-word;"></pre>
                    </div>
                    <div class="tab-pane fade" id="tabResponseError">
                        <pre id="preResponseError" class="p-3 rounded-3 font-mono mb-0" style="background:#020617; font-size:12px; white-space:pre-wrap; word-break:break-word;"></pre>
                    </div>
                    <div class="tab-pane fade" id="tabRawBody">
                        <pre id="preRawBody" class="p-3 rounded-3 font-mono mb-0" style="background:#020617; font-size:12px; white-space:pre-wrap; word-break:break-word;"></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        const asyncUrl = @json(route('ocr.logs.index_async'));
        const detailBaseUrl = @json(url('/ocr/logs'));

        function loadLogs(page = 1) {
            if ($('#logsOverlay').length === 0) {
                $('#logs-table-container').append(
                    '<div id="logsOverlay" class="load_async_overlay">' +
                    '<i class="fas fa-spinner fa-spin"></i>' +
                    '<span>Memuat data log PostgreSQL...</span>' +
                    '</div>'
                );
            }
            $('#logsOverlay').show();

            $.ajax({
                url: asyncUrl,
                type: 'GET',
                data: {
                    search: $('#logSearch').val() || '',
                    status: $('#logStatus').val() || '',
                    execution_type: $('#logExecType').val() || '',
                    source_type: $('#logSourceType').val() || '',
                    startDate: $('#logStartDate').val() || '',
                    endDate: $('#logEndDate').val() || '',
                    limit: $('#logLimit').val() || 25,
                    page: page
                },
                success: function (html) {
                    $('#load_logs_async').html(html);
                },
                error: function () {
                    $('#load_logs_async').html('<div class="alert alert-danger m-3">Gagal memuat data log.</div>');
                },
                complete: function () {
                    $('#logsOverlay').hide();
                }
            });
        }

        function formatJson(obj) {
            if (obj === null || obj === undefined || obj === '') {
                return '(kosong)';
            }
            try {
                return JSON.stringify(obj, null, 2);
            } catch (e) {
                return String(obj);
            }
        }

        $('#logFilterForm').on('submit', function (e) {
            e.preventDefault();
            loadLogs(1);
            const dropdownEl = document.getElementById('logFilterDropdown');
            if (dropdownEl) {
                const instance = bootstrap.Dropdown.getOrCreateInstance(dropdownEl);
                if (instance) instance.hide();
            }
        });

        $('#btnResetLogFilter').on('click', function () {
            $('#logFilterForm')[0].reset();
            loadLogs(1);
            const dropdownEl = document.getElementById('logFilterDropdown');
            if (dropdownEl) {
                const instance = bootstrap.Dropdown.getOrCreateInstance(dropdownEl);
                if (instance) instance.hide();
            }
        });

        $('#btnRefreshLogs').on('click', function () {
            loadLogs(1);
        });

        $(document).on('click', '.logs-pagination-link', function (e) {
            e.preventDefault();
            if ($(this).parent().hasClass('disabled') || $(this).parent().hasClass('active')) return;
            loadLogs($(this).data('page'));
        });

        function copyTextToClipboard(text, label) {
            if (!text || text === '(kosong)' || text === 'Memuat...') {
                toast_toggle('warning', 'Tidak ada data JSON untuk disalin.');
                return;
            }

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(function () {
                    toast_toggle('success', label + ' berhasil disalin!');
                }).catch(function () {
                    fallbackCopy(text, label);
                });
            } else {
                fallbackCopy(text, label);
            }
        }

        function fallbackCopy(text, label) {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.focus();
            textarea.select();
            try {
                document.execCommand('copy');
                toast_toggle('success', label + ' berhasil disalin!');
            } catch (e) {
                toast_toggle('error', 'Gagal menyalin ke clipboard.');
            }
            document.body.removeChild(textarea);
        }

        $('#btnCopyActiveLogJson').on('click', function () {
            const $activeTabBtn = $('#logDetailTabs .nav-link.active');
            const tabLabel = $activeTabBtn.text().trim() || 'JSON';
            const targetSelector = $activeTabBtn.attr('data-bs-target');
            const text = $(targetSelector).find('pre').text();
            copyTextToClipboard(text, tabLabel);
        });

        $(document).on('click', '.btn-view-log-detail', function () {
            const id = $(this).data('id');
            $('#modalLogDetailLabel').text('Detail Webhook Log #' + id);
            $('#modalLogDetailMeta').text('Memuat...');
            $('#modalLogDetailSummary').empty();
            $('#btnCopyActiveLogJson').prop('disabled', true);
            $('#localFileStatusBanner').empty();
            $('#preRequestPayload, #preHeaders, #preTransformed, #preLocalFileJson, #preResponseError, #preRawBody').text('Memuat...');

            const modal = new bootstrap.Modal(document.getElementById('modalLogDetail'));
            modal.show();

            $.getJSON(detailBaseUrl + '/' + id)
                .done(function (res) {
                    const d = res.data || {};
                    $('#btnCopyActiveLogJson').prop('disabled', false);
                    $('#modalLogDetailMeta').text(
                        (d.execution_type || '-') + ' • ' + (d.source_type || '-') + ' • HTTP ' + (d.http_status || '-') + ' • ' + (d.execution_time_seconds ?? '-') + 's'
                    );

                    const esc = (v) => $('<div>').text(v ?? '-').html();
                    $('#modalLogDetailSummary').html(
                        '<div class="row g-2">' +
                        '<div class="col-md-4"><div class="p-2 rounded-3" style="background:rgba(255,255,255,0.06);"><div style="font-size:10px;color:#94a3b8;">TRANSACTION ID</div><div class="font-mono fs-8 text-truncate">' + esc(d.transaction_id) + '</div></div></div>' +
                        '<div class="col-md-4"><div class="p-2 rounded-3" style="background:rgba(255,255,255,0.06);"><div style="font-size:10px;color:#94a3b8;">ENDPOINT & IP</div><div class="font-mono fs-8 text-truncate">' + esc((d.http_method || '') + ' ' + (d.request_url || '-')) + ' (' + esc(d.client_ip) + ')</div></div></div>' +
                        '<div class="col-md-4"><div class="p-2 rounded-3" style="background:rgba(255,255,255,0.06);"><div style="font-size:10px;color:#94a3b8;">FILE & STATUS</div><div class="font-mono fs-8 text-truncate">' + esc(d.document_file_name || '-') + ' • ' + esc(d.status) + '</div></div></div>' +
                        '</div>'
                    );

                    $('#preRequestPayload').text(formatJson(d.request_payload));
                    $('#preHeaders').text(formatJson({
                        headers: d.request_headers,
                        query_params: d.query_params,
                        sender: d.sender_json,
                        user_agent: d.user_agent
                    }));
                    $('#preTransformed').text(formatJson(d.transformed_payload));
                    if (d.local_file_exists) {
                        $('#localFileStatusBanner').html(
                            '<div class="px-2 py-1 rounded-2 fs-8 font-mono" style="background:rgba(16,185,129,0.12);border:1px solid rgba(16,185,129,0.3);color:#86efac;">' +
                            '<i class="fa-solid fa-file-circle-check me-1"></i> File ditemukan di storage lokal: ' + esc(d.local_file_path) +
                            '</div>'
                        );
                        $('#preLocalFileJson').text(formatJson(d.local_file_content));
                    } else if (d.document_file_name) {
                        $('#localFileStatusBanner').html(
                            '<div class="px-2 py-1 rounded-2 fs-8 font-mono" style="background:rgba(245,158,11,0.12);border:1px solid rgba(245,158,11,0.3);color:#fcd34d;">' +
                            '<i class="fa-solid fa-triangle-exclamation me-1"></i> File tidak ditemukan di storage lokal (' + esc(d.local_file_path || d.document_file_name) + '), menampilkan transformed_payload dari DB.' +
                            '</div>'
                        );
                        $('#preLocalFileJson').text(formatJson(d.transformed_payload));
                    } else {
                        $('#localFileStatusBanner').empty();
                        $('#preLocalFileJson').text('(tidak ada file JSON terkait transaksi ini)');
                    }
                    $('#preResponseError').text(formatJson({
                        http_status: d.http_status,
                        status: d.status,
                        response_message: d.response_message,
                        response_payload: d.response_payload,
                        error_trace: d.error_trace
                    }));
                    $('#preRawBody').text(d.raw_body || '(kosong)');
                })
                .fail(function () {
                    $('#preRequestPayload').text('Gagal memuat detail log.');
                });
        });

        loadLogs(1);
    });
</script>
@endpush
