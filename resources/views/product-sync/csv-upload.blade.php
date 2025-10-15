@extends('layouts.app')

@section('title', 'Upload CSV - Product Sync')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Upload CSV File</h5>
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

                    <form action="{{ route('product-sync.csv-upload.process') }}" 
                          method="POST" 
                          enctype="multipart/form-data" 
                          id="csv-upload-form">
                        @csrf
                        
                        <div class="mb-3">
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
                            <label for="csv_file" class="form-label">CSV File *</label>
                            <input type="file" 
                                   name="csv_file" 
                                   id="csv_file" 
                                   class="form-control" 
                                   accept=".csv,.txt"
                                   required>
                            <div class="form-text">
                                Maximum file size: 10MB. Accepted formats: .csv, .txt
                            </div>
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
                                    Process in background (recommended for large files)
                                </label>
                            </div>
                        </div>

                        <!-- CSV Format Instructions -->
                        <div class="card bg-light mb-4">
                            <div class="card-header">
                                <h6 class="mb-0">CSV Format Requirements</h6>
                            </div>
                            <div class="card-body">
                                <p class="mb-2">Your CSV file should include the following columns:</p>
                                <div class="row">
                                    <div class="col-md-6">
                                        <ul class="list-unstyled">
                                            <li><strong>sku</strong> (required) - Product SKU</li>
                                            <li><strong>name</strong> (required) - Product name</li>
                                            <li><strong>price</strong> (required) - Product price</li>
                                            <li><strong>cost_price</strong> (optional) - Cost price</li>
                                        </ul>
                                    </div>
                                    <div class="col-md-6">
                                        <ul class="list-unstyled">
                                            <li><strong>incoming_stock</strong> (optional) - Incoming stock quantity</li>
                                            <li><strong>category</strong> (optional) - Product category</li>
                                            <li><strong>brand</strong> (optional) - Product brand</li>
                                            <li><strong>description</strong> (optional) - Product description</li>
                                        </ul>
                                    </div>
                                </div>
                                
                                <div class="mt-3">
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="downloadSampleCsv()">
                                        <i class="fas fa-download"></i> Download Sample CSV
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="{{ route('product-sync.index') }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary" id="upload-btn">
                                <i class="fas fa-upload"></i> Upload & Process
                            </button>
                        </div>
                    </form>

                    <!-- Upload Progress -->
                    <div id="upload-progress" class="mt-4" style="display: none;">
                        <div class="card">
                            <div class="card-body">
                                <h6>Uploading file...</h6>
                                <div class="progress">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                         role="progressbar" 
                                         style="width: 0%"
                                         id="upload-progress-bar">
                                        0%
                                    </div>
                                </div>
                                <small class="text-muted mt-2 d-block">Please wait while your file is being uploaded and processed.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('csv-upload-form');
    const uploadBtn = document.getElementById('upload-btn');
    const uploadProgress = document.getElementById('upload-progress');
    const progressBar = document.getElementById('upload-progress-bar');
    const fileInput = document.getElementById('csv_file');

    // File validation
    fileInput.addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            // Check file size (10MB = 10 * 1024 * 1024 bytes)
            if (file.size > 10 * 1024 * 1024) {
                alert('File size must be less than 10MB');
                this.value = '';
                return;
            }

            // Check file type
            const allowedTypes = ['text/csv', 'text/plain', 'application/csv'];
            if (!allowedTypes.includes(file.type) && !file.name.endsWith('.csv')) {
                alert('Please select a valid CSV file');
                this.value = '';
                return;
            }
        }
    });

    // Form submission with progress
    form.addEventListener('submit', function(e) {
        if (!fileInput.files[0]) {
            e.preventDefault();
            alert('Please select a CSV file to upload');
            return;
        }

        // Show progress and disable button
        uploadBtn.disabled = true;
        uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';
        uploadProgress.style.display = 'block';

        // Simulate progress (since we can't get real upload progress with regular form submission)
        let progress = 0;
        const progressInterval = setInterval(() => {
            progress += Math.random() * 15;
            if (progress > 90) progress = 90;
            
            progressBar.style.width = progress + '%';
            progressBar.textContent = Math.round(progress) + '%';
        }, 200);

        // Clear interval after form submission
        setTimeout(() => {
            clearInterval(progressInterval);
        }, 1000);
    });
});

function downloadSampleCsv() {
    // Create sample CSV content
    const csvContent = `sku,name,price,cost_price,incoming_stock,category,brand,description
SAMPLE-001,"Wireless Headphones",199.99,120.00,50,"Audio","TechBrand","High-quality wireless headphones"
SAMPLE-002,"USB Cable",15.99,8.50,100,"Accessories","CableCorp","USB-C to USB-A cable"
SAMPLE-003,"Smartphone Case",29.99,15.00,75,"Accessories","ProtectTech","Protective smartphone case"`;

    // Create and download file
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'sample_products.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
}
</script>
@endpush

@push('styles')
<style>
.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.form-control:focus, .form-select:focus {
    border-color: #86b7fe;
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
}

.progress {
    height: 20px;
}

.bg-light {
    background-color: #f8f9fa !important;
}

ul.list-unstyled li {
    margin-bottom: 0.25rem;
}
</style>
@endpush