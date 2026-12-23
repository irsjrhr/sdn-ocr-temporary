# Webhook Receiver Service

A lightweight, secure webhook receiver built with Python (FastAPI) and SQLite. It authenticates requests using API keys and saves payloads to local files or MinIO.

## Features

- **Secure**: Uses SHA256 hashed API keys.
- **Admin Interface**: API endpoints to manage (create/revoke) client API keys.
- **Storage Driver**: Saves received webhook payloads as JSON files to local disk or MinIO.
- **Configurable**: Environment variable based configuration.

## 🚀 Deployment Guide

### Option 1: Docker (Recommended)

This is the easiest way to run the service in a production-like environment.

1. **Prerequisites**: Ensure Docker and Docker Compose are installed.
2. **Configuration**:
   - Copy `.env.example` to `.env`.
   - Edit `.env` and set a strong `MASTER_API_KEY`.
3. **Run**:
   ```bash
   docker-compose up -d --build
   ```
4. **Verify**:
   - The service will be available at `http://localhost:8000`.
   - With the default local storage driver, data will be persisted in the `./data` directory and `./sql_app.db` file.

### Option 2: Manual Installation (Linux/Windows)

1. **Prerequisites**: Python 3.8+ installed.
2. **Setup**:

   ```bash
   # Create virtual environment
   python3 -m venv venv

   # Activate virtual environment
   # Windows:
   powershell: .\venv\Scripts\activate
   bash: source venv/Scripts/activate
   # Linux/Mac:
   source venv/bin/activate

   # Install dependencies
   pip install -r requirements.txt
   ```
3. **Configuration**:

   - Copy `.env.example` to `.env`.
   - Set `MASTER_API_KEY`.
   - Keep `STORAGE_DRIVER=local` for filesystem storage, or set `STORAGE_DRIVER=minio` and configure the MinIO variables.
4. **Run (Production)**:
   It is recommended to use `gunicorn` with `uvicorn` workers on Linux, or just `uvicorn` behind a reverse proxy (like Nginx).

   **Using Uvicorn directly (Simple):**

   ```bash
   uvicorn app.main:app --host 0.0.0.0 --port 8000
   ```

   **Using Gunicorn (Linux/Mac only):**

   ```bash
   pip install gunicorn
   gunicorn -w 4 -k uvicorn.workers.UvicornWorker app.main:app --bind 0.0.0.0:8000
   ```

### Option 3: Systemd Service (Linux)

For persistent deployment on a Linux server (e.g., Ubuntu).

1. Follow "Manual Installation" steps to set up the project in `/opt/webhook-service`.
2. Create a service file: `/etc/systemd/system/webhook.service`
   ```ini
   [Unit]
   Description=Gunicorn instance to serve Webhook Service
   After=network.target

   [Service]
   User=www-data
   Group=www-data
   WorkingDirectory=/opt/webhook-service
   Environment="PATH=/opt/webhook-service/venv/bin"
   ExecStart=/opt/webhook-service/venv/bin/gunicorn -w 3 -k uvicorn.workers.UvicornWorker app.main:app --bind 0.0.0.0:8000

   [Install]
   WantedBy=multi-user.target
   ```
3. Start and enable:
   ```bash
   sudo systemctl start webhook
   sudo systemctl enable webhook
   ```

## 🛠 Usage

### 1. Create a Client API Key (Admin)

You need to create an API key for your webhook sender.

```bash
curl -X POST "http://localhost:8000/api/v1/admin/keys" \
     -H "x-admin-key: YOUR_MASTER_API_KEY_FROM_ENV" \
     -H "Content-Type: application/json" \
     -d '{"name": "Client Name"}'
```

**Response:**

```json
{
  "name": "Client Name",
  "key": "SAVE_THIS_KEY_IT_IS_ONLY_SHOWN_ONCE"
}
```

### 2. Send a Webhook

Configure your sender to include the header `x-api-key`.

```bash
curl -X POST "http://localhost:8000/api/v1/webhook" \
     -H "x-api-key: CLIENT_API_KEY" \
     -H "Content-Type: application/json" \
     -d '{"data": "example payload"}'
```

### 3. Storage Configuration

By default, webhook results are written to local disk:

```env
STORAGE_DRIVER="local"
STORAGE_PATH="./data"
```

To write webhook results to MinIO, configure:

```env
STORAGE_DRIVER="minio"
MINIO_ENDPOINT="your_minio_endpoint"
MINIO_ACCESS_KEY="your_access_key"
MINIO_SECRET_KEY="your_secret_key"
MINIO_BUCKET="your_bucket_name"
MINIO_SECURE=false
MINIO_PREFIX=""
```

Notes:

- `MINIO_ENDPOINT` should not include `http://` or `https://`; use host and port only.
- Set `MINIO_SECURE=true` when connecting through HTTPS.
- `MINIO_PREFIX` is optional. When set, files are stored below that prefix in the bucket.
- Output paths keep the same structure as local storage, for example `source_type/invoice-number.json` and `source_type/invoice-number.pdf`.

### 4. Check Data

Received payloads are saved by the configured `STORAGE_DRIVER`. Local storage uses `STORAGE_PATH` (default: `./data`). MinIO storage uses `MINIO_BUCKET` and optional `MINIO_PREFIX`.

# webhook-nanonets

# webhook-nanonets
