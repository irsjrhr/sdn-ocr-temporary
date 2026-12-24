<?php

namespace App\Services\OCRServices\UtilityClass;

use App\Services\LocalOcrStorageService;
use Illuminate\Http\UploadedFile;

class WebhookLocalStorageService
{
    /**
     * Menyimpan payload JSON hasil OCR langsung ke storage lokal (`storage/app/ocr-storage/{BU}/`)
     * tanpa melalui folder sementara `webhook-data/`.
     */
    public function saveWebhookJsonToLocalStorage(array|string $payload, string $businessUnit, string $fileWithExtension): string|false
    {
        $contents = is_array($payload)
            ? json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            : $payload;

        $path = trim($businessUnit, '/') . '/' . ltrim($fileWithExtension, '/');

        return LocalOcrStorageService::uploadFile($path, (string) $contents, 'sdn-ocr');
    }

    /**
     * Menyimpan file JSON hasil OCR dari path file di `storage/app/` ke storage lokal (`storage/app/ocr-storage/{BU}/`).
     *
     * @throws \Exception
     */
    public function uploadWebhookJsonToLocalStorage(string $sourceFile, string $businessUnit, string $fileWithExtension)
    {
        $absolutePath = storage_path('app/' . ltrim($sourceFile, '/'));
        if (! file_exists($absolutePath)) {
            throw new \Exception('File JSON tidak ditemukan di storage: ' . $absolutePath);
        }

        $uploadedFile = new UploadedFile(
            $absolutePath,
            basename($absolutePath),
            'application/json',
            null,
            true
        );

        $path = trim($businessUnit, '/') . '/' . ltrim($fileWithExtension, '/');
        $contents = file_get_contents($uploadedFile->getRealPath());

        return LocalOcrStorageService::uploadFile($path, $contents, 'sdn-ocr');
    }
}
