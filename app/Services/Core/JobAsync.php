<?php

namespace App\Services\Core;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * ============================================================================
 * UNIVERSAL ASYNC JOB WRAPPER (Generic Job Bus)
 * ============================================================================
 * Kelas ini adalah "Kurir Universal" yang membungkus class business murni Anda
 * agar bisa masuk ke dalam sistem antrean (Queue) Laravel secara legal.
 * 
 * Tujuan Utama (Clean Architecture):
 * Class business (seperti OCRWebhook) tidak perlu diotori oleh trait Queue Laravel.
 * Hal ini membuat class business 100% Framework Agnostic, bisa dijalankan 
 * langsung lewat Console/Terminal, dan sangat mudah untuk di-Unit Test.
 * 
 * Cara Penggunaan di Controller/Processor:
 * JobAsync::dispatch(NamaClassBusiness::class, $dtoPayload);
 * 
 * Syarat Mutlak Class Business:
 * Harus mengimplementasikan App\Services\Core\InterfaceBusiness:
 * public function process(mixed $payload, ?string $queueJobId = null): void
 * ============================================================================
 */
class JobAsync implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Create a new job instance.
     *
     * @param string $targetClass Fully qualified class name of the Business Worker
     * @param object|array $payload The DTO or data payload
     */
    public function __construct(
        private readonly string $targetClass,
        private readonly object|array $payload
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Menyelesaikan dependency injection secara otomatis menggunakan service container Laravel
        $businessWorker = app($this->targetClass);
        
        $queueJobId = $this->job ? $this->job->getJobId() : null;
        
        // Memanggil fungsi process dengan mengirimkan payload
        $businessWorker->process($this->payload, $queueJobId);
    }
}
