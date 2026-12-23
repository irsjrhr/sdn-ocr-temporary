<?php

namespace App\Services\OCRServices\Nanonets;

class NanonetsInvoiceFinder
{
    public function findInvoiceNumber(array $body): string
    {
        // Simulasi mencari invoice_number di belantara array Nanonets
        return $body['extracted_fields']['invoice_number'] ?? 'INV-UNKNOWN';
    }
}