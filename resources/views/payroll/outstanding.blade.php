@extends('layouts.app')

@section('title', 'Outstanding Salary Register')

@section('content')
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="mb-1"><i class="bi bi-exclamation-diamond text-warning me-2"></i>Outstanding Salary Register</h2>
            <p class="text-muted mb-0">Outstanding balances shown here automatically reflect in the next payroll.</p>
        </div>
        <div class="rounded-3 bg-warning bg-opacity-10 px-4 py-3 text-end">
            <small class="text-muted d-block">Total Current Outstanding</small>
            <strong class="fs-4 text-warning" id="totalOutstanding">AED 0.00</strong>
        </div>
    </div>

    <div class="alert alert-info border-0 shadow-sm">
        <i class="bi bi-info-circle me-2"></i>
        Editing updates the employee's current outstanding balance. Past payroll and recovery history remain unchanged.
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label">Company</label>
                    <select id="companyFilter" class="form-select">
                        <option value="">All Companies</option>
                        @foreach($companies as $company)
                            <option value="{{ $company->id }}">
                                {{ $company->company_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="button" id="resetFilters" class="btn btn-outline-secondary w-100">
                        <i class="bi bi-arrow-repeat me-1"></i> Reset Filter
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="outstandingTable" class="table table-hover align-middle mb-0 w-100">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Company</th>
                            <th>Source Payroll</th>
                            <th class="text-end">Generated</th>
                            <th class="text-end">Recovered</th>
                            <th class="text-end">Current Outstanding</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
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
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const formatAED = value => 'AED ' + (Number(value) || 0).toFixed(2);

const outstandingTable = $('#outstandingTable').DataTable({
    processing: true,
    serverSide: true,
    searchDelay: 350,
    pageLength: 25,
    lengthMenu: [10, 25, 50, 100],
    order: [[2, 'desc']],
    ajax: {
        url: @json(route('payroll.outstanding.data')),
        data: function (data) {
            data.company_id = $('#companyFilter').val();
        },
        dataSrc: function (json) {
            $('#totalOutstanding').text(formatAED(json.totalOutstanding));
            return json.data;
        }
    },
    columns: [
        { data: 'employee', name: 'employee' },
        { data: 'company_name', name: 'companies.company_name', defaultContent: '-' },
        { data: 'source_payroll_month', name: 'extra_salary_carry_forwards.source_payroll_month' },
        {
            data: 'carry_amount',
            name: 'extra_salary_carry_forwards.carry_amount',
            className: 'text-end',
            render: data => formatAED(data)
        },
        {
            data: 'recovered_total',
            name: 'recovered_total',
            className: 'text-end text-success',
            orderable: false,
            render: data => formatAED(data)
        },
        {
            data: 'outstanding_amount',
            name: 'outstanding_amount',
            className: 'text-end fw-bold text-danger',
            orderable: false,
            render: data => formatAED(data)
        },
        { data: 'status', name: 'status', orderable: false, searchable: false },
        { data: 'action', name: 'action', className: 'text-end', orderable: false, searchable: false }
    ],
    language: {
        search: 'Search:',
        searchPlaceholder: 'Employee, code, company or month',
        emptyTable: 'No pending outstanding salary found.',
        zeroRecords: 'No matching outstanding salary found.',
        lengthMenu: 'Show _MENU_ entries'
    },
    dom: '<"row align-items-center px-3 pt-3"<"col-md-6"l><"col-md-6"f>>rt<"d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 p-3"ip>'
});

$('#companyFilter').on('change', function () {
    outstandingTable.ajax.reload();
});

$('#resetFilters').on('click', function () {
    $('#companyFilter').val('').trigger('change.select2');
    outstandingTable.search('').ajax.reload();
});

$(document).on('click', '.edit-outstanding', async function () {
    const button = $(this);
    const id = button.data('id');
    const employeeName = button.data('name');
    const currentAmount = button.data('amount');

    const result = await Swal.fire({
        title: `Edit Outstanding: ${employeeName}`,
        html: `
            <div class="text-start">
                <label class="form-label">Current Outstanding Amount</label>
                <div class="input-group mb-3">
                    <span class="input-group-text">AED</span>
                    <input id="outstandingAmount" type="number" min="0" class="form-control" value="${currentAmount}">
                </div>
                <label class="form-label">Adjustment Reason</label>
                <textarea id="adjustmentReason" class="form-control" rows="3"
                    placeholder="Why is this outstanding being changed?"></textarea>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Update Outstanding',
        preConfirm: () => {
            const amount = document.getElementById('outstandingAmount').value;
            const reason = document.getElementById('adjustmentReason').value.trim();

            if (amount === '' || Number(amount) < 0 || !reason) {
                Swal.showValidationMessage('Valid amount and adjustment reason are required.');
                return false;
            }

            return { outstanding_amount: amount, adjustment_reason: reason };
        }
    });

    if (!result.isConfirmed) return;

    $.ajax({
        url: `{{ url('/payroll/outstanding') }}/${id}`,
        type: 'PATCH',
        data: result.value,
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function (response) {
            Swal.fire('Updated', response.message, 'success');
            outstandingTable.ajax.reload(null, false);
        },
        error: function (xhr) {
            const errors = xhr.responseJSON?.errors;
            const message = errors
                ? Object.values(errors).flat().join(' ')
                : (xhr.responseJSON?.message || 'Outstanding could not be updated.');
            Swal.fire('Error', message, 'error');
        }
    });
});
</script>
@endpush
