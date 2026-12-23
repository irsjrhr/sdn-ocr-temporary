<?php

namespace App\Services\OCRServices\Nanonets;

class NanonetsInvoiceFinder
{
    public function findInvoiceNumber(array $body): string
    {
        // 1. Format payload Nanonets mentah (result[].prediction[] -> label "Invoice_Number")
        [, $invoiceNumber] = NanonetsPayloadHelper::getFieldPredictionValue($body, 'Invoice_Number');
        if ($invoiceNumber !== '') {
            return $invoiceNumber;
        }

        // 2. Format payload sederhana / mock
        $simple = $body['extracted_fields']['invoice_number'] ?? null;
        if (is_string($simple) && trim($simple) !== '') {
            return trim($simple);
        }

        // 3. Format payload yang sudah ter-transform (results[].content[] -> invoice_id)
        if (! empty($body['results']) && is_array($body['results'])) {
            $firstResult = $body['results'][0] ?? [];
            $found = $this->findInContent($firstResult['content'] ?? []);
            if ($found !== null) {
                return $found;
            }

            $fileName = $firstResult['document']['file_name'] ?? null;
            if (is_string($fileName) && trim($fileName) !== '') {
                $stem = pathinfo($fileName, PATHINFO_FILENAME);
                if ($stem !== '') {
                    return $stem;
                }
            }
        }

        // 4. Fallback ke input filename dari Nanonets (misal "3043903545.pdf")
        $inputFile = NanonetsPayloadHelper::getResultValue($body, 'input');
        if (is_string($inputFile) && trim($inputFile) !== '') {
            $stem = pathinfo(trim($inputFile), PATHINFO_FILENAME);
            if ($stem !== '') {
                return $stem;
            }
        }

        return 'INV-UNKNOWN';
    }

    private function findInContent(array $nodes): ?string
    {
        $targetSchemas = ['invoice_id', 'invoice_number', 'invoice_no'];

        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }

            $schemaId = strtolower((string) ($node['schema_id'] ?? ''));
            if (in_array($schemaId, $targetSchemas, true) && isset($node['value']) && trim((string) $node['value']) !== '') {
                return trim((string) $node['value']);
            }

            if (! empty($node['children']) && is_array($node['children'])) {
                $childMatch = $this->findInContent($node['children']);
                if ($childMatch !== null) {
                    return $childMatch;
                }
            }
        }

        return null;
    }
}
