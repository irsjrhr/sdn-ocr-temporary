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
        $normalized = preg_replace('/[^a-zA-Z0-9_-]/', '', $invoiceRaw);
        return $normalized ?: 'fallback_stem_' . time();
    }
}