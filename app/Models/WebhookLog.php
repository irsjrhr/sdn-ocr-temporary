<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WebhookLog extends Model
{
    use SoftDeletes;

    protected $connection = 'pgsql_ocr';

    protected $table = 'ocr_webhook_logs';

    protected $fillable = [
        'transaction_id',
        'execution_type',
        'queue_job_id',
        'source_type',
        'include_pdf',
        'http_method',
        'request_url',
        'client_ip',
        'user_agent',
        'sender_json',
        'request_headers',
        'query_params',
        'raw_body',
        'request_payload',
        'document_file_name',
        'document_version',
        'document_file_url',
        'transformed_payload',
        'status',
        'http_status',
        'response_message',
        'response_payload',
        'error_trace',
        'execution_time_seconds',
        'received_at',
        'responded_at',
    ];

    protected $casts = [
        'include_pdf' => 'boolean',
        'sender_json' => 'array',
        'request_headers' => 'array',
        'query_params' => 'array',
        'request_payload' => 'array',
        'transformed_payload' => 'array',
        'response_payload' => 'array',
        'http_status' => 'integer',
        'execution_time_seconds' => 'float',
        'received_at' => 'datetime',
        'responded_at' => 'datetime',
    ];
}
