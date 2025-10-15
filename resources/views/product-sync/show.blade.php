@extends('layouts.app')

@section('title', 'Sync Details - Product Sync')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Sync Details #{{ $sync->id }}</h1>
                <div>
                    <button class="btn btn-outline-primary btn-sm me-2" onclick="refreshStatus()" id="refresh-btn">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                    <a href="{{ route('product-sync.history') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to History
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Sync Information -->
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">Sync Information</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td class="fw-bold">Sync ID:</td>
                                    <td>#{{ $sync->id }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Supplier:</td>
                                    <td>
                                        {{ $sync->supplier->name }}<br>
                                        <small class="text-muted">{{ $sync->supplier->code }}</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Type:</td>
                                    <td><span class="badge bg-info">{{ ucfirst($sync->sync_type) }}</span></td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Status:</td>
                                    <td>
                                        @php
                                            $statusColors = [
                                                'pending' => 'warning',
                                                'processing' => 'info', 
                                                'completed' => 'success',
                                                'failed' => 'danger'
                                            ];
                                        @endphp
                                        <span class="badge bg-{{ $statusColors[$sync->status] ?? 'secondary' }}" id="sync-status">
                                            {{ ucfirst($sync->status) }}
                                        </span>
                                    </td>
                                </tr>
                                @if($sync->file_path)
                                <tr>
                                    <td class="fw-bold">File:</td>
                                    <td>
                                        <code>{{ basename($sync->file_path) }}</code>
                                    </td>
                                </tr>
                                @endif
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td class="fw-bold">Created:</td>
                                    <td>{{ $sync->created_at->format('M d, Y H:i:s') }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Started:</td>
                                    <td id="started-at">
                                        {{ $sync->started_at ? $sync->started_at->format('M d, Y H:i:s') : '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Completed:</td>
                                    <td id="completed-at">
                                        {{ $sync->completed_at ? $sync->completed_at->format('M d, Y H:i:s') : '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Duration:</td>
                                    <td id="duration">
                                        @if($sync->started_at && $sync->completed_at)
                                            @php
                                                $duration = $sync->started_at->diff($sync->completed_at);
                                                $durationStr = '';
                                                if ($duration->h > 0) $durationStr .= $duration->h . 'h ';
                                                if ($duration->i > 0) $durationStr .= $duration->i . 'm ';
                                                $durationStr .= $duration->s . 's';
                                            @endphp
                                            {{ $durationStr }}
                                        @elseif($sync->started_at)
                                            <span class="text-muted">Running...</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Progress and Statistics -->
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">Progress</h6>
                </div>
                <div class="card-body text-center">
                    @if($sync->status === 'pending' || $sync->status === 'processing')
                        @php
                            $progress = $sync->total_records > 0 
                                ? round(($sync->processed_records / $sync->total_records) * 100, 2)
                                : 0;
                        @endphp
                        <div class="progress mb-3" style="height: 25px;">
                            <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                 role="progressbar" 
                                 style="width: {{ $progress }}%"
                                 id="progress-bar">
                                {{ $progress }}%
                            </div>
                        </div>
                        <p class="mb-0">
                            <span id="processed-records">{{ number_format($sync->processed_records) }}</span> of 
                            <span id="total-records">{{ number_format($sync->total_records) }}</span> records processed
                        </p>
                    @else
                        <div class="text-muted">
                            <i class="fas fa-check-circle fa-3x mb-2"></i>
                            <p>Sync {{ $sync->status }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title text-primary" id="total-records-stat">
                        {{ number_format($sync->total_records) }}
                    </h5>
                    <p class="card-text">Total Records</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title text-success" id="created-products-stat">
                        {{ number_format($sync->created_products) }}
                    </h5>
                    <p class="card-text">Products Created</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title text-info" id="updated-products-stat">
                        {{ number_format($sync->updated_products) }}
                    </h5>
                    <p class="card-text">Products Updated</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title text-danger" id="failed-records-stat">
                        {{ number_format($sync->failed_records) }}
                    </h5>
                    <p class="card-text">Failed Records</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Error Details (if any) -->
    @if($sync->status === 'failed' && $sync->error_details)
        <div class="row">
            <div class="col-12">
                <div class="card border-danger">
                    <div class="card-header bg-danger text-white">
                        <h6 class="mb-0">
                            <i class="fas fa-exclamation-triangle"></i> Error Details
                        </h6>
                    </div>
                    <div class="card-body">
                        <pre class="bg-light p-3 rounded">{{ json_encode($sync->error_details, JSON_PRETTY_PRINT) }}</pre>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
let refreshInterval;

document.addEventListener('DOMContentLoaded', function() {
    const syncStatus = document.getElementById('sync-status').textContent.toLowerCase().trim();
    
    // Auto-refresh if sync is pending or processing
    if (syncStatus === 'pending' || syncStatus === 'processing') {
        startAutoRefresh();
    }
});

function startAutoRefresh() {
    refreshInterval = setInterval(() => {
        refreshStatus();
    }, 3000); // Refresh every 3 seconds
}

function stopAutoRefresh() {
    if (refreshInterval) {
        clearInterval(refreshInterval);
        refreshInterval = null;
    }
}

function refreshStatus() {
    const syncId = {{ $sync->id }};
    const refreshBtn = document.getElementById('refresh-btn');
    
    // Show loading state
    refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Refreshing...';
    refreshBtn.disabled = true;
    
    fetch(`/product-sync/status/${syncId}`)
        .then(response => response.json())
        .then(data => {
            updateSyncDetails(data);
            
            // Reset button
            refreshBtn.innerHTML = '<i class="fas fa-sync-alt"></i> Refresh';
            refreshBtn.disabled = false;
            
            // Stop auto-refresh if completed or failed
            if (data.status === 'completed' || data.status === 'failed') {
                stopAutoRefresh();
            }
        })
        .catch(error => {
            console.error('Error fetching sync status:', error);
            refreshBtn.innerHTML = '<i class="fas fa-sync-alt"></i> Refresh';
            refreshBtn.disabled = false;
        });
}

function updateSyncDetails(data) {
    // Update status badge
    const statusBadge = document.getElementById('sync-status');
    const statusColors = {
        'pending': 'warning',
        'processing': 'info',
        'completed': 'success',
        'failed': 'danger'
    };
    
    statusBadge.className = `badge bg-${statusColors[data.status] || 'secondary'}`;
    statusBadge.textContent = data.status.charAt(0).toUpperCase() + data.status.slice(1);
    
    // Update progress bar
    const progressBar = document.getElementById('progress-bar');
    if (progressBar && (data.status === 'pending' || data.status === 'processing')) {
        progressBar.style.width = `${data.progress}%`;
        progressBar.textContent = `${data.progress}%`;
    }
    
    // Update record counts
    const processedElement = document.getElementById('processed-records');
    const totalElement = document.getElementById('total-records');
    if (processedElement) processedElement.textContent = data.processed_records.toLocaleString();
    if (totalElement) totalElement.textContent = data.total_records.toLocaleString();
    
    // Update statistics
    const totalStat = document.getElementById('total-records-stat');
    const createdStat = document.getElementById('created-products-stat');
    const updatedStat = document.getElementById('updated-products-stat');
    const failedStat = document.getElementById('failed-records-stat');
    
    if (totalStat) totalStat.textContent = data.total_records.toLocaleString();
    if (createdStat) createdStat.textContent = data.created_products.toLocaleString();
    if (updatedStat) updatedStat.textContent = data.updated_products.toLocaleString();
    if (failedStat) failedStat.textContent = data.failed_records.toLocaleString();
    
    // Update timestamps
    const startedElement = document.getElementById('started-at');
    const completedElement = document.getElementById('completed-at');
    
    if (data.started_at && startedElement) {
        startedElement.textContent = new Date(data.started_at).toLocaleString();
    }
    
    if (data.completed_at && completedElement) {
        completedElement.textContent = new Date(data.completed_at).toLocaleString();
    }
}
</script>
@endpush

@push('styles')
<style>
.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.table-borderless td {
    border: none;
    padding: 0.5rem 0.75rem;
}

.progress {
    background-color: #e9ecef;
}

.progress-bar-animated {
    animation: progress-bar-stripes 1s linear infinite;
}

pre {
    font-size: 0.875rem;
    max-height: 300px;
    overflow-y: auto;
}

.card-title {
    font-size: 1.5rem;
    font-weight: 600;
}
</style>
@endpush