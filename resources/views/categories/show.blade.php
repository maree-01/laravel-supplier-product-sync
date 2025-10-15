@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center" 
                     style="background-color: {{ $category->color }}; color: white;">
                    <div>
                        <h4 class="mb-0">{{ $category->name }}</h4>
                        @if($category->description)
                            <p class="mb-0 opacity-75">{{ $category->description }}</p>
                        @endif
                    </div>
                    <div class="btn-group">
                        <a href="{{ route('categories.index') }}" class="btn btn-outline-light">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                        <a href="{{ route('categories.edit', $category) }}" class="btn btn-outline-light">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <h2 class="text-primary">{{ $category->tasks->count() }}</h2>
                                    <p class="mb-0">Total {{ Str::plural('Task', $category->tasks->count()) }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6>Task Status Breakdown</h6>
                                    @php
                                        $statusCounts = $category->tasks->groupBy('status')->map->count();
                                    @endphp
                                    @forelse($statusCounts as $status => $count)
                                        <div class="d-flex justify-content-between">
                                            <span class="badge bg-{{ $status === 'completed' ? 'success' : ($status === 'in_progress' ? 'warning' : 'secondary') }}">
                                                {{ ucfirst(str_replace('_', ' ', $status)) }}
                                            </span>
                                            <span>{{ $count }}</span>
                                        </div>
                                    @empty
                                        <p class="text-muted mb-0">No tasks yet</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($category->tasks->count() > 0)
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5>Tasks in this category</h5>
                            <a href="{{ route('tasks.create', ['category' => $category->id]) }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus"></i> Add Task
                            </a>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Status</th>
                                        <th>Priority</th>
                                        <th>Due Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($category->tasks as $task)
                                        <tr class="{{ $task->is_overdue ? 'table-danger' : '' }}">
                                            <td>
                                                <strong>{{ $task->title }}</strong>
                                                @if($task->description)
                                                    <br><small class="text-muted">{{ Str::limit($task->description, 50) }}</small>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge bg-{{ $task->status_color }}">
                                                    {{ ucfirst(str_replace('_', ' ', $task->status)) }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-{{ $task->priority_color }}">
                                                    {{ ucfirst($task->priority) }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($task->due_date)
                                                    {{ $task->due_date->format('M d, Y') }}
                                                    @if($task->is_overdue)
                                                        <br><small class="text-danger">
                                                            <i class="fas fa-exclamation-triangle"></i> Overdue
                                                        </small>
                                                    @endif
                                                @else
                                                    <span class="text-muted">No due date</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="{{ route('tasks.show', $task) }}" 
                                                       class="btn btn-outline-primary" title="View">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="{{ route('tasks.edit', $task) }}" 
                                                       class="btn btn-outline-secondary" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <form action="{{ route('tasks.destroy', $task) }}" 
                                                          method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" 
                                                                class="btn btn-outline-danger" 
                                                                title="Delete"
                                                                onclick="return confirm('Are you sure you want to delete this task?')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-tasks fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No tasks in this category</h5>
                            <p class="text-muted">Start by creating your first task in this category</p>
                            <a href="{{ route('tasks.create', ['category' => $category->id]) }}" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Create First Task
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection