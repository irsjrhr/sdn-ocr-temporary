<?php

namespace App\Services\OCRServices\Nanonets;

class PayloadTransformer
{
    public function buildCleanPayload(array $rawBody, string $documentFileName, string $documentFileUrl): array
    {
        return [
            'document_name' => $documentFileName,
            'url' => $documentFileUrl,
            'data' => $rawBody['extracted_fields'] ?? ($rawBody['results'] ?? $rawBody),
        ];
    }
}
