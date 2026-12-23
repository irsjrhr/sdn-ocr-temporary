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
        ?string $headers = null,
        ?string $payload = null,
        ?string $senderJson = null
    ): WebhookLog {
        $receivedAt = now();

        Log::info('Nanonets Webhook Received', [
            'timestamp' => $receivedAt->toDateTimeString(),
            'source_type' => $sourceType,
            'execution_type' => $executionType,
            'transaction_id' => $transactionId,
        ]);

        return new WebhookLog([
            'source_type' => $sourceType,
            'status' => 'Received',
            'execution_type_algorithme' => $executionType,
            'transaction_id' => $transactionId,
            'received_at' => $receivedAt,
        ]);
    }

    public function logResponded(
        WebhookLog $webhookLog,
        Carbon $startTime,
        ?string $responseMessage = null,
        ?string $responsePayload = null
    ): void {
        $respondedAt = now();
        $executionTime = round($startTime->floatDiffInSeconds($respondedAt), 4);

        $webhookLog->update([
            'status' => 'Responded',
            'http_status' => 200,
            'execution_time_seconds' => $executionTime,
            'response_message' => $responseMessage,
            'responded_at' => $respondedAt,
        ]);

        Log::info('Nanonets Webhook Responded', [
            'timestamp' => $respondedAt->toDateTimeString(),
            'execution_time_seconds' => $executionTime,
            'http_status' => 200,
            'transaction_id' => $webhookLog->transaction_id ?? null,
        ]);
    }

    public function logFailed(WebhookLog $webhookLog, Carbon $startTime, string $errorMessage): void
    {
        $respondedAt = now();
        $executionTime = round($startTime->floatDiffInSeconds($respondedAt), 4);

        $webhookLog->update([
            'status' => 'Failed',
            'http_status' => 400,
            'execution_time_seconds' => $executionTime,
            'response_message' => $errorMessage,
            'responded_at' => $respondedAt,
        ]);

        Log::error('Nanonets Webhook Failed', [
            'timestamp' => $respondedAt->toDateTimeString(),
            'execution_time_seconds' => $executionTime,
            'error' => $errorMessage,
            'transaction_id' => $webhookLog->transaction_id ?? null,
        ]);
    }

    public function logBackgroundStart(?string $sourceType, ?string $transactionId = null, ?string $queueJobId = null): WebhookLog
    {
        $receivedAt = now();
        $safeSourceType = $sourceType ?? 'unknown';

        Log::info('Background OCR Process Started', [
            'timestamp' => $receivedAt->toDateTimeString(),
            'source_type' => $safeSourceType,
            'transaction_id' => $transactionId,
        ]);

        return new WebhookLog([
            'source_type' => $safeSourceType,
            'status' => 'Processing',
            'execution_type_algorithme' => 'Asynchronous',
            'transaction_id' => $transactionId,
            'queue_job_id' => $queueJobId,
            'received_at' => $receivedAt,
        ]);
    }

    public function logBackgroundComplete(
        WebhookLog $webhookLog,
        Carbon $startTime,
        string $status = 'Completed',
        ?string $responseMessage = null,
        ?string $responsePayload = null
    ): void {
        $respondedAt = now();
        $executionTime = round($startTime->floatDiffInSeconds($respondedAt), 4);

        $webhookLog->update([
            'status' => $status,
            'http_status' => $status === 'Completed' ? 200 : 500,
            'execution_time_seconds' => $executionTime,
            'response_message' => $responseMessage,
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
}
