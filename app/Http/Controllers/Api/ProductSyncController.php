<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessSupplierProductSync;
use App\Models\ProductSync;
use App\Models\Supplier;
use App\Services\ProductSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Exception;

class ProductSyncController extends Controller
{
    public function __construct(
        protected ProductSyncService $syncService
    ) {}

    /**
     * Sync products via API.
     */
    public function syncFromApi(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'supplier_code' => 'required|string|exists:suppliers,code',
            'products' => 'required|array|min:1',
            'products.*.sku' => 'required|string',
            'products.*.name' => 'required|string',
            'products.*.price' => 'required|numeric|min:0',
            'async' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $supplier = Supplier::where('code', $request->supplier_code)
                ->where('is_active', true)
                ->firstOrFail();

            $productsData = $request->input('products');
            $async = $request->boolean('async', false);

            if ($async) {
                // Queue the sync job
                ProcessSupplierProductSync::dispatch(
                    $supplier,
                    $productsData,
                    'api'
                );

                return response()->json([
                    'success' => true,
                    'message' => 'Product sync queued successfully',
                    'data' => [
                        'supplier_code' => $supplier->code,
                        'products_count' => count($productsData),
                        'queued' => true,
                    ],
                ]);
            } else {
                // Sync immediately
                $sync = $this->syncService->syncProducts($supplier, $productsData, 'api');

                return response()->json([
                    'success' => true,
                    'message' => 'Product sync completed',
                    'data' => [
                        'sync_id' => $sync->id,
                        'total_records' => $sync->total_records,
                        'processed_records' => $sync->processed_records,
                        'created_products' => $sync->created_products,
                        'updated_products' => $sync->updated_products,
                        'failed_records' => $sync->failed_records,
                        'success_rate' => $sync->success_rate,
                        'status' => $sync->status,
                    ],
                ]);
            }

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Sync failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Upload and sync from CSV file.
     */
    public function syncFromCsv(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'supplier_code' => 'required|string|exists:suppliers,code',
            'csv_file' => 'required|file|mimes:csv,txt|max:10240', // 10MB max
            'async' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $supplier = Supplier::where('code', $request->supplier_code)
                ->where('is_active', true)
                ->firstOrFail();

            $file = $request->file('csv_file');
            $fileName = 'supplier-feeds/' . $supplier->code . '-' . time() . '.csv';
            $filePath = Storage::disk('local')->putFileAs('', $file, $fileName);
            $fullPath = Storage::disk('local')->path($filePath);

            $async = $request->boolean('async', false);

            if ($async) {
                // Parse CSV and queue the sync job
                $productsData = $this->syncService->parseCsvFile($fullPath);
                
                ProcessSupplierProductSync::dispatch(
                    $supplier,
                    $productsData,
                    'csv',
                    $fullPath
                );

                return response()->json([
                    'success' => true,
                    'message' => 'CSV sync queued successfully',
                    'data' => [
                        'supplier_code' => $supplier->code,
                        'file_name' => $file->getClientOriginalName(),
                        'products_count' => count($productsData),
                        'queued' => true,
                    ],
                ]);
            } else {
                // Sync immediately
                $sync = $this->syncService->syncFromCsv($supplier, $fullPath);

                return response()->json([
                    'success' => true,
                    'message' => 'CSV sync completed',
                    'data' => [
                        'sync_id' => $sync->id,
                        'file_name' => $file->getClientOriginalName(),
                        'total_records' => $sync->total_records,
                        'processed_records' => $sync->processed_records,
                        'created_products' => $sync->created_products,
                        'updated_products' => $sync->updated_products,
                        'failed_records' => $sync->failed_records,
                        'success_rate' => $sync->success_rate,
                        'status' => $sync->status,
                    ],
                ]);
            }

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'CSV sync failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get sync status.
     */
    public function getSyncStatus(int $syncId): JsonResponse
    {
        try {
            $sync = ProductSync::with('supplier')->findOrFail($syncId);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $sync->id,
                    'supplier' => [
                        'code' => $sync->supplier->code,
                        'name' => $sync->supplier->name,
                    ],
                    'sync_type' => $sync->sync_type,
                    'status' => $sync->status,
                    'total_records' => $sync->total_records,
                    'processed_records' => $sync->processed_records,
                    'created_products' => $sync->created_products,
                    'updated_products' => $sync->updated_products,
                    'failed_records' => $sync->failed_records,
                    'success_rate' => $sync->success_rate,
                    'started_at' => $sync->started_at,
                    'completed_at' => $sync->completed_at,
                    'error_details' => $sync->error_details,
                ],
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Sync not found',
            ], 404);
        }
    }

    /**
     * Get sync history for a supplier.
     */
    public function getSyncHistory(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'supplier_code' => 'required|string|exists:suppliers,code',
            'limit' => 'integer|min:1|max:100',
            'status' => 'string|in:pending,processing,completed,failed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $supplier = Supplier::where('code', $request->supplier_code)->firstOrFail();
            $limit = $request->input('limit', 20);
            $status = $request->input('status');

            $query = ProductSync::where('supplier_id', $supplier->id)
                ->orderBy('created_at', 'desc');

            if ($status) {
                $query->where('status', $status);
            }

            $syncs = $query->limit($limit)->get();

            return response()->json([
                'success' => true,
                'data' => $syncs->map(function ($sync) {
                    return [
                        'id' => $sync->id,
                        'sync_type' => $sync->sync_type,
                        'status' => $sync->status,
                        'total_records' => $sync->total_records,
                        'processed_records' => $sync->processed_records,
                        'created_products' => $sync->created_products,
                        'updated_products' => $sync->updated_products,
                        'failed_records' => $sync->failed_records,
                        'success_rate' => $sync->success_rate,
                        'started_at' => $sync->started_at,
                        'completed_at' => $sync->completed_at,
                        'created_at' => $sync->created_at,
                    ];
                }),
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch sync history',
            ], 500);
        }
    }

    /**
     * Get sync statistics for a supplier.
     */
    public function getSyncStats(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'supplier_code' => 'required|string|exists:suppliers,code',
            'days' => 'integer|min:1|max:365',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $supplier = Supplier::where('code', $request->supplier_code)->firstOrFail();
            $days = $request->input('days', 30);

            $stats = $this->syncService->getSyncStats($supplier, $days);

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch sync stats',
            ], 500);
        }
    }
}
