@extends('layouts.app')

@section('title', 'Bulk Payroll Processing')

@section('content')
    <div class="container-fluid px-4">
        {{-- Header Section --}}
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-warning bg-opacity-10 p-3">
                    <i class="bi bi-lightning-charge fs-2 text-warning"></i>
                </div>
                <div>
                    <h1 class="display-6 fw-bold mb-0" style="font-size: 2rem;">Bulk Payroll Processing</h1>
                    <p class="text-muted mb-0">Process payroll for multiple employees at once via Excel import</p>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('payroll.process') }}" class="btn btn-outline-primary">
                    <i class="bi bi-person me-1"></i> Single Employee
                </a>
            </div>
        </div>

        {{-- FIRST ROW: Upload & Download Template Side by Side --}}
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="row align-items-center">
                            {{-- Upload Section --}}
                            <div class="col-md-6">
                                <form id="excelImportForm" enctype="multipart/form-data">
                                    @csrf
                    <div class="d-flex align-items-center gap-3 flex-wrap">

                                        <div class="flex-grow-1">
                                            <label class="form-label fw-semibold mb-1">Upload Excel File</label>
                                            <input type="file" name="excel_file" id="excelFile" class="form-control"
                                                accept=".xlsx,.xls,.csv" required>
                                            <small class="text-muted">Supported formats: .xlsx, .xls, .csv</small>
                                        </div>
                                        <button type="submit" class="btn btn-success mt-3 mt-md-0" id="importBtn">
                                            <i class="bi bi-upload me-1"></i> Import & Preview
                                        </button>
                                    </div>
                                </form>
                            </div>

                            {{-- Download Template Section --}}
                            <div class="col-md-6 text-md-end mt-3 mt-md-0">
                                <div class="bg-light rounded-3 p-3 d-inline-block">
                                    <i class="bi bi-download me-2 text-success"></i>
                                    <strong>Need a template?</strong>
                                    <a href="{{ route('payroll.download-template') }}"
                                        class="btn btn-sm btn-outline-primary ms-2">
                                        <i class="bi bi-file-earmark-spreadsheet me-1"></i> Download Excel Template
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- SECOND ROW: Full Width Table & Processing Options --}}
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div
                        class="card-header bg-transparent border-0 pt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h5 class="mb-0 fw-bold">
                            <i class="bi bi-table me-2 text-primary"></i>
                            Payroll Data Preview
                            <span id="recordCount" class="badge bg-secondary ms-2">0</span>
                        </h5>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-warning" id="editModeBtn">
                                <i class="bi bi-pencil me-1"></i> Edit Mode
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 550px; overflow-y: auto;">
                            <table class="table table-hover mb-0" id="payrollTable" style="min-width: 1000px;">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th style="width: 40px">
                                            <input type="checkbox" id="selectAll">
                                        </th>
                                        <th>Employee Code</th>

                                        <th>Employee Name</th>
                                        <th>WPS ID</th>
                                        <th>Company Name</th>
                                        <th>Company ID</th>
                                        <th>Basic Pay</th>
                                        <th>Increment Value</th>
                                        <th>Total Basic Pay</th>
                                        <th>No. of Present Days</th>
                                        <th>Earned Basic Pay</th>
                                        <th>OT Hours</th>
                                        <th>OT Rate</th>
                                        <th>OT Pay</th>
                                        <th>Grand Total</th>
                                        <th>Food Deduction</th>
                                        <th>Visa Deduction</th>
                                        <th>Insurance Deduction</th>
                                        <th>Advance Payments</th>
                                        <th>Carry Forward Salary</th>
                                        <th>Other Deductions</th>
                                        <th>Total Deductions</th>
                                        <th>Net Salary</th>
                                        <th>WPS First Salary</th>
                                        <th>Balance Salary</th>


                                    </tr>
                                </thead>
                                <tbody id="payrollTableBody">
                                    <tr>
                                        <td colspan="9" class="text-center py-5 text-muted">
                                            <i class="bi bi-cloud-upload fs-1 mb-3 d-block"></i>
                                            Upload Excel file to preview data
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent" id="tableFooter" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                            <div class="d-flex gap-4 flex-wrap">
                                <div>
                                    <span class="text-muted">Selected:</span>
                                    <strong id="selectedCount">0</strong> <span class="text-muted">employees</span>
                                </div>
                                <div>
                                    <span class="text-muted">Total Net Salary:</span>
                                    <strong id="totalNetSalary" class="text-primary ms-1">AED 0</strong>
                                </div>
                            </div>
                            <div class="d-flex gap-2 flex-wrap">
                                <div>
                                    <label class="form-label mb-0 me-2">Payroll Month:</label>
                                    <input type="month" name="payroll_month" id="payrollMonth"
                                        class="form-control form-control-sm d-inline-block" style="width: auto;"
                                        value="{{ now()->format('Y-m') }}" required>
                                </div>
                                <div style="display:none;">
                                    <label class="form-label mb-0 me-2">Working Days:</label>
                                    <input type="number" name="working_days" id="workingDays"
                                        class="form-control form-control-sm d-inline-block" style="width: 80px;"
                                        value="30" min="1" max="31">
                                </div>

                                <button type="button" class="btn btn-outline-secondary btn-sm" id="exportPreviewBtn" disabled>
                                    <i class="bi bi-download me-1"></i> Export Preview
                                </button>

                                <button type="button" class="btn btn-primary btn-sm" id="processAllBtn" disabled>
                                    <i class="bi bi-check2-all me-1"></i> Process Selected
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
        <script>
            $(document).ready(function() {
                let payrollData = [];
                let editMode = false;

const PREVIEW_COLUMNS = [
                    'carry_forward_salary',
                    'employee_id',
                    'employee_name',
                    'wps_id',
                    'company_name',
                    'company_id',
                    'basic_pay',
                    'increment_value',
                    'total_basic_pay',
                    'present_days',
                    'earned_basic_pay',
                    'ot_hours',
                    'ot_rate',
                    'ot_pay',
                    'grand_total',
                    'food_deduction',
                    'visa_deduction',
                    'insurance_deduction',
                    'advance_payments',
                    'other_deductions',
                    'total_deductions',
                    'net_salary',
                    'wps_first_salary',
                    'balance_salary',
                ];

                $('#excelImportForm').on('submit', function(e) {
                    e.preventDefault();

                    const fileInput = document.getElementById('excelFile');
                    const file = fileInput.files[0];

                    if (!file) {
                        showAlert('Please select an Excel file', 'danger');
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const data = new Uint8Array(e.target.result);
                        const workbook = XLSX.read(data, {
                            type: 'array'
                        });
                        const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
                        const jsonData = XLSX.utils.sheet_to_json(firstSheet);
                        processExcelData(jsonData);
                    };
                    reader.readAsArrayBuffer(file);
                });

                function processExcelData(data) {
                    if (!data || data.length === 0) {
                        showAlert('No data found in Excel file', 'warning');
                        return;
                    }

                    // Normalize and parse employee IDs from multiple possible Excel header spellings.
                    // Excel can contain: 1, "1", "1.0", " 1 ", "ID: 12", etc.
                    const normalizedRow = (obj) => {
                        const out = {};
                        if (!obj || typeof obj !== 'object') return out;
                        Object.keys(obj).forEach((k) => {
                            const nk = String(k).trim().toLowerCase();
                            out[nk] = obj[k];
                        });
                        return out;
                    };

                    const toCleanEmployeeCode = (raw) => {
                        if (raw === null || raw === undefined) return null;
                        const s = String(raw).trim();
                        if (s === '') return null;
                        if (/^-?\d+(\.0+)?$/.test(s)) return String(Math.trunc(Number(s)));
                        return s;
                    };

                    const parsed = data.map((row) => {
                        const r = normalizedRow(row);

                        const rawCode =
                            r['employee code'] ??
                            r['employeeid'] ??
                            r['employee id'] ??
                            r['employee_code'] ??
                            r['employee_id'] ??
                            null;

                        const employeeCode = toCleanEmployeeCode(rawCode);

                        const employeeName =
                            r['employee name'] ?? r['employee_name'] ?? r['employeename'] ?? '';

                        const presentRaw =
                            r['no. of present days'] ??
                            r['no of present days'] ??
                            r['present days'] ??
                            r['present_days'] ??
                            0;

                        const overtimeRaw =
                            r['ot hours'] ?? r['overtime hours'] ?? r['overtime_hours'] ?? 0;

                        return {
                            employee_code: employeeCode,
                            employee_name: employeeName,
                            present_days: parseInt(presentRaw, 10) || 0,
                            overtime_hours: parseFloat(overtimeRaw) || 0,
                            selected: true,
                            _raw_employee_code: rawCode,
                        };
                    });


                    // Keep only valid IDs (> 0) for preview calculation.
                    payrollData = parsed.filter((r) => r.employee_code && String(r.employee_code).trim() !== '');

                    if (!payrollData || payrollData.length === 0) {
                        $('#processAllBtn').prop('disabled', true);

                        // Provide helpful debug context: show a few raw IDs and how they parsed.
                        const rejected = parsed
                            .filter((r) => !(r.employee_code && String(r.employee_code).trim() !== ''))
                            .slice(0, 5)
                            .map(r => `${r._raw_employee_code ?? ''} → ${r.employee_code ?? ''}`);

                        const debugMsg = rejected.length ? ` Detected (raw → parsed): ${rejected.join(', ')}` : '';

                        showAlert(`No valid employees found. Check the "Employee Code" column values.${debugMsg}`,
                            'warning');
                        renderTable();
                        return;
                    }

                        // Server-side calculation preview (bulkPreview endpoint)

                    const payrollMonth = $('#payrollMonth').val();
                    const workingDays = $('#workingDays').val();

                    if (!payrollMonth) {
                        showAlert('Please select payroll month', 'danger');
                        return;
                    }
                    if (!workingDays) {
                        showAlert('Please enter working days', 'danger');
                        return;
                    }

                    if (!payrollMonth) {
                        showAlert('Please select payroll month', 'danger');
                        return;
                    }
                    if (!workingDays) {
                        showAlert('Please enter working days', 'danger');
                        return;
                    }

                    const payload = {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        employees: payrollData.map(r => ({
                            employee_code: r.employee_code,
                            present_days: r.present_days,
                            overtime_hours: r.overtime_hours,
                        })),
                        payroll_month: payrollMonth,

                        // working_days server side will be derived using Excel present_days
                    };


                    console.log('[bulk.preview] payload', {
                        employeesCount: payload.employees.length,
                        payroll_month: payload.payroll_month,
                        working_days: payload.working_days,
                        sampleEmployees: payload.employees.slice(0, 5),
                    });
                    $('#recordCount').text(payload.employees.length);

                    $.ajax({
                        url: "{{ route('payroll.bulk.preview') }}",
                        type: "POST",
                        contentType: 'application/json; charset=utf-8',
                        data: JSON.stringify(payload),

                        success: function(resp) {
                            if (resp && resp.success && Array.isArray(resp.rows)) {
                                // Match by employee_code to avoid any index mismatch
                                const selectedMap = new Map(
                                    payrollData.map((r) => [String(r.employee_code ?? ''), !!r.selected])
                                );

                                payrollData = resp.rows.map((row) => {
                                    const code = String(row.employee_code ?? '');
                                    return {
                                        ...row,
                                        selected: selectedMap.has(code) ? selectedMap.get(code) : true,
                                    };
                                });
                            }

                            renderTable();
                            $('#processAllBtn').prop('disabled', false);
                            showAlert(`Loaded ${payrollData.length} valid employees from Excel`, 'success');
                        },

                        error: function(xhr) {
                            showAlert('Preview calculation failed. Please check template columns.',
                                'danger');
                            renderTable();
                        }
                    });

                    $('#processAllBtn').prop('disabled', false);
                    showAlert(`Loaded ${payrollData.length} valid employees from Excel`, 'success');
                }

                function calculateNetSalary(item) {
                    return parseFloat(item.net_salary) || 0;
                }

                function renderTable() {
                    const tbody = $('#payrollTableBody');
                    tbody.empty();

                    if (payrollData.length === 0) {
                        tbody.html(
                            '<tr><td colspan="9" class="text-center py-5 text-muted"><i class="bi bi-inbox fs-1 mb-3 d-block"></i>No data to display</td></tr>'
                            );
                        $('#tableFooter').hide();
                        return;
                    }

                    const renderEditableText = (value, field) => {
                        return editMode
                            ? `<input type="text" class="form-control form-control-sm edit-input" data-field="${field}" value="${escapeHtml(value ?? '')}">`
                            : `<span class="fw-semibold">${escapeHtml(value ?? '')}</span>`;
                    };

                    const renderEditableNumber = (value, field, opts = {}) => {
                        const v = (value ?? 0);

                        if (!editMode) return formatNumber(v);

                        const minAttr = opts.min !== undefined ? ` min="${opts.min}"` : '';
                        const maxAttr = opts.max !== undefined ? ` max="${opts.max}"` : '';
                        const stepAttr = opts.step !== undefined ? ` step="${opts.step}"` : '';

                        // Show 2 decimals in edit mode input value as well.
                        const num = Number(String(v).trim());
                        const displayValue = Number.isFinite(num) ? num.toFixed(2) : '0.00';

                        // If caller didn't provide step, default to 0.01 so UI aligns with 2-decimal display.
                        const finalStepAttr = opts.step === undefined ? ' step="0.01"' : stepAttr;

                        return `<input type="number" class="form-control form-control-sm edit-input" data-field="${field}" value="${displayValue}"${finalStepAttr}${minAttr}${maxAttr}>`;
                    };


                    payrollData.forEach((item, index) => {
                        const netSalary = calculateNetSalary(item);

                        const row = `
                <tr data-index="${index}" class="${item.selected ? '' : 'table-secondary'}">

                    <td><input type="checkbox" class="employee-checkbox" data-index="${index}" ${item.selected ? 'checked' : ''}></td>
                    <td>${editMode ? `<input type="text" class="form-control form-control-sm edit-input" data-field="employee_code" value="${escapeHtml(item.employee_code ?? '')}">` : escapeHtml(item.employee_code ?? '')}</td>
                    <td>${renderEditableText(item.employee_name, 'employee_name')}</td>

                    <td>${editMode ? `<input type="text" class="form-control form-control-sm edit-input" data-field="wps_id" value="${escapeHtml(item.wps_id ?? '')}">` : escapeHtml(item.wps_id ?? '')}</td>
                    <td>${editMode ? `<input type="text" class="form-control form-control-sm edit-input" data-field="company_name" value="${escapeHtml(item.company_name ?? item.company_code ?? '')}">` : escapeHtml(item.company_name ?? item.company_code ?? '')}</td>

                    <td>${editMode ? renderEditableNumber(item.company_id ?? 0, 'company_id') : escapeHtml(item.company_id ?? '')}</td>

                    <td>${renderEditableNumber(item.basic_pay ?? 0, 'basic_pay')}</td>

                    <td>${renderEditableNumber(item.increment_value ?? 0, 'increment_value')}</td>
                    <td>${renderEditableNumber(item.total_basic_pay ?? 0, 'total_basic_pay')}</td>
                    <td>${editMode ? renderEditableNumber(item.present_days ?? 0, 'present_days', {min: 0, max: 31}) : (item.present_days ?? 0)}</td>
                    <td>${renderEditableNumber(item.earned_basic_pay ?? 0, 'earned_basic_pay')}</td>
                    <td>${renderEditableNumber(item.ot_hours ?? 0, 'ot_hours', {step: 0.5, min: 0})}</td>
                    <td>${renderEditableNumber(item.ot_rate ?? 0, 'ot_rate')}</td>
                    <td>${renderEditableNumber(item.ot_pay ?? 0, 'ot_pay')}</td>
                    <td>${renderEditableNumber(item.grand_total ?? 0, 'grand_total')}</td>
                    <td>${renderEditableNumber(item.food_deduction ?? 0, 'food_deduction')}</td>
                    <td>${renderEditableNumber(item.visa_deduction ?? 0, 'visa_deduction')}</td>
                    <td>${renderEditableNumber(item.insurance_deduction ?? 0, 'insurance_deduction')}</td>
                    <td>${renderEditableNumber(item.advance_payments ?? 0, 'advance_payments')}</td>
                    <td>${renderEditableNumber(item.carry_forward_salary ?? 0, 'carry_forward_salary')}</td>
                    <td>${renderEditableNumber(item.other_deductions ?? 0, 'other_deductions')}</td>
                    <td>${renderEditableNumber(item.total_deductions ?? 0, 'total_deductions')}</td>
                    <td class="fw-bold text-primary">${editMode ? renderEditableNumber(item.net_salary ?? netSalary, 'net_salary') : formatNumber(item.net_salary ?? netSalary)}</td>
                    <td>${renderEditableNumber(item.wps_first_salary ?? 0, 'wps_first_salary')}</td>
                    <td>${renderEditableNumber(item.balance_salary ?? 0, 'balance_salary')}</td>
                </tr>
            `;
                        tbody.append(row);
                    });

                    if (editMode) {
                        $('.edit-input').off('change.bulk').on('change.bulk', function() {
                            const row = $(this).closest('tr');
                            const index = row.data('index');
                            const field = $(this).data('field');
                            let value = $(this).val();

                            if (!payrollData[index]) return;

                    const numericFields = new Set([
                                'company_id',
                                'carry_forward_salary',
                                'basic_pay',
                                'increment_value',
                                'total_basic_pay',
                                'present_days',
                                'earned_basic_pay',
                                'ot_hours',
                                'ot_rate',
                                'ot_pay',
                                'grand_total',
                                'food_deduction',
                                'visa_deduction',
                                'insurance_deduction',
                                'advance_payments',
                                'other_deductions',
                                'total_deductions',
                                'net_salary',
                                'wps_first_salary',
                                'balance_salary'
                            ]);

                            const isNumeric = numericFields.has(field);

                            if (isNumeric) {
                                payrollData[index][field] = value === '' ? 0 : parseFloat(value) || 0;
                            } else {
                                payrollData[index][field] = value;
                            }

                            recalcPreviewForEditedRows();
                        });
                    }

                    updateSummary();
                    $('#tableFooter').show();
                    $('#recordCount').text(payrollData.length);
                }

                function recalcPreviewForEditedRows() {
                    const payrollMonth = $('#payrollMonth').val();
                    if (!payrollMonth) return;

                    // Send back edited fields so server can recalculate consistently.
                    // (Backend can ignore fields it doesn't use.)
                    const employeesPayload = payrollData.map(r => ({
                        employee_code: r.employee_code,
                        employee_name: r.employee_name ?? '',
                        wps_id: r.wps_id ?? '',
                        company_name: r.company_name ?? '',
                        company_id: r.company_id ?? 0,

                        present_days: r.present_days ?? 0,
                        overtime_hours: r.ot_hours ?? r.overtime_hours ?? 0,

                        basic_pay: r.basic_pay ?? 0,
                        increment_value: r.increment_value ?? 0,
                        total_basic_pay: r.total_basic_pay ?? 0,
                        earned_basic_pay: r.earned_basic_pay ?? 0,

                        ot_hours: r.ot_hours ?? 0,
                        ot_rate: r.ot_rate ?? 0,
                        ot_pay: r.ot_pay ?? 0,
                        grand_total: r.grand_total ?? 0,

                        food_deduction: r.food_deduction ?? 0,
                        visa_deduction: r.visa_deduction ?? 0,
                        insurance_deduction: r.insurance_deduction ?? 0,
                        advance_payments: r.advance_payments ?? 0,
                        other_deductions: r.other_deductions ?? 0,

                        total_deductions: r.total_deductions ?? 0,
                        net_salary: r.net_salary ?? 0,
                        wps_first_salary: r.wps_first_salary ?? 0,
                        balance_salary: r.balance_salary ?? 0,
                    }));

                    $.ajax({
                        url: "{{ route('payroll.bulk.preview') }}",
                        type: "POST",
                        contentType: 'application/json; charset=utf-8',
                        data: JSON.stringify({
                            _token: $('meta[name="csrf-token"]').attr('content'),
                            employees: employeesPayload,
                            payroll_month: payrollMonth,
                            // working_days server side will be derived using Excel present_days
                        }),

                        success: function(resp) {
                            if (resp && resp.success && Array.isArray(resp.rows)) {
                                payrollData = resp.rows.map((row, idx) => ({
                                    ...payrollData[idx],
                                    ...row,
                                    selected: payrollData[idx]?.selected ?? true,
                                }));
                                renderTable();
                            }
                        }
                    });
                }

                function updateSummary() {
                    const selectedItems = payrollData.filter(item => item.selected);
                    $('#selectedCount').text(selectedItems.length);

                    let totalNet = 0;
                    selectedItems.forEach(item => {
                        totalNet += calculateNetSalary(item);
                    });
                    $('#totalNetSalary').text(formatNumber(totalNet));

                    // Enable export when at least one row selected
                    $('#exportPreviewBtn').prop('disabled', selectedItems.length === 0);
                }

                $('#selectAll').on('change', function() {
                    const isChecked = $(this).is(':checked');
                    payrollData.forEach(item => item.selected = isChecked);
                    $('.employee-checkbox').prop('checked', isChecked);
                    updateSummary();
                });

                $(document).on('change', '.employee-checkbox', function() {
                    const index = $(this).data('index');
                    payrollData[index].selected = $(this).is(':checked');
                    updateSummary();
                });

                $('#editModeBtn').on('click', function() {
                    editMode = !editMode;
                    $(this).html(editMode ? '<i class="bi bi-eye me-1"></i> View Mode' :
                        '<i class="bi bi-pencil me-1"></i> Edit Mode');
                    $(this).toggleClass('btn-outline-warning btn-outline-primary');
                    renderTable();
                });

                $('#exportPreviewBtn').on('click', function() {
                    // Export everything shown in preview table
                    const selectedEmployees = payrollData;

                    if (selectedEmployees.length === 0) {
                        showAlert('No preview data to export', 'warning');
                        return;
                    }

                    const payrollMonth = $('#payrollMonth').val();
                    if (!payrollMonth) {
                        showAlert('Please select payroll month', 'danger');
                        return;
                    }

                    // Build payload using edited values from payrollData
                    // (UI fields may change in Edit Mode and we export those.)
                    const employeesPayload = payrollData.map(r => ({
                        employee_code: r.employee_code,
                        present_days: r.present_days,
                        overtime_hours: r.ot_hours ?? r.overtime_hours,

                        // Edited numeric fields
                        basic_pay: r.basic_pay,
                        increment_value: r.increment_value,
                        total_basic_pay: r.total_basic_pay,
                        earned_basic_pay: r.earned_basic_pay,

                        ot_rate: r.ot_rate,
                        ot_pay: r.ot_pay,
                        grand_total: r.grand_total,

                        food_deduction: r.food_deduction,
                        visa_deduction: r.visa_deduction,
                        insurance_deduction: r.insurance_deduction,
                        advance_payments: r.advance_payments,
                        other_deductions: r.other_deductions,
                        total_deductions: r.total_deductions,

                        net_salary: r.net_salary,
                        wps_first_salary: r.wps_first_salary,
                        balance_salary: r.balance_salary,

                        // Non-numeric fields
                        employee_name: r.employee_name,
                        wps_id: r.wps_id,
                    }));

                    $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span> Exporting...');

                    $.ajax({
                        url: "{{ route('payroll.bulk.preview.export') }}",
                        type: "POST",
                        contentType: 'application/json; charset=utf-8',
                        data: JSON.stringify({
                            _token: $('meta[name="csrf-token"]').attr('content'),
                            payroll_month: payrollMonth,
                            employees: employeesPayload,
                        }),
                        xhrFields: {
                            responseType: 'blob'
                        },
                        success: function(blob) {
                            const url = window.URL.createObjectURL(blob);
                            const a = document.createElement('a');
                            a.href = url;
                            const safeMonth = payrollMonth.replace(/\W+/g, '-');
                            a.download = `payroll-preview-${safeMonth}.csv`;
                            document.body.appendChild(a);
                            a.click();
                            a.remove();
                            window.URL.revokeObjectURL(url);

                            $('#exportPreviewBtn').prop('disabled', false).html('<i class="bi bi-download me-1"></i> Export Preview');
                        },
                        error: function(xhr) {
                            $('#exportPreviewBtn').prop('disabled', false).html('<i class="bi bi-download me-1"></i> Export Preview');
                            showAlert('Export preview failed: ' + (xhr.responseJSON?.message || 'Unknown error'), 'danger');
                        }
                    });
                });

                $('#processAllBtn').on('click', function() {
                    const selectedEmployees = payrollData.filter(item => item.selected);

                    if (selectedEmployees.length === 0) {
                        showAlert('Please select at least one employee to process', 'warning');
                        return;
                    }

                    const payrollMonth = $('#payrollMonth').val();
                    if (!payrollMonth) {
                        showAlert('Please select payroll month', 'danger');
                        return;
                    }

                    const workingDays = $('#workingDays').val();
                    if (!workingDays) {
                        showAlert('Please enter working days', 'danger');
                        return;
                    }

                    $(this).prop('disabled', true).html(
                        '<span class="spinner-border spinner-border-sm me-2"></span> Processing...');

                    $.ajax({
                        url: "{{ route('payroll.bulk.process') }}",
                        type: "POST",
                        contentType: 'application/json; charset=utf-8',
                        data: JSON.stringify({
                            _token: $('meta[name="csrf-token"]').attr('content'),
                            employees: selectedEmployees,
                            payroll_month: payrollMonth,
                            // working_days server side will be derived using Excel present_days
                        }),

                        success: function(response) {
                            if (response.success) {
                                const queued = response.queued_count ?? response.processed_count ?? 0;
                                showAlert(
                                    `Payroll queued for ${queued} employee(s). It will appear in history shortly.`,
                                    'success');
                                setTimeout(() => {
                                    window.location.href = "{{ route('payroll.history') }}";
                                }, 1500);
                            }
                        },
                        error: function(xhr) {
                            showAlert('Error processing payroll: ' + (xhr.responseJSON?.message ||
                                'Unknown error'), 'danger');
                            $('#processAllBtn').prop('disabled', false).html(
                                '<i class="bi bi-check2-all me-1"></i> Process Selected');
                        }
                    });
                });

                function formatNumber(value) {
                    // Requirement: no whole-number rounding; always show exactly 2 decimals.
                    // This is a formatting-only helper; calculations remain backend-accurate.
                    if (value === null || value === undefined || value === '') return 'AED 0.00';

                    // Use the string value to avoid JS floating parsing artifacts.
                    const raw = String(value).trim();
                    const num = Number(raw);
                    if (!Number.isFinite(num)) return 'AED 0.00';

                    // Format with exactly 2 decimals.
                    // toFixed(2) returns a string with 2 decimals (no whole-number formatting).
                    return 'AED ' + num.toFixed(2);
                }



                function escapeHtml(str) {
                    if (str === null || str === undefined) return '';
                    const s = String(str);
                    if (s === '') return '';
                    return s.replace(/[&<>]/g, function(m) {
                        if (m === '&') return '&amp;';
                        if (m === '<') return '<';
                        if (m === '>') return '>';
                        return m;
                    });
                }

                function showAlert(message, type) {
                    const alertDiv = $(
                        `<div class="alert alert-${type} alert-dismissible fade show" role="alert">${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`
                        );
                    $('.container-fluid').prepend(alertDiv);
                    setTimeout(() => alertDiv.fadeOut(), 5000);
                }
            });
        </script>
    @endpush

    <style>
        .sticky-top {
            position: sticky;
            top: 0;
            z-index: 10;
            background: white;
        }

        .edit-input {
            min-width: 100px;
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }

        .table th,
        .table td {
            vertical-align: middle;
            padding: 0.75rem 0.85rem;
            white-space: nowrap;
        }

        .table-hover tbody tr:hover {
            background-color: #f8f9fa;
        }

        .card {
            border-radius: 1rem;
            overflow: hidden;
            border: none;
        }

        .card-header {
            background: transparent;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
        }

        @media (max-width: 768px) {

            .table th,
            .table td {
                white-space: nowrap;
            }
        }
    </style>
@endsection
