@extends('layouts.app')

@section('title', 'Assign Roles - ' . $user->name)

@section('content')
<div class="d-flex align-items-center justify-content-between gap-3 flex-wrap mb-4">
    <div>
        <h2 class="mb-0"><i class="bi bi-person-badge me-2"></i>Assign Roles: {{ $user->name }}</h2>
        <div class="text-muted">Select roles for this user</div>
    </div>
    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

<form method="POST" action="{{ route('permissions.users.roles.update', $user) }}">
    @csrf
    @method('PUT')

    <div class="card">
        <div class="card-body">
            <div class="row g-2">
                @foreach($roles as $role)
                    @php($checked = in_array($role->id, $assigned, true))
                    <div class="col-md-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="roles[]" value="{{ $role->id }}" id="role_{{ $role->id }}" {{ $checked ? 'checked' : '' }}>
                            <label class="form-check-label" for="role_{{ $role->id }}">
                                <span class="fw-semibold">{{ $role->label ?? $role->name }}</span>
                                <div class="text-muted small">{{ $role->name }}</div>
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

