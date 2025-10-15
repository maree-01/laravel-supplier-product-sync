<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductSync;
use App\Models\Supplier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Exception;

class ProductSyncService
{
    /**
     * Sync products from supplier data.
     */
    public function syncProducts(Supplier $supplier, array $productsData, string $syncType = 'api'): ProductSync
    {
        // Create sync record
        $sync = ProductSync::create([
            'supplier_id' => $supplier->id,
            'sync_type' => $syncType,
            'status' => 'pending',
            'total_records' => count($productsData),
        ]);

        try {
            $sync->markAsStarted();

            $results = $this->processProductData($supplier, $productsData, $sync);

            // Update sync with results
            $sync->update([
                'processed_records' => $results['processed'],
                'created_products' => $results['created'],
                'updated_products' => $results['updated'],
                'failed_records' => $results['failed'],
            ]);

            $sync->markAsCompleted();

            Log::info("Product sync completed for supplier {$supplier->code}", [
                'sync_id' => $sync->id,
                'results' => $results,
            ]);

        } catch (Exception $e) {
            $sync->markAsFailed([$e->getMessage()]);
            Log::error("Product sync failed for supplier {$supplier->code}", [
                'sync_id' => $sync->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }

        return $sync;
    }

    /**
     * Process CSV file for product sync.
     */
    public function syncFromCsv(Supplier $supplier, string $filePath): ProductSync
    {
        if (!file_exists($filePath)) {
            throw new Exception("CSV file not found: {$filePath}");
        }

        $csvData = $this->parseCsvFile($filePath);
        
        $sync = $this->syncProducts($supplier, $csvData, 'csv');
        $sync->update(['file_path' => $filePath]);

        return $sync;
    }

    /**
     * Process individual product data.
     */
    protected function processProductData(Supplier $supplier, array $productsData, ProductSync $sync): array
    {
        $results = [
            'processed' => 0,
            'created' => 0,
            'updated' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        DB::transaction(function () use ($supplier, $productsData, $sync, &$results) {
            foreach ($productsData as $productData) {
                try {
                    $this->validateProductData($productData);
                    
                    $product = $this->upsertProduct($supplier, $productData);
                    
                    if ($product->wasRecentlyCreated) {
                        $results['created']++;
                    } else {
                        $results['updated']++;
                    }
                    
                    $results['processed']++;

                } catch (Exception $e) {
                    $results['failed']++;
                    $results['errors'][] = [
                        'sku' => $productData['sku'] ?? 'unknown',
                        'error' => $e->getMessage(),
                    ];
                    
                    Log::warning("Failed to process product", [
                        'supplier_id' => $supplier->id,
                        'product_data' => $productData,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        });

        // Store errors in sync record if any
        if (!empty($results['errors'])) {
            $sync->update(['error_details' => $results['errors']]);
        }

        return $results;
    }

    /**
     * Create or update product.
     */
    protected function upsertProduct(Supplier $supplier, array $productData): Product
    {
        $sku = $productData['sku'];
        
        // Check for existing product with same SKU
        $existingProduct = Product::where('sku', $sku)->first();
        
        if ($existingProduct && $existingProduct->supplier_id !== $supplier->id) {
            throw new Exception("SKU '{$sku}' already exists for different supplier");
        }

        // Prepare product data
        $data = [
            'sku' => $sku,
            'name' => $productData['name'],
            'description' => $productData['description'] ?? null,
            'price' => $productData['price'],
            'cost_price' => $productData['cost_price'] ?? null,
            'category' => $productData['category'] ?? null,
            'brand' => $productData['brand'] ?? null,
            'supplier_id' => $supplier->id,
            'last_synced_at' => now(),
        ];

        // Handle stock updates
        if (isset($productData['incoming_stock'])) {
            $data['incoming_stock'] = $productData['incoming_stock'];
        }

        if (isset($productData['current_stock'])) {
            $data['current_stock'] = $productData['current_stock'];
        }

        // Handle attributes
        if (isset($productData['attributes']) && is_array($productData['attributes'])) {
            $data['attributes'] = $productData['attributes'];
        }

        // Update or create product
        $product = Product::updateOrCreate(
            ['sku' => $sku, 'supplier_id' => $supplier->id],
            $data
        );

        return $product;
    }

    /**
     * Validate product data.
     */
    protected function validateProductData(array $productData): void
    {
        $validator = Validator::make($productData, [
            'sku' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:255',
            'brand' => 'nullable|string|max:255',
            'current_stock' => 'nullable|integer|min:0',
            'incoming_stock' => 'nullable|integer|min:0',
            'attributes' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            throw new Exception("Validation failed: " . implode(', ', $validator->errors()->all()));
        }
    }

    /**
     * Parse CSV file.
     */
    public function parseCsvFile(string $filePath): array
    {
        $csvData = [];
        
        if (($handle = fopen($filePath, 'r')) !== false) {
            $headers = fgetcsv($handle); // Get headers
            
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) === count($headers)) {
                    $csvData[] = array_combine($headers, $row);
                }
            }
            
            fclose($handle);
        }

        return $csvData;
    }

    /**
     * Get sync statistics for supplier.
     */
    public function getSyncStats(Supplier $supplier, int $days = 30): array
    {
        $syncs = ProductSync::where('supplier_id', $supplier->id)
            ->where('created_at', '>=', now()->subDays($days))
            ->get();

        return [
            'total_syncs' => $syncs->count(),
            'successful_syncs' => $syncs->where('status', 'completed')->count(),
            'failed_syncs' => $syncs->where('status', 'failed')->count(),
            'total_products_synced' => $syncs->sum('processed_records'),
            'total_products_created' => $syncs->sum('created_products'),
            'total_products_updated' => $syncs->sum('updated_products'),
            'average_success_rate' => $syncs->avg('success_rate'),
        ];
    }

    /**
     * Clean up old sync records.
     */
    public function cleanupOldSyncs(int $daysToKeep = 90): int
    {
        return ProductSync::where('created_at', '<', now()->subDays($daysToKeep))->delete();
    }
}