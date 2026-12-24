@if($errorMessage)
    <div class="alert alert-danger d-flex align-items-center gap-2 mb-0">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span>{{ $errorMessage }}</span>
    </div>
@else
    <!-- Summary Stats -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="p-3 rounded-3 border bg-light">
                <span class="text-muted fs-9 text-uppercase fw-semibold d-block">Total Transaksi</span>
                <span class="fs-5 fw-extrabold text-dark font-mono">{{ number_format($stats['total']) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="p-3 rounded-3 border bg-success-subtle border-success-subtle">
                <span class="text-success fs-9 text-uppercase fw-semibold d-block">Success</span>
                <span class="fs-5 fw-extrabold text-success font-mono">{{ number_format($stats['success']) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="p-3 rounded-3 border bg-danger-subtle border-danger-subtle">
                <span class="text-danger fs-9 text-uppercase fw-semibold d-block">Failed</span>
                <span class="fs-5 fw-extrabold text-danger font-mono">{{ number_format($stats['failed']) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="p-3 rounded-3 border bg-secondary-subtle border-secondary-subtle">
                <span class="text-secondary fs-9 text-uppercase fw-semibold d-block">Deleted (Soft)</span>
                <span class="fs-5 fw-extrabold text-secondary font-mono">{{ number_format($stats['trashed']) }}</span>
            </div>
        </div>
    </div>

    <div class="table-responsive" style="max-height: 520px; overflow-y: auto;">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light" style="position: sticky; top: 0; z-index: 2;">
                <tr>
                    <th>ID</th>
                    <th>Waktu &amp; Durasi</th>
                    <th>Transaction / BU</th>
                    <th>Eksekusi</th>
                    <th>Status &amp; HTTP</th>
                    <th>File / Pesan</th>
                    <th>Deleted</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    @php
                        $isTrashed = (bool) ($log['is_trashed'] ?? false);
                        $statusBadge = match($log['status'] ?? '') {
                            'Completed', 'Responded' => 'bg-success-subtle text-success border-success-subtle',
                            'Failed' => 'bg-danger-subtle text-danger border-danger-subtle',
                            'Processing' => 'bg-warning-subtle text-warning border-warning-subtle',
                            default => 'bg-info-subtle text-info border-info-subtle',
                        };
                    @endphp
                    <tr class="{{ $isTrashed ? 'opacity-60 bg-slate-50 dark:bg-slate-800/20' : '' }}" @if($isTrashed) style="opacity: 0.6; background-color: #f8fafc;" @endif>
                        <td class="font-mono fs-8 fw-semibold text-muted">#{{ $log['id'] }}</td>
                        <td class="font-mono fs-8">
                            <div class="text-dark">{{ $log['received_at'] ? $log['received_at']->format('Y-m-d H:i:s') : '-' }}</div>
                            <small class="text-muted">{{ $log['execution_time_seconds'] !== null ? number_format((float) $log['execution_time_seconds'], 4) . 's' : '-' }}</small>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-1 mb-1">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $log['source_type'] }}</span>
                                @if(!empty($log['client_ip']))
                                    <span class="text-muted font-mono fs-9">{{ $log['client_ip'] }}</span>
                                @endif
                            </div>
                            <div class="font-mono fs-9 text-muted text-truncate" style="max-width: 190px;" title="{{ $log['transaction_id'] }}">
                                {{ $log['transaction_id'] ?? '-' }}
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ ($log['row_count'] ?? 1) > 1 ? 'bg-info-subtle text-info border border-info-subtle' : 'bg-light text-dark border' }}">
                                {{ $log['execution_label'] }}
                            </span>
                            @if(($log['row_count'] ?? 1) > 1)
                                <small class="text-muted d-block fs-9 mt-1">{{ $log['row_count'] }} log digabung</small>
                            @endif
                        </td>
                        <td>
                            <span class="badge border {{ $statusBadge }}">{{ $log['status'] }}</span>
                            @if(!empty($log['http_status']))
                                <span class="badge bg-light text-dark border font-mono ms-1">{{ $log['http_status'] }}</span>
                            @endif
                        </td>
                        <td style="max-width: 240px;">
                            @if(!empty($log['document_file_name']))
                                <div class="fw-semibold text-dark font-mono fs-8 text-truncate" title="{{ $log['document_file_name'] }}">
                                    <i class="fa-regular fa-file-code text-primary me-1"></i>{{ $log['document_file_name'] }}
                                </div>
                            @endif
                            <div class="text-muted fs-8 text-truncate" title="{{ $log['response_message'] }}">
                                {{ $log['response_message'] ?? '-' }}
                            </div>
                        </td>
                        <td>
                            @if($isTrashed)
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Deleted</span>
                            @else
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-light border btn-view-log-detail me-1" data-id="{{ $log['id'] }}" title="Lihat Detail JSON">
                                <i class="fa-regular fa-eye text-primary"></i>
                            </button>
                            @if($isTrashed)
                                <form action="{{ route('ocr.logs.restore', ['id' => $log['id']]) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-success" title="Restore Transaksi Log">
                                        <i class="fa-solid fa-rotate-left"></i>
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('ocr.logs.destroy', ['id' => $log['id']]) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus (soft delete) seluruh log untuk transaksi #{{ $log['id'] }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Soft Delete Transaksi Log">
                                        <i class="fa-regular fa-trash-can"></i>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="fa-solid fa-wave-square fs-2 d-block mb-2"></i>
                            Belum ada data pada tabel <code>ocr_webhook_logs</code>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs && $logs->lastPage() > 1)
        <div class="d-flex flex-wrap justify-content-between align-items-center mt-4 gap-2">
            <small class="text-muted">
                Menampilkan {{ $logs->firstItem() }}–{{ $logs->lastItem() }} dari {{ $logs->total() }} transaksi
            </small>
            <nav aria-label="Logs pagination">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item {{ $logs->onFirstPage() ? 'disabled' : '' }}">
                        <a class="page-link logs-pagination-link" href="#" data-page="{{ $logs->currentPage() - 1 }}">Previous</a>
                    </li>
                    @for ($i = max(1, $logs->currentPage() - 2); $i <= min($logs->lastPage(), $logs->currentPage() + 2); $i++)
                        <li class="page-item {{ $logs->currentPage() == $i ? 'active' : '' }}">
                            <a class="page-link logs-pagination-link" href="#" data-page="{{ $i }}">{{ $i }}</a>
                        </li>
                    @endfor
                    <li class="page-item {{ $logs->currentPage() == $logs->lastPage() ? 'disabled' : '' }}">
                        <a class="page-link logs-pagination-link" href="#" data-page="{{ $logs->currentPage() + 1 }}">Next</a>
                    </li>
                </ul>
            </nav>
        </div>
    @endif
@endif
