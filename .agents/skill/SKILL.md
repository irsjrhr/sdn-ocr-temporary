---
name: sdn-ocr-storage-guide
description: Panduan pengembangan, pengujian, dan pemeliharaan aplikasi SDN OCR Storage.
---

# SDN OCR Storage — Agent Skill

## Quick Commands
- Cek sintaks PHP: `php -l app/Services/LocalOcrStorageService.php`
- Cek daftar route: `php artisan route:list`
- Jalankan server lokal: `php artisan serve`

## Lokasi Penting
- Akun login statis: `app/Http/Controllers/AuthController.php` (`STATIC_USERS`: `ap.analyst@sdn.id`, `admin`, `operator`)
- Middleware auth: `app/Http/Middleware/StaticAuthMiddleware.php`
- Storage & versioning: `app/Services/LocalOcrStorageService.php`
- Webhook receiver: `app/Services/OCRServices/OCRFacade.php` & `BusinessClass/OCRWebhook.php` (`POST /api/v1/webhook`)
- Postman collection: `postman/SDN_OCR_Storage.postman_collection.json`
- Repository GitHub: `https://github.com/irsjrhr/sdn-ocr-temporary.git` (branch `main`)

## Checklist Perubahan
- Jika mengubah filter/sorting di `LocalOcrStorageService`, pastikan `$filteredVersions` juga ikut terfilter untuk `startDate`/`endDate`.
- Jika menambah route web baru untuk Storage Explorer, pastikan masuk grup `Route::middleware('static.auth')` di `routes/web.php`.
