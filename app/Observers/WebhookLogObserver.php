<?php

namespace App\Observers;

use App\Models\WebhookLog;

class WebhookLogObserver
{
    public function creating(WebhookLog $webhookLog): void
    {
        //
    }

    public function created(WebhookLog $webhookLog): void
    {
        //
    }

    public function updating(WebhookLog $webhookLog): void
    {
        //
    }

    public function updated(WebhookLog $webhookLog): void
    {
        //
    }

    public function deleting(WebhookLog $webhookLog): void
    {
        $this->validateDeleteSoft($webhookLog);
    }

    public function deleted(WebhookLog $webhookLog): void
    {
        //
    }

    public function restoring(WebhookLog $webhookLog): void
    {
        //
    }

    public function restored(WebhookLog $webhookLog): void
    {
        //
    }

    public function forceDeleting(WebhookLog $webhookLog): void
    {
        //
    }

    public function forceDeleted(WebhookLog $webhookLog): void
    {
        //
    }

    /**
     * Validasi sebelum soft delete WebhookLog.
     */
    public function validateDeleteSoft(WebhookLog $webhookLog): void
    {
        // Tidak ada relasi aktif yang memblokir soft delete log webhook saat ini.
    }
}
