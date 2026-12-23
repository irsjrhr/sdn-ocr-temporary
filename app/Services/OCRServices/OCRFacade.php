<?php

namespace App\Services\OCRServices;

use App\Services\Core\JobAsync;
use App\Services\Core\Logging;
use App\Services\OCRServices\UtilityClass\RequestValidation;
use App\Services\Core\Response;
use App\Services\OCRServices\BusinessClass\OCRWebhook;
use App\Services\OCRServices\DTO\OCRWebhookDTO;
use Illuminate\Http\Request;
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

        try {
            // Ekstrak metadata pengirim (IP, User-Agent, dll)
            $senderInfo = $this->validation->extractSenderInfo($request);

            // Catat log received awal beserta sender_json
            $webhookLog = $this->logging->logReceived(
                $rawSourceType ?? 'unknown',
                'Synchronous',
                $transactionId,
                json_encode($request->headers->all()),
                json_encode($request->all()),
                json_encode($senderInfo)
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

            $this->logging->logResponded($webhookLog, $startTime);

            return $this->response->success('Accepted', ['transaction-id' => $transactionId]);
        } catch (ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first() ?? $e->getMessage();
            if ($webhookLog) {
                $this->logging->logFailed($webhookLog, $startTime, $firstError);
            }

            return $this->response->error($firstError, 400);
        } catch (JsonException $e) {
            if ($webhookLog) {
                $this->logging->logFailed($webhookLog, $startTime, 'Invalid JSON');
            }

            return $this->response->error('Invalid JSON', 400);
        } catch (\Throwable $e) {
            if ($webhookLog) {
                $this->logging->logFailed($webhookLog, $startTime, $e->getMessage());
            }

            return $this->response->error('Internal Error', 500);
        }
    }
}
