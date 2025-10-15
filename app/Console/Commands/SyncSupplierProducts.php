<?php

namespace App\Console\Commands;

use App\Models\Supplier;
use App\Services\ProductSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class SyncSupplierProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sync:supplier-products 
                           {--supplier= : Specific supplier code to sync}
                           {--csv= : Path to CSV file to import}
                           {--url= : API URL to fetch products from}
                           {--dry-run : Run without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync supplier products from API or CSV file';

    protected ProductSyncService $syncService;

    public function __construct(ProductSyncService $syncService)
    {
        parent::__construct();
        $this->syncService = $syncService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting supplier product sync...');

        try {
            $supplierCode = $this->option('supplier');
            $csvPath = $this->option('csv');
            $apiUrl = $this->option('url');
            $dryRun = $this->option('dry-run');

            if ($dryRun) {
                $this->warn('DRY RUN MODE - No changes will be made');
            }

            // Get suppliers to sync
            $suppliers = $this->getSuppliers($supplierCode);

            if ($suppliers->isEmpty()) {
                $this->error('No active suppliers found');
                return Command::FAILURE;
            }

            $this->info("Found {$suppliers->count()} supplier(s) to sync");

            foreach ($suppliers as $supplier) {
                $this->info("Syncing products for supplier: {$supplier->name} ({$supplier->code})");

                try {
                    if ($csvPath) {
                        $this->syncFromCsv($supplier, $csvPath, $dryRun);
                    } elseif ($apiUrl) {
                        $this->syncFromApi($supplier, $apiUrl, $dryRun);
                    } else {
                        $this->syncFromDefaultSource($supplier, $dryRun);
                    }

                } catch (Exception $e) {
                    $this->error("Failed to sync supplier {$supplier->code}: {$e->getMessage()}");
                    Log::error("Command sync failed for supplier {$supplier->code}", [
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                }
            }

            $this->info('Supplier product sync completed');
            return Command::SUCCESS;

        } catch (Exception $e) {
            $this->error("Sync command failed: {$e->getMessage()}");
            Log::error('Sync command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return Command::FAILURE;
        }
    }

    protected function getSuppliers(?string $supplierCode): \Illuminate\Database\Eloquent\Collection
    {
        $query = Supplier::where('is_active', true);

        if ($supplierCode) {
            $query->where('code', $supplierCode);
        }

        return $query->get();
    }

    protected function syncFromCsv(Supplier $supplier, string $csvPath, bool $dryRun): void
    {
        if (!file_exists($csvPath)) {
            throw new Exception("CSV file not found: {$csvPath}");
        }

        $this->info("Syncing from CSV: {$csvPath}");

        if ($dryRun) {
            $csvData = $this->syncService->parseCsvFile($csvPath);
            $this->info("Would process " . count($csvData) . " products");
            $this->displaySampleData($csvData);
            return;
        }

        $sync = $this->syncService->syncFromCsv($supplier, $csvPath);
        $this->displaySyncResults($sync);
    }

    protected function syncFromApi(Supplier $supplier, string $apiUrl, bool $dryRun): void
    {
        $this->info("Syncing from API: {$apiUrl}");

        $response = Http::timeout(30)->get($apiUrl);

        if (!$response->successful()) {
            throw new Exception("API request failed: " . $response->status());
        }

        $productsData = $response->json();

        if (!is_array($productsData)) {
            throw new Exception("Invalid API response format");
        }

        if ($dryRun) {
            $this->info("Would process " . count($productsData) . " products");
            $this->displaySampleData(array_slice($productsData, 0, 3));
            return;
        }

        $sync = $this->syncService->syncProducts($supplier, $productsData, 'api');
        $this->displaySyncResults($sync);
    }

    protected function syncFromDefaultSource(Supplier $supplier, bool $dryRun): void
    {
        // This would typically use a configured API endpoint or file path for each supplier
        $this->info("Using default sync source for supplier");
        
        // Example: Check if supplier has a configured API endpoint
        // $apiUrl = config("suppliers.{$supplier->code}.api_url");
        // For demo, we'll create some sample data
        
        $sampleData = $this->generateSampleData($supplier);
        
        if ($dryRun) {
            $this->info("Would process " . count($sampleData) . " sample products");
            $this->displaySampleData($sampleData);
            return;
        }

        $sync = $this->syncService->syncProducts($supplier, $sampleData, 'api');
        $this->displaySyncResults($sync);
    }

    protected function displaySyncResults(\App\Models\ProductSync $sync): void
    {
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Records', $sync->total_records],
                ['Processed', $sync->processed_records],
                ['Created', $sync->created_products],
                ['Updated', $sync->updated_products],
                ['Failed', $sync->failed_records],
                ['Success Rate', $sync->success_rate . '%'],
                ['Status', $sync->status],
            ]
        );

        if ($sync->failed_records > 0 && $sync->error_details) {
            $this->warn('Errors occurred during sync:');
            foreach (array_slice($sync->error_details, 0, 5) as $error) {
                $this->line("SKU: {$error['sku']} - {$error['error']}");
            }
            if (count($sync->error_details) > 5) {
                $this->line('... and ' . (count($sync->error_details) - 5) . ' more errors');
            }
        }
    }

    protected function displaySampleData(array $data): void
    {
        if (empty($data)) {
            return;
        }

        $sample = array_slice($data, 0, 3);
        $this->info('Sample data:');
        
        foreach ($sample as $index => $item) {
            $this->line("Product " . ($index + 1) . ":");
            $this->line("  SKU: " . ($item['sku'] ?? 'N/A'));
            $this->line("  Name: " . ($item['name'] ?? 'N/A'));
            $this->line("  Price: " . ($item['price'] ?? 'N/A'));
        }
    }

    protected function generateSampleData(Supplier $supplier): array
    {
        return [
            [
                'sku' => $supplier->code . '-001',
                'name' => 'Sample Product 1',
                'description' => 'Sample product description',
                'price' => 99.99,
                'cost_price' => 50.00,
                'category' => 'Electronics',
                'brand' => 'Sample Brand',
                'current_stock' => 10,
                'incoming_stock' => 5,
            ],
            [
                'sku' => $supplier->code . '-002',
                'name' => 'Sample Product 2',
                'description' => 'Another sample product',
                'price' => 149.99,
                'cost_price' => 75.00,
                'category' => 'Electronics',
                'brand' => 'Sample Brand',
                'current_stock' => 15,
                'incoming_stock' => 10,
            ],
        ];
    }
}
