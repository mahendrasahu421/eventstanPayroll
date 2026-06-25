{{-- resources/views/payroll/history.blade.php --}}
@extends('layouts.app')

@section('title', 'Payroll History')

@section('content')
<div class="container-fluid px-4">
    {{-- Header Section --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 bg-primary bg-opacity-10 p-3">
                <i class="bi bi-clock-history fs-2 text-primary"></i>
            </div>
            <div>
                <h1 class="display-6 fw-bold mb-0" style="font-size: 2rem;">Payroll History</h1>
                <p class="text-muted mb-0">View and manage all payroll records</p>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('payroll.process') }}" class="btn btn-primary">
                <i class="bi bi-calculator me-1"></i> Process Payroll
            </a>
            <a href="{{ route('payroll.bulk') }}" class="btn btn-outline-warning">
                <i class="bi bi-lightning me-1"></i> Bulk Payroll
            </a>
        </div>
    </div>

    

    {{-- Filter Card --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent border-0 pt-3">
            <h6 class="mb-0 fw-bold"><i class="bi bi-funnel me-2 text-primary"></i>Filter Payroll Records</h6>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Month</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-calendar-month"></i></span>
                        <input type="month" name="month" class="form-control" value="{{ $month }}">
                    </div>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Company</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-building"></i></span>
                        <select name="company_id" class="form-select">
                            <option value="">All Companies</option>
                            @foreach($companies as $company)
                                <option value="{{ $company->id }}" {{ request('company_id') == $company->id ? 'selected' : '' }}>
                                    {{ $company->company_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-semibold">Status</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-tag"></i></span>
                        <select name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>On Vacation</option>
                          
                            <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Paid</option>
                        </select>
                    </div>
                </div>

                <div class="col-md-3 d-flex align-items-end">
                    <div class="d-flex gap-2 w-100">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="bi bi-search me-1"></i> Search
                        </button>
                        <a href="{{ route('payroll.history') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-repeat me-1"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
{{-- Stats Cards --}}
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-gradient-primary text-white" style="background: linear-gradient(135deg, #2B5797 0%, #1E3A6F 100%);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="opacity-75">Total Records</small>
                            <h2 class="mb-0 fw-bold" id="statTotalRecords">{{ $totalRecords ?? $records->count() }}</h2>
                        </div>
                        <i class="bi bi-database fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

                <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-gradient-success text-white" style="background: linear-gradient(135deg, #059669 0%, #047857 100%);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="opacity-75">Total Paid</small>
                            <h2 class="mb-0 fw-bold" id="statTotalPaid">0</h2>
                        </div>
                        <i class="bi bi-check-circle fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-gradient-warning text-white" style="background: linear-gradient(135deg, #D97706 0%, #B45309 100%);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="opacity-75">Total Amount</small>
                            <h2 class="mb-0 fw-bold" id="statTotalAmount">{{ number_format($totalNetSalary ?? $records->sum('net_salary'), 0) }}</h2>
                        </div>
                        <i class="bi bi-currency-dollar fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-gradient-info text-white" style="background: linear-gradient(135deg, #0891B2 0%, #0E7490 100%);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="opacity-75">On Vacation</small>
                            <h2 class="mb-0 fw-bold" id="statTotalOnVacation">{{ $totalOnVacation ?? 0 }}</h2>
                        </div>
                        <i class="bi bi-clock-history fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="alert alert-info d-none mb-4" id="noPayrollRecordsMessage" role="alert">
        <i class="bi bi-info-circle-fill me-2"></i>
        <span>No payroll records found for the selected month.</span>
    </div>

    {{-- Payroll Records Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-0 pt-3 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold">
                <i class="bi bi-list-check me-2 text-primary"></i>Payroll Records
                <span class="badge bg-primary ms-2" id="recordsCountBadge">0 Records</span>
            </h6>
            <div class="d-flex gap-2">
                @if(auth()->user()?->isSuperAdmin())
                    <button type="button" class="btn btn-sm btn-outline-danger" id="deletePayrollMonthBtn">
                        <i class="bi bi-trash me-1"></i> Delete Month
                    </button>
                @endif
                @can('reports.export')
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-download me-1"></i> Export
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" id="exportFilteredExcel"
                                    href="{{ route('payroll.export.excel') }}">
                                    <i class="bi bi-file-excel me-2"></i>Export as Excel
                                </a>
                            </li>
                        </ul>
                    </div>
                @endcan
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="payrollTable">
                    <thead class="table-light">
                        <tr>
                            <th width="50">#</th>
                            <th>Employee Details</th>
                            <th>Payroll Month</th>
                            <th>Gross Salary</th>
                            <th>Deductions</th>
                            <th>Net Pay</th>
                            <th>Status</th>
                            <th>Processed Date</th>
                            <th width="120">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- DataTables will render rows via AJAX --}}
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<style>
    /* UI Fix: Removed display:none to show DataTable search and info */
    .table > :not(caption) > * > * {
        padding: 1rem 0.75rem;
    }
    .badge {
        font-weight: 500;
    }
    /* DataTable UI Enhancements */
    .dataTables_wrapper .dataTables_filter {
        padding: 1rem;
        float: right;
    }
    .dataTables_wrapper .dataTables_filter input {
        border: 1px solid #dee2e6;
        border-radius: 0.375rem;
        padding: 0.4rem 0.8rem;
        margin-left: 0.5rem;
        outline: none;
        box-shadow: none;
    }
    .dataTables_wrapper .dataTables_info {
        padding: 1rem;
        color: #6c757d;
        font-size: 0.875rem;
    }
    .bg-gradient-primary {
        background: linear-gradient(135deg, #2B5797 0%, #1E3A6F 100%);
    }
    .bg-gradient-success {
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
    }
    .bg-gradient-warning {
        background: linear-gradient(135deg, #D97706 0%, #B45309 100%);
    }
    .bg-gradient-info {
        background: linear-gradient(135deg, #0891B2 0%, #0E7490 100%);
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const canProcessPayroll = @json(auth()->user()->can('payroll.process'));
    const canUpdatePayroll = @json(auth()->user()->can('payroll.update'));
    const canDeletePayroll = @json(auth()->user()->can('payroll.delete'));

    function updateStatus(id, status) {
        let title = status === 'paid' ? 'Mark as Paid' : 'Mark as Draft';
        let text = status === 'paid' ? 'This will mark the payroll as paid and finalize it.' : 'This will change the status back to draft.';

        Swal.fire({
            title: title,
            text: text,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: status === 'paid' ? '#28a745' : '#ffc107',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, proceed!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '/payroll/' + id + '/status',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        status: status
                    },
                    headers: {
                        'Accept': 'application/json'
                    },
                    success: function(response) {
                        if (response && response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Updated!',
                                text: response.message ?? 'Payroll status updated.',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => location.reload());
                        } else {
                            location.reload();
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: xhr?.responseJSON?.message ?? 'Could not update status'
                        });
                    }
                });
            }
        });
    }

    function deleteRecord(id) {
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '/payroll/' + id,
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response && response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: response.message ?? 'Payroll record deleted.',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => location.reload());
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response?.message ?? 'Could not delete record'
                            });
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: xhr?.responseJSON?.message ?? 'Could not delete record'
                        });
                    }
                });
            }
        });
    }

    $(document).ready(function () {
        if (!($.fn.DataTable && $('#payrollTable').length)) return;

        const filterForm = $('.card.border-0.shadow-sm.mb-4 form');
        const table = $('#payrollTable').DataTable({
            processing: true,
            serverSide: true,
            searching: true,
            ordering: true,
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100],
            lengthChange: true,
            info: true,
            dom: "<'row px-3 pt-3'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
                 "<'row'<'col-sm-12'tr>>" +
                 "<'row px-3 py-3'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
            ajax: {
                url: '{{ route('payroll.history.data') }}',
                type: 'GET',
                data: function (d) {
                    const form = $('.card.border-0.shadow-sm.mb-4 form');
                    const month = form.find('input[name="month"]').val();
                    const status = form.find('select[name="status"]').val();
                    const companyId = form.find('select[name="company_id"]').val();
                    d.month = month;
                    d.status = status;
                    d.company_id = companyId;
                }
            },
            language: {
                search: "Search:",
                searchPlaceholder: "Type to filter...",
                emptyTable: "No payroll records found for the selected month.",
                zeroRecords: "No matching payroll records found."
            },
            columnDefs: [
                { orderable: false, targets: [0, 8] },
                { className: 'text-nowrap', targets: [0, 7] }
            ],
            
            columns: [
                {
                    data: null,
                    name: '#',
                    render: function (data, type, row) {
                        return row.seq ?? 1;
                    }
                },
                {
                    data: 'employee',
                    name: 'employee',
                    render: function (data) {
                        const photo = data?.photo_url;
                        const fullName = data?.full_name ?? 'N/A';
                        const code = data?.employee_code ?? 'N/A';
                        if (photo) {
                            return `
                                <div class="d-flex align-items-center gap-2">
                                    <img src="${photo}" class="rounded-circle" width="35" height="35" style="object-fit: cover;">
                                    <div>
                                        <div class="fw-semibold">${fullName}</div>
                                        <small class="text-muted">${code}</small>
                                    </div>
                                </div>
                            `;
                        }
                        return `
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-light d-flex align-items-center justify-content-center" style="width:35px;height:35px;">
                                    <i class="bi bi-person text-secondary"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold">${fullName}</div>
                                    <small class="text-muted">${code}</small>
                                </div>
                            </div>
                        `;
                    }
                },
                {
                    data: 'payroll_month',
                    name: 'payroll_month',
                    render: function (data) {
                        if (!data) return '-';
                        const d = new Date(data + '-01');
                        const fmtFull = d.toLocaleString('default', { month: 'long', year: 'numeric' });
                        const fmtShort = d.toLocaleString('default', { month: 'short', year: 'numeric' });
                        return `<div class="fw-semibold">${fmtFull}</div><small class="text-muted">${fmtShort}</small>`;
                    }
                },
                { data: 'gross_salary', name: 'gross_salary', render: $.fn.dataTable.render.number(',', '.', 2, '') },
                { data: 'total_deductions', name: 'total_deductions', render: $.fn.dataTable.render.number(',', '.', 2, '') },
                { data: 'net_salary', name: 'net_salary', render: $.fn.dataTable.render.number(',', '.', 2, '') },
                {
                    data: 'status',
                    name: 'status',
                    render: function (data) {
                        const statusColors = {
                            draft: 'secondary',
                            processed: 'info',
                            approved: 'warning',
                            paid: 'success',
                            pending: 'warning'
                        };
                        const statusIcons = {
                            draft: 'bi-pencil',
                            processed: 'bi-gear',
                            approved: 'bi-check-circle',
                            paid: 'bi-cash-stack',
                            pending: 'bi-airplane'
                        };
                        const color = statusColors[data] ?? 'secondary';
                        const icon = statusIcons[data] ?? 'bi-clock';
                        const text = data === 'pending' ? 'On Vacation' : (data ?? '').toString().charAt(0).toUpperCase() + (data ?? '').toString().slice(1);
                        return `<span class="badge bg-${color} px-3 py-2"><i class="${icon} me-1"></i>${text}</span>`;
                    }
                },
                {
                    data: 'processed_at',
                    name: 'processed_at',
                    render: function (data) {
                        if (!data) return '-';
                        const d = new Date(data);
                        const day = String(d.getDate()).padStart(2, '0');
                        const mon = String(d.getMonth() + 1).padStart(2, '0');
                        const yr = String(d.getFullYear()).slice(-2);
                        return `<small>${day}/${mon}/${yr}</small>`;
                    }
                },
                {
                    data: 'id',
                    name: 'actions',
                    orderable: false,
                    render: function (id, type, row) {
                        const status = row.status;
                        if (status === 'pending') {
                            if (!canProcessPayroll) return '';

                            return `
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('payroll.process') }}" class="btn btn-outline-primary" title="Process Now">
                                        <i class="bi bi-calculator"></i>
                                    </a>
                                </div>
                            `;
                        }
                        const slipUrl = '{{ route('payroll.slip', ':id') }}'.replace(':id', id);

                        let statusBtn = '';
                        if (canUpdatePayroll) {
                            if (status !== 'paid') {
                                statusBtn = `
                                    <button type="button" class="btn btn-outline-success" title="Mark as Paid" onclick="updateStatus(${id}, 'paid')">
                                        <i class="bi bi-check-circle"></i>
                                    </button>
                                `;
                            } else {
                                statusBtn = `
                                    <button type="button" class="btn btn-outline-warning" title="Mark as Draft" onclick="updateStatus(${id}, 'draft')">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                    </button>
                                `;
                            }
                        }

                        const deleteBtn = canDeletePayroll
                            ? `<button type="button" class="btn btn-outline-danger" title="Delete" onclick="deleteRecord(${id})">
                                    <i class="bi bi-trash"></i>
                               </button>`
                            : '';

                        return `
                            <div class="btn-group btn-group-sm" role="group">
                                <a href="${slipUrl}" class="btn btn-outline-primary" title="Salary Slip">
                                    <i class="bi bi-file-earmark-pdf"></i>
                                </a>
                                ${statusBtn}
                                ${deleteBtn}
                            </div>
                        `;
                    }
                }
            ],
            drawCallback: function (settings) {
                const info = settings.json;
                if (info && typeof info.recordsFiltered !== 'undefined') {
                    const total = info.recordsTotal ?? 0;
                    const filtered = info.recordsFiltered ?? 0;

                    // Update stats cards dynamically based on filters
                    $('#statTotalRecords').text(filtered.toLocaleString());
                    if (info.stats) {
                        $('#statTotalPaid').text(info.stats.totalPaidCount.toLocaleString());
                        $('#statTotalAmount').text(Math.round(info.stats.totalNetSalary).toLocaleString());
                        $('#statTotalOnVacation').text(info.stats.totalOnVacation.toLocaleString());
                    }
                    $('#recordsCountBadge').text((filtered === total ? total : filtered) + ' Records');

                    const selectedMonth = filterForm.find('input[name="month"]').val();
                    const selectedStatus = filterForm.find('select[name="status"]').val();
                    const noMonthPayroll = total === 0 && selectedStatus !== 'pending';

                    $('#noPayrollRecordsMessage')
                        .toggleClass('d-none', !noMonthPayroll)
                        .find('span')
                        .text(`No payroll records found for ${selectedMonth || 'the selected month'}.`);
                    $('#exportFilteredExcel')
                        .toggleClass('disabled', noMonthPayroll)
                        .attr('aria-disabled', noMonthPayroll ? 'true' : 'false');
                }
            }
        });

        filterForm.on('submit', function (e) {
            e.preventDefault();
            table.ajax.reload();
        });

        $('#exportFilteredExcel').on('click', function (e) {
            e.preventDefault();

            if ($(this).hasClass('disabled')) {
                return;
            }

            const params = new URLSearchParams();
            const month = filterForm.find('input[name="month"]').val();
            const status = filterForm.find('select[name="status"]').val();
            const companyId = filterForm.find('select[name="company_id"]').val();
            const search = table.search();

            if (month) params.set('month', month);
            if (status) params.set('status', status);
            if (companyId) params.set('company_id', companyId);
            if (search) params.set('search', search);

            window.location.href = '{{ route('payroll.export.excel') }}?' + params.toString();
        });

        $('#deletePayrollMonthBtn').on('click', function () {
            const month = filterForm.find('input[name="month"]').val();

            if (!month) {
                Swal.fire('Select Month', 'Select the payroll month to delete.', 'warning');
                return;
            }

            Swal.fire({
                icon: 'warning',
                title: `Delete all payroll for ${month}?`,
                html: 'Advance and outstanding recoveries for this month will also be rolled back.<br><strong>Type the month to confirm:</strong>',
                input: 'text',
                inputPlaceholder: month,
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Delete All Records',
                preConfirm: (value) => {
                    if (value !== month) {
                        Swal.showValidationMessage(`Type ${month} exactly.`);
                        return false;
                    }
                    return value;
                }
            }).then((result) => {
                if (!result.isConfirmed) return;

                $.ajax({
                    url: '{{ route('payroll.history.destroy-month') }}',
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}',
                        month: month
                    },
                    success: function (response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Month Deleted',
                            text: response.message,
                        }).then(() => {
                            table.ajax.reload();
                        });
                    },
                    error: function (xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Delete Failed',
                            text: xhr.responseJSON?.message || 'Could not delete payroll month.'
                        });
                    }
                });
            });
        });
    });
</script>
@endpush
