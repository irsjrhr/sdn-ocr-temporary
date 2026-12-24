# 01. Autentikasi Statis (Tanpa Autorisasi)

## Konsep
Aplikasi web menggunakan **autentikasi saja** (memastikan user sudah login) **tanpa autorisasi** (tidak ada pembatasan role atau permission per Business Unit). Daftar akun disimpan langsung dalam array statis di `app/Http/Controllers/AuthController.php`.

## Daftar Akun Default
| Username | Password | Nama | Role | Akses `/ocr/logs` |
| :--- | :--- | :--- | :--- | :---: |
| `superadmin` | `superadmin123` | Super Administrator | Super Admin | Ya |
| `ap.analyst@sdn.id` | `@apocr123` | AP OCR Analyst | Admin | Tidak |
| `admin` | `admin123` | Administrator | Admin | Tidak |
| `operator` | `operator123` | OCR Operator | Operator | Tidak |

Untuk menambah atau mengubah akun, edit konstanta `STATIC_USERS` pada `app/Http/Controllers/AuthController.php`.

## Komponen Terkait
- **Controller:** `app/Http/Controllers/AuthController.php` (`showLogin`, `login`, `logout`)
- **Middleware:**
  - `app/Http/Middleware/StaticAuthMiddleware.php` (alias `static.auth`) — wajib login untuk semua route `/ocr/*`
  - `app/Http/Middleware/SuperAdminOnlyMiddleware.php` (alias `superadmin.only`) — membatasi akses `/ocr/logs*` khusus `superadmin` (`role: Super Admin`)
- **View:** `resources/views/auth/login.blade.php`
- **Route Web (`routes/web.php`):**
  - `GET /login` — Halaman form login
  - `POST /login` — Proses verifikasi username & password (`hash_equals`) + buat session `ocr_auth_user`
  - `POST /logout` — Hapus session dan redirect ke `/login`

## Catatan Endpoint API Webhook
Endpoint `POST /api/v1/webhook` di `routes/api.php` **tidak** menggunakan middleware `static.auth` maupun API key agar third-party (seperti Nanonets) dapat mengirim payload langsung.
