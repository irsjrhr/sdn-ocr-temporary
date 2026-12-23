<?php

namespace App\Services\OCRServices\Nanonets;

class NanonetsInvoiceFinder
{
    public function findInvoiceNumber(array $body): string
    {
        // 1. Format payload sederhana / mock
        $simple = $body['extracted_fields']['invoice_number'] ?? null;
        if (is_string($simple) && trim($simple) !== '') {
            return trim($simple);
        }

        // 2. Format payload Nanonets (results[].content[] -> datapoint invoice_id / invoice_number)
        if (! empty($body['results']) && is_array($body['results'])) {
            $firstResult = $body['results'][0] ?? [];
            $found = $this->findInContent($firstResult['content'] ?? []);
            if ($found !== null) {
                return $found;
            }

            // 3. Fallback ke nama file dokumen di payload Nanonets
            $fileName = $firstResult['document']['file_name'] ?? null;
            if (is_string($fileName) && trim($fileName) !== '') {
                $stem = pathinfo($fileName, PATHINFO_FILENAME);
                if ($stem !== '') {
                    return $stem;
                }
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
