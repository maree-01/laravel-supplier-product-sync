@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card text-center bg-primary text-white">
                        <div class="card-body">
                            <h5 class="card-title">{{ auth()->user()->tasks()->count() }}</h5>
                            <p class="card-text">Total Tasks</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center bg-warning text-dark">
                        <div class="card-body">
                            <h5 class="card-title">{{ auth()->user()->tasks()->where('status', 'pending')->count() }}</h5>
                            <p class="card-text">Pending Tasks</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center bg-info text-white">
                        <div class="card-body">
                            <h5 class="card-title">{{ auth()->user()->tasks()->where('status', 'in_progress')->count() }}</h5>
                            <p class="card-text">In Progress</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center bg-success text-white">
                        <div class="card-body">
                            <h5 class="card-title">{{ auth()->user()->tasks()->where('status', 'completed')->count() }}</h5>
                            <p class="card-text">Completed</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5>Recent Tasks</h5>
                            <a href="{{ route('tasks.index') }}" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="card-body">
                            @php
                                $recentTasks = auth()->user()->tasks()->with('category')->latest()->take(5)->get();
                            @endphp
                            
                            @if($recentTasks->count() > 0)
                                @foreach($recentTasks as $task)
                                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                        <div>
                                            <h6 class="mb-1">{{ $task->title }}</h6>
                                            <span class="badge bg-{{ $task->status == 'completed' ? 'success' : ($task->status == 'in_progress' ? 'warning' : 'secondary') }}">
                                                {{ ucfirst(str_replace('_', ' ', $task->status)) }}
                                            </span>
                                            @if($task->category)
                                                <span class="badge" style="background-color: {{ $task->category->color }}">
                                                    {{ $task->category->name }}
                                                </span>
                                            @endif
                                        </div>
                                        <div>
                                            <a href="{{ route('tasks.show', $task) }}" class="btn btn-sm btn-outline-primary">View</a>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="text-center py-4">
                                    <p class="text-muted">No tasks yet.</p>
                                    <a href="{{ route('tasks.create') }}" class="btn btn-primary">Create Your First Task</a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5>Due Soon</h5>
                        </div>
                        <div class="card-body">
                            @php
                                $dueSoonTasks = auth()->user()->tasks()
                                    ->where('due_date', '<=', now()->addDays(7))
                                    ->where('status', '!=', 'completed')
                                    ->orderBy('due_date')
                                    ->take(5)
                                    ->get();
                            @endphp
                            
                            @if($dueSoonTasks->count() > 0)
                                @foreach($dueSoonTasks as $task)
                                    <div class="border-bottom py-2">
                                        <h6 class="mb-1">{{ $task->title }}</h6>
                                        <small class="text-muted">
                                            Due: {{ $task->due_date->format('M d') }}
                                            @if($task->due_date->isPast())
                                                <span class="text-danger">(Overdue)</span>
                                            @endif
                                        </small>
                                    </div>
                                @endforeach
                            @else
                                <p class="text-muted">No upcoming deadlines.</p>
                            @endif
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-header">
                            <h5>Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="{{ route('tasks.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> New Task
                                </a>
                                <a href="{{ route('tasks.index') }}" class="btn btn-outline-primary">
                                    <i class="fas fa-tasks"></i> All Tasks
                                </a>
                                <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">
                                    <i class="fas fa-tags"></i> Categories
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
