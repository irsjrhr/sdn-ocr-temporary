# Dokumentasi SDN OCR Storage

Selamat datang di dokumentasi teknis **SDN OCR Storage** — aplikasi penerima webhook OCR (Nanonets) berbasis Laravel dengan penyimpanan local filesystem, auto-versioning, dan antarmuka Storage Explorer.

## Daftar Isi
1. [01_AUTENTIKASI.md](01_AUTENTIKASI.md) — Skema autentikasi statis berbasis session (tanpa autorisasi) & akses webhook terbuka.
2. [02_OCR_WEBHOOK_PIPELINE.md](02_OCR_WEBHOOK_PIPELINE.md) — Alur request `POST /api/v1/webhook`, validasi header/payload, dan background job.
3. [03_LOCAL_STORAGE_VERSIONING.md](03_LOCAL_STORAGE_VERSIONING.md) — Penyimpanan lokal `storage/app/ocr-storage`, mekanisme `.versions/`, filtering, sorting, dan download ZIP.
4. [04_TESTING_POSTMAN.md](04_TESTING_POSTMAN.md) — Cara menguji seluruh endpoint menggunakan Postman Collection.
5. [05_MONITORING_LOG_PGSQL.md](05_MONITORING_LOG_PGSQL.md) — Koneksi PostgreSQL `pgsql_ocr`, skema tabel `ocr_webhook_logs`, dan modul Monitoring Log `/ocr/logs` (khusus Super Admin).
