# Project Rules — SDN OCR Storage

1. **Storage Source of Truth:**
   - Semua fitur listing, preview, download, dan penyimpanan webhook wajib menggunakan `LocalOcrStorageService::getRootPath()` (`storage/app/ocr-storage`).
2. **Versioning Integrity:**
   - Jangan menambahkan suffix `-v1` / `-v2` secara manual pada nama file hasil webhook; biarkan `LocalOcrStorageService::uploadFile()` mengelola arsip ke `.versions/`.
   - Folder/file berawalan titik (`.versions`, dll.) wajib dikecualikan dari listing file aktif.
3. **Authentication Boundary:**
   - Route web (`/`, `/ocr/*`) wajib berada di dalam middleware `static.auth`.
   - Route API webhook (`POST /api/v1/webhook`) di `routes/api.php` harus tetap dapat diakses tanpa session browser.
4. **UI & Async Pattern:**
   - Halaman index dan detail Business Unit menggunakan pola async (`index_async.blade.php` dan `business_unit_async.blade.php`) yang dimuat melalui `public/assets/js/ocr/core.js`.
   - Dropdown filter di dalam `.project-header` wajib memiliki `overflow: visible` dan `z-index` tinggi agar tidak terpotong.
