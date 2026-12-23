<?php

namespace App\Services\OCRServices\DTO;

class CleanNanonetsDataDTO
{
    public function __construct(
        public readonly array $transformedPayload,
        public readonly string $documentFileName,
        public readonly string $documentFileUrl
    ) {}
}