@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="container-fluid px-2 dashboard-page">
        {{-- Welcome Header --}}
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="d-flex align-items-center gap-3">
                <div class="dashboard-heading-icon rounded-3 bg-primary bg-opacity-10">
                    <i class="bi bi-speedometer2 text-primary"></i>
                </div>
                <div>
                    <h1 class="fw-bold mb-0">Dashboard</h1>
                    <p class="text-muted mb-0">Welcome back, {{ auth()->user()->name }}!</p>
                </div>
            </div>
            <div class="text-end">
                <small class="text-muted">{{ now()->format('l, d F Y') }}</small>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body p-3">
                <form method="GET" action="{{ route('dashboard') }}" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Payroll Month</label>
                        <input type="month" name="month" class="form-control" value="{{ $selectedMonth }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Company</label>
                        <select name="company_id" class="form-select">
                            <option value="">All Companies</option>
                            @foreach($companies as $company)
                                <option value="{{ $company->id }}" @selected((string) $companyId === (string) $company->id)>
                                    {{ $company->company_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-funnel me-1"></i> Apply Filter
                        </button>
                        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        {{-- KPI Cards Row 1 --}}
        <div class="row g-3 mb-3">
            <div class="col-md-6 col-xl-3">
                <div class="card dashboard-kpi border-0 shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted small mb-1 text-uppercase">Total Employees</p>
                                <h3 class="dashboard-kpi-value fw-bold mb-0">{{ number_format($stats['total_employees']) }}</h3>
                                <small class="text-muted">
                                    <i class="bi bi-building"></i> {{ $companyId ? 'Selected company' : 'All companies' }}
                                </small>
                            </div>
                            <div class="dashboard-kpi-icon rounded-3 bg-primary bg-opacity-10">
                                <i class="bi bi-people text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="card dashboard-kpi border-0 shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted small mb-1 text-uppercase">Payroll Processed</p>
                                <h3 class="dashboard-kpi-value fw-bold mb-0">{{ number_format($stats['payroll_processed']) }}</h3>
                                <small class="text-success">
                                    <i class="bi bi-check-circle-fill"></i> {{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}
                                </small>
                            </div>
                            <div class="dashboard-kpi-icon rounded-3 bg-success bg-opacity-10">
                                <i class="bi bi-check2-circle text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="card dashboard-kpi border-0 shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted small mb-1 text-uppercase">Pending Payroll</p>
                                <h3 class="dashboard-kpi-value fw-bold mb-0">{{ number_format($stats['payroll_pending']) }}</h3>
                                <small class="text-warning">
                                    <i class="bi bi-clock"></i> Awaiting processing
                                </small>
                            </div>
                            <div class="dashboard-kpi-icon rounded-3 bg-warning bg-opacity-10">
                                <i class="bi bi-clock-history text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="card dashboard-kpi border-0 shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted small mb-1 text-uppercase">Monthly Net Payroll</p>
                                <h3 class="dashboard-kpi-value fw-bold mb-0">AED {{ number_format($stats['monthly_net'], 2) }}</h3>
                                <small class="text-info">
                                    <i class="bi bi-cash-stack"></i> {{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}
                                </small>
                            </div>
                            <div class="dashboard-kpi-icon rounded-3 bg-info bg-opacity-10">
                                <i class="bi bi-cash-stack text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- KPI Cards Row 2 - Additional Metrics --}}
        <div class="row g-3 mb-3">
            <div class="col-md-6 col-xl-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1">Total Departments</p>
                                <h4 class="fw-bold mb-0">{{ $stats['total_departments'] ?? 0 }}</h4>
                            </div>
                            <i class="bi bi-diagram-3 fs-4 text-primary opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1">Active Advances</p>
                                <h4 class="fw-bold mb-0">{{ number_format($stats['active_advances'], 0) }}</h4>
                            </div>
                            <i class="bi bi-cash-coin fs-4 text-warning opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1">Outstanding Salary</p>
                                <h4 class="fw-bold text-danger mb-0">AED {{ number_format($stats['outstanding_salary'] ?? 0, 2) }}</h4>
                            </div>
                            <i class="bi bi-exclamation-diamond fs-4 text-danger opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1">Exited Employees</p>
                                <h4 class="fw-bold mb-0">{{ number_format($stats['exited_employees'] ?? 0) }}</h4>
                            </div>
                            <i class="bi bi-person-dash fs-4 text-secondary opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            {{-- Payroll Trend Chart --}}
            <div class="col-xl-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-transparent border-0 pt-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0 fw-bold">
                                    <i class="bi bi-graph-up me-2 text-primary"></i>Payroll Trend
                                </h5>
                                <p class="text-muted small mb-0">Six months ending {{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}</p>
                            </div>
                            <span class="badge bg-light text-dark border">
                                <i class="bi bi-calendar me-1"></i> 6 Months
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <canvas id="payrollChart" height="210"></canvas>
                    </div>
                </div>
            </div>

            {{-- Quick Actions & Stats --}}
            <div class="col-xl-5">
                <div class="row g-3">
                    {{-- Quick Actions --}}
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-transparent border-0 pt-3">
                                <h5 class="mb-0 fw-bold">
                                    <i class="bi bi-lightning me-2 text-warning"></i>Quick Actions
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    @can('employees.create')
                                        <div class="col-6">
                                            <a href="{{ route('employees.create') }}" class="text-decoration-none">
                                                <div class="dashboard-action bg-light rounded-3 text-center">
                                                    <i class="bi bi-person-plus fs-4 text-primary mb-1 d-block"></i>
                                                    <span class="fw-semibold">Add Employee</span>
                                                </div>
                                            </a>
                                        </div>
                                    @endcan
                                    @can('payroll.process')
                                        <div class="col-6">
                                            <a href="{{ route('payroll.process') }}" class="text-decoration-none">
                                                <div class="dashboard-action bg-light rounded-3 text-center">
                                                    <i class="bi bi-calculator fs-4 text-success mb-1 d-block"></i>
                                                    <span class="fw-semibold">Process Payroll</span>
                                                </div>
                                            </a>
                                        </div>
                                    @endcan
                                    @can('advances.view')
                                        <div class="col-6">
                                            <a href="{{ route('advances.index') }}" class="text-decoration-none">
                                                <div class="dashboard-action bg-light rounded-3 text-center">
                                                    <i class="bi bi-cash-coin fs-4 text-warning mb-1 d-block"></i>
                                                    <span class="fw-semibold">Advances</span>
                                                </div>
                                            </a>
                                        </div>
                                    @endcan
                                    @can('outstanding.view')
                                        <div class="col-6">
                                            <a href="{{ route('payroll.outstanding.index') }}" class="text-decoration-none">
                                                <div class="dashboard-action bg-light rounded-3 text-center">
                                                    <i class="bi bi-exclamation-diamond fs-4 text-danger mb-1 d-block"></i>
                                                    <span class="fw-semibold">Outstanding</span>
                                                </div>
                                            </a>
                                        </div>
                                    @endcan

                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Document Expiry Summary --}}
                    @if ($expiringDocs->count())
                        <div class="col-12">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-transparent border-0 pt-3">
                                    <h5 class="mb-0 fw-bold">
                                        <i class="bi bi-exclamation-triangle me-2 text-danger"></i>Document Expiry Alerts
                                    </h5>
                                </div>
                                <div class="card-body p-0">
                                    <div class="list-group list-group-flush">
@foreach ($expiringDocs->take(3) as $doc)
                                            <a href="{{ route('employee-documents', ['expiring' => 'yes', 'employee_id' => $doc->employee_id]) }}"
                                                class="list-group-item list-group-item-action">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <div class="fw-semibold">{{ $doc->employee->full_name }}</div>
                                                        <small
                                                            class="text-muted">{{ ucwords(str_replace('_', ' ', $doc->document_type)) }}</small>
                                                    </div>
                                                    @php
                                                        $days = floor(now()->diffInDays($doc->expiry_date, false));
                                                    @endphp

                                                    <span class="badge {{ $days <= 7 ? 'bg-danger' : 'bg-warning' }}">
                                                        {{ $days }} Days
                                                    </span>
                                                </div>
                                            </a>
                                        @endforeach
                                        @if ($expiringDocs->count() > 3)
                                            <div class="text-center p-3">
<a href="{{ route('employee-documents', ['expiring' => 'yes']) }}"
                                                    class="btn btn-sm btn-outline-primary">
                                                    View all {{ $expiringDocs->count() }} expiring documents
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Recent Payroll Activity --}}
        <div class="row g-3 mt-1">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div
                        class="card-header bg-transparent border-0 pt-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0 fw-bold">
                                <i class="bi bi-clock-history me-2 text-primary"></i>Recent Payroll Activity
                            </h5>
                            <p class="text-muted small mb-0">
                                {{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}
                                {{ $companyId ? '· Selected company' : '· All companies' }}
                            </p>
                        </div>
                        <a href="{{ route('payroll.history', array_filter(['month' => $selectedMonth, 'company_id' => $companyId])) }}" class="btn btn-sm btn-outline-primary">
                            View All <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Employee</th>
                                        <th>Department</th>
                                        <th>Month</th>
                                        <th>Net Salary</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentPayroll as $record)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="rounded-circle bg-light d-flex align-items-center justify-content-center"
                                                        style="width: 32px; height: 32px;">
                                                        <i class="bi bi-person text-secondary"></i>
                                                    </div>
                                                    <div>
                                                        <div class="fw-semibold">{{ $record->employee->full_name }}</div>
                                                        <small
                                                            class="text-muted">{{ $record->employee->employee_code }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>{{ $record->employee->department?->name ?? '-' }}</td>
                                            <td>
                                                <div class="fw-semibold">
                                                    {{ \Carbon\Carbon::parse($record->payroll_month)->format('M Y') }}
                                                </div>
                                            </td>
                                            <td>
                                                <span
                                                    class="fw-bold text-success">{{ number_format($record->net_salary, 2) }}</span>
                                            </td>
                                            <td>
                                                @php
                                                    $statusColors = [
                                                        'draft' => 'secondary',
                                                        'processed' => 'info',
                                                        'approved' => 'warning',
                                                        'paid' => 'success',
                                                    ];
                                                @endphp
                                                <span
                                                    class="badge bg-{{ $statusColors[$record->status] ?? 'secondary' }} px-3 py-2">
                                                    {{ ucfirst($record->status) }}
                                                </span>
                                            </td>
                                            <td>
                                                <a href="{{ route('payroll.slip', $record) }}"
                                                    class="btn btn-sm btn-outline-primary" title="View Slip">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center py-4">
                                                <i class="bi bi-inbox fs-1 text-muted mb-2 d-block"></i>
                                                <p class="text-muted mb-0">No payroll records found</p>
                                                <a href="{{ route('payroll.process') }}"
                                                    class="btn btn-sm btn-primary mt-2">
                                                    Process Payroll
                                                </a>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>


    </div>

    @push('styles')
        <style>
            .dashboard-page .card {
                border-radius: 10px;
            }

            .dashboard-heading-icon {
                width: 42px;
                height: 42px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1.2rem;
            }

            .dashboard-kpi {
                min-height: 118px;
            }

            .dashboard-kpi-value {
                font-size: 1.35rem !important;
                line-height: 1.25;
            }

            .dashboard-kpi-icon {
                width: 40px;
                height: 40px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1.1rem;
            }

            .dashboard-action {
                padding: .85rem .6rem;
                min-height: 76px;
            }

            .transition {
                transition: all 0.3s ease;
            }

            .hover-shadow:hover {
                transform: translateY(-2px);
                box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1) !important;
            }

            .hover-bg:hover {
                background-color: #e9ecef !important;
                transform: translateY(-2px);
            }

            .stat-card {
                transition: all 0.3s ease;
            }

            .stat-card:hover {
                transform: translateY(-2px);
            }

            .btn-group-sm .btn {
                padding: 0.25rem 0.5rem;
            }
        </style>
    @endpush

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const ctx = document.getElementById('payrollChart');
                if (ctx) {
                    new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: @json($trend->pluck('month')),
                            datasets: [{
                                label: 'Net Payroll (AED)',
                                data: @json($trend->pluck('total')),
                                borderColor: '#2B5797',
                                backgroundColor: 'rgba(43,87,151,0.1)',
                                borderWidth: 3,
                                tension: 0.4,
                                fill: true,
                                pointBackgroundColor: '#2B5797',
                                pointBorderColor: '#fff',
                                pointBorderWidth: 2,
                                pointRadius: 5,
                                pointHoverRadius: 7
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: true,
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            return 'AED ' + context.raw.toLocaleString();
                                        }
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        callback: function(value) {
                                            return 'AED ' + value.toLocaleString();
                                        }
                                    },
                                    grid: {
                                        display: true,
                                        color: 'rgba(0,0,0,0.05)'
                                    }
                                },
                                x: {
                                    grid: {
                                        display: false
                                    }
                                }
                            }
                        }
                    });
                }
            });
        </script>
    @endpush
@endsection
