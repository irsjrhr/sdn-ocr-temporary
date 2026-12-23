<?php

namespace App\Services\OCRServices\Nanonets;

class NanonetsUrlExtractor
{
    public function extractOriginalUrl(array $body): string
    {
        // 1. Format payload Nanonets mentah (signed_urls[lastKey].original atau file_url)
        $signedUrls = NanonetsPayloadHelper::getResultValue($body, 'signed_urls');
        $originalUrl = NanonetsPayloadHelper::getLastOriginalUrl($signedUrls);
        if ($originalUrl !== null) {
            return $originalUrl;
        }

        $fileUrl = NanonetsPayloadHelper::getResultValue($body, 'file_url');
        if (is_string($fileUrl) && trim($fileUrl) !== '') {
            return trim($fileUrl);
        }

        // 2. Format mock sederhana
        if (! empty($body['original_url']) && is_string($body['original_url'])) {
            return $body['original_url'];
        }

        // 3. Format payload yang sudah ter-transform (results[0].document.file)
        $transformedUrl = $body['results'][0]['document']['file']
            ?? $body['results'][0]['document']['url']
            ?? null;

        if (is_string($transformedUrl) && trim($transformedUrl) !== '') {
            return trim($transformedUrl);
        }

        return '';
    }
}
