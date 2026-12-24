<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Koneksi database khusus log OCR (PostgreSQL Neon).
     */
    protected $connection = 'pgsql_ocr';

    /**
     * Nonaktifkan transaction wrapper agar kompatibel dengan Neon PgBouncer pooler.
     */
    public $withinTransaction = false;

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::connection($this->connection)->hasTable('ocr_webhook_logs')) {
            return;
        }

        Schema::connection($this->connection)->create('ocr_webhook_logs', function (Blueprint $table) {
            $table->id();

            // Identitas & Korelasi Request
            $table->string('transaction_id', 100)->nullable()->index();
            $table->string('execution_type', 30)->default('Synchronous');
            $table->string('queue_job_id', 100)->nullable();
            $table->string('source_type', 50)->default('unknown')->index();
            $table->boolean('include_pdf')->default(false);

            // Metadata HTTP & Pengirim
            $table->string('http_method', 10)->nullable();
            $table->text('request_url')->nullable();
            $table->string('client_ip', 45)->nullable()->index();
            $table->text('user_agent')->nullable();
            $table->jsonb('sender_json')->nullable();
            $table->jsonb('request_headers')->nullable();
            $table->jsonb('query_params')->nullable();

            // Payload & Hasil File OCR
            $table->text('raw_body')->nullable();
            $table->jsonb('request_payload')->nullable();
            $table->string('document_file_name', 255)->nullable()->index();
            $table->string('document_version', 20)->nullable();
            $table->text('document_file_url')->nullable();
            $table->jsonb('transformed_payload')->nullable();

            // Status, Respons, & Performa
            $table->string('status', 30)->default('Received')->index();
            $table->smallInteger('http_status')->nullable()->index();
            $table->text('response_message')->nullable();
            $table->jsonb('response_payload')->nullable();
            $table->text('error_trace')->nullable();
            $table->decimal('execution_time_seconds', 10, 4)->nullable();
            $table->timestampTz('received_at')->nullable()->index();
            $table->timestampTz('responded_at')->nullable();

            // Audit & Soft Delete
            $table->timestampsTz();
            $table->softDeletesTz();

            // Composite Index untuk filtering & monitoring
            $table->index(['source_type', 'status', 'received_at'], 'idx_ocr_logs_bu_status_received');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('ocr_webhook_logs');
    }
};
