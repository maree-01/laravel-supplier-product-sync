<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessSupplierProductSync;
use App\Models\ProductSync;
use App\Models\Supplier;
use App\Services\ProductSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Exception;

class ProductSyncController extends Controller
{
    public function __construct(
        protected ProductSyncService $syncService
    ) {}

    /**
     * Display the product sync dashboard.
     */
    public function index(): View
    {
        $recentSyncs = ProductSync::with('supplier')
            ->latest()
            ->limit(10)
            ->get();

        $stats = [
            'total_syncs' => ProductSync::count(),
            'pending_syncs' => ProductSync::where('status', 'pending')->count(),
            'completed_syncs' => ProductSync::where('status', 'completed')->count(),
            'failed_syncs' => ProductSync::where('status', 'failed')->count(),
            'total_products_synced' => ProductSync::where('status', 'completed')
                ->sum('processed_records'),
        ];

        $suppliers = Supplier::where('is_active', true)->get();

        return view('product-sync.index', compact('recentSyncs', 'stats', 'suppliers'));
    }

    /**
     * Show the CSV upload form.
     */
    public function csvUpload(): View
    {
        $suppliers = Supplier::where('is_active', true)->get();
        return view('product-sync.csv-upload', compact('suppliers'));
    }

    /**
     * Handle CSV file upload and sync.
     */
    public function processCsvUpload(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'supplier_id' => 'required|exists:suppliers,id',
            'csv_file' => 'required|file|mimes:csv,txt|max:10240', // 10MB max
            'async' => 'boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $supplier = Supplier::findOrFail($request->supplier_id);
            $async = $request->boolean('async', true);

            // Store the uploaded file
            $file = $request->file('csv_file');
            $fileName = 'product-sync/' . time() . '_' . $file->getClientOriginalName();
            $filePath = $file->storeAs('', $fileName, 'local');
            $fullPath = Storage::path($filePath);

            if ($async) {
                // Parse CSV and queue the job
                $csvData = $this->parseCsvFile($fullPath);
                ProcessSupplierProductSync::dispatch($supplier, $csvData, 'csv', $fullPath);
                
                return redirect()->route('product-sync.index')
                    ->with('success', 'CSV upload queued for processing. You will see the results shortly.');
            } else {
                // Process synchronously
                $sync = $this->syncService->syncFromCsv($supplier, $fullPath);
                
                return redirect()->route('product-sync.show', $sync->id)
                    ->with('success', 'CSV processed successfully!');
            }

        } catch (Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to process CSV: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Show the manual sync form.
     */
    public function manualSync(): View
    {
        $suppliers = Supplier::where('is_active', true)->get();
        return view('product-sync.manual-sync', compact('suppliers'));
    }

    /**
     * Process manual sync.
     */
    public function processManualSync(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'supplier_id' => 'required|exists:suppliers,id',
            'products' => 'required|array|min:1',
            'products.*.sku' => 'required|string',
            'products.*.name' => 'required|string',
            'products.*.price' => 'required|numeric|min:0',
            'products.*.cost_price' => 'nullable|numeric|min:0',
            'products.*.incoming_stock' => 'nullable|integer|min:0',
            'products.*.category' => 'nullable|string',
            'products.*.brand' => 'nullable|string',
            'async' => 'boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $supplier = Supplier::findOrFail($request->supplier_id);
            $productsData = $request->input('products');
            $async = $request->boolean('async', true);

            if ($async) {
                ProcessSupplierProductSync::dispatch($supplier, $productsData, 'manual');
                
                return redirect()->route('product-sync.index')
                    ->with('success', 'Manual sync queued for processing. You will see the results shortly.');
            } else {
                $sync = $this->syncService->syncProducts($supplier, $productsData, 'manual');
                
                return redirect()->route('product-sync.show', $sync->id)
                    ->with('success', 'Manual sync completed successfully!');
            }

        } catch (Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to process manual sync: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Show sync history with pagination and filtering.
     */
    public function history(Request $request): View
    {
        $query = ProductSync::with('supplier')->latest();

        // Apply filters
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('sync_type')) {
            $query->where('sync_type', $request->sync_type);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $syncs = $query->paginate(20)->withQueryString();
        $suppliers = Supplier::where('is_active', true)->get();

        return view('product-sync.history', compact('syncs', 'suppliers'));
    }

    /**
     * Show detailed sync information.
     */
    public function show(ProductSync $sync): View
    {
        $sync->load('supplier');
        return view('product-sync.show', compact('sync'));
    }

    /**
     * Get sync status via AJAX.
     */
    public function getStatus(ProductSync $sync): JsonResponse
    {
        return response()->json([
            'id' => $sync->id,
            'status' => $sync->status,
            'progress' => $sync->total_records > 0 
                ? round(($sync->processed_records / $sync->total_records) * 100, 2)
                : 0,
            'processed_records' => $sync->processed_records,
            'total_records' => $sync->total_records,
            'created_products' => $sync->created_products,
            'updated_products' => $sync->updated_products,
            'failed_records' => $sync->failed_records,
            'error_details' => $sync->error_details,
            'started_at' => $sync->started_at?->format('Y-m-d H:i:s'),
            'completed_at' => $sync->completed_at?->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Parse CSV file and return array of product data.
     */
    private function parseCsvFile(string $filePath): array
    {
        $products = [];
        
        if (($handle = fopen($filePath, 'r')) !== false) {
            $header = fgetcsv($handle); // Get header row
            
            while (($data = fgetcsv($handle)) !== false) {
                if (count($data) >= count($header)) {
                    $product = array_combine($header, $data);
                    $products[] = $product;
                }
            }
            
            fclose($handle);
        }
        
        return $products;
    }
}