# Architecture Blueprint — SDN OCR Storage

## 1. Gambaran Umum
`sdn-ocr-storage` adalah aplikasi Laravel untuk menerima webhook hasil OCR (Nanonets), menyimpannya ke **local filesystem storage** lengkap dengan **auto-versioning**, serta menampilkannya melalui antarmuka **Storage Explorer** yang dilindungi autentikasi sesi statis.

## 2. Alur Utama (End-to-End Flow)

```text
Third-Party (Nanonets)
   │  POST /api/v1/webhook (tanpa API key)
   │  Header wajib: source-type (atau X-SDN-BU)
   ▼
OcrController::store()
   ▼
OCRFacade::OCRWebhook() [Zona Synchronous]
   ├── RequestValidation::validate()
   ├── Logging::logReceived()
   ├── JobAsync::dispatch(OCRWebhook::class, $dto)
   └── Return HTTP 200 {"status": "Accepted", "transaction-id": "..."}
   ▼
OCRWebhook::process() [Zona Background / Async]
   ├── NanonetsParserFacade::parseWebhook()
   ├── Tulis sementara ke storage/app/webhook-data/{BU}/{filename}.json
   ├── WebhookMinioService::uploadWebhookJsonToMinio()
   │      └── LocalOcrStorageService::uploadFile()
   │             ├── Jika file sudah ada -> arsipkan ke .versions/{filename}/vN_{filename}
   │             └── Simpan file terbaru di storage/app/ocr-storage/{BU}/{filename}
   └── Hapus file sementara
   ▲
   │  GET /ocr/storage & /ocr/storage/{business_unit} (dilindungi StaticAuthMiddleware)
Browser / User (Login via AuthController)
```

## 3. Komponen Utama
- **Controllers:**
  - `app/Http/Controllers/AuthController.php` — Login/logout berbasis array statis (`STATIC_USERS`, termasuk `superadmin`) + session `ocr_auth_user`.
  - `app/Http/Controllers/OcrController.php` — Endpoint webhook, testing upload, halaman Storage Explorer, preview, dan download (single/multi/BU ZIP).
  - `app/Http/Controllers/OcrWebhookLogController.php` — Modul Monitoring Log (`/ocr/logs`, async table, detail modal JSON, soft delete & restore).
- **Middleware:**
  - `app/Http/Middleware/StaticAuthMiddleware.php` (alias `static.auth`) — Proteksi route web `/ocr/*`.
  - `app/Http/Middleware/SuperAdminOnlyMiddleware.php` (alias `superadmin.only`) — Membatasi akses `/ocr/logs*` khusus `superadmin`.
- **Database & Models:**
  - Koneksi PostgreSQL `pgsql_ocr` (`config/database.php`) → tabel `ocr_webhook_logs` (`database/migrations/2026_12_24_000001_create_ocr_webhook_logs_table.php`).
  - `app/Models/WebhookLog.php` (`SoftDeletes`) & `app/Observers/WebhookLogObserver.php` (terdaftar di `AppServiceProvider`).
- **Services:**
  - `app/Services/LocalOcrStorageService.php` — Operasi direktori/file lokal, auto-versioning `.versions/`, regex search, date range filter, sorting, dan pagination.
  - `app/Services/Core/Logging.php` — Pencatatan siklus request (`Synchronous` & `Asynchronous`) ke `ocr_webhook_logs` dengan fail-safe fallback ke file log.
  - `app/Services/OCRServices/*` — Pipeline validasi, parsing & transformasi Nanonets (`PayloadTransformer`: auto-tax, 2-digit year dates, `rp` currency, multi-table `line_items`), dan penyimpanan webhook.
- **Views & Assets:**
  - `resources/views/auth/login.blade.php` — Halaman login.
  - `resources/views/layouts/sidebar.blade.php` — Dual sidebar (rail utama hanya menu `Storage`; panel kedua palet hijau; menu `Webhook Logs` khusus `superadmin`).
  - `resources/views/ocr/storage/*` & `resources/views/ocr/logs/*` — View utama dan partial `*_async.blade.php`.
  - `public/assets/js/ocr/core.js` — Controller AJAX filter, sorting, pagination, dan toggle Grid/Table view.
