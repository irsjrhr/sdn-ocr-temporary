<?php

namespace App\Services\OCRServices\UtilityClass;

use Illuminate\Support\Facades\Log;

class UsageStateTracker
{
    public function recordUsage(string $transactionId, int $pages): void
    {
        Log::info("Mencatat penggunaan kuota untuk transaksi $transactionId sebanyak $pages halaman.");
        // Logic simpan ke database
    }
}