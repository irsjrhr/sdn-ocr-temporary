<?php

namespace App\Services\Core;

use App\Models\WebhookLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class Logging
{
    public function logReceived(
        string $sourceType,
        string $executionType = 'Synchronous',
        ?string $transactionId = null,
        array|string|null $headers = null,
        array|string|null $payload = null,
        array|string|null $senderJson = null,
        array $meta = []
    ): WebhookLog {
        $receivedAt = now();

        $attributes = [
            'transaction_id' => $transactionId,
            'execution_type' => $executionType,
            'source_type' => $sourceType,
            'include_pdf' => (bool) ($meta['include_pdf'] ?? false),
            'http_method' => $meta['http_method'] ?? null,
            'request_url' => $meta['request_url'] ?? null,
            'client_ip' => $meta['client_ip'] ?? null,
            'user_agent' => $meta['user_agent'] ?? null,
            'sender_json' => $this->normalizeJsonField($senderJson),
            'request_headers' => $this->normalizeJsonField($headers),
            'query_params' => $this->normalizeJsonField($meta['query_params'] ?? null),
            'raw_body' => $meta['raw_body'] ?? null,
            'request_payload' => $this->normalizeJsonField($payload),
            'status' => 'Received',
            'received_at' => $receivedAt,
        ];

        Log::info('Nanonets Webhook Received', [
            'timestamp' => $receivedAt->toDateTimeString(),
            'source_type' => $sourceType,
            'execution_type' => $executionType,
            'transaction_id' => $transactionId,
        ]);

        return $this->safeCreate($attributes);
    }

    public function logResponded(
        WebhookLog $webhookLog,
        Carbon $startTime,
        ?string $responseMessage = null,
        array|string|null $responsePayload = null,
        int $httpStatus = 200
    ): void {
        $respondedAt = now();
        $executionTime = round($startTime->floatDiffInSeconds($respondedAt), 4);

        $this->safeUpdate($webhookLog, [
            'status' => 'Responded',
            'http_status' => $httpStatus,
            'execution_time_seconds' => $executionTime,
            'response_message' => $responseMessage ?? 'Accepted',
            'response_payload' => $this->normalizeJsonField($responsePayload),
            'responded_at' => $respondedAt,
        ]);

        Log::info('Nanonets Webhook Responded', [
            'timestamp' => $respondedAt->toDateTimeString(),
            'execution_time_seconds' => $executionTime,
            'http_status' => $httpStatus,
            'transaction_id' => $webhookLog->transaction_id ?? null,
        ]);
    }

    public function logFailed(
        WebhookLog $webhookLog,
        Carbon $startTime,
        string $errorMessage,
        int $httpStatus = 400,
        ?string $errorTrace = null,
        array|string|null $responsePayload = null
    ): void {
        $respondedAt = now();
        $executionTime = round($startTime->floatDiffInSeconds($respondedAt), 4);

        $this->safeUpdate($webhookLog, [
            'status' => 'Failed',
            'http_status' => $httpStatus,
            'execution_time_seconds' => $executionTime,
            'response_message' => $errorMessage,
            'response_payload' => $this->normalizeJsonField($responsePayload),
            'error_trace' => $errorTrace,
            'responded_at' => $respondedAt,
        ]);

        Log::error('Nanonets Webhook Failed', [
            'timestamp' => $respondedAt->toDateTimeString(),
            'execution_time_seconds' => $executionTime,
            'http_status' => $httpStatus,
            'error' => $errorMessage,
            'transaction_id' => $webhookLog->transaction_id ?? null,
        ]);
    }

    public function logBackgroundStart(
        ?string $sourceType,
        ?string $transactionId = null,
        ?string $queueJobId = null,
        bool $includePdf = false
    ): WebhookLog {
        $receivedAt = now();
        $safeSourceType = $sourceType ?? 'unknown';

        Log::info('Background OCR Process Started', [
            'timestamp' => $receivedAt->toDateTimeString(),
            'source_type' => $safeSourceType,
            'transaction_id' => $transactionId,
        ]);

        return $this->safeCreate([
            'transaction_id' => $transactionId,
            'execution_type' => 'Asynchronous',
            'queue_job_id' => $queueJobId,
            'source_type' => $safeSourceType,
            'include_pdf' => $includePdf,
            'status' => 'Processing',
            'received_at' => $receivedAt,
        ]);
    }

    public function logBackgroundComplete(
        WebhookLog $webhookLog,
        Carbon $startTime,
        string $status = 'Completed',
        ?string $responseMessage = null,
        array|string|null $transformedPayload = null,
        array $meta = []
    ): void {
        $respondedAt = now();
        $executionTime = round($startTime->floatDiffInSeconds($respondedAt), 4);

        $this->safeUpdate($webhookLog, [
            'status' => $status,
            'http_status' => $status === 'Completed' ? 200 : 500,
            'execution_time_seconds' => $executionTime,
            'response_message' => $responseMessage,
            'document_file_name' => $meta['document_file_name'] ?? null,
            'document_version' => $meta['document_version'] ?? null,
            'document_file_url' => $meta['document_file_url'] ?? null,
            'transformed_payload' => $this->normalizeJsonField($transformedPayload),
            'error_trace' => $meta['error_trace'] ?? null,
            'responded_at' => $respondedAt,
        ]);

        if ($status === 'Completed') {
            Log::info('Background OCR Process Completed', [
                'timestamp' => $respondedAt->toDateTimeString(),
                'execution_time_seconds' => $executionTime,
                'transaction_id' => $webhookLog->transaction_id ?? null,
            ]);
        } else {
            Log::error('Background OCR Process Failed', [
                'timestamp' => $respondedAt->toDateTimeString(),
                'execution_time_seconds' => $executionTime,
                'error' => $responseMessage,
                'transaction_id' => $webhookLog->transaction_id ?? null,
            ]);
        }
    }

    private function safeCreate(array $attributes): WebhookLog
    {
        try {
            return WebhookLog::create($attributes);
        } catch (\Throwable $e) {
            Log::warning('Gagal menyimpan WebhookLog ke pgsql_ocr (fallback ke memory/file log): ' . $e->getMessage());

            return new WebhookLog($attributes);
        }
    }

    private function safeUpdate(WebhookLog $webhookLog, array $attributes): void
    {
        if (! $webhookLog->exists) {
            $webhookLog->fill($attributes);

            return;
        }

        try {
            $webhookLog->update($attributes);
        } catch (\Throwable $e) {
            Log::warning('Gagal memperbarui WebhookLog di pgsql_ocr: ' . $e->getMessage());
        }
    }

    private function normalizeJsonField(array|string|null $value): ?array
    {
        if ($value === null) {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : null;
    }
}
