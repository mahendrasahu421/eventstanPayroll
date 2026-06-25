@extends('layouts.app')

@section('title', 'Activity Logs')

@section('content')
<div class="d-flex align-items-center gap-3 mb-4">
    <i class="bi bi-journal-text fs-2 text-secondary"></i>
    <h2>Activity Logs</h2>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-end gap-3 flex-wrap">
        <span><strong>{{ $logs->count() }}</strong> total activities</span>

        <form method="GET" class="d-flex gap-2">
            <select name="action" class="form-select form-select-sm">
                <option value="">All Actions</option>
                <option value="created" @selected(request('action') === 'created')>Created</option>
                <option value="updated" @selected(request('action') === 'updated')>Updated</option>
            </select>
            <button type="submit" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-funnel"></i> Filter
            </button>
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="logsTable">
                <thead class="table-light">
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>User</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d/m/y H:i') ?? '-' }}</td>
                            <td>
                                <span class="badge bg-{{ $log->action === 'created' ? 'success' : ($log->action === 'updated' ? 'warning' : 'danger') }}">
                                    {{ ucfirst($log->action) }}
                                </span>
                            </td>
                            <td>{{ $log->description }}</td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                            <td><code>{{ $log->ip_address }}</code></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(function() {
    $('#logsTable').DataTable({
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        order: [[0, 'desc']],
        responsive: true
    });
});
</script>
@endpush

@endsection
