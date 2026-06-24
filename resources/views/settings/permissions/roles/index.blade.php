@extends('layouts.app')

@section('title', 'Roles')

@section('content')
<div class="d-flex align-items-center justify-content-between gap-3 flex-wrap mb-4">
    <div>
        <h2 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Roles</h2>
        <div class="text-muted">Manage roles and assign permissions</div>
    </div>
    <a href="{{ route('permissions.roles.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Add Role
    </a>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Label</th>
                    <th>Created</th>
                    <th width="220">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($roles as $role)
                    <tr>
                        <td class="fw-semibold">{{ $role->name }}</td>
                        <td>{{ $role->label ?? '-' }}</td>
                        <td>{{ $role->created_at?->format('d/m/Y') }}</td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('permissions.roles.permissions.edit', $role) }}" class="btn btn-outline-info">
                                    <i class="bi bi-key"></i> Permissions
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center py-4 text-muted">No roles found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{ $roles->links() }}
@endsection

