# 05. Monitoring Log Webhook OCR (PostgreSQL `pgsql_ocr`)

## Koneksi Database
Didefinisikan di `config/database.php` dengan nama koneksi **`pgsql_ocr`** (Neon PostgreSQL) menggunakan variabel `.env`:
- `DB_OCR_URL`, `DB_OCR_HOST`, `DB_OCR_PORT`, `DB_OCR_DATABASE`, `DB_OCR_USERNAME`, `DB_OCR_PASSWORD`, `DB_OCR_SSLMODE=require`.

## Tabel `ocr_webhook_logs`
Migration: `database/migrations/2026_12_24_000001_create_ocr_webhook_logs_table.php` (`$withinTransaction = false` untuk kompatibilitas Neon PgBouncer).

Setiap request ke `POST /api/v1/webhook` dicatat oleh `App\Services\Core\Logging` dalam 2 baris yang terhubung lewat `transaction_id`:
1. **`Synchronous` (`OCRFacade`):** `http_method`, `request_url`, `client_ip`, `user_agent`, `request_headers`, `query_params`, `sender_json`, `raw_body`, `request_payload`, `status`, `http_status`, `response_payload`, dan `error_trace`.
2. **`Asynchronous` (`OCRWebhook`):** `document_file_name`, `document_file_url`, `transformed_payload`, `status` (`Completed`/`Failed`), `execution_time_seconds`, dan `error_trace`.

Dilengkapi mekanisme **fail-safe**: jika koneksi DB sedang bermasalah, error ditangkap dan otomatis fallback ke `storage/logs/laravel.log` & `storage/logs/webhook_requests.log`.

## Modul UI Monitoring (`/ocr/logs`)
- **Hak Akses:** Khusus user **`superadmin`** (diproteksi `SuperAdminOnlyMiddleware` / `superadmin.only`; menu sidebar disembunyikan untuk user lain).
- **Fitur:**
  - Kartu ringkasan (*Total Log*, *Success*, *Failed*, *Deleted*).
  - Tabel asynchronous (`index_async.blade.php`) dengan `WebhookLog::withTrashed()`, kolom **Deleted** (`Active` / `Deleted`), filter pencarian/status/eksekusi/BU/tanggal, serta pagination.
  - Modal detail JSON 5 tab (*Request Payload*, *Headers & Sender*, *Transformed Result*, *Response / Error*, *Raw Body*).
  - Soft Delete & Restore dengan `WebhookLogObserver`.
