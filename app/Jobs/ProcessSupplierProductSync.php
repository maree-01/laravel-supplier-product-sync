<?php

namespace App\Jobs;

use App\Models\Supplier;
use App\Services\ProductSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Exception;

class ProcessSupplierProductSync implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public int $timeout = 300; // 5 minutes
    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected Supplier $supplier,
        protected array $productsData,
        protected string $syncType = 'api',
        protected ?string $filePath = null
    ) {
        $this->onQueue('product-sync');
    }

    /**
     * Execute the job.
     */
    public function handle(ProductSyncService $syncService): void
    {
        Log::info("Starting queued product sync for supplier {$this->supplier->code}", [
            'supplier_id' => $this->supplier->id,
            'products_count' => count($this->productsData),
            'sync_type' => $this->syncType,
        ]);

        try {
            $sync = $syncService->syncProducts(
                $this->supplier,
                $this->productsData,
                $this->syncType
            );

            if ($this->filePath) {
                $sync->update(['file_path' => $this->filePath]);
            }

            Log::info("Queued product sync completed for supplier {$this->supplier->code}", [
                'sync_id' => $sync->id,
                'processed' => $sync->processed_records,
                'created' => $sync->created_products,
                'updated' => $sync->updated_products,
                'failed' => $sync->failed_records,
            ]);

        } catch (Exception $e) {
            Log::error("Queued product sync failed for supplier {$this->supplier->code}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $this->fail($e);
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(?Exception $exception): void
    {
        Log::error("Product sync job failed permanently for supplier {$this->supplier->code}", [
            'error' => $exception?->getMessage(),
            'attempts' => $this->attempts(),
        ]);
    }
}
