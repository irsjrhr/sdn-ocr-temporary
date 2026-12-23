<?php

use App\Http\Controllers\OcrController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return 'WELCOME TO OCR BACKEND';
});

Route::get('/testing_upload_ocr', [OcrController::class, 'testing_upload_ocr']);

Route::prefix('v1')->group(function () {
    Route::post('/webhook', [OcrController::class, 'store']);
});
