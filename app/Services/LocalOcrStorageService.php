<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class LocalOcrStorageService
{
    /**
     * Root path untuk simulasi storage lokal (menggantikan bucket MinIO S3).
     */
    public static function getRootPath(): string
    {
        $root = config('filesystems.disks.ocr_local.root', storage_path('app/ocr-storage'));
        if (! File::exists($root)) {
            File::makeDirectory($root, 0755, true);
        }

        return $root;
    }

    /**
     * Format ukuran bytes menjadi string yang mudah dibaca.
     */
    public static function formatBytes(int $bytes, int $precision = 2): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $pow = (int) floor(log($bytes, 1024));
        $pow = min($pow, count($units) - 1);

        return round($bytes / (1024 ** $pow), $precision) . ' ' . $units[$pow];
    }

    /**
     * Pencarian menggunakan Regex atau multiple keyword dipisah titik koma (;).
     */
    protected static function searchUsingRegex(string $name, ?string $search): bool
    {
        if ($search === null || trim($search) === '') {
            return true;
        }

        $keywords = explode(';', $search);

        foreach ($keywords as $keyword) {
            $keyword = trim($keyword);
            if ($keyword === '') {
                continue;
            }

            $pattern = $keyword;
            if (@preg_match($pattern, '') === false) {
                $pattern = '/' . $keyword . '/i';
                if (@preg_match($pattern, '') === false) {
                    $pattern = '/' . preg_quote($keyword, '/') . '/i';
                }
            }

            if (@preg_match($pattern, $name) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Sorting data file lokal sesuai keyword `kolom|ASC|DESC`.
     */
    protected static function sortingData(array $data, ?string $sortingKeyword = null): array
    {
        $sortBy = 'last_modified';
        $sortOrder = 'DESC';

        if (! empty($sortingKeyword)) {
            $parts = explode('|', $sortingKeyword);
            if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
                $sortBy = $parts[0];
                $sortOrder = strtoupper($parts[1]) === 'ASC' ? 'ASC' : 'DESC';
            }
        }

        usort($data, function ($a, $b) use ($sortBy, $sortOrder) {
            if ($sortBy === 'size') {
                $valA = $a['size_bytes'] ?? 0;
                $valB = $b['size_bytes'] ?? 0;
                $cmp = $valA <=> $valB;
            } elseif ($sortBy === 'last_modified') {
                $valA = $a['timestamp'] ?? 0;
                $valB = $b['timestamp'] ?? 0;
                $cmp = $valA <=> $valB;
            } else {
                $valA = (string) ($a[$sortBy] ?? '');
                $valB = (string) ($b[$sortBy] ?? '');
                $cmp = strnatcasecmp($valA, $valB);
            }

            if ($cmp === 0) {
                return 0;
            }

            return $sortOrder === 'ASC' ? $cmp : -$cmp;
        });

        return $data;
    }

    /**
     * Hitung ringkasan dokumen di dalam sebuah direktori Business Unit.
     */
    public static function totalDocumentsByDirectoryBU(string $dirName): array
    {
        $buPath = self::getRootPath() . DIRECTORY_SEPARATOR . basename($dirName);
        if (! File::isDirectory($buPath)) {
            return [
                'total_file_all' => 0,
                'total_file_active' => 0,
                'total_file_versioning' => 0,
            ];
        }

        $activeFiles = self::collectActiveFiles($buPath);
        $totalActive = count($activeFiles);
        $totalVersioning = 0;

        foreach ($activeFiles as $file) {
            $versions = self::getFileVersions($dirName, $file->getFilename(), $file->getPathname());
            $totalVersioning += count($versions);
        }

        return [
            'total_file_all' => $totalVersioning,
            'total_file_active' => $totalActive,
            'total_file_versioning' => max(0, $totalVersioning - $totalActive),
        ];
    }

    /**
     * Mengambil daftar Business Unit (direktori) dari local storage.
     */
    public static function listDirectories_byBucket(
        string $prefix = '/',
        string $bucket = 'sdn-ocr',
        ?string $search = null,
        ?string $startDate = null,
        ?string $endDate = null,
        int $page = 1,
        int $limit = 100
    ): array {
        $root = self::getRootPath();
        $startTs = $startDate ? strtotime($startDate . ' 00:00:00') : null;
        $endTs = $endDate ? strtotime($endDate . ' 23:59:59') : null;

        $directories = File::directories($root);
        $result = [];

        foreach ($directories as $dirPath) {
            $dirname = basename($dirPath);
            if (str_starts_with($dirname, '.')) {
                continue;
            }

            if (! self::searchUsingRegex($dirname, $search)) {
                continue;
            }

            $lastModifiedTs = self::resolveDirectoryLastModified($dirPath);

            if ($startTs && $lastModifiedTs && $lastModifiedTs < $startTs) {
                continue;
            }

            if ($endTs && $lastModifiedTs && $lastModifiedTs > $endTs) {
                continue;
            }

            $result[] = [
                'path' => $dirname,
                'name' => $dirname,
                'last_modified' => $lastModifiedTs ? date('Y-m-d H:i:s', $lastModifiedTs) : null,
                'total_documents' => self::totalDocumentsByDirectoryBU($dirname),
            ];
        }

        $result = collect($result)->sortByDesc('last_modified')->values()->all();

        $total = count($result);
        $limit = max(1, $limit);
        $page = max(1, $page);
        $paginated = array_slice($result, ($page - 1) * $limit, $limit);

        return [
            'data' => $paginated,
            'pagination' => [
                'total' => $total,
                'per_page' => $limit,
                'current_page' => $page,
                'last_page' => (int) max(1, ceil($total / $limit)),
            ],
        ];
    }

    /**
     * Mengambil daftar dokumen di dalam sebuah Business Unit dari local storage.
     */
    public static function listFiles_byDirectories(
        string $directory,
        string $bucket = 'sdn-ocr',
        ?string $search = null,
        ?string $sortingKeyword = null,
        ?string $startDate = null,
        ?string $endDate = null,
        int $page = 1,
        int $limit = 100,
        bool $includeVersions = false
    ): array {
        $safeBu = basename($directory);
        $buPath = self::getRootPath() . DIRECTORY_SEPARATOR . $safeBu;

        if (! File::isDirectory($buPath)) {
            return [
                'data' => [],
                'pagination' => [
                    'total' => 0,
                    'per_page' => $limit,
                    'current_page' => $page,
                    'last_page' => 1,
                ],
            ];
        }

        $startTs = $startDate ? strtotime($startDate . ' 00:00:00') : null;
        $endTs = $endDate ? strtotime($endDate . ' 23:59:59') : null;

        try {
            $activeFiles = self::collectActiveFiles($buPath);
            $fileResult = [];

            foreach ($activeFiles as $file) {
                $filename = $file->getFilename();
                if (! self::searchUsingRegex($filename, $search)) {
                    continue;
                }

                $versions = self::getFileVersions($safeBu, $filename, $file->getPathname());
                $filteredVersions = [];

                foreach ($versions as $ver) {
                    $ts = $ver['timestamp'];
                    if ($startTs && $ts < $startTs) {
                        continue;
                    }
                    if ($endTs && $ts > $endTs) {
                        continue;
                    }

                    $filteredVersions[] = $ver;
                }

                if (empty($filteredVersions)) {
                    continue;
                }

                if ($includeVersions) {
                    foreach ($filteredVersions as $ver) {
                        $ver['list_file_version'] = $filteredVersions;
                        $fileResult[] = $ver;
                    }
                } else {
                    $primary = collect($filteredVersions)->firstWhere('is_latest', true) ?? $filteredVersions[0];
                    $primary['list_file_version'] = $filteredVersions;
                    $fileResult[] = $primary;
                }
            }

            $fileResult = self::sortingData($fileResult, $sortingKeyword);

            $total = count($fileResult);
            $limit = max(1, $limit);
            $page = max(1, $page);
            $paginated = array_slice($fileResult, ($page - 1) * $limit, $limit);

            return [
                'data' => $paginated,
                'pagination' => [
                    'total' => $total,
                    'per_page' => $limit,
                    'current_page' => $page,
                    'last_page' => (int) max(1, ceil($total / $limit)),
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('Gagal membaca file OCR lokal: ' . $e->getMessage());

            return [
                'data' => [],
                'pagination' => [
                    'total' => 0,
                    'per_page' => $limit,
                    'current_page' => 1,
                    'last_page' => 1,
                ],
            ];
        }
    }

    /**
     * Resolusi path absolut file lokal (mendukung parameter versi).
     */
    public static function resolveLocalFilePath(string $relativePath, ?string $version = null): ?string
    {
        $cleanPath = ltrim(str_replace(['\\', '..'], ['/', ''], $relativePath), '/');
        $parts = explode('/', $cleanPath, 2);
        if (count($parts) < 2) {
            return null;
        }

        [$bu, $filename] = $parts;
        $bu = basename($bu);
        $filename = basename($filename);
        $buDir = self::getRootPath() . DIRECTORY_SEPARATOR . $bu;
        $activeFile = $buDir . DIRECTORY_SEPARATOR . $filename;

        if (! empty($version)) {
            $versionDir = $buDir . DIRECTORY_SEPARATOR . '.versions' . DIRECTORY_SEPARATOR . $filename;
            if (File::isDirectory($versionDir)) {
                $matched = glob($versionDir . DIRECTORY_SEPARATOR . $version . '_*');
                if (! empty($matched) && File::exists($matched[0])) {
                    return $matched[0];
                }
            }
        }

        return File::exists($activeFile) ? $activeFile : null;
    }

    /**
     * Simpan file ke storage lokal (`storage/app/ocr-storage/{BU}/{filename}`).
     * Jika file dengan nama sama sudah ada, versi sebelumnya otomatis diarsipkan ke `.versions/`.
     */
    public static function uploadFile(string $relativePath, string $contents, string $bucket = 'sdn-ocr'): string|false
    {
        $cleanPath = ltrim(str_replace(['\\', '..'], ['/', ''], $relativePath), '/');
        $parts = explode('/', $cleanPath, 2);
        if (count($parts) < 2) {
            return false;
        }

        $bu = basename($parts[0]);
        $filename = basename($parts[1]);
        $buDir = self::getRootPath() . DIRECTORY_SEPARATOR . $bu;
        $targetFile = $buDir . DIRECTORY_SEPARATOR . $filename;

        if (! File::isDirectory($buDir)) {
            File::makeDirectory($buDir, 0755, true);
        }

        // Arsipkan versi sebelumnya jika file sudah ada
        if (File::exists($targetFile)) {
            $versionDir = $buDir . DIRECTORY_SEPARATOR . '.versions' . DIRECTORY_SEPARATOR . $filename;
            if (! File::isDirectory($versionDir)) {
                File::makeDirectory($versionDir, 0755, true);
            }
            $existingCount = count(File::files($versionDir));
            $nextVer = 'v' . ($existingCount + 1);
            $archivePath = $versionDir . DIRECTORY_SEPARATOR . $nextVer . '_' . $filename;
            File::move($targetFile, $archivePath);
        }

        File::put($targetFile, $contents);

        return route('ocr.storage.preview', ['path' => $bu . '/' . $filename]);
    }

    /**
     * Ambil daftar file aktif di root direktori BU (mengecualikan folder tersembunyi).
     */
    protected static function collectActiveFiles(string $buPath): array
    {
        return collect(File::files($buPath))
            ->reject(fn ($file) => str_starts_with($file->getFilename(), '.'))
            ->values()
            ->all();
    }

    /**
     * Ambil semua versi file (versi lama di `.versions/{filename}` + versi aktif terbaru).
     */
    protected static function getFileVersions(string $bu, string $filename, string $activePathname): array
    {
        $relativePath = $bu . '/' . $filename;
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $versionDir = self::getRootPath() . DIRECTORY_SEPARATOR . $bu . DIRECTORY_SEPARATOR . '.versions' . DIRECTORY_SEPARATOR . $filename;

        $versions = [];
        $vNum = 1;

        if (File::isDirectory($versionDir)) {
            $archivedFiles = collect(File::files($versionDir))
                ->sortBy(fn ($f) => $f->getMTime())
                ->values();

            foreach ($archivedFiles as $arch) {
                $label = 'v' . $vNum;
                if (preg_match('/^(v\d+)_/i', $arch->getFilename(), $m)) {
                    $label = strtolower($m[1]);
                }
                $sizeBytes = $arch->getSize();
                $ts = $arch->getMTime();

                $versions[] = [
                    'name' => $filename,
                    'path' => $relativePath,
                    'extension' => $extension,
                    'size' => self::formatBytes($sizeBytes),
                    'size_bytes' => $sizeBytes,
                    'timestamp' => $ts,
                    'last_modified' => date('Y-m-d H:i:s', $ts),
                    'created_at' => date('Y-m-d H:i:s', $ts),
                    'version_id' => $label,
                    'version_label' => $label,
                    'is_latest' => false,
                    'temporary_url' => route('ocr.storage.preview', ['path' => $relativePath, 'version' => $label]),
                ];
                $vNum++;
            }
        }

        $activeSize = filesize($activePathname) ?: 0;
        $activeTs = filemtime($activePathname) ?: time();
        $latestLabel = 'v' . $vNum;

        $versions[] = [
            'name' => $filename,
            'path' => $relativePath,
            'extension' => $extension,
            'size' => self::formatBytes($activeSize),
            'size_bytes' => $activeSize,
            'timestamp' => $activeTs,
            'last_modified' => date('Y-m-d H:i:s', $activeTs),
            'created_at' => date('Y-m-d H:i:s', $activeTs),
            'version_id' => $latestLabel,
            'version_label' => $latestLabel,
            'is_latest' => true,
            'temporary_url' => route('ocr.storage.preview', ['path' => $relativePath, 'version' => $latestLabel]),
        ];

        return array_reverse($versions);
    }

    /**
     * Ambil timestamp modifikasi terbaru dari direktori BU atau file di dalamnya.
     */
    protected static function resolveDirectoryLastModified(string $dirPath): int
    {
        $latest = filemtime($dirPath) ?: time();
        foreach (self::collectActiveFiles($dirPath) as $file) {
            $mTime = $file->getMTime();
            if ($mTime > $latest) {
                $latest = $mTime;
            }
        }

        return $latest;
    }
}
