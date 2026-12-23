<?php

namespace App\Services\OCRServices\UtilityClass;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;

class RequestValidation
{
    /**
     * Validasi lengkap request webhook OCR (Header, Body JSON, dan parameter terkait).
     *
     * @param Request $request
     * @return array{source_type: string, body: array, include_pdf: bool, transaction_id: string}
     * @throws ValidationException
     * @throws JsonException
     */
    public function validate(Request $request, ?string $transactionId = null): array
    {
        // 1. Validasi Wajib: Header source-type / X-SDN-BU
        $sourceType = $this->validateSourceType($request);

        // 2. Validasi Wajib: Body JSON
        $body = $this->validateJsonBody($request);

        // 3. Ekstraksi Opsional: include-pdf (default false)
        $includePdf = $this->parseIncludePdfHeader(
            $request->header('include-pdf') ?? $request->header('include_pdf')
        );

        // 4. Ekstraksi atau Gunakan Transaction ID yang Konsisten
        $resolvedTransactionId = $transactionId 
            ?? $request->header('X-SDN-TRANSACTION-ID') 
            ?? $request->header('x-sdn-transaction-id') 
            ?? Str::uuid()->toString();

        return [
            'source_type' => $sourceType,
            'body' => $body,
            'include_pdf' => $includePdf,
            'transaction_id' => $resolvedTransactionId,
        ];
    }

    /**
     * Validasi keberadaan header source-type.
     * Wajib ada dan tidak boleh string kosong.
     *
     * @param Request $request
     * @return string
     * @throws ValidationException
     */
    public function validateSourceType(Request $request): string
    {
        $sourceType = $request->header('source-type')
            ?? $request->header('source_type')
            ?? $request->header('X-SDN-BU')
            ?? $request->header('x-sdn-bu');

        if ($sourceType === null || !is_string($sourceType) || trim($sourceType) === '') {
            throw ValidationException::withMessages([
                'source-type' => ['Header \'source-type\' wajib disertakan.']
            ]);
        }

        return trim($sourceType);
    }

    /**
     * Validasi dan ambil JSON body dari request.
     * Jika body kosong atau tidak valid JSON, akan melempar exception.
     *
     * @param Request $request
     * @return array
     * @throws ValidationException
     * @throws JsonException
     */
    public function validateJsonBody(Request $request): array
    {
        $rawContent = $request->getContent();

        if (empty($rawContent) || trim($rawContent) === '') {
            throw ValidationException::withMessages([
                'body' => ['Payload body JSON tidak boleh kosong.']
            ]);
        }

        $body = json_decode($rawContent, true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($body) || empty($body)) {
            throw ValidationException::withMessages([
                'body' => ['Format payload JSON tidak valid atau bernilai kosong.']
            ]);
        }

        return $body;
    }

    /**
     * Ekstrak dan validasi header include-pdf.
     *
     * @param string|null $rawValue
     * @return bool
     */
    public function parseIncludePdfHeader(?string $rawValue): bool
    {
        if ($rawValue === null) {
            return false;
        }

        return in_array(strtolower(trim($rawValue)), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * Ekstrak seluruh metadata sender / klien pemanggil untuk audit log (sender_json).
     *
     * @param Request $request
     * @return array
     */
    public function extractSenderInfo(Request $request): array
    {
        $rawApiKey = $request->header('x-api-key');
        $apiKeyPrefix = (is_string($rawApiKey) && strlen($rawApiKey) >= 8)
            ? substr($rawApiKey, 0, 8)
            : null;

        return [
            'ip' => $request->ip(),
            'ips' => $request->ips(),
            'user_agent' => $request->userAgent() ?? 'Unknown',
            'host' => $request->getHost(),
            'port' => $request->getPort(),
            'scheme' => $request->getScheme(),
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'path' => $request->path(),
            'content_type' => $request->header('content-type'),
            'content_length' => $request->header('content-length'),
            'forwarded_for' => $request->header('x-forwarded-for'),
            'forwarded_proto' => $request->header('x-forwarded-proto'),
            'real_ip' => $request->header('x-real-ip'),
            'api_key_prefix' => $apiKeyPrefix,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
