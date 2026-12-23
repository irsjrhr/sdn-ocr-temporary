<?php

namespace App\Services\OCRServices\Nanonets;

use App\Services\OCRServices\DTO\CleanNanonetsDataDTO;
use App\Services\OCRServices\UtilityClass\WebhookFileNaming;

class NanonetsParserFacade
{
    public function __construct(
        private readonly NanonetsUrlExtractor $urlExtractor,
        private readonly NanonetsInvoiceFinder $invoiceFinder,
        private readonly PayloadTransformer $transformer,
        private readonly WebhookFileNaming $fileNaming
    ) {}

    public function parseWebhook(array $rawBody, string $sourceType, bool $includePdf): CleanNanonetsDataDTO
    {
        // 1. Ekstrak nomor invoice dan URL dokumen dari payload Nanonets
        $rawInvoice = $this->invoiceFinder->findInvoiceNumber($rawBody);
        $originalUrl = $this->urlExtractor->extractOriginalUrl($rawBody);

        // 2. Tentukan nama file yang aman (mengikuti pola webhook-nanonets-master)
        $fileStem = $this->fileNaming->generateFileStem($sourceType, $rawInvoice);
        $documentFileName = $includePdf ? $fileStem . '.pdf' : $fileStem . '.json';

        $inputFileName = NanonetsPayloadHelper::getResultValue($rawBody, 'input');
        $innerDocumentName = $includePdf
            ? $fileStem . '.pdf'
            : (is_string($inputFileName) && trim($inputFileName) !== '' ? trim($inputFileName) : $fileStem . '.pdf');

        // 3. Transform payload ke struktur export standar
        $cleanPayload = $this->transformer->buildCleanPayload($rawBody, $innerDocumentName, $originalUrl);

        return new CleanNanonetsDataDTO($cleanPayload, $documentFileName, $originalUrl);
    }
}
