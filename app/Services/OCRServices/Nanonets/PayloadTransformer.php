<?php

namespace App\Services\OCRServices\Nanonets;

class PayloadTransformer
{
    public function buildCleanPayload(array $rawBody, string $documentFileName, string $documentFileUrl): array
    {
        // Jika payload mentah memiliki `prediction` (format Nanonets asli), transform ke format export standar
        $predictions = NanonetsPayloadHelper::getPredictions($rawBody);
        if (! empty($predictions)) {
            return $this->buildTransformedExportPayload($rawBody, $documentFileName, $documentFileUrl);
        }

        // Jika payload sudah berbentuk format export standar (`pagination` + `results`), kembalikan apa adanya
        if (isset($rawBody['results']) && is_array($rawBody['results'])) {
            return $rawBody;
        }

        return [
            'document_name' => $documentFileName,
            'url' => $documentFileUrl,
            'data' => $rawBody['extracted_fields'] ?? $rawBody,
        ];
    }

    private function buildTransformedExportPayload(array $payload, string $documentFileName, string $documentFileUrl): array
    {
        [$invoiceConf, $invoiceVal] = NanonetsPayloadHelper::getFieldPredictionValue($payload, 'Invoice_Number');
        [$poConf, $poVal] = NanonetsPayloadHelper::getFieldPredictionValue($payload, 'PO_Number');
        [$invDateConf, $invDateVal] = NanonetsPayloadHelper::getFieldPredictionValue($payload, 'Invoice_Date');
        [$dueDateConf, $dueDateVal] = NanonetsPayloadHelper::getFieldPredictionValue($payload, 'Due_Date');
        [$subConf, $subVal] = NanonetsPayloadHelper::getFieldPredictionValue($payload, 'Sub_Total');
        [$totalConf, $totalVal] = NanonetsPayloadHelper::getFieldPredictionValue($payload, 'Total_Amount');
        [$dueConf, $dueVal] = NanonetsPayloadHelper::getFieldPredictionValue($payload, 'Due_Amount');
        [$currConf, $currVal] = NanonetsPayloadHelper::getFieldPredictionValue($payload, 'Currency');
        [$taxConf, $taxVal] = $this->findTaxPrediction($payload);
        [$vNameConf, $vNameVal] = NanonetsPayloadHelper::getFieldPredictionValue($payload, 'Vendor_Name');
        [$vAddrConf, $vAddrVal] = NanonetsPayloadHelper::getFieldPredictionValue($payload, 'Vendor_Address');
        [$vTaxConf, $vTaxVal] = NanonetsPayloadHelper::getFieldPredictionValue($payload, 'Vendor_Tax_ID');

        $compactSub = $this->toCompactNumber($subVal);
        $compactTotal = $this->toCompactNumber($totalVal);
        $compactDue = $this->toCompactNumber($dueVal);
        $compactTax = $this->toCompactNumber($taxVal);

        if ($compactDue === '' && $compactTotal !== '') {
            $compactDue = $compactTotal;
        }

        if ($compactTax === '' && $compactSub !== '' && $compactTotal !== '' && is_numeric($compactSub) && is_numeric($compactTotal)) {
            $diff = (int) $compactTotal - (int) $compactSub;
            if ($diff >= 0) {
                $compactTax = (string) $diff;
            }
        }

        $nowUtc = gmdate('Y-m-d\TH:i:s.u\Z');

        return [
            'pagination' => [
                'total' => 1,
                'total_pages' => 1,
                'next' => null,
                'previous' => null,
            ],
            'results' => [
                [
                    'url' => '',
                    'status' => 'exporting',
                    'arrived_at' => $nowUtc,
                    'exported_at' => null,
                    'export_failed_at' => null,
                    'document' => [
                        'url' => '',
                        'file_name' => $documentFileName,
                        'file' => $documentFileUrl,
                    ],
                    'modifier' => [
                        'url' => '',
                        'username' => '',
                    ],
                    'schema' => [
                        'url' => '',
                    ],
                    'metadata' => [],
                    'content' => [
                        [
                            'category' => 'section',
                            'schema_id' => 'invoice_details_section',
                            'children' => [
                                $this->makeDatapoint('invoice_id', preg_replace('/\s+/', '', $invoiceVal), 'string', $invoiceConf),
                                $this->makeDatapoint('order_id', $poVal, 'string', $poConf),
                                $this->makeDatapoint('date_issue', $this->toIsoDate($invDateVal), 'date', $invDateConf),
                                $this->makeDatapoint('date_due', $this->toIsoDate($dueDateVal), 'date', $dueDateConf),
                            ],
                        ],
                        [
                            'category' => 'section',
                            'schema_id' => 'payment_info_section',
                            'children' => [],
                        ],
                        [
                            'category' => 'section',
                            'schema_id' => 'totals_section',
                            'children' => [
                                $this->makeDatapoint('amount_total_base', $compactSub, 'number', $subConf),
                                $this->makeDatapoint('amount_total_tax', $compactTax, 'number', $taxConf),
                                $this->makeDatapoint('amount_total', $compactTotal, 'number', $totalConf),
                                $this->makeDatapoint('amount_due', $compactDue, 'number', $dueConf),
                                $this->makeDatapoint('currency', $this->toCurrencyEnum($currVal), 'enum', $currConf),
                                [
                                    'category' => 'multivalue',
                                    'schema_id' => 'tax_details',
                                    'children' => [],
                                ],
                            ],
                        ],
                        [
                            'category' => 'section',
                            'schema_id' => 'vendor_section',
                            'children' => [
                                $this->makeDatapoint('sender_name', $this->normalizeVendorName($vNameVal), 'string', $vNameConf),
                                $this->makeDatapoint('sender_address', $vAddrVal, 'string', $vAddrConf),
                                $this->makeDatapoint('sender_vat_id', $vTaxVal, 'string', $vTaxConf),
                            ],
                        ],
                        [
                            'category' => 'section',
                            'schema_id' => 'Other_section',
                            'children' => [],
                        ],
                        [
                            'category' => 'section',
                            'schema_id' => 'line_items_section',
                            'children' => [
                                [
                                    'category' => 'multivalue',
                                    'schema_id' => 'line_items',
                                    'children' => $this->buildLineItemsChildren($payload),
                                ],
                            ],
                        ],
                    ],
                    'automated' => false,
                    'modified_at' => $nowUtc,
                    'assigned_at' => $nowUtc,
                ],
            ],
        ];
    }

    private function makeDatapoint(string $schemaId, string $value, string $valueType, ?float $confidence): array
    {
        return [
            'category' => 'datapoint',
            'schema_id' => $schemaId,
            'rir_confidence' => $confidence,
            'value' => $value,
            'type' => $valueType,
        ];
    }

    private function buildLineItemsChildren(array $payload): array
    {
        $lineItems = [];

        foreach (NanonetsPayloadHelper::getPredictions($payload) as $item) {
            if (($item['type'] ?? null) !== 'table' || ! isset($item['cells']) || ! is_array($item['cells'])) {
                continue;
            }

            $rows = [];
            foreach ($item['cells'] as $cell) {
                if (! is_array($cell)) {
                    continue;
                }

                $row = $cell['row'] ?? null;
                $label = $cell['label'] ?? '';
                $text = is_string($cell['text'] ?? null) ? trim($cell['text']) : '';

                if (! is_int($row) || $row < 1 || ! is_string($label) || $label === '') {
                    continue;
                }

                $rows[$row][$label] = $text;
            }

            ksort($rows);

            foreach ($rows as $row) {
                $lineItems[] = [
                    'category' => 'tuple',
                    'schema_id' => 'line_item',
                    'children' => [
                        $this->makeDatapoint('item_code', $row['Code'] ?? '', 'string', null),
                        $this->makeDatapoint('item_description', $row['Description'] ?? '', 'string', null),
                        $this->makeDatapoint('item_quantity', $this->toQuantityNumber($row['Quantity'] ?? ''), 'number', null),
                        $this->makeDatapoint('item_uom', $row['UOM'] ?? '', 'string', null),
                        $this->makeDatapoint('item_amount_base', '', 'number', null),
                        $this->makeDatapoint('item_amount', $this->toCompactNumber($row['Unit_Price'] ?? ''), 'number', null),
                        $this->makeDatapoint('item_total_base', '', 'number', null),
                        $this->makeDatapoint('item_amount_total', $this->toCompactNumber($row['Total_Amount'] ?? ''), 'number', null),
                    ],
                ];
            }
        }

        return $lineItems;
    }

    private function normalizeVendorName(string $raw): string
    {
        $compact = preg_replace('/\s*\.\s*/', '.', trim($raw));

        return (string) preg_replace('/\s{2,}/', ' ', (string) $compact);
    }

    private function toIsoDate(string $raw): string
    {
        $value = trim($raw);
        if ($value === '') {
            return '';
        }

        // Rapikan spasi di sekitar pemisah tanggal (misal "18 / 12 / 26" -> "18/12/26")
        $normalized = (string) preg_replace('/\s*([\/\.\-])\s*/', '$1', $value);

        $formats = [
            'Y-m-d',
            'd.m.Y',
            'd/m/Y',
            'd-m-Y',
            'j.n.Y',
            'j/n/Y',
            'j-n-Y',
            'm/d/Y',
            'n/j/Y',
            'd/m/y',
            'd.m.y',
            'd-m-y',
            'j/n/y',
            'j.n.y',
            'j-n-y',
            'm/d/y',
            'n/j/y',
            'd M Y',
            'd M y',
            'd-M-Y',
            'd-M-y',
            'j M Y',
            'j M y',
            'd F Y',
            'j F Y',
        ];

        foreach ($formats as $fmt) {
            $dt = \DateTime::createFromFormat('!' . $fmt, $normalized);
            if ($dt !== false && strtolower($dt->format($fmt)) === strtolower($normalized)) {
                return $dt->format('Y-m-d');
            }
        }

        return $value;
    }

    private function findTaxPrediction(array $payload): array
    {
        foreach (['Tax_Amount', 'Total_Tax', 'Tax', 'PPN', 'VAT_Amount', 'VAT'] as $label) {
            [$conf, $val] = NanonetsPayloadHelper::getFieldPredictionValue($payload, $label);
            if ($val !== '') {
                return [$conf, $val];
            }
        }

        return [null, ''];
    }

    private function toCompactNumber(string $raw): string
    {
        $value = trim($raw);
        if ($value === '') {
            return '';
        }

        $negative = str_starts_with($value, '-');
        // Hapus bagian desimal 1-2 digit di akhir (misal .00 atau ,00) agar tidak ikut tergabung menjadi x100
        $withoutDecimal = preg_replace('/[.,]\d{1,2}$/', '', $value);
        $digits = preg_replace('/\D/', '', (string) $withoutDecimal);
        if ($digits === '' || $digits === null) {
            return '';
        }

        return $negative ? '-' . $digits : $digits;
    }

    private function toQuantityNumber(string $raw): string
    {
        $value = preg_replace('/\s+/', '', trim($raw));
        if ($value === '' || $value === null) {
            return '';
        }

        $value = str_replace(',', '.', $value);
        $value = (string) preg_replace('/[^0-9.\-]/', '', $value);

        return (string) preg_replace('/\.{2,}/', '.', $value);
    }

    private function toCurrencyEnum(string $raw): string
    {
        $value = trim($raw);
        if ($value === '') {
            return '';
        }

        return in_array(strtoupper($value), ['IDR', 'RP'], true) ? 'rp' : strtolower($value);
    }
}
