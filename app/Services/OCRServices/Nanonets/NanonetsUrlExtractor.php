<?php

namespace App\Services\OCRServices\Nanonets;

class NanonetsUrlExtractor
{
    public function extractOriginalUrl(array $body): string
    {
        // Simulasi mengambil signed_url / original_url dari body Nanonets
        return $body['original_url'] ?? 'https://dummy.url/file.pdf';
    }
}