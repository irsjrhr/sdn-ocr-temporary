<?php

namespace App\Services\OCRServices\DTO;

class OCRWebhookDTO
{
    public function __construct(
        public readonly array $body,
        public readonly ?string $sourceType,
        public readonly ?string $transactionId,
        public readonly bool $includePdf
    ) {}

    /**
     * Helper untuk membuat DTO dari Request.
     */
    public static function fromRequest(array $body, ?string $sourceType, ?string $transactionId, bool $includePdf): self
    {
        return new self($body, $sourceType, $transactionId, $includePdf);
    }
}
