# AI Coding & UI Conventions

1. **Async Table / Grid Pattern:**
   - Halaman utama (`index.blade.php`, `business_unit.blade.php`) hanya memuat kerangka header, filter, dan container `#load_data_async`.
   - Data dirender oleh partial `index_async.blade.php` dan `business_unit_async.blade.php` melalui AJAX di `public/assets/js/ocr/core.js`.
2. **Sidebar & Layout:**
   - Sidebar utama (`#sidebarRail`) hanya berisi menu **Storage**.
   - Sidebar kedua (`#sidebarSub`) menggunakan palet hijau yang didefinisikan di `public/assets/css/layout.css`.
   - `.project-header` wajib `overflow: visible` agar dropdown filter tidak terpotong.
3. **Storage & Versioning:**
   - Gunakan selalu `LocalOcrStorageService` untuk mengakses file lokal agar mekanisme `.versions/` tetap konsisten.
