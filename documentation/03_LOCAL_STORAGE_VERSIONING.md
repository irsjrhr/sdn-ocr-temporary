# 03. Local Storage & Auto-Versioning

## Lokasi Penyimpanan
Konfigurasi disk `ocr_local` pada `config/filesystems.php` mengarah ke:
`storage/app/ocr-storage/`

Struktur folder di dalamnya:
```text
storage/app/ocr-storage/
├── JTI/
│   ├── INV-JTI-2026-001.pdf
│   └── .versions/
│       └── INV-JTI-2026-001.pdf/
│           └── v1_INV-JTI-2026-001.pdf
└── ULI/
    ├── 3043903544.json                  <-- Versi aktif terbaru (Latest)
    └── .versions/
        └── 3043903544.json/
            ├── v1_3043903544.json       <-- Arsip versi 1
            └── v2_3043903544.json       <-- Arsip versi 2
```

## Cara Kerja Auto-Versioning (`LocalOcrStorageService`)
1. File terbaru (`Latest`) **selalu berada di luar folder `.versions/`** (`{BU}/{filename}`).
2. Saat `LocalOcrStorageService::uploadFile()` dipanggil untuk nama file yang sudah ada:
   - File lama otomatis dipindahkan ke `.versions/{filename}/v{N}_{filename}`.
   - File baru ditulis ke `{BU}/{filename}` sebagai versi terbaru.
3. Tidak diperlukan penamaan manual `-v1` atau `-v2` pada file yang dikirim webhook.
4. `getFileVersions()` menggabungkan daftar arsip di `.versions/` dengan file aktif, diurutkan dari versi terbaru ke terlama.

## Fitur Storage Explorer
- **Async Listing:** `index_async.blade.php` (daftar Business Unit) & `business_unit_async.blade.php` (daftar dokumen + versi).
- **Filtering & Sorting:** Pencarian multi-keyword (pisahkan dengan `;` atau regex), rentang tanggal `startDate`–`endDate` (mengecek seluruh versi dokumen), serta sorting berdasarkan nama, tipe, ukuran, dan tanggal modifikasi.
- **Preview & Download:** Preview inline per versi (`/ocr/storage-preview`), download satuan (`/ocr/storage-download`), download multi-file ZIP (`/ocr/storage-download-multiple`), dan download seluruh BU ZIP (`/ocr/storage-download-bu/{business_unit}`).
