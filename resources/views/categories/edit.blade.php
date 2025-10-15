@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">Edit Category: {{ $category->name }}</h4>
                    <a href="{{ route('categories.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Categories
                    </a>
                </div>

                <div class="card-body">
                    <form action="{{ route('categories.update', $category) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="name" class="form-label">Category Name <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control @error('name') is-invalid @enderror" 
                                   id="name" 
                                   name="name" 
                                   value="{{ old('name', $category->name) }}" 
                                   required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" 
                                      id="description" 
                                      name="description" 
                                      rows="3">{{ old('description', $category->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Optional description for this category</div>
                        </div>

                        <div class="mb-3">
                            <label for="color" class="form-label">Category Color <span class="text-danger">*</span></label>
                            <div class="row">
                                <div class="col-md-6">
                                    <input type="color" 
                                           class="form-control form-control-color @error('color') is-invalid @enderror" 
                                           id="color" 
                                           name="color" 
                                           value="{{ old('color', $category->color) }}" 
                                           required>
                                    @error('color')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex gap-2 flex-wrap">
                                        <button type="button" class="btn btn-sm" style="background-color: #007bff; color: white;" onclick="setColor('#007bff')">Blue</button>
                                        <button type="button" class="btn btn-sm" style="background-color: #28a745; color: white;" onclick="setColor('#28a745')">Green</button>
                                        <button type="button" class="btn btn-sm" style="background-color: #dc3545; color: white;" onclick="setColor('#dc3545')">Red</button>
                                        <button type="button" class="btn btn-sm" style="background-color: #ffc107; color: black;" onclick="setColor('#ffc107')">Yellow</button>
                                        <button type="button" class="btn btn-sm" style="background-color: #6f42c1; color: white;" onclick="setColor('#6f42c1')">Purple</button>
                                        <button type="button" class="btn btn-sm" style="background-color: #fd7e14; color: white;" onclick="setColor('#fd7e14')">Orange</button>
                                    </div>
                                </div>
                            </div>
                            <div class="form-text">Choose a color to identify this category</div>
                        </div>

                        <div class="mb-3">
                            <h6>Preview</h6>
                            <div class="card" style="max-width: 300px;">
                                <div class="card-header" id="preview-header" style="background-color: {{ $category->color }}; color: white;">
                                    <span id="preview-name">{{ $category->name }}</span>
                                </div>
                                <div class="card-body">
                                    <p class="card-text text-muted" id="preview-description">{{ $category->description ?: 'Category description will appear here' }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            This category currently has <strong>{{ $category->tasks->count() }}</strong> {{ Str::plural('task', $category->tasks->count()) }} assigned to it.
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="{{ route('categories.index') }}" class="btn btn-secondary me-md-2">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Category
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function setColor(color) {
    document.getElementById('color').value = color;
    document.getElementById('preview-header').style.backgroundColor = color;
    updateTextColor(color);
}

function updateTextColor(bgColor) {
    // Simple contrast calculation
    const hex = bgColor.replace('#', '');
    const r = parseInt(hex.substr(0, 2), 16);
    const g = parseInt(hex.substr(2, 2), 16);
    const b = parseInt(hex.substr(4, 2), 16);
    const brightness = ((r * 299) + (g * 587) + (b * 114)) / 1000;
    
    document.getElementById('preview-header').style.color = brightness > 128 ? 'black' : 'white';
}

document.getElementById('name').addEventListener('input', function() {
    const value = this.value || 'Category Name';
    document.getElementById('preview-name').textContent = value;
});

document.getElementById('description').addEventListener('input', function() {
    const value = this.value || 'Category description will appear here';
    document.getElementById('preview-description').textContent = value;
});

document.getElementById('color').addEventListener('change', function() {
    const color = this.value;
    document.getElementById('preview-header').style.backgroundColor = color;
    updateTextColor(color);
});

// Initialize text color on page load
updateTextColor('{{ $category->color }}');
</script>
@endsection