<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\OcrController;
use App\Http\Controllers\OcrWebhookLogController;
use Illuminate\Support\Facades\Route;

// Autentikasi Statis
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// OCR Storage Routes (Dilindungi Autentikasi Statis)
Route::middleware('static.auth')->group(function () {
    Route::get('/', fn () => redirect()->route('ocr.storage.index'));

    Route::controller(OcrController::class)->prefix('ocr')->group(function () {
        // View Storage Index (List Business Unit)
        Route::get('/storage', 'storage_index')->name('ocr.storage.index');
        Route::get('/storage/async', 'storage_index_async')->name('ocr.storage.index_async');

        // View Storage Business Unit (List File: JTI, ULI, dll)
        Route::get('/storage/{business_unit}', 'storage_businessUnit')->name('ocr.storage.business_unit');
        Route::get('/storage/{business_unit}/async', 'storage_businessUnit_async')->name('ocr.storage.business_unit_async');

        // Preview & Download File Lokal
        Route::get('/storage-preview', 'previewFile')->name('ocr.storage.preview');
        Route::get('/storage-download', 'downloadFile')->name('ocr.storage.download');
        Route::post('/storage-download-multiple', 'downloadFileMultiple')->name('ocr.storage.download_multiple');
        Route::get('/storage-download-bu/{business_unit}', 'downloadBusinessUnitZip')->name('ocr.storage.download_bu');
    });

    // Modul Monitoring Log Webhook OCR (Khusus Super Admin)
    Route::controller(OcrWebhookLogController::class)
        ->prefix('ocr/logs')
        ->middleware('superadmin.only')
        ->group(function () {
            Route::get('/', 'index')->name('ocr.logs.index');
            Route::get('/async', 'index_async')->name('ocr.logs.index_async');
            Route::get('/{id}', 'show')->whereNumber('id')->name('ocr.logs.show');
            Route::delete('/{id}', 'destroy')->whereNumber('id')->name('ocr.logs.destroy');
            Route::post('/{id}/restore', 'restore')->whereNumber('id')->name('ocr.logs.restore');
        });
});
