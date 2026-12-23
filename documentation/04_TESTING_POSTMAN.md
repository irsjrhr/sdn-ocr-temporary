# 04. Panduan Testing dengan Postman

## File Collection
Import file berikut ke Postman:
`postman/SDN_OCR_Storage.postman_collection.json`

## Konfigurasi Awal
- Buka tab **Variables** pada collection **SDN OCR Storage**.
- Sesuaikan `base_url` dengan alamat server lokal Anda (default: `http://127.0.0.1:8000`).

## Skenario Pengujian
1. **Testing Webhook & Auto-Versioning (Folder `1. Webhook & API`)**
   - Jalankan `OCR Webhook - ULI (Create / v1)` untuk menyimpan dokumen baru `INV-TEST-2026-001_data.json.json` ke `storage/app/ocr-storage/ULI/`.
   - Jalankan `OCR Webhook - ULI (Kirim Ulang / Auto Versioning v2)` untuk mengirim invoice yang sama; versi sebelumnya otomatis masuk ke `.versions/` sebagai `v1`.
   - Jalankan `OCR Webhook - Error Test` untuk memverifikasi respons HTTP `400` saat header `source-type` tidak dikirim.

2. **Testing Autentikasi (Folder `2. Auth (Static Session)`)**
   - Jalankan `Get Login Page (Ambil CSRF Token)` — script test otomatis menyimpan `csrf_token` ke variable collection.
   - Jalankan `Login (admin / admin123)` untuk membuat session login.

3. **Testing Storage Explorer (Folder `3. Storage Explorer`)**
   - Jalankan `List Business Units (Async)` atau `List Files BU ULI (Async + Filter)` setelah login.
   - Uji `Preview File (Latest)` dan `Preview File (Specific Version v1)` untuk memastikan kedua versi dapat diakses.
