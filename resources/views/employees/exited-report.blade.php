@extends('layouts.app')

@section('title', 'Exited Employees Report')

@section('content')
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="mb-1"><i class="bi bi-person-dash text-danger me-2"></i>Exited Employees Report</h2>
            <p class="text-muted mb-0">Historical records of resigned, terminated and completed employees.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('employees.exited.export', request()->query()) }}" class="btn btn-success">
                <i class="bi bi-download me-1"></i> Export CSV
            </a>
            <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Employees
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-2">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" class="form-control" value="{{ request('search') }}" placeholder="Name, code, reason">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Company</label>
                    <select name="company_id" class="form-select">
                        <option value="">All Companies</option>
                        @foreach($companies as $company)
                            <option value="{{ $company->id }}" @selected((string)request('company_id') === (string)$company->id)>
                                {{ $company->company_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Exit Type</label>
                    <select name="exit_type" class="form-select">
                        <option value="">All Exit Types</option>
                        @foreach([
                            'resigned' => 'Resigned',
                            'terminated' => 'Terminated',
                            'contract_completed' => 'Contract Completed',
                            'absconded' => 'Absconded',
                            'retired' => 'Retired',
                            'other' => 'Other',
                        ] as $value => $label)
                            <option value="{{ $value }}" @selected(request('exit_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">From Date</label>
                    <input type="date" name="from_date" class="form-control" value="{{ request('from_date') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">To Date</label>
                    <input type="date" name="to_date" class="form-control" value="{{ request('to_date') }}">
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('employees.exited.report') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Company</th>
                            <th>Department / Designation</th>
                            <th>Joining Date</th>
                            <th>Exit Date</th>
                            <th>Exit Type</th>
                            <th>Reason</th>
                            <th>Processed By</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($employees as $employee)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $employee->full_name }}</div>
                                    <small class="text-muted">{{ $employee->employee_code }}</small>
                                </td>
                                <td>{{ $employee->company?->company_name ?? '-' }}</td>
                                <td>
                                    {{ $employee->department?->name ?? '-' }}<br>
                                    <small class="text-muted">{{ $employee->designation?->name ?? '-' }}</small>
                                </td>
                                <td>{{ $employee->joining_date?->format('d/m/Y') ?? '-' }}</td>
                                <td>{{ $employee->resignation_date?->format('d/m/Y') ?? '-' }}</td>
                                <td><span class="badge bg-danger-subtle text-danger">{{ str($employee->exit_type)->replace('_', ' ')->title() }}</span></td>
                                <td>
                                    <div>{{ $employee->exit_reason }}</div>
                                    @if($employee->exit_notes)
                                        <small class="text-muted">{{ $employee->exit_notes }}</small>
                                    @endif
                                </td>
                                <td>{{ $employee->exitedBy?->name ?? '-' }}</td>
                                <td>
                                    <a href="{{ route('employees.show', $employee) }}" class="btn btn-sm btn-outline-primary" title="View history">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-5">No exited employee records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($employees->hasPages())
            <div class="card-footer bg-white">{{ $employees->links() }}</div>
        @endif
    </div>
</div>
@endsection
