<?php

namespace App\Services\OCRServices\Nanonets;

class PayloadTransformer
{
    public function buildCleanPayload(array $rawBody, string $documentFileName, string $documentFileUrl): array
    {
        // Simulasi membuat struktur JSON baru yang rapi sesuai kebutuhan perusahaan
        return [
            'document_name' => $documentFileName,
            'url' => $documentFileUrl,
            'data' => $rawBody['extracted_fields'] ?? []
        ];
    }
}