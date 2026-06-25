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
                <p class="text-muted mb-0">Employee WPS salary details across payroll months</p>
            </div>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('payroll.reports', array_filter(['month' => $month])) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Reports
            </a>

            @can('wps.export')
                <a id="wpsExportButton" href="{{ route('payroll.wps.export', array_filter([
                    'month' => $month,
                    'company_id' => $companyId,
                ])) }}" class="btn btn-primary">
                    <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
                </a>
            @endcan
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent border-0 pt-3">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <h6 class="mb-0 fw-bold">
                    <i class="bi bi-calendar2-range me-2 text-info"></i>
                    Payroll Period: <span id="payrollPeriodLabel" class="fw-semibold">{{ $month ?: 'All Months' }}</span>
                </h6>

                <form id="wpsFilterForm" method="GET" action="{{ route('payroll.wps') }}" class="d-flex flex-wrap gap-2">
                    <input
                        id="wpsMonth"
                        type="month"
                        class="form-control"
                        name="month"
                        value="{{ $month }}"
                        aria-label="Filter by payroll month"
                        style="min-width: 180px;"
                    >

                    <select id="wpsCompany" class="form-select" name="company_id" aria-label="Filter by company" style="min-width: 220px;">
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

                    <button id="clearWpsFilters" type="button" class="btn btn-outline-secondary">
                        <i class="bi bi-x-lg me-1"></i> Clear
                    </button>
                </form>
            </div>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table id="wpsTable" class="table table-hover align-middle mb-0 w-100">
                    <thead class="table-light">
                        <tr>
                            <th>Payroll Month</th>
                            <th>Employee Name</th>
                            <th>WPS Number</th>
                            <th class="text-end">WPS First Salary</th>
                            <th>Company</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const form = $('#wpsFilterForm');
    const monthInput = $('#wpsMonth');
    const companyInput = $('#wpsCompany');
    const exportButton = $('#wpsExportButton');
    const periodLabel = $('#payrollPeriodLabel');
    const reportUrl = @json(route('payroll.wps'));
    const exportUrl = @json(route('payroll.wps.export'));
    const updateUrlTemplate = @json(route('payroll.wps.salary.update', ['record' => '__RECORD__']));
    const canEditWpsSalary = @json(auth()->user()->can('wps.update'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    function notify(message, type) {
        if (window.AppToast && typeof window.AppToast[type] === 'function') {
            window.AppToast[type](message);
            return;
        }

        window.alert(message);
    }

    function currentFilters() {
        return {
            month: monthInput.val(),
            company_id: companyInput.val()
        };
    }

    function filteredUrl(baseUrl) {
        const params = new URLSearchParams();
        const filters = currentFilters();

        if (filters.month) params.set('month', filters.month);
        if (filters.company_id) params.set('company_id', filters.company_id);

        const query = params.toString();
        return query ? `${baseUrl}?${query}` : baseUrl;
    }

    function syncFilterState() {
        periodLabel.text(monthInput.val() || 'All Months');
        exportButton.attr('href', filteredUrl(exportUrl));
        window.history.replaceState({}, '', filteredUrl(reportUrl));
    }

    const table = $('#wpsTable').DataTable({
        processing: true,
        serverSide: true,
        searchDelay: 350,
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: [[0, 'desc'], [1, 'asc']],
        ajax: {
            url: @json(route('payroll.wps.data')),
            type: 'GET',
            data: function (data) {
                const filters = currentFilters();
                data.month = filters.month;
                data.company_id = filters.company_id;
            }
        },
        columns: [
            { data: 'payroll_month', name: 'payroll_records.payroll_month' },
            { data: 'employee_name', name: 'employee_name' },
            {
                data: 'wps_number',
                name: 'wps_number',
                render: function (data, type) {
                    if (type !== 'display') return data || '';
                    return $('<code>').text(data || '-').prop('outerHTML');
                }
            },
            {
                data: 'wps_first_transfer',
                name: 'payroll_records.wps_first_transfer',
                className: 'text-end',
                orderable: !canEditWpsSalary,
                render: function (data, type, row) {
                    const amount = Number(data || 0);
                    if (type !== 'display') return amount;

                    if (canEditWpsSalary) {
                        return `
                            <div class="input-group input-group-sm ms-auto" style="width: 205px;">
                                <span class="input-group-text">AED</span>
                                <input
                                    type="number"
                                    class="form-control text-end wps-salary-input"
                                    min="0"
                                    value="${amount.toFixed(2)}"
                                    aria-label="WPS First Salary"
                                >
                                <button
                                    type="button"
                                    class="btn btn-outline-primary save-wps-salary"
                                    data-record-id="${row.id}"
                                    title="Save WPS salary"
                                >
                                    <i class="bi bi-check-lg"></i>
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary remove-wps-salary"
                                    data-record-id="${row.id}"
                                    title="Process without WPS First Salary"
                                >
                                    <i class="bi bi-slash-circle"></i>
                                </button>
                            </div>
                        `;
                    }

                    return `<strong>AED ${amount.toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    })}</strong>`;
                }
            },
            {
                data: 'company_name',
                name: 'companies.company_name',
                defaultContent: 'N/A',
                render: function (data) {
                    return data || 'N/A';
                }
            }
        ],
        language: {
            emptyTable: 'No WPS records found for the selected filters.',
            search: 'Search:',
            searchPlaceholder: 'Employee or WPS number...'
        }
    });

    form.on('submit', function (event) {
        event.preventDefault();
        syncFilterState();
        table.ajax.reload(null, true);
    });

    $('#clearWpsFilters').on('click', function () {
        monthInput.val('');
        companyInput.val('');
        table.search('');
        syncFilterState();
        table.ajax.reload(null, true);
    });

    function updateWpsSalary(button, amount) {
        const recordId = button.data('record-id');
        const url = updateUrlTemplate.replace('__RECORD__', recordId);
        const inputGroup = button.closest('.input-group');

        inputGroup.find('button, input').prop('disabled', true);

        $.ajax({
            url: url,
            type: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            data: {
                wps_first_salary: amount
            }
        }).done(function (response) {
            notify(response.message || 'WPS salary updated.', 'success');
            table.ajax.reload(null, false);
        }).fail(function (xhr) {
            const message = xhr.responseJSON?.message
                || xhr.responseJSON?.errors?.wps_first_salary?.[0]
                || 'Could not update WPS salary.';
            notify(message, 'error');
            inputGroup.find('button, input').prop('disabled', false);
        });
    }

    $('#wpsTable').on('click', '.save-wps-salary', function () {
        const button = $(this);
        const amount = button.closest('.input-group').find('.wps-salary-input').val();
        updateWpsSalary(button, amount);
    });

    $('#wpsTable').on('click', '.remove-wps-salary', function () {
        if (!window.confirm('Process this payroll without WPS First Salary?')) {
            return;
        }

        const button = $(this);
        button.closest('.input-group').find('.wps-salary-input').val('0.00');
        updateWpsSalary(button, 0);
    });
});
</script>
@endpush
