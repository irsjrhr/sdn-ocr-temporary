<?php

if (! function_exists('create_url_downloadFileVersion')) {
    function create_url_downloadFileVersion(string $urlDownloadFile, ?string $version = null): string
    {
        return $urlDownloadFile . '||' . ($version ?? 'v1');
    }
}

if (! function_exists('get_data_downloadFileVersion')) {
    function get_data_downloadFileVersion(?string $urlConcatDownload): array
    {
        $dataUrl = explode('||', (string) $urlConcatDownload);

        return [
            'url_file' => $dataUrl[0] ?? '',
            'version_file' => $dataUrl[1] ?? null,
        ];
    }
}
