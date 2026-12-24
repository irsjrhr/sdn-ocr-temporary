# AI Project Context — SDN OCR Storage

## Ringkasan Proyek
- **Framework:** Laravel (PHP) + Blade + Bootstrap 5 + jQuery
- **Fungsi:** Menerima webhook OCR (format Nanonets), menyimpan hasil JSON ke local storage dengan auto-versioning, dan menyajikannya lewat antarmuka web Storage Explorer.
- **Root Storage Lokal:** `storage/app/ocr-storage/{BUSINESS_UNIT}/` (dikonfigurasi di `config/filesystems.php` disk `ocr_local`).

## Autentikasi & Pembatasan Akses
- Menggunakan autentikasi sesi statis (tanpa database user).
- Akun default di `app/Http/Controllers/AuthController.php`:
  - `superadmin` / `superadmin123` (`Super Administrator` — akses penuh termasuk `/ocr/logs`)
  - `ap.analyst@sdn.id` / `@apocr123` (`AP OCR Analyst`)
  - `admin` / `admin123` (`Administrator`)
  - `operator` / `operator123` (`OCR Operator`)
- Modul Monitoring Log (`/ocr/logs*`) dibatasi khusus `superadmin` melalui `SuperAdminOnlyMiddleware` (`superadmin.only`).
- Endpoint `POST /api/v1/webhook` tidak memerlukan login maupun API key.

## Database Logging (PostgreSQL `pgsql_ocr`)
- Koneksi `pgsql_ocr` di `config/database.php` (Neon PostgreSQL, env `DB_OCR_*`).
- Tabel `ocr_webhook_logs` menyimpan seluruh metadata request, headers, raw body, payload, hasil transformasi, dan status (`WebhookLog` + `WebhookLogObserver` + `SoftDeletes`).

## Repository
- **Remote `origin`:** `https://github.com/irsjrhr/sdn-ocr-temporary.git` (branch `main`)

## Alur Data
`Third-party -> POST /api/v1/webhook -> OCRFacade -> OCRWebhook -> LocalOcrStorageService::uploadFile() -> storage/app/ocr-storage/{BU}/ <- OcrController (Web View)`
