@extends('layouts.app')

@section('title', 'WPS Report')

@section('content')
<div class="container-fluid px-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 bg-info bg-opacity-10 p-3">
                <i class="bi bi-bank fs-2 text-info"></i>
            </div>
            <div>
                <h1 class="display-6 fw-bold mb-0" style="font-size: 2rem;">WPS Report</h1>
                <p class="text-muted mb-0">Employee WPS details for the selected payroll month</p>
            </div>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('payroll.reports', ['month' => $month]) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Reports
            </a>

            {{-- If route exists, show download button. Otherwise this section will be ignored by the blade compiler. --}}
            @if (isset($month))
                <a href="{{ route('payroll.wps.export', ['month' => $month]) }}" class="btn btn-primary">
                    <i class="bi bi-download me-1"></i> Download WPS
                </a>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent border-0 pt-3">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <h6 class="mb-0 fw-bold">
                    <i class="bi bi-calendar2-range me-2 text-info"></i>
                    Payroll Month: <span class="fw-semibold">{{ $month }}</span>
                </h6>

                <form method="GET" action="{{ route('payroll.wps') }}" class="d-flex gap-2">
                    <input type="hidden" name="month" value="{{ $month }}">

                    <select class="form-select" name="company_id" aria-label="Filter by company" style="min-width: 220px;">
                        <option value="" {{ empty($companyId) ? 'selected' : '' }}>All Companies</option>
                        @foreach(($companies ?? []) as $company)
                            <option value="{{ $company->id }}" {{ (string)($companyId ?? '') === (string)$company->id ? 'selected' : '' }}>
                                {{ $company->company_name }} ({{ $company->company_code }})
                            </option>
                        @endforeach
                    </select>

                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                </form>
            </div>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Employee Name</th>
                            <th>WPS Number</th>
                            <th class="text-end">WPS First Salary</th>
                            <th class="text-end">Extra Salary Last Month (Carry Forward)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($wpsData as $row)
                            <tr>
                                <td>{{ $row['employee_name'] }}</td>
                                <td><code>{{ $row['wps_number'] }}</code></td>
                                <td class="text-end"><strong>{{ number_format((float)($row['wps_first_salary'] ?? 0), 2) }}</strong></td>
                                <td class="text-end">{{ number_format((float)($row['extra_salary_last_month'] ?? 0), 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4">No data for selected month.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection


