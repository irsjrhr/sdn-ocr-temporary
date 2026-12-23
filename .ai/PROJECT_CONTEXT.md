# AI Project Context — SDN OCR Storage

## Ringkasan Proyek
- **Framework:** Laravel (PHP) + Blade + Bootstrap 5 + jQuery
- **Fungsi:** Menerima webhook OCR (format Nanonets), menyimpan hasil JSON ke local storage dengan auto-versioning, dan menyajikannya lewat antarmuka web Storage Explorer.
- **Root Storage Lokal:** `storage/app/ocr-storage/{BUSINESS_UNIT}/` (dikonfigurasi di `config/filesystems.php` disk `ocr_local`).

## Autentikasi
- Menggunakan autentikasi sesi statis (tanpa database user, tanpa autorisasi/RBAC).
- Akun default di `app/Http/Controllers/AuthController.php`:
  - `admin` / `admin123`
  - `operator` / `operator123`
- Endpoint `POST /api/v1/webhook` tidak memerlukan login maupun API key.

## Alur Data
`Third-party -> POST /api/v1/webhook -> OCRFacade -> OCRWebhook -> LocalOcrStorageService::uploadFile() -> storage/app/ocr-storage/{BU}/ <- OcrController (Web View)`
