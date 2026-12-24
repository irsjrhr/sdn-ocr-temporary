<?php

namespace App\Services\OCRServices;

use App\Services\Core\JobAsync;
use App\Services\Core\Logging;
use App\Services\OCRServices\UtilityClass\RequestValidation;
use App\Services\Core\Response;
use App\Services\OCRServices\BusinessClass\OCRWebhook;
use App\Services\OCRServices\DTO\OCRWebhookDTO;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;

class OCRFacade
{
    public function __construct(
        private readonly Logging $logging,
        private readonly Response $response,
        private readonly RequestValidation $validation,
    ) {}

    public function OCRWebhook(Request $request)
    {
        // =========================================================================================
        // [ZONA SYNCHRONOUS]
        // Seluruh blok kode di bawah ini dieksekusi seketika saat Nanonets mengirim Request.
        // Jika terjadi error di zona ini, pengguna (Nanonets) akan menerima balasan HTTP Error.
        // =========================================================================================

        $startTime = now();
        $rawSourceType = $request->header('source-type') 
            ?? $request->header('source_type') 
            ?? $request->header('X-SDN-BU') 
            ?? $request->header('x-sdn-bu');
        $transactionId = $request->header('X-SDN-TRANSACTION-ID') 
            ?? $request->header('x-sdn-transaction-id') 
            ?? Str::uuid()->toString();
        $webhookLog = null;

        // Log seluruh detail request masuk (berhasil maupun gagal) untuk analisa
        $this->writeWebhookRequestLog('INCOMING', $transactionId, [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'query_params' => $request->query(),
            'headers' => $request->headers->all(),
            'parsed_payload' => $request->all(),
            'raw_body' => $request->getContent(),
        ]);

        try {
            // Ekstrak metadata pengirim (IP, User-Agent, dll)
            $senderInfo = $this->validation->extractSenderInfo($request);
            $includePdfHeader = $this->validation->parseIncludePdfHeader(
                $request->header('include-pdf') ?? $request->header('include_pdf')
            );

            // Catat log received awal beserta seluruh metadata request ke tabel ocr_webhook_logs
            $webhookLog = $this->logging->logReceived(
                $rawSourceType ?? 'unknown',
                'Synchronous',
                $transactionId,
                $request->headers->all(),
                $request->all(),
                $senderInfo,
                [
                    'include_pdf' => $includePdfHeader,
                    'http_method' => $request->method(),
                    'request_url' => $request->fullUrl(),
                    'client_ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'query_params' => $request->query(),
                    'raw_body' => $request->getContent(),
                ]
            );

            // 1. Eksekusi Validasi Ketat (Header Wajib source-type & Body JSON)
            $validated = $this->validation->validate($request, $transactionId);
            $sourceType = $validated['source_type'];
            $body = $validated['body'];
            $includePdf = $validated['include_pdf'];
            $transactionId = $validated['transaction_id'];

            // 2. DTO Transformation
            $dto = OCRWebhookDTO::fromRequest($body, $sourceType, $transactionId, $includePdf);

            // =========================================================================================
            // [BATAS ASYNCHRONOUS] - Pelemparan Tugas ke Background (Queue)
            // Di titik ini, aplikasi menyerahkan seluruh proses berat ke dalam antrean (Redis/DB).
            // Eksekusi kode Controller TIDAK MENUNGGU JobAsync selesai, melainkan langsung lompat
            // ke baris kode di bawahnya dalam hitungan milidetik.
            // JobAsync nantinya akan memanggil OCRWebhook::process() di background.
            // =========================================================================================

            JobAsync::dispatch(
                OCRWebhook::class,
                $dto
            );

            // =========================================================================================
            // Kembali ke ZONA SYNCHRONOUS - Finalisasi Respons Cepat
            // =========================================================================================

            $responseBody = ['status' => 'Accepted', 'transaction-id' => $transactionId];
            $this->logging->logResponded($webhookLog, $startTime, 'Accepted', $responseBody, 200);

            $this->writeWebhookRequestLog('SUCCESS', $transactionId, [
                'http_status' => 200,
                'source_type' => $sourceType,
                'include_pdf' => $includePdf,
            ]);

            return $this->response->success('Accepted', ['transaction-id' => $transactionId]);
        } catch (ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first() ?? $e->getMessage();
            if ($webhookLog) {
                $this->logging->logFailed($webhookLog, $startTime, $firstError, 400, null, ['error' => $firstError]);
            }
            $this->writeWebhookRequestLog('FAILED_VALIDATION', $transactionId, [
                'http_status' => 400,
                'error' => $firstError,
            ]);

            return $this->response->error($firstError, 400);
        } catch (JsonException $e) {
            if ($webhookLog) {
                $this->logging->logFailed($webhookLog, $startTime, 'Invalid JSON', 400, $e->getMessage(), ['error' => 'Invalid JSON']);
            }
            $this->writeWebhookRequestLog('FAILED_JSON', $transactionId, [
                'http_status' => 400,
                'error' => 'Invalid JSON: ' . $e->getMessage(),
            ]);

            return $this->response->error('Invalid JSON', 400);
        } catch (\Throwable $e) {
            if ($webhookLog) {
                $this->logging->logFailed($webhookLog, $startTime, $e->getMessage(), 500, mb_substr($e->getTraceAsString(), 0, 4000), ['error' => 'Internal Error']);
            }
            $this->writeWebhookRequestLog('FAILED_INTERNAL', $transactionId, [
                'http_status' => 500,
                'error' => $e->getMessage(),
            ]);

            return $this->response->error('Internal Error', 500);
        }
    }

    private function writeWebhookRequestLog(string $stage, string $transactionId, array $context): void
    {
        $entry = [
            'timestamp' => now()->toDateTimeString(),
            'stage' => $stage,
            'transaction_id' => $transactionId,
            'context' => $context,
        ];

        Log::info("WEBHOOK_REQUEST [{$stage}]", $entry);

        try {
            $logPath = storage_path('logs/webhook_requests.log');
            File::ensureDirectoryExists(dirname($logPath));
            File::append($logPath, json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);
        } catch (\Throwable) {
            // Abaikan jika gagal menulis file log tambahan
        }
    }
}
