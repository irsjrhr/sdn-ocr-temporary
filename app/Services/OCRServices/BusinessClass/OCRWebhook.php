<?php

namespace App\Services\OCRServices\BusinessClass;

use App\Services\Core\InterfaceBusiness;
use App\Services\Core\Logging;
use App\Services\OCRServices\DTO\OCRWebhookDTO;
use App\Services\OCRServices\Nanonets\NanonetsParserFacade;
use App\Services\OCRServices\UtilityClass\UsageStateTracker;
use App\Services\OCRServices\UtilityClass\WebhookMinioService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class OCRWebhook implements InterfaceBusiness
{
    public function __construct(
        private readonly WebhookMinioService $minioService,
        private readonly Logging $logging,
        private readonly NanonetsParserFacade $nanonetsParser,
        private readonly UsageStateTracker $usageState
    ) {}

    /**
     * @param  OCRWebhookDTO  $DTOParameter
     */
    public function process($DTOParameter, ?string $queueJobId = null): void
    {
        $startTime = now();
        $webhookLog = $this->logging->logBackgroundStart(
            $DTOParameter->sourceType,
            $DTOParameter->transactionId,
            $queueJobId,
            $DTOParameter->includePdf
        );

        try {
            Log::info('OCRFacade: Memulai proses Webhook untuk Transaction ID: ' . $DTOParameter->transactionId);

            // 1. Serahkan tugas membedah JSON mentah Nanonets ke Nested Facade
            $cleanData = $this->nanonetsParser->parseWebhook(
                $DTOParameter->body,
                $DTOParameter->sourceType ?? 'unknown',
                $DTOParameter->includePdf
            );

            // 2. Simpan Clean JSON ke lokal sementara, lalu Upload ke local storage
            $businessUnit = $DTOParameter->sourceType ?? 'unknown';
            $jsonFilename = str_ends_with($cleanData->documentFileName, '.json')
                ? $cleanData->documentFileName
                : $cleanData->documentFileName . '.json';
            $sourceFileLocal = 'webhook-data/' . $businessUnit . '/' . $jsonFilename;

            // Simpan lokal sementara (seperti di OCRBusiness asli)
            File::ensureDirectoryExists(storage_path('app/webhook-data/' . $businessUnit));
            File::put(storage_path('app/' . $sourceFileLocal), json_encode($cleanData->transformedPayload));

            // Debug: Tampilkan nama file yang akan diupload
            Log::info('OCRBusiness: Nama file lokal: ' . $sourceFileLocal);
            Log::info('OCRBusiness: Nama file di MinIO: ' . $jsonFilename);

            // Upload
            $this->minioService->uploadWebhookJsonToMinio($sourceFileLocal, $businessUnit, $jsonFilename);
            Log::info('OCRBusiness: JSON berhasil disimpan ke local storage.', [
                'transaction_id' => $DTOParameter->transactionId,
                'business_unit' => $businessUnit,
                'file_name' => $jsonFilename,
                'document_url' => $cleanData->documentFileUrl,
                'transformed_payload' => $cleanData->transformedPayload,
            ]);

            // Hapus lokal
            // File::delete(storage_path('app/'.$sourceFileLocal));

            // 3. Catat Metrik Penggunaan (Webhook Hits)
            $this->usageState->recordUsage($DTOParameter->transactionId, 1);

            $this->logging->logBackgroundComplete(
                $webhookLog,
                $startTime,
                'Completed',
                'Webhook diproses dan disimpan ke local storage',
                $cleanData->transformedPayload,
                [
                    'document_file_name' => $jsonFilename,
                    'document_file_url' => $cleanData->documentFileUrl,
                ]
            );
        } catch (\Throwable $e) {
            $this->logging->logBackgroundComplete(
                $webhookLog,
                $startTime,
                'Failed',
                $e->getMessage(),
                null,
                [
                    'error_trace' => mb_substr($e->getTraceAsString(), 0, 4000),
                ]
            );
            throw $e;
        }
    }
}
