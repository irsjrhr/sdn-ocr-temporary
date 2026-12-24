<?php

namespace App\Http\Controllers;

use App\Models\WebhookLog;
use App\Services\LocalOcrStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class OcrWebhookLogController extends Controller
{
    /**
     * Halaman utama modul Log Webhook OCR.
     * Route: GET /ocr/logs
     */
    public function index(): View
    {
        return view('ocr.logs.index');
    }

    /**
     * Memuat tabel Log Webhook OCR secara asynchronous, di-grouping per transaction_id
     * (menggabungkan baris Synchronous & Asynchronous menjadi 1 baris transaksi).
     * Route: GET /ocr/logs/async
     */
    public function index_async(Request $request): View
    {
        $errorMessage = null;
        $logs = null;
        $stats = [
            'total' => 0,
            'success' => 0,
            'failed' => 0,
            'trashed' => 0,
        ];

        try {
            $allRows = WebhookLog::withTrashed()
                ->orderByDesc('id')
                ->get();

            $grouped = $this->groupByTransaction($allRows);

            // Hitung statistik berdasarkan transaksi ter-group
            $stats['total'] = $grouped->count();
            $stats['success'] = $grouped->whereIn('status', ['Completed', 'Responded'])->count();
            $stats['failed'] = $grouped->where('status', 'Failed')->count();
            $stats['trashed'] = $grouped->where('is_trashed', true)->count();

            // Terapkan filter
            $search = strtolower(trim((string) $request->query('search', '')));
            $status = trim((string) $request->query('status', ''));
            $executionType = trim((string) $request->query('execution_type', ''));
            $sourceType = strtolower(trim((string) $request->query('source_type', '')));
            $startDate = trim((string) $request->query('startDate', ''));
            $endDate = trim((string) $request->query('endDate', ''));

            $filtered = $grouped->filter(function (array $item) use ($search, $status, $executionType, $sourceType, $startDate, $endDate) {
                if ($search !== '') {
                    $haystack = strtolower(implode(' ', [
                        (string) ($item['transaction_id'] ?? ''),
                        (string) ($item['source_type'] ?? ''),
                        (string) ($item['document_file_name'] ?? ''),
                        (string) ($item['client_ip'] ?? ''),
                        (string) ($item['response_message'] ?? ''),
                    ]));
                    if (! str_contains($haystack, $search)) {
                        return false;
                    }
                }

                if ($status !== '' && ($item['status'] ?? '') !== $status) {
                    return false;
                }

                if ($executionType !== '' && ! in_array($executionType, $item['execution_types'] ?? [], true)) {
                    return false;
                }

                if ($sourceType !== '' && ! str_contains(strtolower((string) ($item['source_type'] ?? '')), $sourceType)) {
                    return false;
                }

                if ($startDate !== '' && $item['received_at']) {
                    if ($item['received_at']->format('Y-m-d') < $startDate) {
                        return false;
                    }
                }

                if ($endDate !== '' && $item['received_at']) {
                    if ($item['received_at']->format('Y-m-d') > $endDate) {
                        return false;
                    }
                }

                return true;
            })->values();

            $limit = (int) $request->query('limit', 25);
            if ($limit < 5 || $limit > 200) {
                $limit = 25;
            }

            $page = max(1, (int) $request->query('page', 1));
            $items = $filtered->slice(($page - 1) * $limit, $limit)->values();

            $logs = new LengthAwarePaginator(
                $items,
                $filtered->count(),
                $limit,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } catch (Throwable $e) {
            Log::error('Gagal membaca ocr_webhook_logs: ' . $e->getMessage());
            $errorMessage = 'Gagal memuat data dari PostgreSQL (pgsql_ocr): ' . $e->getMessage();
        }

        return view('ocr.logs.index_async', compact('logs', 'stats', 'errorMessage'));
    }

    /**
     * Detail JSON gabungan (Synchronous + Asynchronous) untuk 1 transaction_id.
     * Route: GET /ocr/logs/{id}
     */
    public function show(int $id): JsonResponse
    {
        try {
            $primary = WebhookLog::withTrashed()->findOrFail($id);

            $rows = ! empty($primary->transaction_id)
                ? WebhookLog::withTrashed()
                    ->where('transaction_id', $primary->transaction_id)
                    ->orderBy('id')
                    ->get()
                : collect([$primary]);

            $syncRow = $rows->firstWhere('execution_type', 'Synchronous') ?? $rows->first();
            $asyncRow = $rows->firstWhere('execution_type', 'Asynchronous');

            $resolvedSourceType = ($syncRow->source_type && $syncRow->source_type !== 'unknown')
                ? $syncRow->source_type
                : ($asyncRow->source_type ?? $syncRow->source_type ?? 'unknown');
            $docFileName = $asyncRow->document_file_name ?? $syncRow->document_file_name;

            $localFileExists = false;
            $localFileRelativePath = null;
            $localFileContent = null;

            if (! empty($docFileName) && ! empty($resolvedSourceType) && $resolvedSourceType !== 'unknown') {
                $localFileRelativePath = $resolvedSourceType . '/' . $docFileName;
                $resolvedPath = LocalOcrStorageService::resolveLocalFilePath($localFileRelativePath);
                if ($resolvedPath && File::exists($resolvedPath)) {
                    $localFileExists = true;
                    $rawFile = File::get($resolvedPath);
                    $decodedFile = json_decode($rawFile, true);
                    $localFileContent = json_last_error() === JSON_ERROR_NONE ? $decodedFile : $rawFile;
                }
            }

            $merged = [
                'id' => $primary->id,
                'log_ids' => $rows->pluck('id')->values()->all(),
                'transaction_id' => $primary->transaction_id,
                'execution_type' => $rows->pluck('execution_type')->unique()->implode(' + '),
                'source_type' => $resolvedSourceType,
                'include_pdf' => $syncRow->include_pdf ?? $asyncRow->include_pdf ?? false,
                'http_method' => $syncRow->http_method,
                'request_url' => $syncRow->request_url,
                'client_ip' => $syncRow->client_ip,
                'user_agent' => $syncRow->user_agent,
                'sender_json' => $syncRow->sender_json,
                'request_headers' => $syncRow->request_headers,
                'query_params' => $syncRow->query_params,
                'raw_body' => $syncRow->raw_body,
                'request_payload' => $syncRow->request_payload,
                'document_file_name' => $docFileName,
                'document_version' => $asyncRow->document_version ?? $syncRow->document_version,
                'document_file_url' => $asyncRow->document_file_url ?? $syncRow->document_file_url,
                'transformed_payload' => $asyncRow->transformed_payload ?? $syncRow->transformed_payload,
                'local_file_exists' => $localFileExists,
                'local_file_path' => $localFileRelativePath,
                'local_file_content' => $localFileContent,
                'status' => $this->resolveGroupStatus($rows),
                'http_status' => $syncRow->http_status ?? $asyncRow->http_status,
                'response_message' => $asyncRow->response_message ?? $syncRow->response_message,
                'response_payload' => $syncRow->response_payload ?? $asyncRow->response_payload,
                'error_trace' => $asyncRow->error_trace ?? $syncRow->error_trace,
                'execution_time_seconds' => $asyncRow->execution_time_seconds ?? $syncRow->execution_time_seconds,
                'received_at' => $syncRow->received_at ?? $asyncRow->received_at,
                'responded_at' => $asyncRow->responded_at ?? $syncRow->responded_at,
            ];

            return response()->json([
                'status' => 'ok',
                'data' => $merged,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Log tidak ditemukan: ' . $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Soft delete seluruh baris yang berbagi transaction_id yang sama.
     * Route: DELETE /ocr/logs/{id}
     */
    public function destroy(int $id): RedirectResponse
    {
        try {
            $log = WebhookLog::findOrFail($id);

            if (! empty($log->transaction_id)) {
                WebhookLog::where('transaction_id', $log->transaction_id)
                    ->get()
                    ->each(fn (WebhookLog $row) => $row->delete());
            } else {
                $log->delete();
            }

            return redirect()->back()->with('success', "Log transaksi #{$id} berhasil dihapus (soft delete).");
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            return redirect()->back()->with('error', 'Gagal menghapus log: ' . $e->getMessage());
        }
    }

    /**
     * Restore seluruh baris yang berbagi transaction_id yang sama.
     * Route: POST /ocr/logs/{id}/restore
     */
    public function restore(int $id): RedirectResponse
    {
        try {
            $log = WebhookLog::withTrashed()->findOrFail($id);

            if (! empty($log->transaction_id)) {
                WebhookLog::withTrashed()
                    ->where('transaction_id', $log->transaction_id)
                    ->get()
                    ->each(fn (WebhookLog $row) => $row->restore());
            } else {
                $log->restore();
            }

            return redirect()->back()->with('success', "Log transaksi #{$id} berhasil dipulihkan.");
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            return redirect()->back()->with('error', 'Gagal memulihkan log: ' . $e->getMessage());
        }
    }

    /**
     * Mengelompokkan baris log berdasarkan transaction_id.
     */
    private function groupByTransaction(Collection $rows): Collection
    {
        return $rows
            ->groupBy(fn (WebhookLog $row) => ! empty($row->transaction_id) ? $row->transaction_id : 'single-' . $row->id)
            ->map(function (Collection $group) {
                $ordered = $group->sortBy('id')->values();
                $syncRow = $ordered->firstWhere('execution_type', 'Synchronous') ?? $ordered->first();
                $asyncRow = $ordered->firstWhere('execution_type', 'Asynchronous');
                $latestRow = $ordered->last();

                $executionTypes = $ordered->pluck('execution_type')->filter()->unique()->values()->all();
                $allTrashed = $ordered->every(fn (WebhookLog $r) => $r->trashed());

                return [
                    'id' => $latestRow->id,
                    'row_count' => $ordered->count(),
                    'transaction_id' => $syncRow->transaction_id ?? $latestRow->transaction_id,
                    'source_type' => ($syncRow->source_type && $syncRow->source_type !== 'unknown')
                        ? $syncRow->source_type
                        : ($asyncRow->source_type ?? $syncRow->source_type ?? 'unknown'),
                    'client_ip' => $syncRow->client_ip,
                    'execution_types' => $executionTypes,
                    'execution_label' => count($executionTypes) > 1 ? 'Sync + Async' : ($executionTypes[0] ?? '-'),
                    'status' => $this->resolveGroupStatus($ordered),
                    'http_status' => $syncRow->http_status ?? $asyncRow->http_status,
                    'document_file_name' => $asyncRow->document_file_name ?? $syncRow->document_file_name,
                    'response_message' => ($ordered->firstWhere('status', 'Failed')->response_message ?? null)
                        ?? ($asyncRow->response_message ?? null)
                        ?? $syncRow->response_message,
                    'execution_time_seconds' => $asyncRow->execution_time_seconds ?? $syncRow->execution_time_seconds,
                    'received_at' => $syncRow->received_at ?? $latestRow->received_at,
                    'is_trashed' => $allTrashed,
                ];
            })
            ->sortByDesc('id')
            ->values();
    }

    private function resolveGroupStatus(Collection $rows): string
    {
        if ($rows->contains(fn (WebhookLog $r) => $r->status === 'Failed')) {
            return 'Failed';
        }
        if ($rows->contains(fn (WebhookLog $r) => $r->status === 'Completed')) {
            return 'Completed';
        }
        if ($rows->contains(fn (WebhookLog $r) => $r->status === 'Processing')) {
            return 'Processing';
        }
        if ($rows->contains(fn (WebhookLog $r) => $r->status === 'Responded')) {
            return 'Responded';
        }

        return (string) ($rows->last()->status ?? 'Received');
    }
}
