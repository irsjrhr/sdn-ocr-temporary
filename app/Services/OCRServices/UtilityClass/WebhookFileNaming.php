<?php

namespace App\Services\OCRServices\UtilityClass;

class WebhookFileNaming
{
    public function sanitizeSourceType(?string $sourceTypeHeader): string
    {
        return $sourceTypeHeader ?: 'default';
    }

    public function generateFileStem(string $sourceType, string $invoiceRaw): string
    {
        $withoutSpaces = preg_replace('/\s+/', '', $invoiceRaw);
        $withDots = str_replace(['-', '/', '\\'], '.', (string) $withoutSpaces);
        $normalized = preg_replace('/[^A-Za-z0-9._]/', '_', $withDots);
        $normalized = preg_replace('/_+/', '_', (string) $normalized);
        $normalized = trim((string) preg_replace('/\.+/', '.', (string) $normalized), '._');

        return $normalized !== '' ? $normalized : date('Ymd_His') . '_' . substr(bin2hex(random_bytes(4)), 0, 8);
    }
}
