# Context & Architectural Decisions

## Keputusan Desain Utama
1. **Local Storage Menggantikan MinIO S3**
   - Seluruh operasi baca/tulis dokumen diarahkan ke disk lokal `ocr_local` (`storage/app/ocr-storage`) melalui `LocalOcrStorageService`.
   - `WebhookMinioService` dipertahankan sebagai adapter agar pipeline `OCRWebhook` tetap kompatibel dengan arsitektur asal (`C:\xampp\htdocs\My_Script\ocr`), namun implementasinya memanggil `LocalOcrStorageService::uploadFile()`.

2. **Auto-Versioning Berbasis Filesystem**
   - Tidak menggunakan tabel database untuk versioning.
   - File aktif terbaru selalu berada di luar folder `.versions/` (`storage/app/ocr-storage/{BU}/{filename}`).
   - Setiap kali ada upload/webhook masuk dengan nama file yang sama, file lama otomatis diarsipkan ke `storage/app/ocr-storage/{BU}/.versions/{filename}/v{N}_{filename}`.

3. **Autentikasi Statis Tanpa Autorisasi**
   - Halaman web (`/ocr/*`) dilindungi autentikasi session sederhana (`StaticAuthMiddleware`) dengan daftar akun statis di `AuthController::STATIC_USERS`.
   - Tidak ada role-based access control (RBAC) atau permission gate; semua user yang berhasil login memiliki akses penuh.
   - Endpoint webhook (`POST /api/v1/webhook`) sengaja tidak memakai API key middleware agar mudah diuji dan menerima payload langsung dari third-party.

4. **UI & Filtering**
   - Sidebar utama (`#sidebarRail`) hanya menampilkan menu **Storage**.
   - Sidebar kedua (`#sidebarSub`) menggunakan **Green Palette** (`#dcfce7` → `#bbf7d0`).
   - Filter tanggal (`startDate`/`endDate`) di `LocalOcrStorageService::listFiles_byDirectories()` mengecek seluruh versi dokumen sehingga dokumen tetap muncul selama ada versi yang cocok dengan rentang tanggal.
