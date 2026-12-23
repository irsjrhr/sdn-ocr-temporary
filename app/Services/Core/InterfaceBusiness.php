<?php

namespace App\Services\Core;

/**
 * ============================================================================
 * INTERFACE BUSINESS (Core Business Contract)
 * ============================================================================
 * Kontrak dasar untuk seluruh Business Class / Worker di setiap Services.
 * Seluruh business interface spesifik di masing-masing service (seperti
 * OCRWebhookInterface, PayrollProcessInterface, dll) WAJIB meng-extend interface ini
 * agar kompatibel secara universal dengan Core\JobAsync generic dispatcher.
 * ============================================================================
 */
interface InterfaceBusiness
{
    /**
     * Entry point pemrosesan business logic yang dipanggil secara generic oleh JobAsync atau runner.
     *
     * @param mixed $payload DTO atau payload data yang dibutuhkan business logic
     * @param string|null $queueJobId ID antrean dari sistem Queue Laravel (opsional)
     */
    public function process($payload, ?string $queueJobId = null): void;
}
