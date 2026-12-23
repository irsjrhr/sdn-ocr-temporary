<?php

namespace App\Services\OCRServices\UtilityClass;

use App\Services\LocalOcrStorageService;
use Illuminate\Http\UploadedFile;

class WebhookMinioService
{
    /**
     * Menyimpan file JSON hasil OCR dari storage sementara ke storage lokal (`storage/app/ocr-storage/{BU}/`)
     * agar langsung tampil pada view `/ocr/storage`, `/ocr/storage/JTI`, dan `/ocr/storage/ULI`.
     *
     * @throws \Exception
     */
    public function uploadWebhookJsonToMinio(string $sourceFile, string $businessUnit, string $fileWithExtension)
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
