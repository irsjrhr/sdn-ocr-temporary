<?php

namespace App\Http\Controllers;

use App\Services\LocalOcrStorageService;
use App\Services\OCRServices\OCRFacade;
use App\Services\OCRServices\UtilityClass\WebhookLocalStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use ZipArchive;

class OcrController extends Controller
{
    protected string $bucket;

    public function __construct()
    {
        $this->bucket = env('OCR_MINIO_BUCKET', 'sdn-ocr');
    }

    /**
     * Menampilkan daftar Business Unit dari storage lokal.
     * Route: GET /ocr/storage
     */
    public function storage_index(Request $request)
    {
        return view('ocr.storage.index');
    }

    /**
     * Menampilkan daftar Business Unit dari storage lokal (Async).
     * Route: GET /ocr/storage/async
     */
    public function storage_index_async(Request $request)
    {
        $data_businessUnits = [];
        $pagination = null;

        try {
            $result = LocalOcrStorageService::listDirectories_byBucket(
                '/',
                $this->bucket,
                $request->query('search'),
                $request->query('startDate'),
                $request->query('endDate'),
                (int) $request->query('page', 1),
                (int) $request->query('limit', 100)
            );

            $data_businessUnits = $result['data'] ?? [];
            $pagination = $result['pagination'] ?? null;
        } catch (\Throwable $e) {
            Log::error('Exception fetch Business Units: ' . $e->getMessage());
        }

        return view('ocr.storage.index_async', compact('data_businessUnits', 'pagination'));
    }

    /**
     * Menampilkan daftar dokumen di dalam sebuah Business Unit (JTI, ULI, dll).
     * Route: GET /ocr/storage/{business_unit}
     */
    public function storage_businessUnit(Request $request, string $business_unit)
    {
        return view('ocr.storage.business_unit', compact('business_unit'));
    }

    /**
     * Menampilkan daftar dokumen di dalam sebuah Business Unit (Async).
     * Route: GET /ocr/storage/{business_unit}/async
     */
    public function storage_businessUnit_async(Request $request, string $business_unit)
    {
        $sorting_keyword = $request->query('sorting_keyword');
        $data_files = [];
        $pagination = [];

        try {
            $result = LocalOcrStorageService::listFiles_byDirectories(
                $business_unit,
                $this->bucket,
                $request->query('search'),
                $sorting_keyword,
                $request->query('startDate'),
                $request->query('endDate'),
                (int) $request->query('page', 1),
                (int) $request->query('limit', 100),
                false
            );

            $data_files = $result['data'] ?? [];
            $pagination = $result['pagination'] ?? [];
        } catch (\Throwable $e) {
            Log::error("Exception fetch Files Documents untuk BU {$business_unit}: " . $e->getMessage());
        }

        return view('ocr.storage.business_unit_async', compact('business_unit', 'data_files', 'pagination', 'sorting_keyword'));
    }

    /**
     * Preview file lokal secara inline untuk modal viewer.
     * Route: GET /ocr/storage-preview
     */
    public function previewFile(Request $request)
    {
        $relativePath = $request->query('path');
        $version = $request->query('version');

        $fullPath = $relativePath
            ? LocalOcrStorageService::resolveLocalFilePath($relativePath, $version)
            : null;

        if (! $fullPath || ! File::exists($fullPath)) {
            abort(404, 'File tidak ditemukan di storage lokal.');
        }

        $mime = match (strtolower(pathinfo($fullPath, PATHINFO_EXTENSION))) {
            'pdf' => 'application/pdf',
            'json' => 'application/json; charset=UTF-8',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'csv' => 'text/csv; charset=UTF-8',
            'txt' => 'text/plain; charset=UTF-8',
            default => 'application/octet-stream',
        };

        return response()->stream(function () use ($fullPath) {
            echo File::get($fullPath);
        }, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . basename($fullPath) . '"',
        ]);
    }

    /**
     * Download satu file dari storage lokal.
     * Route: GET /ocr/storage-download
     */
    public function downloadFile(Request $request)
    {
        $urlRaw = $request->query('url');
        $dataUrl = get_data_downloadFileVersion($urlRaw);
        $url = $dataUrl['url_file'];
        $versionLabel = $dataUrl['version_file'] ?? $request->query('version');

        if (str_starts_with($url, 'http%3A') || str_starts_with($url, 'https%3A')) {
            $url = urldecode($url);
        }

        if (empty($url)) {
            return back()->with('error', 'URL download tidak ditemukan.');
        }

        $parsedQuery = parse_url($url, PHP_URL_QUERY);
        parse_str($parsedQuery ?? '', $queryParams);

        $relativePath = $queryParams['path'] ?? null;
        $version = $queryParams['version'] ?? $versionLabel;

        $fullPath = $relativePath
            ? LocalOcrStorageService::resolveLocalFilePath($relativePath, $version)
            : null;

        if (! $fullPath || ! File::exists($fullPath)) {
            return back()->with('error', 'File tidak ditemukan di storage lokal.');
        }

        $originalName = basename($relativePath);
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $nameOnly = pathinfo($originalName, PATHINFO_FILENAME);
        $downloadName = $versionLabel
            ? $nameOnly . '-' . $versionLabel . ($extension ? '.' . $extension : '')
            : $originalName;

        return response()->streamDownload(function () use ($fullPath) {
            echo File::get($fullPath);
        }, $downloadName);
    }

    /**
     * Download beberapa file sekaligus sebagai arsip ZIP dari storage lokal.
     * Route: POST /ocr/storage-download-multiple
     */
    public function downloadFileMultiple(Request $request)
    {
        $urlsString = $request->input('url_download_multiple');
        $urls = json_decode((string) $urlsString, true);

        if (empty($urls) || ! is_array($urls)) {
            return back()->with('error', 'URL download tidak ditemukan atau tidak valid. Pastikan ada file yang dipilih.');
        }

        $publicDir = storage_path('app/public');
        if (! File::exists($publicDir)) {
            File::makeDirectory($publicDir, 0755, true);
        }

        $zipFileName = 'dokumen_ocr_' . date('Ymd_His') . '.zip';
        $zipFilePath = $publicDir . DIRECTORY_SEPARATOR . $zipFileName;

        $zip = new ZipArchive();
        if ($zip->open($zipFilePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'Sistem gagal membuat file ZIP.');
        }

        $addedCount = 0;

        foreach ($urls as $urlRaw) {
            $dataUrl = get_data_downloadFileVersion($urlRaw);
            $url = $dataUrl['url_file'];
            $versionLabel = $dataUrl['version_file'] ?? null;

            if (str_starts_with($url, 'http%3A') || str_starts_with($url, 'https%3A')) {
                $url = urldecode($url);
            }

            $parsedQuery = parse_url($url, PHP_URL_QUERY);
            parse_str($parsedQuery ?? '', $queryParams);

            $relativePath = $queryParams['path'] ?? null;
            $version = $queryParams['version'] ?? $versionLabel;

            $fullPath = $relativePath
                ? LocalOcrStorageService::resolveLocalFilePath($relativePath, $version)
                : null;

            if ($fullPath && File::exists($fullPath)) {
                $originalName = basename($relativePath);
                $extension = pathinfo($originalName, PATHINFO_EXTENSION);
                $nameOnly = pathinfo($originalName, PATHINFO_FILENAME);
                $zipEntryName = $versionLabel
                    ? $nameOnly . '-' . $versionLabel . ($extension ? '.' . $extension : '')
                    : $originalName;

                $zip->addFile($fullPath, $zipEntryName);
                $addedCount++;
            }
        }

        $zip->close();

        if ($addedCount === 0 || ! File::exists($zipFilePath)) {
            if (File::exists($zipFilePath)) {
                @unlink($zipFilePath);
            }

            return back()->with('error', 'Tidak ada file valid yang dapat dikemas ke ZIP.');
        }

        return response()->streamDownload(function () use ($zipFilePath) {
            echo File::get($zipFilePath);
            @unlink($zipFilePath);
        }, $zipFileName, [
            'Content-Type' => 'application/zip',
        ]);
    }

    /**
     * Download seluruh file aktif dalam satu Business Unit sebagai arsip ZIP.
     * Route: GET /ocr/storage-download-bu/{business_unit}
     */
    public function downloadBusinessUnitZip(string $business_unit)
    {
        $safeBu = basename($business_unit);
        $buDir = LocalOcrStorageService::getRootPath() . DIRECTORY_SEPARATOR . $safeBu;

        if (! File::isDirectory($buDir)) {
            return back()->with('error', "Direktori Business Unit {$safeBu} tidak ditemukan.");
        }

        $files = collect(File::files($buDir))
            ->reject(fn($file) => str_starts_with($file->getFilename(), '.'))
            ->values();

        if ($files->isEmpty()) {
            return back()->with('error', "Belum ada dokumen di direktori {$safeBu}.");
        }

        $publicDir = storage_path('app/public');
        if (! File::exists($publicDir)) {
            File::makeDirectory($publicDir, 0755, true);
        }

        $zipFileName = "dokumen_ocr_{$safeBu}_" . date('Ymd_His') . '.zip';
        $zipFilePath = $publicDir . DIRECTORY_SEPARATOR . $zipFileName;

        $zip = new ZipArchive();
        if ($zip->open($zipFilePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'Sistem gagal membuat file ZIP.');
        }

        foreach ($files as $file) {
            $zip->addFile($file->getPathname(), $file->getFilename());
        }

        $zip->close();

        return response()->streamDownload(function () use ($zipFilePath) {
            echo File::get($zipFilePath);
            @unlink($zipFilePath);
        }, $zipFileName, [
            'Content-Type' => 'application/zip',
        ]);
    }

    /**
     * Simulasi upload JSON testing ke storage lokal (JTI & ULI).
     * Route: GET /api/testing_upload_ocr
     */
    public function testing_upload_ocr(Request $request, WebhookLocalStorageService $webhookLocalStorageService): JsonResponse
    {
        $jsonFilePath = 'webhook-data/contoh_response.json';

        try {
            $requestedBu = strtoupper((string) $request->query('bu', ''));
            $targetBus = in_array($requestedBu, ['JTI', 'ULI'], true) ? [$requestedBu] : ['JTI', 'ULI'];
            $uploadedUrls = [];

            foreach ($targetBus as $bu) {
                $fileName = 'testing_' . strtolower($bu) . '_' . date('Ymd_His') . '.json';
                $url = $webhookLocalStorageService->uploadWebhookJsonToLocalStorage(
                    $jsonFilePath,
                    $bu,
                    $fileName
                );
                $uploadedUrls[$bu] = $url;
            }

            Log::info('TESTING_UPLOAD_LOCAL_STORAGE', [
                'status' => 200,
                'target_bus' => $targetBus,
                'urls' => $uploadedUrls,
            ]);

            return response()->json([
                'status' => 'accepted',
                'message' => 'Upload JSON testing to local OCR storage (JTI & ULI) success.',
                'results' => $uploadedUrls,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to upload JSON: ' . $e->getMessage(),
            ], 500);
        }
    }
    /**
     * Endpoint penerima Webhook OCR (tanpa autentikasi API key).
     * Route: POST /api/v1/webhook
     */
    public function store(Request $request, OCRFacade $ocrFacade): JsonResponse
    {
        return $ocrFacade->OCRWebhook($request);
    }
}
