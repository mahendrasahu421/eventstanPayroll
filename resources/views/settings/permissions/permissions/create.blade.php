@extends('layouts.app')

@section('title', 'Create Permission')

@section('content')
<div class="d-flex align-items-center gap-3 mb-4">
    <i class="bi bi-list-check fs-2 text-primary"></i>
    <div>
        <h2 class="mb-0">Create Permission</h2>
        <div class="text-muted">Example: vehicles.create</div>
    </div>
</div>

<form method="POST" action="{{ route('permissions.permissions.store') }}">
    @csrf
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label fw-semibold">Permission Name *</label>
            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">Label</label>
            <input type="text" name="label" class="form-control @error('label') is-invalid @enderror" value="{{ old('label') }}">
            @error('label') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-4">
        <a href="{{ route('permissions.permissions.index') }}" class="btn btn-secondary">Cancel</a>
        <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Create Permission</button>
    </div>
</form>
@endsection

