@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4>Task Details</h4>
                    <div>
                        <a href="{{ route('tasks.edit', $task) }}" class="btn btn-warning btn-sm">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <form action="{{ route('tasks.destroy', $task) }}" method="POST" style="display: inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this task?')">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <h5 class="mb-3">{{ $task->title }}</h5>
                            
                            @if($task->description)
                                <div class="mb-4">
                                    <h6 class="text-muted">Description</h6>
                                    <p>{{ $task->description }}</p>
                                </div>
                            @endif

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <strong>Status:</strong>
                                </div>
                                <div class="col-sm-9">
                                    <span class="badge bg-{{ $task->status == 'completed' ? 'success' : ($task->status == 'in_progress' ? 'warning' : 'secondary') }} fs-6">
                                        {{ ucfirst(str_replace('_', ' ', $task->status)) }}
                                    </span>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <strong>Priority:</strong>
                                </div>
                                <div class="col-sm-9">
                                    <span class="badge bg-{{ $task->priority == 'high' ? 'danger' : ($task->priority == 'medium' ? 'warning' : 'info') }} fs-6">
                                        {{ ucfirst($task->priority) }} Priority
                                    </span>
                                </div>
                            </div>

                            @if($task->category)
                                <div class="row mb-3">
                                    <div class="col-sm-3">
                                        <strong>Category:</strong>
                                    </div>
                                    <div class="col-sm-9">
                                        <span class="badge fs-6" style="background-color: {{ $task->category->color }}">
                                            {{ $task->category->name }}
                                        </span>
                                        @if($task->category->description)
                                            <br><small class="text-muted">{{ $task->category->description }}</small>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            @if($task->due_date)
                                <div class="row mb-3">
                                    <div class="col-sm-3">
                                        <strong>Due Date:</strong>
                                    </div>
                                    <div class="col-sm-9">
                                        <i class="fas fa-calendar me-1"></i> 
                                        {{ $task->due_date->format('F d, Y') }}
                                        <span class="text-muted">({{ $task->due_date->diffForHumans() }})</span>
                                        @if($task->due_date->isPast() && $task->status != 'completed')
                                            <br><span class="text-danger"><i class="fas fa-exclamation-triangle"></i> Overdue</span>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <strong>Created:</strong>
                                </div>
                                <div class="col-sm-9">
                                    {{ $task->created_at->format('F d, Y \a\t g:i A') }}
                                    <span class="text-muted">({{ $task->created_at->diffForHumans() }})</span>
                                </div>
                            </div>

                            @if($task->updated_at != $task->created_at)
                                <div class="row mb-3">
                                    <div class="col-sm-3">
                                        <strong>Last Updated:</strong>
                                    </div>
                                    <div class="col-sm-9">
                                        {{ $task->updated_at->format('F d, Y \a\t g:i A') }}
                                        <span class="text-muted">({{ $task->updated_at->diffForHumans() }})</span>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-title">Task Owner</h6>
                                    <div class="d-flex align-items-center">
                                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                            {{ strtoupper(substr($task->user->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="fw-bold">{{ $task->user->name }}</div>
                                            <small class="text-muted">{{ $task->user->email }}</small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @if($task->status != 'completed' && $task->due_date)
                                <div class="card bg-light mt-3">
                                    <div class="card-body">
                                        <h6 class="card-title">Time Remaining</h6>
                                        @if($task->due_date->isPast())
                                            <span class="text-danger">
                                                <i class="fas fa-clock"></i> 
                                                Overdue by {{ $task->due_date->diffForHumans(null, true) }}
                                            </span>
                                        @else
                                            <span class="text-success">
                                                <i class="fas fa-clock"></i> 
                                                {{ $task->due_date->diffForHumans() }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4">
                        <a href="{{ route('tasks.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Tasks
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection