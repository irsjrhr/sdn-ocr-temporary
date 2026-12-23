<?php

namespace App\Services\OCRServices\Nanonets;

class NanonetsUrlExtractor
{
    public function extractOriginalUrl(array $body): string
    {
        if (! empty($body['original_url']) && is_string($body['original_url'])) {
            return $body['original_url'];
        }

        $nanonetsFileUrl = $body['results'][0]['document']['file']
            ?? $body['results'][0]['document']['url']
            ?? null;

        if (is_string($nanonetsFileUrl) && trim($nanonetsFileUrl) !== '') {
            return trim($nanonetsFileUrl);
        }

        return 'https://dummy.url/file.pdf';
    }
}
