@extends('layouts.app')

@section('title', 'Manual Sync - Product Sync')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Manual Product Sync</h5>
                    <a href="{{ route('product-sync.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('product-sync.manual-sync.process') }}" 
                          method="POST" 
                          id="manual-sync-form">
                        @csrf
                        
                        <div class="mb-4">
                            <label for="supplier_id" class="form-label">Supplier *</label>
                            <select name="supplier_id" id="supplier_id" class="form-select" required>
                                <option value="">Select a supplier...</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" 
                                            {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                        {{ $supplier->name }} ({{ $supplier->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       name="async" 
                                       id="async" 
                                       value="1" 
                                       {{ old('async', '1') ? 'checked' : '' }}>
                                <label class="form-check-label" for="async">
                                    Process in background (recommended)
                                </label>
                            </div>
                        </div>

                        <!-- Products Section -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Products</h6>
                                <button type="button" class="btn btn-sm btn-success" onclick="addProductRow()">
                                    <i class="fas fa-plus"></i> Add Product
                                </button>
                            </div>
                            <div class="card-body">
                                <div id="products-container">
                                    <!-- Initial product row -->
                                    <div class="product-row border rounded p-3 mb-3" data-index="0">
                                        <div class="row">
                                            <div class="col-md-3">
                                                <label class="form-label">SKU *</label>
                                                <input type="text" 
                                                       name="products[0][sku]" 
                                                       class="form-control" 
                                                       placeholder="e.g., PROD-001" 
                                                       required>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Product Name *</label>
                                                <input type="text" 
                                                       name="products[0][name]" 
                                                       class="form-control" 
                                                       placeholder="e.g., Wireless Headphones" 
                                                       required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Price *</label>
                                                <input type="number" 
                                                       name="products[0][price]" 
                                                       class="form-control" 
                                                       step="0.01" 
                                                       min="0" 
                                                       placeholder="0.00" 
                                                       required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Cost Price</label>
                                                <input type="number" 
                                                       name="products[0][cost_price]" 
                                                       class="form-control" 
                                                       step="0.01" 
                                                       min="0" 
                                                       placeholder="0.00">
                                            </div>
                                            <div class="col-md-1">
                                                <label class="form-label">&nbsp;</label>
                                                <button type="button" 
                                                        class="btn btn-outline-danger btn-sm d-block" 
                                                        onclick="removeProductRow(this)"
                                                        style="display: none !important;">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="row mt-2">
                                            <div class="col-md-2">
                                                <label class="form-label">Incoming Stock</label>
                                                <input type="number" 
                                                       name="products[0][incoming_stock]" 
                                                       class="form-control" 
                                                       min="0" 
                                                       placeholder="0">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Category</label>
                                                <input type="text" 
                                                       name="products[0][category]" 
                                                       class="form-control" 
                                                       placeholder="e.g., Electronics">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Brand</label>
                                                <input type="text" 
                                                       name="products[0][brand]" 
                                                       class="form-control" 
                                                       placeholder="e.g., TechBrand">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Description</label>
                                                <input type="text" 
                                                       name="products[0][description]" 
                                                       class="form-control" 
                                                       placeholder="Optional description">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-center">
                                    <button type="button" class="btn btn-outline-primary" onclick="addProductRow()">
                                        <i class="fas fa-plus"></i> Add Another Product
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                            <a href="{{ route('product-sync.index') }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary" id="sync-btn">
                                <i class="fas fa-sync-alt"></i> Start Sync
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let productIndex = 1;

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('manual-sync-form');
    const syncBtn = document.getElementById('sync-btn');

    form.addEventListener('submit', function(e) {
        // Validate at least one product
        const productRows = document.querySelectorAll('.product-row');
        if (productRows.length === 0) {
            e.preventDefault();
            alert('Please add at least one product');
            return;
        }

        // Validate each product row
        let isValid = true;
        productRows.forEach(row => {
            const sku = row.querySelector('input[name*="[sku]"]').value.trim();
            const name = row.querySelector('input[name*="[name]"]').value.trim();
            const price = row.querySelector('input[name*="[price]"]').value.trim();

            if (!sku || !name || !price) {
                isValid = false;
            }
        });

        if (!isValid) {
            e.preventDefault();
            alert('Please fill in all required fields (SKU, Name, Price) for all products');
            return;
        }

        // Show loading state
        syncBtn.disabled = true;
        syncBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
    });
});

function addProductRow() {
    const container = document.getElementById('products-container');
    const newRow = createProductRow(productIndex);
    container.appendChild(newRow);
    productIndex++;
    
    // Show remove buttons if more than one row
    updateRemoveButtons();
}

function removeProductRow(button) {
    const row = button.closest('.product-row');
    row.remove();
    updateRemoveButtons();
}

function updateRemoveButtons() {
    const rows = document.querySelectorAll('.product-row');
    rows.forEach((row, index) => {
        const removeBtn = row.querySelector('.btn-outline-danger');
        if (rows.length > 1) {
            removeBtn.style.display = 'block';
        } else {
            removeBtn.style.display = 'none';
        }
    });
}

function createProductRow(index) {
    const div = document.createElement('div');
    div.className = 'product-row border rounded p-3 mb-3';
    div.setAttribute('data-index', index);
    
    div.innerHTML = `
        <div class="row">
            <div class="col-md-3">
                <label class="form-label">SKU *</label>
                <input type="text" 
                       name="products[${index}][sku]" 
                       class="form-control" 
                       placeholder="e.g., PROD-${String(index + 1).padStart(3, '0')}" 
                       required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Product Name *</label>
                <input type="text" 
                       name="products[${index}][name]" 
                       class="form-control" 
                       placeholder="e.g., Product Name" 
                       required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Price *</label>
                <input type="number" 
                       name="products[${index}][price]" 
                       class="form-control" 
                       step="0.01" 
                       min="0" 
                       placeholder="0.00" 
                       required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Cost Price</label>
                <input type="number" 
                       name="products[${index}][cost_price]" 
                       class="form-control" 
                       step="0.01" 
                       min="0" 
                       placeholder="0.00">
            </div>
            <div class="col-md-1">
                <label class="form-label">&nbsp;</label>
                <button type="button" 
                        class="btn btn-outline-danger btn-sm d-block" 
                        onclick="removeProductRow(this)">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
        <div class="row mt-2">
            <div class="col-md-2">
                <label class="form-label">Incoming Stock</label>
                <input type="number" 
                       name="products[${index}][incoming_stock]" 
                       class="form-control" 
                       min="0" 
                       placeholder="0">
            </div>
            <div class="col-md-3">
                <label class="form-label">Category</label>
                <input type="text" 
                       name="products[${index}][category]" 
                       class="form-control" 
                       placeholder="e.g., Electronics">
            </div>
            <div class="col-md-3">
                <label class="form-label">Brand</label>
                <input type="text" 
                       name="products[${index}][brand]" 
                       class="form-control" 
                       placeholder="e.g., TechBrand">
            </div>
            <div class="col-md-4">
                <label class="form-label">Description</label>
                <input type="text" 
                       name="products[${index}][description]" 
                       class="form-control" 
                       placeholder="Optional description">
            </div>
        </div>
    `;
    
    return div;
}
</script>
@endpush

@push('styles')
<style>
.product-row {
    background-color: #f8f9fa;
    transition: all 0.3s ease;
}

.product-row:hover {
    background-color: #e9ecef;
}

.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.form-control:focus, .form-select:focus {
    border-color: #86b7fe;
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
}

.btn-outline-danger:hover {
    color: #fff;
    background-color: #dc3545;
    border-color: #dc3545;
}
</style>
@endpush