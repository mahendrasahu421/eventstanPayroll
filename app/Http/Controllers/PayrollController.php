<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Company;
use App\Models\PayrollRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PayrollController extends Controller
{
    /**
     * Export Bulk Preview (selected rows) as CSV.
     */
    public function exportBulkPreview(Request $request)
    {
        $validated = $request->validate([
            'payroll_month' => 'required|date_format:Y-m',
            'employees' => 'required|array|min:1',
            'employees.*.employee_code' => 'required',
            'employees.*.present_days' => 'nullable|numeric|min:0|max:31',
            'employees.*.overtime_hours' => 'nullable|numeric|min:0',
            'employees.*.food_deduction' => 'nullable|numeric|min:0',
            'employees.*.visa_deduction' => 'nullable|numeric|min:0',
            'employees.*.insurance_deduction' => 'nullable|numeric|min:0',
            'employees.*.advance_deduction' => 'nullable|numeric|min:0',
            'employees.*.advance_payments' => 'nullable|numeric|min:0',
            'employees.*.other_deduction' => 'nullable|numeric',
            'employees.*.other_deductions' => 'nullable|numeric',
        ]);

        $month = $validated['payroll_month'];
        $employeePayloads = $validated['employees'];

        $employeeCodes = array_values(array_filter(array_map(fn($e) => (string)($e['employee_code'] ?? ''), $employeePayloads)));

        $employeesByCode = Employee::with(['company', 'salaryStructure'])
            ->whereIn('employee_code', $employeeCodes)
            ->get()
            ->keyBy('employee_code');

        $headers = [
            'Employee Code',
            'Employee Name',
            'WPS ID',
            'Company Name',
            'Company ID',
            'Basic Pay',
            'Total Basic Pay',
            'Present Days',
            'Earned Basic Pay',
            'OT Hours',
            'OT Rate',
            'OT Pay',
            'Grand Total',
            'Food Deduction',
            'Visa Deduction',
            'Insurance Deduction',
            'Advance Payments',
            'Other Deductions',
            'Total Deductions',
            'Net Salary',
            'WPS First Salary',
            'Balance Salary',
        ];

        $callback = function () use ($headers, $employeePayloads, $employeesByCode, $month) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);

            foreach ($employeePayloads as $payload) {
                $code = (string) ($payload['employee_code'] ?? '');
                $employee = $employeesByCode->get($code);
                if (!$employee) {
                    continue;
                }

                $presentDays = isset($payload['present_days']) ? (float)$payload['present_days'] : 0;
                $overtimeHours = isset($payload['overtime_hours']) ? (float)$payload['overtime_hours'] : 0;

                $workingDaysForEmployee = max(1, (int) $presentDays);

                $inputs = [
                    'employee_id' => (int) $employee->id,
                'month' => $month,
                'payroll_month' => $month,
                'working_days' => max(1, (int) ($employee->company?->working_days_per_month ?? 30)),
                'working_days_input' => max(1, (int) ($employee->company?->working_days_per_month ?? 30)),
                'present_days' => $presentDays,
                    'overtime_hours' => $overtimeHours,

                    'food_deduction' => array_key_exists('food_deduction', $payload) ? (float)$payload['food_deduction'] : null,
                    'visa_deduction' => array_key_exists('visa_deduction', $payload) ? (float) $payload['visa_deduction'] : null,
                    'insurance_deduction' => array_key_exists('insurance_deduction', $payload) ? (float) $payload['insurance_deduction'] : null,
                    'advance_deduction' => array_key_exists('advance_deduction', $payload) ? (float) $payload['advance_deduction'] : (array_key_exists('advance_payments', $payload) ? (float) $payload['advance_payments'] : null),
                    'other_deduction' => array_key_exists('other_deduction', $payload) ? (float) $payload['other_deduction'] : (array_key_exists('other_deductions', $payload) ? (float) $payload['other_deductions'] : null),
                    'wps_first_transfer' => null,
                ];

                $payrollData = $this->calculatePayrollData($inputs, $employee);

                $company = $employee->company;

                fputcsv($out, [
                    $employee->employee_code ?? '',
                    $employee->full_name ?? '',
                    $employee->wps_personal_number ?? $employee->employee_code ?? '',
                    $company?->company_name ?? '',
                    $company?->company_code ?? '',
                    $payrollData['basic_salary'] ?? 0,
                    $payrollData['basic_salary'] ?? 0,
                    $payrollData['present_days'] ?? 0,
                    $payrollData['days_worked_amount'] ?? 0,
                    $payrollData['overtime_hours'] ?? 0,
                    $payrollData['overtime_rate'] ?? 0,
                    $payrollData['overtime_amount'] ?? 0,
                    $payrollData['gross_salary'] ?? 0,
                    $payrollData['food_deduction'] ?? 0,
                    $payrollData['visa_deduction'] ?? 0,
                    $payrollData['insurance_deduction'] ?? 0,
                    $payrollData['advance_deduction'] ?? 0,
                    $payrollData['other_deduction'] ?? 0,
                    $payrollData['total_deductions'] ?? 0,
                    $payrollData['net_salary'] ?? 0,
                    $payrollData['wps_first_transfer'] ?? 0,
                    $payrollData['wps_second_transfer'] ?? 0,
                ]);
            }

            fclose($out);
        };

        return response()->streamDownload(
            $callback,
            'payroll-preview-' . $month . '.csv',
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]
        );
    }

    /**
     * Bulk payroll page (Excel driven)
     */
    public function bulkForm()
    {
        return view('payroll.bulk');
    }

    // ---------------------------------------------------------------------
    // NOTE: Routes exist in routes/web.php for the methods below.
    // Your current PayrollController did not implement them, which causes
    // "Call to undefined method" errors and breaks payroll pages.
    // ---------------------------------------------------------------------

    public function downloadTemplate()
    {
        // CSV template for Bulk Payroll Import (must match Excel columns requirements)
        $headers = [
            'Employee Code',
            'Employee Name',
            'No. of Present Days',
            'OT Hours',
        ];

        // Fetch all active employees to pre-populate the template
        $employees = Employee::where('status', 'active')
            ->orderBy('employee_code')
            ->get();

        $callback = function () use ($headers, $employees) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);

            if ($employees->count() > 0) {
                foreach ($employees as $employee) {
                    fputcsv($out, [
                        $employee->employee_code,
                        $employee->full_name,
                        '30', // Default present days
                        '0',  // Default OT hours
                    ]);
                }
            } else {
                // Fallback sample row if database is empty
                fputcsv($out, [
                    'EMP001',
                    'John Doe',
                    '30',
                    '0',
                ]);
            }

            fclose($out);
        };

        return response()->streamDownload(
            $callback,
            'payroll-bulk-template.csv',
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]
        );
    }


    public function customPaymentForm()
    {
        $employees = Employee::query()
            ->with('salaryStructure')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'employee_code']);

        $month = now()->format('Y-m');
        $salaryDetails = $employees->mapWithKeys(function (Employee $employee) {
            $salary = $employee->salaryStructure;

            return [
                $employee->id => [
                    'basic_salary' => (float) ($salary?->basic_salary ?? 0),
                    'overtime_rate_per_hour' => (float) ($salary?->overtime_rate_per_hour ?? 0),
                    'wps_first_transfer_amount' => (float) ($salary?->wps_first_transfer_amount ?? 0),
                    'food_deduction' => (float) ($salary?->food_deduction ?? 0),
                    'visa_deduction' => (float) ($salary?->visa_deduction ?? 0),
                    'insurance_deduction' => (float) ($salary?->insurance_deduction ?? 0),
                    'advance_payment' => (float) ($salary?->advance_payment ?? 0),
                ]
            ];
        });

        return view('payroll.custom-payment', compact('employees', 'month', 'salaryDetails'));
    }

    public function customPayment(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'payment_type' => 'required|in:full,partial,hold,release',
            'payment_scope' => 'required|in:month,range',

            'month' => 'nullable|date_format:Y-m',
            'months' => 'nullable|array|max:3',
            'months.*' => 'nullable|date_format:Y-m',

            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',

            'present_days' => 'nullable|numeric|min:0|max:31',
            'leave_days' => 'nullable|numeric|min:0',
            'overtime_hours' => 'nullable|numeric|min:0',

            'food_deduction' => 'nullable|numeric|min:0',
            'visa_deduction' => 'nullable|numeric|min:0',
            'insurance_deduction' => 'nullable|numeric|min:0',
            'advance_deduction' => 'nullable|numeric|min:0',
            'other_deduction' => 'nullable|numeric|min:0',
            'wps_first_transfer' => 'nullable|numeric|min:0',

            'partial_amount' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string',
        ]);

        $employee = Employee::with(['company', 'salaryStructure'])->findOrFail($validated['employee_id']);
        $company = $employee->company;

        $presentDays = isset($validated['present_days']) ? (float) $validated['present_days'] : 0;
        $leaveDays = isset($validated['leave_days']) ? (float) $validated['leave_days'] : 0;
        $overtimeHours = isset($validated['overtime_hours']) ? (float) $validated['overtime_hours'] : 0;

        // Convert scope into list of payroll months (Y-m)
        $months = [];
        if ($validated['payment_scope'] === 'month') {
            $primary = $validated['month'] ?? now()->format('Y-m');
            $months[] = $primary;
            foreach (($validated['months'] ?? []) as $m) {
                if (!empty($m)) {
                    $months[] = $m;
                }
            }
        } else {
            // range
            $start = $validated['start_date'] ? \Carbon\Carbon::parse($validated['start_date']) : now();
            $end = $validated['end_date'] ? \Carbon\Carbon::parse($validated['end_date']) : now();

            $cursor = $start->copy()->startOfMonth();
            $endMonth = $end->copy()->startOfMonth();

            while ($cursor->lte($endMonth)) {
                $months[] = $cursor->format('Y-m');
                $cursor->addMonth();
            }
        }

        $months = array_values(array_unique(array_filter($months)));
        sort($months);

        if (count($months) === 0) {
            return back()->with('error', 'No payroll month(s) selected.')->withInput();
        }

        $paymentType = $validated['payment_type'];

        // Status mapping
        // - hold  => draft
        // - release/full/partial => paid
        $targetStatus = match ($paymentType) {
            'hold' => 'draft',
            default => 'paid',
        };

        $partialAmount = isset($validated['partial_amount']) ? (float) $validated['partial_amount'] : 0;
        $remarks = $validated['remarks'] ?? null;

        $results = [
            'employee_id' => $employee->id,
            'months' => $months,
            'saved' => [],
        ];

        DB::beginTransaction();
        try {
            foreach ($months as $payrollMonth) {
                // Use leave_days only to influence present_days if present_days provided.
                $effectivePresentDays = $presentDays;
                if ($presentDays > 0 && $leaveDays > 0) {
                    $effectivePresentDays = max(0, $presentDays - $leaveDays);
                }

                $workingDays = (int) ($company?->working_days_per_month ?? 30);

                $calcInput = [
                    'employee_id' => $employee->id,
                    'working_days' => $workingDays,
                    'present_days' => $effectivePresentDays,
                    'overtime_hours' => $overtimeHours,
                    'food_deduction' => (float) ($validated['food_deduction'] ?? ($employee->salaryStructure?->food_deduction ?? 0)),
                    // Bulk/import ke case me agar excel me visa_deduction diya gaya hai, usi ko prioritize karein.
                    'visa_deduction' => (array_key_exists('visa_deduction', $validated) ? (float) $validated['visa_deduction'] : (float) ($employee->salaryStructure?->visa_deduction ?? 0)),
                    'insurance_deduction' => (float) ($validated['insurance_deduction'] ?? ($employee->salaryStructure?->insurance_deduction ?? 0)),
                    'advance_deduction' => (float) ($validated['advance_deduction'] ?? $employee->salaryStructure?->advance_payment ?? 0),
                    'other_deduction' => (float) ($validated['other_deduction'] ?? 0),
                    'wps_first_transfer' => (float) ($validated['wps_first_transfer'] ?? ($employee->salaryStructure?->wps_first_transfer_amount ?? 0)),
                ];

                $payrollData = $this->calculatePayrollData($calcInput);
                $payrollData['payroll_month'] = $payrollMonth;
                $payrollData['status'] = $targetStatus;
                $payrollData['company_id'] = $company?->id;
                $payrollData['processed_at'] = in_array($targetStatus, ['paid', 'processed'], true) ? now() : null;

                // Apply partial logic only when payment_type=partial
                if ($paymentType === 'partial') {
                    // If partial_amount is not provided, fall back to full net salary.
                    if ($partialAmount <= 0) {
                        $partialAmount = (float) ($payrollData['net_salary'] ?? 0);
                    }

                    $originalNet = (float) ($payrollData['net_salary'] ?? 0);
                    $capNet = max(0, $originalNet);
                    $appliedNet = min($capNet, $partialAmount);

                    // Proportionally reduce split (keep first transfer ratio)
                    $origFirst = (float) ($payrollData['wps_first_transfer'] ?? 0);
                    $origSecond = (float) ($payrollData['wps_second_transfer'] ?? 0);
                    $origTotalSplit = $origFirst + $origSecond;

                    if ($origTotalSplit > 0) {
                        $scale = $appliedNet / $origTotalSplit;
                        $payrollData['wps_first_transfer'] = round($origFirst * $scale, 2);
                        $payrollData['wps_second_transfer'] = round($origSecond * $scale, 2);
                    } else {
                        $payrollData['wps_first_transfer'] = round(min((float) $payrollData['wps_first_transfer'] ?? 0, $appliedNet), 2);
                        $payrollData['wps_second_transfer'] = round(max(0, $appliedNet - (float) $payrollData['wps_first_transfer']), 2);
                    }

                    $payrollData['net_salary'] = round($appliedNet, 2);
                    $payrollData['status'] = 'paid';
                }

                $payrollRecordUpdate = [
                    'working_days' => $workingDays,
                    'present_days' => $effectivePresentDays,
                    'leave_days' => $leaveDays,
                    'overtime_hours' => $overtimeHours,
                    'remarks' => $remarks,
                    'processed_at' => $payrollData['processed_at'],
                    'status' => $payrollData['status'],
                ];

                PayrollRecord::updateOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'payroll_month' => $payrollMonth,
                    ],
                    array_merge($payrollData, $payrollRecordUpdate, [
                        'payroll_month' => $payrollMonth,
                    ])
                );

                $results['saved'][] = $payrollMonth;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Custom payment error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return back()->with('error', 'Custom payment failed: ' . $e->getMessage())->withInput();
        }

        return redirect()->route('payroll.history')
            ->with('success', 'Custom salary payment saved for ' . count($results['saved']) . ' month(s).');
    }


    public function reports(Request $request)
    {
        $month = $request->query('month') ?: now()->format('Y-m');

        $records = PayrollRecord::query()
            ->with(['employee.department'])
            ->where('payroll_month', $month)
            ->whereIn('status', ['paid', 'processed', 'approved'])
            ->get();

        $summary = [
            'employee_count' => $records->count(),
            'total_gross' => $records->sum(fn($r) => (float) ($r->gross_salary ?? 0)),
            'total_deductions' => $records->sum(fn($r) => (float) ($r->total_deductions ?? 0)),
            'total_net' => $records->sum(fn($r) => (float) ($r->net_salary ?? 0)),
        ];

        $departmentReport = [];
        foreach ($records as $record) {
            $dept = $record->employee?->department?->name ?? 'N/A';

            if (!isset($departmentReport[$dept])) {
                $departmentReport[$dept] = [
                    'count' => 0,
                    'total_gross' => 0,
                    'total_deductions' => 0,
                    'total_net' => 0,
                ];
            }

            $departmentReport[$dept]['count']++;
            $departmentReport[$dept]['total_gross'] += (float) ($record->gross_salary ?? 0);
            $departmentReport[$dept]['total_deductions'] += (float) ($record->total_deductions ?? 0);
            $departmentReport[$dept]['total_net'] += (float) ($record->net_salary ?? 0);
        }

        ksort($departmentReport);

        return view('payroll.reports', [
            'month' => $month,
            'summary' => $summary,
            'departmentReport' => $departmentReport,
        ]);
    }

    public function exportExcel(Request $request)
    {
        $month = $request->query('month') ?: now()->format('Y-m');

        $exporter = new \App\Exports\PayrollExport($month);

        // maatwebsite/excel v3.x: Excel::download() is an instance method (no static make()).
        $excel = app(\Maatwebsite\Excel\Excel::class);

        return $excel->download(
            $exporter,
            "payroll-report-{$month}.xlsx"
        );
    }


    public function wpsReport(Request $request)
    {
        $month = $request->query('month') ?: now()->format('Y-m');
        $companyId = $request->query('company_id');

        $recordsQuery = PayrollRecord::with(['employee.company'])
            ->where('payroll_month', $month)
            ->whereIn('status', ['paid', 'processed', 'approved']);

        if (!blank($companyId)) {
            $recordsQuery->whereHas('employee', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            });
        }

        $records = $recordsQuery->get();

        $wpsData = [];
        foreach ($records as $record) {
            $employee = $record->employee;
            if (! $employee) {
                continue;
            }

            $wpsNumber = (string) ($employee->wps_personal_number ?? $employee->employee_code ?? '');
            if ($wpsNumber === '') {
                continue;
            }

            // Payroll calculation stores split values on PayrollRecord.
            $wpsFirstSalary = (float) ($record->wps_first_transfer ?? 0);

            $wpsData[] = [
                'employee_name' => (string) ($employee->full_name ?? trim(($employee->first_name ?? '').' '.($employee->last_name ?? ''))),
                'wps_number' => $wpsNumber,
                'wps_first_salary' => $wpsFirstSalary,
            ];
        }

        usort($wpsData, function ($a, $b) {
            return strcmp((string) $a['wps_number'], (string) $b['wps_number']);
        });

        $companies = Company::where('is_active', true)->orderBy('company_name')->get(['id', 'company_name', 'company_code']);

        return view('payroll.wps', [
            'month' => $month,
            'companyId' => $companyId,
            'companies' => $companies,
            'wpsData' => $wpsData,
        ]);
    }



    public function exportWPS(Request $request)
    {
        $month = $request->query('month') ?: now()->format('Y-m');

        $exporter = app(\App\Http\Controllers\WPSExportController::class);
        return $exporter->exportWps($month);
    }


    /**
     * Bulk payroll processing (called by payroll/bulk page)
     */
    public function bulkPreview(Request $request)
    {
        $validated = $request->validate([
            'employees' => 'required|array|min:1',
            'employees.*.employee_code' => 'required',
            'payroll_month' => 'nullable|date_format:Y-m',
            'month' => 'nullable|date_format:Y-m',

            'employees.*.present_days' => 'nullable|numeric|min:0|max:31',
            'employees.*.overtime_hours' => 'nullable|numeric|min:0',

            // optional overrides (agar excel me ho)
            'employees.*.food_deduction' => 'nullable|numeric|min:0',
            'employees.*.visa_deduction' => 'nullable|numeric|min:0',
            'employees.*.insurance_deduction' => 'nullable|numeric|min:0',
            'employees.*.advance_deduction' => 'nullable|numeric|min:0',
            'employees.*.advance_payments' => 'nullable|numeric|min:0',
            'employees.*.other_deduction' => 'nullable|numeric',
            'employees.*.other_deductions' => 'nullable|numeric',
        ]);

        $month = $validated['payroll_month'];
        $employeePayloads = $validated['employees'];

        // Optimization: Fetch all employees for this batch in one query to avoid N+1

        $employeeCodes = array_column($employeePayloads, 'employee_code');
        $employeesByCode = Employee::with(['company', 'salaryStructure'])
            ->whereIn('employee_code', $employeeCodes)
            ->get()
            ->keyBy('employee_code');


        $rows = [];
        foreach ($employeePayloads as $row) {
            $employeeCode = (string) ($row['employee_code'] ?? '');

            $employee = $employeesByCode->get($employeeCode);

            if (!$employee) {
                continue;
            }
            $company = $employee->company;

            $presentDays = isset($row['present_days']) ? (float) $row['present_days'] : 0;
            $overtimeHours = isset($row['overtime_hours']) ? (float) $row['overtime_hours'] : 0;

            // Earned Basic Pay must be based on company working days,
            // not on present_days.
            $workingDaysForEmployee = max(1, (int) ($company?->working_days_per_month ?? 30));


            $inputs = [
                'employee_id' => (int) ($employee->id),

                'month' => $month,
                'payroll_month' => $month,
                'working_days' => $workingDaysForEmployee,
                'working_days_input' => $workingDaysForEmployee,
                'present_days' => $presentDays,
                'overtime_hours' => $overtimeHours,

                // allow overrides
                'food_deduction' => array_key_exists('food_deduction', $row) ? (float) $row['food_deduction'] : null,
                'visa_deduction' => array_key_exists('visa_deduction', $row) ? (float) $row['visa_deduction'] : null,
                'insurance_deduction' => array_key_exists('insurance_deduction', $row) ? (float) $row['insurance_deduction'] : null,
                'advance_deduction' => array_key_exists('advance_deduction', $row) ? (float) $row['advance_deduction'] : (array_key_exists('advance_payments', $row) ? (float) $row['advance_payments'] : null),
                'other_deduction' => array_key_exists('other_deduction', $row) ? (float) $row['other_deduction'] : (array_key_exists('other_deductions', $row) ? (float) $row['other_deductions'] : null),
            ];

            $payrollData = $this->calculatePayrollData($inputs, $employee);

            $rows[] = [
                'employee_code' => (string) ($employee->employee_code ?? ''),
                'employee_id' => $payrollData['employee_id'],

                'employee_name' => (string) ($employee->full_name),

                'company_id' => (string) ($company?->company_code ?? ''),
                'company_name' => $company?->company_name ?? '',
                'company_code' => (string) ($company?->company_code ?? null),
                'wps_id' => (string) ($employee->wps_personal_number ?? $employee->employee_code ?? ''),


                'currency_symbol' => $payrollData['currency_symbol'] ?? 'AED',

                'basic_pay' => $payrollData['basic_salary'] ?? 0,
                'increment_value' => 0,
                'total_basic_pay' => $payrollData['basic_salary'] ?? 0,

                'present_days' => $payrollData['present_days'] ?? 0,
                'earned_basic_pay' => $payrollData['days_worked_amount'] ?? 0,

                'ot_hours' => $payrollData['overtime_hours'] ?? 0,
                'ot_rate' => $payrollData['overtime_rate'] ?? 0,
                'ot_pay' => $payrollData['overtime_amount'] ?? 0,

                'grand_total' => $payrollData['gross_salary'] ?? 0,

                'food_deduction' => $payrollData['food_deduction'] ?? 0,
                'visa_deduction' => $payrollData['visa_deduction'] ?? 0,
                'insurance_deduction' => $payrollData['insurance_deduction'] ?? 0,

                'advance_payments' => $payrollData['advance_deduction'] ?? 0,
                'other_deductions' => $payrollData['other_deduction'] ?? 0,

                'total_deductions' => $payrollData['total_deductions'] ?? 0,
                'net_salary' => $payrollData['net_salary'] ?? 0,

                'wps_first_salary' => $payrollData['wps_first_transfer'] ?? 0,
'balance_salary' => $payrollData['wps_second_transfer'] ?? 0,

                // Carry Forward Salary (pending WPS overpayment recovery from previous cycle)
                'carry_forward_salary' => $payrollData['carry_forward_salary'] ?? ($payrollData['extra_salary_last_month'] ?? 0),
            ];
        }

        return response()->json([
            'success' => true,
            'rows' => $rows,
        ]);
    }

    public function bulkProcess(Request $request)
    {
        $validated = $request->validate([
            'employees' => 'required|array',
            'employees.*.employee_id' => 'required',
            'payroll_month' => 'nullable|date_format:Y-m',
            'month' => 'nullable|date_format:Y-m',

            // working_days derived server-side from Excel present_days

            // allow computed/edited fields

            'employees.*.present_days' => 'nullable|numeric|min:0|max:31',
            'employees.*.overtime_hours' => 'nullable|numeric|min:0',
            'employees.*.food_deduction' => 'nullable|numeric|min:0',
            'employees.*.visa_deduction' => 'nullable|numeric|min:0',
            'employees.*.insurance_deduction' => 'nullable|numeric|min:0',
            'employees.*.advance_deduction' => 'nullable|numeric|min:0',
            'employees.*.advance_payments' => 'nullable|numeric|min:0',
            'employees.*.other_deduction' => 'nullable|numeric',
            'employees.*.other_deductions' => 'nullable|numeric',
        ]);

        $month = $validated['payroll_month'];
        $employeePayloads = $validated['employees'];


        $employeeIds = array_column($employeePayloads, 'employee_id');
        $employees = Employee::with(['company', 'salaryStructure'])->whereIn('id', $employeeIds)->get()->keyBy('id');

        // Async processing via queue: dispatch per employee job.
        $queuedCount = 0;
        $failed = [];

        foreach ($employeePayloads as $row) {
            try {
                $employeeId = (int) ($row['employee_id'] ?? 0);
                $employee = $employees->get($employeeId);

                if (!$employee) {
                    $failed[] = [
                        'employee' => $row['employee_name'] ?? null,
                        'employee_id' => $row['employee_id'] ?? null,
                        'reason' => 'Employee not found or invalid ID'
                    ];
                    continue;
                }

                // Job inputs: only overrides (service will compute rest)
                $inputs = [
                    'present_days' => isset($row['present_days']) ? (float) $row['present_days'] : 0,
                    'overtime_hours' => isset($row['overtime_hours']) ? (float) $row['overtime_hours'] : 0,
                    // PayrollService accepts these keys as overrides
                    'food_deduction' => array_key_exists('food_deduction', $row) ? (float) $row['food_deduction'] : null,
                    'visa_deduction' => array_key_exists('visa_deduction', $row) ? (float) $row['visa_deduction'] : null,
                    'insurance_deduction' => array_key_exists('insurance_deduction', $row) ? (float) $row['insurance_deduction'] : null,
                    'advance_deduction' => array_key_exists('advance_deduction', $row) ? (float) $row['advance_deduction'] : (array_key_exists('advance_payments', $row) ? (float) $row['advance_payments'] : null),
                    'other_deduction' => array_key_exists('other_deduction', $row) ? (float) $row['other_deduction'] : (array_key_exists('other_deductions', $row) ? (float) $row['other_deductions'] : null),

                    // Optional: keep working_days semantics consistent with existing UI.
                    // PayrollService uses its own working-days resolver; we won't force it here.
                    'wps_first_transfer' => null,
                ];

                \App\Jobs\ProcessSinglePayrollJob::dispatch($employeeId, $month, $inputs, 'paid');
                $queuedCount++;
            } catch (\Throwable $e) {
                $failed[] = [
                    'employee' => $row['employee_name'] ?? null,
                    'employee_id' => $row['employee_id'] ?? null,
                    'reason' => $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'success' => true,
            'queued_count' => $queuedCount,
            'failed_count' => count($failed),
            'failed' => $failed,
        ]);
    }


    private function calculateForEmployeeFromBulk(int $employeeId, string $month, int $workingDays, array $inputs): void
    {
        // Legacy method (kept for backward compatibility if other code calls it).
        $presentDays = isset($inputs['present_days']) ? (float) $inputs['present_days'] : 0;
        $overtimeHours = isset($inputs['overtime_hours']) ? (float) $inputs['overtime_hours'] : 0;

        $payrollData = $this->calculatePayrollData([
            'employee_id' => $employeeId,
            'month' => $month,
            'payroll_month' => $month,
            'working_days' => $workingDays,
            'working_days_input' => $workingDays,
            'present_days' => $presentDays,
            'overtime_hours' => $overtimeHours,
            'food_deduction' => isset($inputs['food_deduction']) ? (float) $inputs['food_deduction'] : null,
            'other_deduction' => array_key_exists('other_deduction', $inputs) ? (float) $inputs['other_deduction'] : null,
            'wps_first_transfer' => null,
        ]);

        $payrollData['payroll_month'] = $month;
        $payrollData['status'] = 'paid';
        $payrollData['processed_at'] = now();

        PayrollRecord::updateOrCreate(
            [
                'employee_id' => $employeeId,
                'payroll_month' => $month,
            ],
            $payrollData + [
                'payroll_month' => $month,
            ]
        );
    }


    /**
     * Payroll history page
     */

    public function history(Request $request)
    {
        
        // Keeps the page layout + stats cards on initial load.
        // Table pagination will be handled by DataTables AJAX (see historyData).

        $month = $request->query('month') ?: now()->format('Y-m');
        $status = $request->query('status');
        $companyId = $request->query('company_id');

        $statMonth = $month ?: now()->format('Y-m');

        $query = PayrollRecord::with(['employee'])
            ->orderByRaw('payroll_month DESC');

        if ($month) {
            $query->where('payroll_month', $month);
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($companyId) {
            $query->whereHas('employee', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            });
        }

        // Adjust record count for "All Status" or "On Vacation" (Pending)
        if (empty($status)) {
            $empQuery = Employee::where('status', 'active');
            if ($companyId) $empQuery->where('company_id', $companyId);
            $totalRecords = $empQuery->count();
        } elseif ($status === 'pending') {
            $totalRecords = $this->calculateTotalOnVacationCount($statMonth, $companyId);
        } else {
            $totalRecords = (clone $query)->count();
        }

        // Used for stats cards only. DataTables will fetch the table rows.
        // History page default UI me "all employees" ko avoid karne ke liye initial records empty rakhein.
        $records = collect();


         $statsBase = PayrollRecord::where('payroll_month', $statMonth);
        if ($companyId) {
            $statsBase->whereHas('employee', fn($q) => $q->where('company_id', $companyId));
        }

        if ($status === 'pending') {
            $totalPaidCount = 0;
            $totalNetSalary = 0;
            $totalOnVacation = $this->calculateTotalOnVacationCount($statMonth, $companyId);
        } elseif ($status) {
            $totalPaidCount = ($status === 'paid') ? (clone $statsBase)->where('status', 'paid')->count() : 0;
            $totalNetSalary = (clone $statsBase)->where('status', $status)->sum('net_salary');
            $totalOnVacation = 0;
        } else {
            $totalPaidCount = (clone $statsBase)->where('status', 'paid')->count();
            $totalNetSalary = (clone $statsBase)->sum('net_salary');
            $totalOnVacation = $this->calculateTotalOnVacationCount($statMonth, $companyId);
        }

        $avgNetSalary = $totalPaidCount > 0 ? ($totalNetSalary / $totalPaidCount) : 0;

        $companies = Company::where('is_active', true)->orderBy('company_name')->get();

        // Backward-compat for blade expectations.
        $records = collect($records);

        return view('payroll.history', compact('records', 'companies', 'totalRecords', 'totalPaidCount', 'totalNetSalary', 'avgNetSalary', 'totalOnVacation', 'month'));
    }

    /**
     * DataTables server-side JSON for payroll history.
     */
    public function historyData(Request $request)
    {
        $draw = (int) $request->input('draw', 1);
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);
        $searchValue = (string) $request->input('search.value', '');

        $month = $request->query('month') ?? $request->input('month') ?? now()->format('Y-m');
        $status = $request->query('status') ?? $request->input('status');
        $companyId = $request->query('company_id') ?? $request->input('company_id');
        $statMonth = $month ?: now()->format('Y-m');

        // Global stats for header cards (reflecting month/company/employee filters)
        $statsBase = PayrollRecord::where('payroll_month', $statMonth);
        if ($companyId) {
            $statsBase->whereHas('employee', fn($q) => $q->where('company_id', $companyId));
        }

        if ($status === 'pending') {
            $statsData = [
                'totalPaidCount' => 0,
                'totalNetSalary' => 0.0,
                'totalOnVacation' => $this->calculateTotalOnVacationCount($statMonth, $companyId),
            ];
        } elseif ($status) {
            $statsData = [
                'totalPaidCount' => ($status === 'paid') ? (clone $statsBase)->where('status', 'paid')->count() : 0,
                'totalNetSalary' => (float) (clone $statsBase)->where('status', $status)->sum('net_salary'),
                'totalOnVacation' => 0,
            ];
        } else {
            $statsData = [
                'totalPaidCount' => (clone $statsBase)->where('status', 'paid')->count(),
                'totalNetSalary' => (float) (clone $statsBase)->sum('net_salary'),
                'totalOnVacation' => $this->calculateTotalOnVacationCount($statMonth, $companyId),
            ];
        }

        // Base Query: Start from Employees and Left Join Payroll Records for the specific month
        $baseQuery = Employee::query()
            ->where('employees.status', 'active')
            ->leftJoin('payroll_records', function($join) use ($statMonth) {
                $join->on('employees.id', '=', 'payroll_records.employee_id')
                     ->where('payroll_records.payroll_month', '=', $statMonth);
            })
            ->select([
                'employees.id as emp_id',
                'employees.first_name',
                'employees.last_name',
                'employees.employee_code',
                'employees.photo',
                'payroll_records.id as record_id',
                'payroll_records.gross_salary',
                'payroll_records.total_deductions',
                'payroll_records.net_salary',
                'payroll_records.status as record_status',
                'payroll_records.processed_at',
                'payroll_records.payroll_month'
            ]);

        if ($companyId) {
            $baseQuery->where('employees.company_id', $companyId);
        }

        // Apply Status Filter
        if ($status) {
            if ($status === 'pending') {
                $baseQuery->whereNull('payroll_records.id');
            } else {
                $baseQuery->where('payroll_records.status', $status);
            }
        }

        $recordsTotal = (clone $baseQuery)->count();

        if ($searchValue !== '') {
            $baseQuery->where(function ($q) use ($searchValue) {
                $q->where('employees.employee_code', 'like', '%' . $searchValue . '%')
                    ->orWhere('employees.first_name', 'like', '%' . $searchValue . '%')
                    ->orWhere('employees.last_name', 'like', '%' . $searchValue . '%');
            });
        }

        $recordsFiltered = (clone $baseQuery)->count();

        // Ordering Logic
        $orderColumnIndex = $request->input('order.0.column');
        $orderDir = $request->input('order.0.dir', 'desc');
        $columns = $request->input('columns', []);
        $orderColumnName = $columns[$orderColumnIndex]['data'] ?? null;

        $orderMap = [
            'payroll_month' => 'payroll_records.payroll_month',
            'gross_salary' => 'payroll_records.gross_salary',
            'total_deductions' => 'payroll_records.total_deductions',
            'net_salary' => 'payroll_records.net_salary',
            'status' => 'payroll_records.status',
            'processed_at' => 'payroll_records.processed_at',
        ];

        if ($orderColumnName && isset($orderMap[$orderColumnName])) {
            $baseQuery->orderBy($orderMap[$orderColumnName], $orderDir);
        } elseif ($orderColumnName === 'employee') {
            $baseQuery->orderBy('employees.first_name', $orderDir);
        } else {
            // Default: show processed first, then pending/on-vacation
            $baseQuery->orderByRaw('CASE WHEN payroll_records.status IS NULL THEN 1 ELSE 0 END ASC')
                      ->orderBy('employees.first_name', 'ASC');
        }

        $rows = $baseQuery
            ->skip($start)
            ->take($length)
            ->get();

        $data = $rows
            ->values()
            ->map(function ($row, $index) use ($start, $statMonth) {
                return [
                    'seq' => $start + $index + 1,
                    'DT_RowId' => $row->record_id ? (string) $row->record_id : "pending_{$row->emp_id}",
                    'id' => $row->record_id,
                    'employee' => [
                        'full_name' => trim($row->first_name . ' ' . $row->last_name),
                        'employee_code' => $row->employee_code,
                        'photo_url' => $row->photo ? (string) \Illuminate\Support\Facades\Storage::url($row->photo) : null,
                    ],
                    'payroll_month' => $row->payroll_month ?? $statMonth,
                    'gross_salary' => (float) ($row->gross_salary ?? 0),
                    'total_deductions' => (float) ($row->total_deductions ?? 0),
                    'net_salary' => (float) ($row->net_salary ?? 0),
                    'status' => $row->record_status ?? 'pending',
                    'processed_at' => $row->processed_at,
                ];
            });

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
            'stats' => $statsData,
        ]);
    }

    /**
     * Helper to calculate on vacation count based on company filter.
     */
    private function calculateTotalOnVacationCount($month, $companyId = null)
    {
        $activeQuery = Employee::where('status', 'active');
        if ($companyId) {
            $activeQuery->where('company_id', $companyId);
        }
        $totalActive = $activeQuery->count();

        $processedCount = PayrollRecord::where('payroll_month', $month)
            ->whereIn('status', ['paid', 'processed', 'approved'])
            ->when($companyId, function($q) use ($companyId) {
                $q->whereHas('employee', fn($e) => $e->where('company_id', $companyId));
            })
            ->count();

        return max(0, $totalActive - $processedCount);
    }

    /**
     * Show the payroll process form with employees
     */
    public function processForm()
    {
        $employees = Employee::with(['company', 'department', 'designation', 'salaryStructure'])->get();
        return view('payroll.process', compact('employees'));
    }

    /**
     * Returns defaults used by resources/views/payroll/process.blade.php
     */
    /**
     * Returns defaults used by resources/views/payroll/process.blade.php
     */
    /**
     * Returns defaults used by resources/views/payroll/process.blade.php
     */
    public function employeeDefaults(int $id)
    {
        try {
            $employee = Employee::with([
                'salaryStructure',
                'company',
                'advances' => function ($query) {
                    $query->where('status', 'active')
                        ->where('pending_amount', '>', 0);
                }
            ])->findOrFail($id);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Employee not found'], 404);
        }

        $salaryStructure = $employee->salaryStructure;
        $company = $employee->company;
        $month = now()->format('Y-m');

        // ✅ advances table se installment-based advance deduction
        $advanceDeduction = 0.0;
        foreach ($employee->advances as $advance) {
            // Visa wale advances skip karo
            if (is_string($advance->reason) && str_contains($advance->reason, 'Visa Charges')) {
                continue;
            }

            // Is month already recover hua hai?
            $alreadyRecovered = \App\Models\AdvanceRecovery::where('advance_payment_id', $advance->id)
                ->where('recovery_month', $month)
                ->exists();

            if ($alreadyRecovered)
                continue;

            $advanceDeduction += min((float) $advance->installment_amount, (float) $advance->pending_amount);
        }
        $advanceDeduction = round($advanceDeduction, 2);

        // ✅ custom_fields se Other Deductions nikalo
        $customFields = $employee->custom_fields ?? [];
        if (is_string($customFields)) {
            $customFields = json_decode($customFields, true) ?? [];
        }
        $otherDeduction = (float) ($customFields['Other Deductions'] ?? 0);

        $existingPayroll = PayrollRecord::where('employee_id', $employee->id)
            ->where('payroll_month', $month)
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'food_deduction' => (float) ($salaryStructure?->food_deduction ?? 0),
                'visa_deduction' => (float) $this->calculateVisaInstallmentDeduction($employee, $month),
                'insurance_deduction' => (float) ($salaryStructure?->insurance_deduction ?? 0),
                'other_deduction' => $otherDeduction,
                'advance_deduction' => $advanceDeduction, // ✅ advances table se
                'wps_first_transfer' => (float) ($salaryStructure?->wps_first_transfer_amount ?? 0),
                'present_days' => (int) ($existingPayroll?->present_days ?? 30),
                'working_days_per_month' => (int) ($company?->working_days_per_month ?? 30),
                'overtime_hours' => (float) ($existingPayroll?->overtime_hours ?? 0),
                'overtime_rate' => (float) ($salaryStructure?->overtime_rate_per_hour ?? $company?->overtime_rate ?? 0),
                'overtime_rate_per_hour' => (float) ($salaryStructure?->overtime_rate_per_hour ?? $company?->overtime_rate ?? 0),
                'basic_salary' => (float) ($salaryStructure?->basic_salary ?? 0),
                'total_monthly' => (float) (
                    ($salaryStructure?->basic_salary ?? 0) +
                    ($salaryStructure?->housing_allowance ?? 0) +
                    ($salaryStructure?->transport_allowance ?? 0) +
                    ($salaryStructure?->medical_allowance ?? 0) +
                    ($salaryStructure?->other_allowance ?? 0)
                ),
            ],
        ]);
    }
    /**
     * Get complete employee details with company, salary structure, and deductions
     */
    public function getEmployeeDetails($id)
    {
        try {
            $employee = Employee::with([
                'company',
                'department',
                'designation',
                'salaryStructure',
                'advances' => function ($query) {
                    $query->where('status', 'active')
                        ->where('pending_amount', '>', 0);
                }
            ])->findOrFail($id);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found'
            ], 404);
        }


        // Calculate monthly advance deduction if any
        $monthlyAdvanceDeduction = 0;
        foreach ($employee->advances as $advance) {
            if ($advance->installment_amount > 0) {
                $monthlyAdvanceDeduction += $advance->installment_amount;
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                // Employee Basic Info
                'id' => $employee->id,
                'full_name' => $employee->full_name,
                'employee_code' => $employee->employee_code,
                'joining_date' => $employee->joining_date,
                'department_name' => $employee->department?->name,
                'designation_name' => $employee->designation?->name,
                'status' => $employee->status,

                // Company Details
                'company' => [
                    'id' => $employee->company?->id,
                    'name' => $employee->company?->company_name,
                    'currency_symbol' => $employee->company?->currency_symbol ?? 'AED',
                    'currency_code' => $employee->company?->currency ?? 'AED',
                    'overtime_rate' => $employee->company?->overtime_rate ?? 1.5,
                    'working_days_per_month' => $employee->company?->working_days_per_month ?? 30,
                ],

                // Salary Structure (from employee creation)
                'salary_structure' => [
                    'basic_salary' => $employee->salaryStructure?->basic_salary ?? 0,
                    'housing_allowance' => $employee->salaryStructure?->housing_allowance ?? 0,
                    'transport_allowance' => $employee->salaryStructure?->transport_allowance ?? 0,
                    'medical_allowance' => $employee->salaryStructure?->medical_allowance ?? 0,
                    'other_allowance' => $employee->salaryStructure?->other_allowance ?? 0,
                    'overtime_rate_per_hour' => $employee->salaryStructure?->overtime_rate_per_hour ?? 0,
                    'wps_first_transfer_amount' => $employee->salaryStructure?->wps_first_transfer_amount ?? 0,
                ],

                // Fixed Deductions (from employee creation)
                'deductions' => [
                    'food_deduction' => $employee->salaryStructure?->food_deduction ?? 0,
                    'visa_deduction' => $employee->salaryStructure?->visa_deduction ?? 0,
                    'insurance_deduction' => $employee->salaryStructure?->insurance_deduction ?? 0,
                ],

                // Monthly Advance Deduction
                'monthly_advance_deduction' => $monthlyAdvanceDeduction,

                // Previous Payroll for this month (if exists)
                'existing_payroll' => PayrollRecord::where('employee_id', $employee->id)
                    ->where('payroll_month', request()->month ?? now()->format('Y-m'))
                    ->first(),
            ]
        ]);
    }

    /**
     * Generate a real-time preview of the payroll calculation
     */
    public function previewBreakdown(Request $request)
    {
        try {
            $data = $this->calculatePayrollData($request->all());
            return response()->json([
                'success' => true,
                'data' => $data
            ]);
        } catch (\Exception $e) {
            Log::error('Payroll Preview Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Calculation failed: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Calculate and store the final payroll record
     */
    public function calculate(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'month' => 'required|date_format:Y-m',
            'present_days' => 'required|numeric|min:0|max:31',
            'save_status' => 'required|in:draft,paid'
        ]);

        // Async processing via queue
        $inputs = $request->all();
        $employeeId = (int) $request->employee_id;
        $month = (string) $request->month;
        $status = (string) $request->save_status; // draft/paid

        \App\Jobs\ProcessSinglePayrollJob::dispatch($employeeId, $month, $inputs, $status);

        return redirect()->route('payroll.history')
            ->with('success', 'Payroll queued for background processing. You can check history shortly.');
    }

    /**
     * Core business logic for payroll calculation
     */
    private function calculatePayrollData(array $input, ?Employee $employee = null)
    {
        if (!$employee) {
            $employee = Employee::with(['salaryStructure', 'company'])->findOrFail($input['employee_id']);
        }
        $company = $employee->company;

        $payrollMonth = $input['payroll_month'] ?? ($input['month'] ?? now()->format('Y-m'));

        // Get values from input or from employee's saved data
        $basicSalary = (float) ($input['basic_salary'] ?? $employee->salaryStructure?->basic_salary ?? 0);
        $totalMonthly = $basicSalary;

        // Add allowances if any
        $totalMonthly += (float) ($input['housing_allowance'] ?? $employee->salaryStructure?->housing_allowance ?? 0);
        $totalMonthly += (float) ($input['transport_allowance'] ?? $employee->salaryStructure?->transport_allowance ?? 0);
        $totalMonthly += (float) ($input['medical_allowance'] ?? $employee->salaryStructure?->medical_allowance ?? 0);
        $totalMonthly += (float) ($input['other_allowance'] ?? $employee->salaryStructure?->other_allowance ?? 0);

        // Working days and attendance (dynamic from company if input empty)
        $workingDaysInput = $input['working_days'] ?? null;
        $workingDays = (int) (
            ($workingDaysInput !== null && $workingDaysInput !== '')
            ? $workingDaysInput
            : ($company?->working_days_per_month ?? 30)
        );

        // Ensure present_days is always numeric (UI validates max 31)
        $presentDays = (float) ($input['present_days'] ?? 0);
        if ($presentDays < 0) {
            $presentDays = 0;
        }
        if ($workingDays > 0 && $presentDays > $workingDays) {
            $presentDays = (float) $workingDays;
        }


        // Earned Basic Pay must scale only from basic salary (not total monthly/allowances)
        // so that it matches PayrollService's attendanceRatio logic.
        $dailyRate = $workingDays > 0 ? ($basicSalary / $workingDays) : 0;
        $daysWorkedAmount = $dailyRate * $presentDays;

        // Overtime calculation (dynamic from company rate if not provided)
        $overtimeHours = (float) ($input['overtime_hours'] ?? 0);
        if ($overtimeHours < 0) {
            $overtimeHours = 0;
        }


        // Overtime rate priority: salary structure -> company default -> 1.5
        $companyOvertimeRate = (float) (
            $employee->salaryStructure?->overtime_rate_per_hour
            ?? $company?->overtime_rate
            ?? 1.5
        );
        $hourlyRate = $dailyRate > 0 ? ($dailyRate / 8) : 0;

        $overtimeAmount = $overtimeHours * $companyOvertimeRate;

        $grossSalary = $daysWorkedAmount + $overtimeAmount;

        // Deductions - food/insurance from salary structure (or UI override)
        $foodDeduction = (float) ($input['food_deduction'] ?? $employee->salaryStructure?->food_deduction ?? 0);

        $visaDeduction = array_key_exists('visa_deduction', $input) && $input['visa_deduction'] !== null && $input['visa_deduction'] !== ''
            ? (float) $input['visa_deduction']
            : $this->calculateVisaInstallmentDeduction($employee, $payrollMonth);

        $insuranceDeduction = array_key_exists('insurance_deduction', $input) && $input['insurance_deduction'] !== null && $input['insurance_deduction'] !== ''
            ? (float) $input['insurance_deduction']
            : (float) ($employee->salaryStructure?->insurance_deduction ?? 0);

        // Advance should go to others (as you requested) so we do NOT treat salary_structure advance_payment as advance_deduction here.
        // We compute installment-based advance, then add into other_deduction.
        $advanceDeduction = array_key_exists('advance_deduction', $input) && $input['advance_deduction'] !== null && $input['advance_deduction'] !== ''
            ? (float) $input['advance_deduction']
            : $this->calculateAdvanceDeduction($employee, $payrollMonth);

        // other_deduction: UI override se aayega, warna employee custom_fields['Other Deductions'] se
        $customFields = $employee->custom_fields ?? [];
        if (is_string($customFields)) {
            $customFields = json_decode($customFields, true) ?? [];
        }

        $otherDeduction = array_key_exists('other_deduction', $input) && $input['other_deduction'] !== null && $input['other_deduction'] !== ''
            ? (float) $input['other_deduction']
            : (float) ($customFields['Other Deductions'] ?? 0);

        // Clamp negative deductions to 0 (preview consistency)
        $foodDeduction = max(0.0, $foodDeduction);
        $visaDeduction = max(0.0, $visaDeduction);
        $insuranceDeduction = max(0.0, $insuranceDeduction);
        $advanceDeduction = max(0.0, $advanceDeduction);
        $otherDeduction = max(0.0, $otherDeduction);


        // Recalculate total deductions (advance alag category me, but total me include)
        $totalDeductions = $foodDeduction + $visaDeduction + $insuranceDeduction + $advanceDeduction + $otherDeduction;
        // Safety clamp
        $totalDeductions = max(0.0, $totalDeductions);

        $netSalary = $grossSalary - $totalDeductions;


        // WPS splitting (WPS First Salary is FIXED and must not be reduced by deductions)
        // Rule: if present_days is 0 => WPS First Salary = 0, otherwise show fixed amount.
        $wpsBaseFirst = (float) ($employee->salaryStructure?->wps_first_transfer_amount ?? 0);
        $wpsFirstTransfer = ((float) $presentDays <= 0)
            ? 0.0
            : (float) ($input['wps_first_transfer'] ?? $wpsBaseFirst);

        // Second transfer receives remainder of net salary after subtracting first transfer.
        $wpsSecondTransfer = max(0, $netSalary - $wpsFirstTransfer);


        // Extra Salary Logic (Balance Salary Negative Carry)
        // Store payroll-generated negative balance as carry-forward in `extra_salary_carry_forwards`.

        $prevMonth = \Carbon\Carbon::parse($payrollMonth)->subMonthNoOverflow()->format('Y-m');

        // Amount carried forward from previous cycle.
        // NOTE: for preview we must reliably show pending carry-forward.
        // Instead of relying strictly on computed $prevMonth (which can mismatch
        // due to payroll_month variations), we fetch all active carry rows.
        $extraSalaryLastMonth = (float) (
            \App\Models\ExtraSalaryCarryForward::where('employee_id', $employee->id)
                ->where('status', 'active')
                ->sum('carry_amount')
        );

        // Carry Forward Salary (WPS Overpayment Recovery)
        // Net Salary is derived by subtracting regular deductions.
        // Then we treat carry-forward recovery as a *real* additional deduction.
        $carryForwardSalary = round($extraSalaryLastMonth, 2);
        $totalDeductionsWithCarryForward = round($totalDeductions + $carryForwardSalary, 2);
        $netSalaryAfterRecovery = round($grossSalary - $totalDeductionsWithCarryForward, 2);
        $wpsSecondTransferAfterRecovery = round($netSalaryAfterRecovery - $wpsFirstTransfer, 2);

        // If WPS First Transfer is more than Net Salary (before recovery), the difference is carried forward.
        $extraSalaryPaidAfterRecovery = 0.0;
        $extraSalaryPaidAfterRecovery = round(max(0, $wpsFirstTransfer - $netSalary), 2);

            // Keep negative value logic for display (balance_salary)

            // Persisted columns for UI/exports
            // - extra_salary_last_month: amount recovered/applied from last month carry
            // - extra_salary_paid: newly generated carry for next month
            // Note: we are already returning these keys.

        return [
            'employee_id' => $employee->id,
            'company_id' => $company?->id,
            'currency_symbol' => $company?->currency_symbol ?? 'AED',
            'basic_salary' => $basicSalary,
            'total_monthly' => $totalMonthly,
            'working_days' => $workingDays,
            'present_days' => $presentDays,
            'daily_rate' => $totalMonthly / 30,
            'days_worked_amount' => $daysWorkedAmount,
            'overtime_hours' => $overtimeHours,
            'overtime_rate' => $companyOvertimeRate,
            'overtime_amount' => $overtimeAmount,
            'gross_salary' => $grossSalary,
            'food_deduction' => $foodDeduction,
            'visa_deduction' => $visaDeduction,
            'insurance_deduction' => $insuranceDeduction,

            // advance deduction (month-wise)
            'advance_deduction' => $advanceDeduction,
            'other_deduction' => $otherDeduction,

            'carry_forward_salary' => $carryForwardSalary,
            'total_deductions' => $totalDeductionsWithCarryForward,
            'net_salary' => $netSalaryAfterRecovery,

            'wps_first_transfer' => $wpsFirstTransfer,
            'wps_second_transfer' => $wpsSecondTransferAfterRecovery,

            'extra_salary_paid' => $extraSalaryPaidAfterRecovery,
            'balance_salary' => $wpsSecondTransferAfterRecovery,
        ];


    }

    /**
     * Calculate visa installment deduction for a month.
     * Visa is stored as AdvancePayment rows with reason containing 'Visa Charges (Installments)'.
     */
    private function calculateAdvanceDeduction(Employee $employee, string $month): float
    {
        // Advance installments are stored in AdvancePayment rows (not visa-specific).
        // Deduction is applied month-wise; avoid double deduction by checking AdvanceRecovery.
        if (!method_exists($employee, 'activeAdvances')) {
            return 0.0;
        }

        $total = 0.0;

        foreach ($employee->activeAdvances as $advance) {
            // Visa-installment advances should NOT be deducted here (handled separately)
            if (is_string($advance->reason) && str_contains($advance->reason, 'Visa Charges (Installments)')) {
                continue;
            }

            $alreadyRecovered = \App\Models\AdvanceRecovery::where('advance_payment_id', $advance->id)
                ->where('recovery_month', $month)
                ->exists();

            if ($alreadyRecovered) {
                continue;
            }

            $deductible = min((float) $advance->installment_amount, (float) $advance->pending_amount);
            $total += $deductible;
        }

        return round($total, 2);
    }

    private function calculateVisaInstallmentDeduction(Employee $employee, string $month): float
    {
        // Visa is stored as AdvancePayment rows with reason containing 'Visa Charges (Installments)'.
        // Installment is deducted monthly using AdvanceRecovery.

        // Ensure activeAdvances relationship is available.
        if (!method_exists($employee, 'activeAdvances')) {
            return 0.0;
        }

        $total = 0.0;

        foreach ($employee->activeAdvances as $advance) {
            if (!is_string($advance->reason) || !str_contains($advance->reason, 'Visa Charges (Installments)')) {
                continue;
            }

            $alreadyRecovered = \App\Models\AdvanceRecovery::where('advance_payment_id', $advance->id)
                ->where('recovery_month', $month)
                ->exists();

            if ($alreadyRecovered) {
                continue;
            }

            $deductible = min((float) $advance->installment_amount, (float) $advance->pending_amount);
            $total += $deductible;
        }

        return round($total, 2);
    }

    /**
     * Salary slip view for a given payroll record.
     */
    public function salarySlip(int $record)
    {
        $payrollRecord = PayrollRecord::with([
            'employee' => function ($q) {
                $q->with(['company', 'department', 'designation']);
            }
        ])->findOrFail($record);

        $company = $payrollRecord->employee?->company;

        return view('payroll.salary-slip', [
            'record' => $payrollRecord,
            'company' => $company,
        ]);
    }

    /**
     * Toggle/update payroll record status from payroll/history page
     */
    public function updateStatus(Request $request, $recordId)
    {
        $request->validate([
            'status' => 'required|string|in:paid,processed,draft,approved',
        ]);

        $payrollRecord = PayrollRecord::query()->findOrFail($recordId);

        $newStatus = $request->input('status');
        $payrollRecord->status = $newStatus;

        // Mark processed_at when transitioning to a paid/processed state
        if (in_array($newStatus, ['paid', 'processed'], true)) {
            $payrollRecord->processed_at = $payrollRecord->processed_at ?? now();
        }

        $payrollRecord->save();

        // Return JSON so AJAX on payroll/history works.
        return response()->json([
            'success' => true,
            'message' => 'Payroll status updated successfully.'
        ]);
    }


    /**
     * Delete payroll record (AJAX)
     */
    public function destroy(int $recordId)
    {
        $payrollRecord = PayrollRecord::query()->findOrFail($recordId);

        // If you implement soft deletes later, replace delete() with forceDelete()/delete() accordingly.
        $payrollRecord->delete();

        return response()->json([
            'success' => true,
            'message' => 'Payroll record deleted successfully.'
        ]);
    }
}
