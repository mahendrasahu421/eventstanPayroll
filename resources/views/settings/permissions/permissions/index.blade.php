@extends('layouts.app')

@section('title', 'Permissions')

@section('content')
<div class="d-flex align-items-center justify-content-between gap-3 flex-wrap mb-4">
    <div>
        <h2 class="mb-0"><i class="bi bi-list-check me-2"></i>Permissions</h2>
        <div class="text-muted">Create permissions (e.g. vehicles.create)</div>
    </div>
    <a href="{{ route('permissions.permissions.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Add Permission
    </a>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Label</th>
                    <th width="220">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($permissions as $permission)
                    <tr>
                        <td class="fw-semibold">{{ $permission->name }}</td>
                        <td>{{ $permission->label ?? '-' }}</td>
                        <td>
                            <span class="text-muted">—</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center py-4 text-muted">No permissions found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{ $permissions->links() }}
@endsection

