<?php

namespace App\Http\Controllers;

use App\Models\WebhookLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
     * Memuat tabel Log Webhook OCR secara asynchronous (termasuk soft-deleted).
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
            $query = WebhookLog::withTrashed();

            $search = trim((string) $request->query('search', ''));
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('transaction_id', 'ilike', "%{$search}%")
                        ->orWhere('source_type', 'ilike', "%{$search}%")
                        ->orWhere('document_file_name', 'ilike', "%{$search}%")
                        ->orWhere('client_ip', 'ilike', "%{$search}%")
                        ->orWhere('response_message', 'ilike', "%{$search}%");
                });
            }

            $status = trim((string) $request->query('status', ''));
            if ($status !== '') {
                $query->where('status', $status);
            }

            $executionType = trim((string) $request->query('execution_type', ''));
            if ($executionType !== '') {
                $query->where('execution_type', $executionType);
            }

            $sourceType = trim((string) $request->query('source_type', ''));
            if ($sourceType !== '') {
                $query->where('source_type', 'ilike', "%{$sourceType}%");
            }

            $startDate = trim((string) $request->query('startDate', ''));
            if ($startDate !== '') {
                $query->where('received_at', '>=', $startDate . ' 00:00:00');
            }

            $endDate = trim((string) $request->query('endDate', ''));
            if ($endDate !== '') {
                $query->where('received_at', '<=', $endDate . ' 23:59:59');
            }

            $limit = (int) $request->query('limit', 25);
            if ($limit < 5 || $limit > 200) {
                $limit = 25;
            }

            $logs = $query->orderByDesc('id')->paginate($limit)->withQueryString();

            $stats['total'] = WebhookLog::withTrashed()->count();
            $stats['success'] = WebhookLog::withTrashed()->whereIn('status', ['Responded', 'Completed'])->count();
            $stats['failed'] = WebhookLog::withTrashed()->where('status', 'Failed')->count();
            $stats['trashed'] = WebhookLog::onlyTrashed()->count();
        } catch (Throwable $e) {
            Log::error('Gagal membaca ocr_webhook_logs: ' . $e->getMessage());
            $errorMessage = 'Gagal memuat data dari PostgreSQL (pgsql_ocr): ' . $e->getMessage();
        }

        return view('ocr.logs.index_async', compact('logs', 'stats', 'errorMessage'));
    }

    /**
     * Detail JSON lengkap satu baris log untuk modal viewer.
     * Route: GET /ocr/logs/{id}
     */
    public function show(int $id): JsonResponse
    {
        try {
            $log = WebhookLog::withTrashed()->findOrFail($id);

            return response()->json([
                'status' => 'ok',
                'data' => $log,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Log tidak ditemukan: ' . $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Soft delete satu baris log.
     * Route: DELETE /ocr/logs/{id}
     */
    public function destroy(int $id): RedirectResponse
    {
        try {
            $log = WebhookLog::findOrFail($id);
            $log->delete();

            return redirect()->back()->with('success', "Log #{$id} berhasil dihapus (soft delete).");
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            return redirect()->back()->with('error', 'Gagal menghapus log: ' . $e->getMessage());
        }
    }

    /**
     * Restore baris log yang terkena soft delete.
     * Route: POST /ocr/logs/{id}/restore
     */
    public function restore(int $id): RedirectResponse
    {
        try {
            $log = WebhookLog::withTrashed()->findOrFail($id);
            $log->restore();

            return redirect()->back()->with('success', "Log #{$id} berhasil dipulihkan.");
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            return redirect()->back()->with('error', 'Gagal memulihkan log: ' . $e->getMessage());
        }
    }
}
