@extends('layouts.app')

@section('title', 'Product Sync Dashboard')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Product Sync Dashboard</h1>
                <div class="btn-group" role="group">
                    <a href="{{ route('product-sync.csv-upload') }}" class="btn btn-primary">
                        <i class="fas fa-upload"></i> Upload CSV
                    </a>
                    <a href="{{ route('product-sync.manual-sync') }}" class="btn btn-outline-primary">
                        <i class="fas fa-plus"></i> Manual Sync
                    </a>
                    <a href="{{ route('product-sync.history') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-history"></i> View History
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-2">
            <div class="card text-center bg-primary text-white">
                <div class="card-body">
                    <h5 class="card-title">{{ number_format($stats['total_syncs']) }}</h5>
                    <p class="card-text">Total Syncs</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-warning text-dark">
                <div class="card-body">
                    <h5 class="card-title">{{ number_format($stats['pending_syncs']) }}</h5>
                    <p class="card-text">Pending</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-success text-white">
                <div class="card-body">
                    <h5 class="card-title">{{ number_format($stats['completed_syncs']) }}</h5>
                    <p class="card-text">Completed</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-danger text-white">
                <div class="card-body">
                    <h5 class="card-title">{{ number_format($stats['failed_syncs']) }}</h5>
                    <p class="card-text">Failed</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center bg-info text-white">
                <div class="card-body">
                    <h5 class="card-title">{{ number_format($stats['total_products_synced']) }}</h5>
                    <p class="card-text">Total Products Synced</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Syncs -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Sync Operations</h5>
                    <button class="btn btn-sm btn-outline-primary" onclick="refreshSyncTable()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <div class="card-body">
                    @if($recentSyncs->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover" id="recent-syncs-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Supplier</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Progress</th>
                                        <th>Records</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentSyncs as $sync)
                                        <tr data-sync-id="{{ $sync->id }}">
                                            <td>{{ $sync->id }}</td>
                                            <td>
                                                <span class="fw-bold">{{ $sync->supplier->name }}</span><br>
                                                <small class="text-muted">{{ $sync->supplier->code }}</small>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary">{{ ucfirst($sync->sync_type) }}</span>
                                            </td>
                                            <td>
                                                @php
                                                    $statusColors = [
                                                        'pending' => 'warning',
                                                        'processing' => 'info', 
                                                        'completed' => 'success',
                                                        'failed' => 'danger'
                                                    ];
                                                @endphp
                                                <span class="badge bg-{{ $statusColors[$sync->status] ?? 'secondary' }} sync-status">
                                                    {{ ucfirst($sync->status) }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($sync->status === 'pending' || $sync->status === 'processing')
                                                    <div class="progress" style="height: 20px;">
                                                        @php
                                                            $progress = $sync->total_records > 0 
                                                                ? round(($sync->processed_records / $sync->total_records) * 100, 2)
                                                                : 0;
                                                        @endphp
                                                        <div class="progress-bar sync-progress" 
                                                             role="progressbar" 
                                                             style="width: {{ $progress }}%"
                                                             aria-valuenow="{{ $progress }}" 
                                                             aria-valuemin="0" 
                                                             aria-valuemax="100">
                                                            {{ $progress }}%
                                                        </div>
                                                    </div>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="sync-processed">{{ number_format($sync->processed_records) }}</span> / 
                                                <span class="sync-total">{{ number_format($sync->total_records) }}</span>
                                                @if($sync->status === 'completed')
                                                    <br>
                                                    <small class="text-success">+{{ $sync->created_products }} created</small>
                                                    <small class="text-info">+{{ $sync->updated_products }} updated</small>
                                                    @if($sync->failed_records > 0)
                                                        <small class="text-danger">{{ $sync->failed_records }} failed</small>
                                                    @endif
                                                @endif
                                            </td>
                                            <td>{{ $sync->created_at->format('M d, Y H:i') }}</td>
                                            <td>
                                                <a href="{{ route('product-sync.show', $sync->id) }}" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-sync-alt fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No sync operations yet</h5>
                            <p class="text-muted">Start by uploading a CSV file or creating a manual sync.</p>
                            <a href="{{ route('product-sync.csv-upload') }}" class="btn btn-primary me-2">
                                <i class="fas fa-upload"></i> Upload CSV
                            </a>
                            <a href="{{ route('product-sync.manual-sync') }}" class="btn btn-outline-primary">
                                <i class="fas fa-plus"></i> Manual Sync
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let refreshInterval;

document.addEventListener('DOMContentLoaded', function() {
    // Auto-refresh every 5 seconds if there are pending/processing syncs
    const hasPendingSyncs = document.querySelectorAll('.sync-status').length > 0;
    if (hasPendingSyncs) {
        startAutoRefresh();
    }
});

function startAutoRefresh() {
    refreshInterval = setInterval(() => {
        refreshSyncTable();
    }, 5000); // Refresh every 5 seconds
}

function stopAutoRefresh() {
    if (refreshInterval) {
        clearInterval(refreshInterval);
        refreshInterval = null;
    }
}

function refreshSyncTable() {
    // Check each sync status
    document.querySelectorAll('[data-sync-id]').forEach(row => {
        const syncId = row.dataset.syncId;
        
        fetch(`/product-sync/status/${syncId}`)
            .then(response => response.json())
            .then(data => {
                updateSyncRow(row, data);
            })
            .catch(error => {
                console.error('Error fetching sync status:', error);
            });
    });
}

function updateSyncRow(row, data) {
    // Update status badge
    const statusBadge = row.querySelector('.sync-status');
    const statusColors = {
        'pending': 'warning',
        'processing': 'info',
        'completed': 'success',
        'failed': 'danger'
    };
    
    statusBadge.className = `badge bg-${statusColors[data.status] || 'secondary'} sync-status`;
    statusBadge.textContent = data.status.charAt(0).toUpperCase() + data.status.slice(1);
    
    // Update progress bar
    const progressBar = row.querySelector('.sync-progress');
    if (progressBar && (data.status === 'pending' || data.status === 'processing')) {
        progressBar.style.width = `${data.progress}%`;
        progressBar.setAttribute('aria-valuenow', data.progress);
        progressBar.textContent = `${data.progress}%`;
    }
    
    // Update record counts
    const processedSpan = row.querySelector('.sync-processed');
    const totalSpan = row.querySelector('.sync-total');
    if (processedSpan) processedSpan.textContent = data.processed_records.toLocaleString();
    if (totalSpan) totalSpan.textContent = data.total_records.toLocaleString();
    
    // Stop auto-refresh if all syncs are completed
    const pendingSyncs = document.querySelectorAll('.sync-status').length;
    const completedSyncs = document.querySelectorAll('.bg-success, .bg-danger').length;
    
    if (pendingSyncs === completedSyncs) {
        stopAutoRefresh();
    }
}
</script>
@endpush

@push('styles')
<style>
.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    border: 1px solid rgba(0, 0, 0, 0.125);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid rgba(0, 0, 0, 0.125);
}

.progress {
    background-color: #e9ecef;
}

.table th {
    border-top: none;
    font-weight: 600;
    color: #495057;
}

.btn-group .btn {
    margin-left: 0.25rem;
}

.btn-group .btn:first-child {
    margin-left: 0;
}
</style>
@endpush