@extends('layouts.app')

@section('title', 'Role Permissions - ' . $role->name)

@section('content')
<div class="d-flex align-items-center justify-content-between gap-3 flex-wrap mb-4">
    <div>
        <h2 class="mb-0"><i class="bi bi-key me-2"></i>Permissions for: {{ $role->label ?? $role->name }}</h2>
        <div class="text-muted">Select permissions to assign</div>
    </div>
    <a href="{{ route('permissions.roles.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

<form method="POST" action="{{ route('permissions.roles.permissions.update', $role) }}">
    @csrf
    @method('PUT')

    <div class="card">
        <div class="card-body">
            <div class="row g-2">
                @foreach($permissions as $permission)
                    @php($checked = in_array($permission->id, $assigned, true))
                    <div class="col-md-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->id }}" id="perm_{{ $permission->id }}" {{ $checked ? 'checked' : '' }}>
                            <label class="form-check-label" for="perm_{{ $permission->id }}">
                                <span class="fw-semibold">{{ $permission->label ?? $permission->name }}</span>
                                <div class="text-muted small">{{ $permission->name }}</div>
                            </label>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-4">
        <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Save</button>
    </div>
</form>
@endsection

