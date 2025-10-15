@extends('layouts.app')

@section('title', 'Sync History - Product Sync')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Sync History</h1>
                <a href="{{ route('product-sync.index') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-header">
            <h6 class="mb-0">Filters</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('product-sync.history') }}" id="filter-form">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label for="supplier_id" class="form-label">Supplier</label>
                        <select name="supplier_id" id="supplier_id" class="form-select">
                            <option value="">All Suppliers</option>
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" 
                                        {{ request('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                    {{ $supplier->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="status" class="form-label">Status</label>
                        <select name="status" id="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="processing" {{ request('status') == 'processing' ? 'selected' : '' }}>Processing</option>
                            <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="sync_type" class="form-label">Type</label>
                        <select name="sync_type" id="sync_type" class="form-select">
                            <option value="">All Types</option>
                            <option value="csv" {{ request('sync_type') == 'csv' ? 'selected' : '' }}>CSV</option>
                            <option value="api" {{ request('sync_type') == 'api' ? 'selected' : '' }}>API</option>
                            <option value="manual" {{ request('sync_type') == 'manual' ? 'selected' : '' }}>Manual</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="date_from" class="form-label">From Date</label>
                        <input type="date" 
                               name="date_from" 
                               id="date_from" 
                               class="form-control"
                               value="{{ request('date_from') }}">
                    </div>
                    <div class="col-md-2">
                        <label for="date_to" class="form-label">To Date</label>
                        <input type="date" 
                               name="date_to" 
                               id="date_to" 
                               class="form-control"
                               value="{{ request('date_to') }}">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-12">
                        <a href="{{ route('product-sync.history') }}" class="btn btn-sm btn-outline-secondary">
                            Clear Filters
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Results -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0">
                Sync Operations 
                <span class="badge bg-secondary">{{ $syncs->total() }} total</span>
            </h6>
            <button class="btn btn-sm btn-outline-primary" onclick="refreshTable()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
        </div>
        <div class="card-body">
            @if($syncs->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Supplier</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Progress</th>
                                <th>Products</th>
                                <th>Duration</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($syncs as $sync)
                                <tr data-sync-id="{{ $sync->id }}">
                                    <td>
                                        <strong>#{{ $sync->id }}</strong>
                                    </td>
                                    <td>
                                        <div>
                                            <strong>{{ $sync->supplier->name }}</strong><br>
                                            <small class="text-muted">{{ $sync->supplier->code }}</small>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">{{ ucfirst($sync->sync_type) }}</span>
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
                                            <div class="progress" style="height: 15px; width: 80px;">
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
                                                </div>
                                            </div>
                                            <small class="text-muted">{{ $progress }}%</small>
                                        @else
                                            <small class="text-muted">-</small>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="small">
                                            <strong>Total:</strong> <span class="sync-total">{{ number_format($sync->total_records) }}</span><br>
                                            <strong>Processed:</strong> <span class="sync-processed">{{ number_format($sync->processed_records) }}</span>
                                        </div>
                                        @if($sync->status === 'completed')
                                            <div class="small mt-1">
                                                <span class="text-success">+{{ $sync->created_products }} new</span><br>
                                                <span class="text-info">~{{ $sync->updated_products }} updated</span>
                                                @if($sync->failed_records > 0)
                                                    <br><span class="text-danger">{{ $sync->failed_records }} failed</span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if($sync->started_at && $sync->completed_at)
                                            @php
                                                $duration = $sync->started_at->diff($sync->completed_at);
                                                $durationStr = '';
                                                if ($duration->h > 0) $durationStr .= $duration->h . 'h ';
                                                if ($duration->i > 0) $durationStr .= $duration->i . 'm ';
                                                $durationStr .= $duration->s . 's';
                                            @endphp
                                            <small class="text-muted">{{ $durationStr }}</small>
                                        @elseif($sync->started_at)
                                            <small class="text-muted">Running...</small>
                                        @else
                                            <small class="text-muted">-</small>
                                        @endif
                                    </td>
                                    <td>
                                        <small class="text-muted">{{ $sync->created_at->format('M d, Y') }}</small><br>
                                        <small class="text-muted">{{ $sync->created_at->format('H:i:s') }}</small>
                                    </td>
                                    <td>
                                        <a href="{{ route('product-sync.show', $sync->id) }}" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @if($sync->status === 'failed' && $sync->error_details)
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-danger"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#errorModal{{ $sync->id }}">
                                                <i class="fas fa-exclamation-triangle"></i>
                                            </button>
                                        @endif
                                    </td>
                                </tr>

                                @if($sync->status === 'failed' && $sync->error_details)
                                    <!-- Error Modal -->
                                    <div class="modal fade" id="errorModal{{ $sync->id }}" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Error Details - Sync #{{ $sync->id }}</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <pre class="bg-light p-3 rounded">{{ json_encode($sync->error_details, JSON_PRETTY_PRINT) }}</pre>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="d-flex justify-content-center mt-4">
                    {{ $syncs->links() }}
                </div>
            @else
                <div class="text-center py-4">
                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No sync operations found</h5>
                    @if(request()->hasAny(['supplier_id', 'status', 'sync_type', 'date_from', 'date_to']))
                        <p class="text-muted">Try adjusting your filters or <a href="{{ route('product-sync.history') }}">clear all filters</a>.</p>
                    @else
                        <p class="text-muted">Start by <a href="{{ route('product-sync.csv-upload') }}">uploading a CSV</a> or creating a <a href="{{ route('product-sync.manual-sync') }}">manual sync</a>.</p>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-refresh for pending/processing syncs
    const hasPendingSyncs = document.querySelectorAll('.sync-status').length > 0;
    if (hasPendingSyncs) {
        setInterval(refreshTable, 10000); // Refresh every 10 seconds
    }
});

function refreshTable() {
    // Check each sync status
    document.querySelectorAll('[data-sync-id]').forEach(row => {
        const syncId = row.dataset.syncId;
        const statusBadge = row.querySelector('.sync-status');
        
        // Only refresh if not completed or failed
        if (!statusBadge.classList.contains('bg-success') && !statusBadge.classList.contains('bg-danger')) {
            fetch(`/product-sync/status/${syncId}`)
                .then(response => response.json())
                .then(data => {
                    updateSyncRow(row, data);
                })
                .catch(error => {
                    console.error('Error fetching sync status:', error);
                });
        }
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
    }
    
    // Update record counts
    const processedSpan = row.querySelector('.sync-processed');
    const totalSpan = row.querySelector('.sync-total');
    if (processedSpan) processedSpan.textContent = data.processed_records.toLocaleString();
    if (totalSpan) totalSpan.textContent = data.total_records.toLocaleString();
}
</script>
@endpush

@push('styles')
<style>
.table th {
    border-top: none;
    font-weight: 600;
    color: #495057;
}

.progress {
    height: 15px;
}

.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.modal pre {
    font-size: 0.875rem;
    max-height: 400px;
    overflow-y: auto;
}

.badge {
    font-size: 0.75em;
}

.small {
    font-size: 0.875em;
}
</style>
@endpush