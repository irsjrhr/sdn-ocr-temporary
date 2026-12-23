<?php

namespace App\Services\OCRServices\Nanonets;

use App\Services\OCRServices\DTO\CleanNanonetsDataDTO;
use App\Services\OCRServices\Nanonets\NanonetsInvoiceFinder;
use App\Services\OCRServices\Nanonets\NanonetsUrlExtractor;
use App\Services\OCRServices\Nanonets\PayloadTransformer;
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
        // 1. Ekstrak data krusial dari JSON mentah Nanonets
        $rawInvoice = $this->invoiceFinder->findInvoiceNumber($rawBody);
        $originalUrl = $this->urlExtractor->extractOriginalUrl($rawBody);

        // 2. Tentukan nama file yang aman
        $fileStem = $this->fileNaming->generateFileStem($sourceType, $rawInvoice);
        
        $documentFileName = $includePdf ? $fileStem . '.pdf' : $fileStem . '_data.json';

        // 3. Rombak payload jadi rapi
        $cleanPayload = $this->transformer->buildCleanPayload($rawBody, $documentFileName, $originalUrl);

        return new CleanNanonetsDataDTO($cleanPayload, $documentFileName, $originalUrl);
    }
}