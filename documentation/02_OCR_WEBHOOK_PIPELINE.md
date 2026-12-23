# 02. Pipeline OCR Webhook

## Endpoint
`POST /api/v1/webhook` (`OcrController::store` → `OCRFacade::OCRWebhook`)

## Header yang Didukung
| Header | Wajib | Keterangan |
| :--- | :---: | :--- |
| `Content-Type` | Ya | `application/json` |
| `source-type` (atau `source_type`, `X-SDN-BU`, `x-sdn-bu`) | Ya | Nama Business Unit tujuan folder penyimpanan (contoh: `ULI`, `JTI`) |
| `include-pdf` (atau `include_pdf`) | Tidak | `true`/`1`/`yes`/`on` atau `false` (default `false`) |
| `X-SDN-TRANSACTION-ID` | Tidak | ID transaksi; otomatis di-generate UUID jika kosong |

## Alur Eksekusi
1. **Zona Synchronous (`OCRFacade::OCRWebhook`):**
   - Mengekstrak metadata pengirim (`RequestValidation::extractSenderInfo`).
   - Memvalidasi header wajib dan JSON body (`RequestValidation::validate`).
   - Membentuk `OCRWebhookDTO` dan melempar proses ke `JobAsync::dispatch(OCRWebhook::class, $dto)`.
   - Mengembalikan respons cepat HTTP `200` (`Accepted`) beserta `transaction-id`.
   - Jika header `source-type` kosong atau JSON tidak valid, mengembalikan HTTP `400`.
2. **Zona Asynchronous (`OCRWebhook::process`):**
   - Membedah payload Nanonets melalui `NanonetsParserFacade::parseWebhook()`.
   - Menulis JSON sementara di `storage/app/webhook-data/{BU}/{filename}.json`.
   - Memanggil `WebhookMinioService::uploadWebhookJsonToMinio()` yang meneruskan file ke `LocalOcrStorageService::uploadFile()`.
   - Menghapus file sementara di `webhook-data/`.
