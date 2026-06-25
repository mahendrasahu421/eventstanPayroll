<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\PayrollRecord;
use App\Models\AdvancePayment;
use App\Models\AdvanceRecovery;
use App\Models\ExtraSalaryCarryForward;
use App\Models\ExtraSalaryCarryForwardRecovery;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PayrollService
{
    /**
     * Return carry rows and the outstanding balance available before this payroll month.
     * Recoveries already recorded for the same month are excluded so recalculation is idempotent.
     */
    private function carryForwardSnapshot(Employee $employee, string $month, bool $lock = false): array
    {
        $query = ExtraSalaryCarryForward::query()
            ->where('employee_id', $employee->id)
            ->where('source_payroll_month', '<', $month)
            ->with([
                'recoveries' => fn($recoveryQuery) => $recoveryQuery
                    ->where('payroll_month', '!=', $month),
            ])
            ->orderBy('source_payroll_month')
            ->orderBy('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        $rows = $query->get()->map(function (ExtraSalaryCarryForward $carry) {
            $recoveredBeforeMonth = round((float) $carry->recoveries->sum('amount'), 2);
            $outstanding = round(max(0, (float) $carry->carry_amount - $recoveredBeforeMonth), 2);

            return [
                'model' => $carry,
                'outstanding' => $outstanding,
            ];
        })->filter(fn(array $row) => $row['outstanding'] > 0)->values();

        return [
            'rows' => $rows,
            'outstanding' => round((float) $rows->sum('outstanding'), 2),
        ];
    }

    private function applyCarryForwardRecoveries(
        array $snapshot,
        float $recoveryAmount,
        PayrollRecord $payrollRecord,
        string $month
    ): void {
        $carryIds = $snapshot['rows']
            ->map(fn(array $row) => $row['model']->id)
            ->all();

        if ($carryIds !== []) {
            ExtraSalaryCarryForwardRecovery::whereIn('extra_salary_carry_forward_id', $carryIds)
                ->where('payroll_month', $month)
                ->delete();
        }

        $remaining = round(max(0, $recoveryAmount), 2);

        foreach ($snapshot['rows'] as $row) {
            /** @var ExtraSalaryCarryForward $carry */
            $carry = $row['model'];
            $applied = round(min($remaining, (float) $row['outstanding']), 2);

            if ($applied > 0) {
                ExtraSalaryCarryForwardRecovery::create([
                    'extra_salary_carry_forward_id' => $carry->id,
                    'payroll_record_id' => $payrollRecord->id,
                    'payroll_month' => $month,
                    'amount' => $applied,
                ]);
                $remaining = round($remaining - $applied, 2);
            }

            $totalRecovered = round((float) $carry->recoveries()->sum('amount'), 2);
            $fullyRecovered = $totalRecovered >= round((float) $carry->carry_amount, 2);

            $carry->update([
                'recovery_payroll_month' => $applied > 0 ? $month : $carry->recovery_payroll_month,
                'recovered_amount' => min($totalRecovered, (float) $carry->carry_amount),
                'status' => $fullyRecovered ? 'recovered' : 'active',
            ]);
        }
    }

    private function storeGeneratedCarryForward(
        Employee $employee,
        string $month,
        float $amount
    ): void {
        $carry = ExtraSalaryCarryForward::firstOrNew([
            'employee_id' => $employee->id,
            'source_payroll_month' => $month,
        ]);

        $carry->fill([
            'carry_amount' => round(max(0, $amount), 2),
            'status' => $amount > 0 ? 'active' : 'recovered',
            'created_by' => $carry->exists ? $carry->created_by : auth()->id(),
        ]);
        $carry->save();
    }

    public function updateWpsFirstSalary(PayrollRecord $record, float $wpsFirstSalary): PayrollRecord
    {
        return DB::transaction(function () use ($record, $wpsFirstSalary) {
            $lockedRecord = PayrollRecord::query()
                ->lockForUpdate()
                ->findOrFail($record->id);

            $hasLaterPayroll = PayrollRecord::query()
                ->where('employee_id', $lockedRecord->employee_id)
                ->where('payroll_month', '>', $lockedRecord->payroll_month)
                ->exists();

            if ($hasLaterPayroll) {
                throw new \DomainException(
                    'A later payroll exists for this employee. Update the latest payroll month first.'
                );
            }

            $wpsFirstSalary = round(max(0, $wpsFirstSalary), 2);
            $netSalary = round(max(0, (float) $lockedRecord->net_salary), 2);
            $balanceSalary = round($netSalary - $wpsFirstSalary, 2);
            $wpsSecondSalary = round(max(0, $balanceSalary), 2);
            $newOutstanding = round(abs(min(0, $balanceSalary)), 2);

            $carry = ExtraSalaryCarryForward::query()
                ->where('employee_id', $lockedRecord->employee_id)
                ->where('source_payroll_month', $lockedRecord->payroll_month)
                ->lockForUpdate()
                ->first();

            if ($carry && $carry->recoveries()->exists()) {
                throw new \DomainException(
                    'This WPS salary cannot be changed because its outstanding has already been recovered.'
                );
            }

            $lockedRecord->update([
                'wps_first_transfer' => $wpsFirstSalary,
                'wps_second_transfer' => $wpsSecondSalary,
                'carry_forward_salary' => $newOutstanding,
                'extra_salary_paid' => $newOutstanding,
            ]);

            if ($newOutstanding > 0) {
                ExtraSalaryCarryForward::updateOrCreate(
                    [
                        'employee_id' => $lockedRecord->employee_id,
                        'source_payroll_month' => $lockedRecord->payroll_month,
                    ],
                    [
                        'carry_amount' => $newOutstanding,
                        'recovered_amount' => 0,
                        'recovery_payroll_month' => null,
                        'status' => 'active',
                        'created_by' => $carry?->created_by ?? auth()->id(),
                    ]
                );
            } elseif ($carry) {
                $carry->update([
                    'carry_amount' => 0,
                    'recovered_amount' => 0,
                    'recovery_payroll_month' => null,
                    'status' => 'recovered',
                ]);
            }

            return $lockedRecord->fresh();
        });
    }

    /**
     * Resolve working days from the employee's assigned Company (Company Master).
     *
     * This is intentionally company-specific (not global settings), because
     * bulk Excel import must calculate payroll using per-company working days.
     */
    private function resolveWorkingDaysFromCompany(?Employee $employee): int
    {
        $companyDays = (int) ($employee?->company?->working_days_per_month ?? 0);

        if ($companyDays > 0) {
            return min(31, max(1, $companyDays));
        }

        // Fallback (keeps legacy behavior when company is missing/invalid)
        return 30;
    }


    /**
     * Calculate payroll for a custom date range.
     */
    public function calculateDateRangeBreakdown(Employee $employee, Carbon $startDate, Carbon $endDate, array $inputs = []): array
    {
        if ($endDate->lt($startDate)) {
            throw new \InvalidArgumentException('End date must be on or after start date.');
        }

        $salary = $employee->salaryStructure;

        if (!$salary) {
            throw new \Exception("No active salary structure for employee: {$employee->full_name}");
        }

        $rangeDays = $startDate->diffInDays($endDate) + 1;
        $workingDays = $this->resolveWorkingDaysFromCompany($employee);
        $presentDays = isset($inputs['present_days']) && $inputs['present_days'] !== null
            ? (float) $inputs['present_days']
            : (float) min($rangeDays, $workingDays);
        $leaveDays = isset($inputs['leave_days']) && $inputs['leave_days'] !== null
            ? (float) $inputs['leave_days']
            : max(0, $rangeDays - $presentDays);
        $overtimeHrs = (float) ($inputs['overtime_hours'] ?? 0);
        $attendanceRatio = $workingDays > 0 ? min(1, $presentDays / $workingDays) : 1;

        $basicSalary = round($salary->basic_salary * $attendanceRatio, 2);
        $housingAllowance = round($salary->housing_allowance * $attendanceRatio, 2);
        $transportAllowance = round($salary->transport_allowance * $attendanceRatio, 2);
        $medicalAllowance = round($salary->medical_allowance * $attendanceRatio, 2);
        $otherAllowance = round($salary->other_allowance * $attendanceRatio, 2);
        $overtimeAmount = round($overtimeHrs * $salary->overtime_rate_per_hour, 2);

        $grossSalary = $basicSalary + $housingAllowance + $transportAllowance + $medicalAllowance + $otherAllowance + $overtimeAmount;

        $foodDeduction = array_key_exists('food_deduction', $inputs) && $inputs['food_deduction'] !== null
            ? (float) $inputs['food_deduction']
            : round((float) $salary->food_deduction * $attendanceRatio, 2);

        $visaDeduction = array_key_exists('visa_deduction', $inputs) && $inputs['visa_deduction'] !== null
            ? (float) $inputs['visa_deduction']
            : $this->calculateVisaInstallmentDeduction($employee, $startDate->format('Y-m'));

        $insuranceDeduction = array_key_exists('insurance_deduction', $inputs) && $inputs['insurance_deduction'] !== null
            ? (float) $inputs['insurance_deduction']
            : round((float) $salary->insurance_deduction * $attendanceRatio, 2);

        $otherDeduction = array_key_exists('other_deduction', $inputs) && $inputs['other_deduction'] !== null
            ? (float) $inputs['other_deduction']
            : round((float) ($salary->other_deduction ?? 0) * $attendanceRatio, 2);

        $advanceDeduction = array_key_exists('advance_deduction', $inputs) && $inputs['advance_deduction'] !== null
            ? (float) $inputs['advance_deduction']
            : $this->calculateAdvanceDeduction($employee, $startDate->format('Y-m'));

        $totalDeductions = $foodDeduction + $visaDeduction + $insuranceDeduction + $advanceDeduction + $otherDeduction;
        $netSalary = max(0, $grossSalary - $totalDeductions);

        $wpsFirstInput = $inputs['wps_first_transfer'] ?? null;
        $wpsBaseFirst = $salary->wps_first_transfer_amount ?: 0;
        // WPS First Salary is FIXED and must not be reduced by deductions.
        // Rule: if present_days is 0 => WPS First Salary = 0.
        if ((float) $presentDays <= 0) {
            $wpsFirstTransfer = 0.0;
        } else {
            $wpsFirstTransfer = $wpsFirstInput !== null
                ? (float) $wpsFirstInput
                : (float) $wpsBaseFirst;
        }

        // Second transfer receives the remainder of net salary after subtracting first transfer.
        $wpsSecondTransfer = max(0, $netSalary - $wpsFirstTransfer);


        $incrementAmount = $housingAllowance + $transportAllowance + $medicalAllowance + $otherAllowance;
        $totalMonthly = $basicSalary + $incrementAmount;
        $dailyRate = $workingDays > 0 ? round($totalMonthly / $workingDays, 2) : 0;

        return [
            'working_days' => $workingDays,
            'present_days' => $presentDays,
            'leave_days' => $leaveDays,
            'overtime_hours' => $overtimeHrs,
            'basic_salary' => $basicSalary,
            'increment_amount' => $incrementAmount,
            'total_monthly' => $totalMonthly,
            'daily_rate' => $dailyRate,
            'overtime_rate_per_hour' => (float) ($salary->overtime_rate_per_hour ?? 0),
            'housing_allowance' => $housingAllowance,
            'transport_allowance' => $transportAllowance,
            'medical_allowance' => $medicalAllowance,
            'other_allowance' => $otherAllowance,
            'overtime_amount' => $overtimeAmount,
            'gross_salary' => $grossSalary,
            'food_deduction' => $foodDeduction,
            'visa_deduction' => $visaDeduction,
            'insurance_deduction' => $insuranceDeduction,
            'advance_deduction' => $advanceDeduction,
            'other_deduction' => $otherDeduction,
            'total_deductions' => $totalDeductions,
            'net_salary' => $netSalary,
            'wps_first_transfer' => $wpsFirstTransfer,
            'wps_second_transfer' => $wpsSecondTransfer,
            'extra_salary_last_month' => 0,
            'extra_salary_paid' => 0,
            'range_start' => $startDate->toDateString(),
            'range_end' => $endDate->toDateString(),
        ];
    }

    /**
     * Preview breakdown for payroll (no DB writes).
     */
    public function calculateBreakdownPreview(Employee $employee, string $month, array $inputs = []): array
    {

        // Normalize incoming numeric inputs (same keys as processEmployee)
        foreach ([
            'working_days',
            'present_days',
            'leave_days',
            'overtime_hours',
            'food_deduction',
            'visa_deduction',
            'insurance_deduction',
            'advance_deduction',
            'carry_forward_recovery',
            'other_deduction',
            'wps_first_transfer',
        ] as $key) {
            if (array_key_exists($key, $inputs) && $inputs[$key] !== null) {
                $inputs[$key] = is_numeric($inputs[$key]) ? (float) $inputs[$key] : $inputs[$key];
            }
        }

        $salary = $employee->salaryStructure;

        if (!$salary) {
            throw new \Exception("No active salary structure for employee: {$employee->full_name}");
        }

        $workingDays = $this->resolveWorkingDaysFromCompany($employee);
        $presentDays = isset($inputs['present_days']) && $inputs['present_days'] !== null
            ? (float) $inputs['present_days']
            : $workingDays;
        $leaveDays = isset($inputs['leave_days']) && $inputs['leave_days'] !== null
            ? (float) $inputs['leave_days']
            : max(0, $workingDays - $presentDays);
        $overtimeHrs = $inputs['overtime_hours'] ?? 0;

        $payablePresentDays = min(max(0, $presentDays), $workingDays);
        $attendanceRatio = $workingDays > 0 ? ($payablePresentDays / $workingDays) : 0;

        $basicPay = round((float) $salary->basic_salary, 2);
        $incrementAmount = round((float) ($salary->increment_value ?? 0), 2);
        $totalBasicPay = round($basicPay + $incrementAmount, 2);
        $earnedBasicPay = round($totalBasicPay * $attendanceRatio, 2);

        // Keep basic_salary as the employee's full basic pay for existing screens.
        $basicSalary = $basicPay;
        $housingAllowance = round($salary->housing_allowance * $attendanceRatio, 2);
        $transportAllowance = round($salary->transport_allowance * $attendanceRatio, 2);
        $medicalAllowance = round($salary->medical_allowance * $attendanceRatio, 2);
        $otherAllowance = round($salary->other_allowance * $attendanceRatio, 2);

        $workingAttendanceRatio = $attendanceRatio;
        $overtimeRatePerHour = round((float) ($salary->overtime_rate_per_hour ?? 0), 2);

        // Overtime rate is maintained in salary_structures.
        $fullMonthlySalary = $totalBasicPay
            + (float) $salary->housing_allowance
            + (float) $salary->transport_allowance
            + (float) $salary->medical_allowance
            + (float) $salary->other_allowance;
        $dailyRate = $workingDays > 0 ? round($fullMonthlySalary / $workingDays, 2) : 0;
        $overtimeAmount = round($overtimeHrs * $overtimeRatePerHour, 2);

        $grossSalary = $earnedBasicPay + $housingAllowance + $transportAllowance
            + $medicalAllowance + $otherAllowance + $overtimeAmount;

        $otherDeductionInput = $inputs['other_deduction'] ?? null;

        // Fixed salary deductions always come from salary_structures.
        $foodDeduction = round((float) ($salary->food_deduction ?? 0), 2);
        $visaDeduction = round((float) ($salary->visa_deduction ?? 0), 2);
        $insuranceDeduction = round((float) ($salary->insurance_deduction ?? 0), 2);

        $otherDeductionValue = $otherDeductionInput !== null
            ? (float) $otherDeductionInput
            : round((float) ($salary->other_deduction ?? 0) * $workingAttendanceRatio, 2);

        $advanceDeductionInput = $inputs['advance_deduction'] ?? null;

        $advanceDeduction = $advanceDeductionInput !== null
            ? (float) $advanceDeductionInput
            : $this->calculateAdvanceDeduction($employee, $month);

        $totalDeductions = $foodDeduction + $visaDeduction + $insuranceDeduction
            + $advanceDeduction + $otherDeductionValue;

        $netSalary = max(0, $grossSalary - $totalDeductions);

        $wpsFirstInput = $inputs['wps_first_transfer'] ?? null;
        $wpsBaseFirst = (float) ($salary->wps_first_transfer_amount ?? 0);

        // WPS First Salary can be overridden for an individual payroll.
        // Rule: if present_days is 0 => WPS First Salary = 0.
        if ((float) $presentDays <= 0) {
            $wpsFirstTransfer = 0.0;
        } else {
            $wpsFirstTransfer = $wpsFirstInput !== null
                ? max(0, (float) $wpsFirstInput)
                : $wpsBaseFirst;
        }

        $allowanceAmount = $housingAllowance + $transportAllowance + $medicalAllowance + $otherAllowance;
        $totalMonthly = round($totalBasicPay + (float) $salary->housing_allowance
            + (float) $salary->transport_allowance
            + (float) $salary->medical_allowance
            + (float) $salary->other_allowance, 2);

        $carrySnapshot = $this->carryForwardSnapshot($employee, $month);
        $openingCarryForward = $carrySnapshot['outstanding'];
        $maximumCarryForwardRecovery = min($openingCarryForward, $netSalary);
        $carryForwardRecoveryInput = $inputs['carry_forward_recovery'] ?? null;
        $carryForwardRecovery = $carryForwardRecoveryInput !== null
            ? round(min(max(0, (float) $carryForwardRecoveryInput), $maximumCarryForwardRecovery), 2)
            : round($maximumCarryForwardRecovery, 2);
        $remainingCarryForward = round($openingCarryForward - $carryForwardRecovery, 2);

        $netSalaryAfterRecovery = round($netSalary - $carryForwardRecovery, 2);
        $balanceSalary = round($netSalaryAfterRecovery - $wpsFirstTransfer, 2);
        $wpsSecondTransferPayable = round(max(0, $balanceSalary), 2);
        // A negative balance means the employee received extra through WPS.
        // Store that exact negative magnitude as the next payroll's outstanding.
        $extraSalaryPaidAfterRecovery = round(abs(min(0, $balanceSalary)), 2);
        $closingOutstandingSalary = round(
            $remainingCarryForward + $extraSalaryPaidAfterRecovery,
            2
        );

        return [
            'working_days' => $workingDays,
            'present_days' => $presentDays,
            'leave_days' => $leaveDays,
            'overtime_hours' => $overtimeHrs,

            'basic_salary' => $basicSalary,
            'increment_amount' => $incrementAmount,
            'total_basic_pay' => $totalBasicPay,
            'days_worked_amount' => $earnedBasicPay,
            'total_monthly' => $totalMonthly,
            'daily_rate' => $dailyRate,
            'overtime_rate' => $overtimeRatePerHour,
            'overtime_rate_per_hour' => $overtimeRatePerHour,

            'housing_allowance' => $housingAllowance,
            'transport_allowance' => $transportAllowance,
            'medical_allowance' => $medicalAllowance,
            'other_allowance' => $otherAllowance,
            'allowance_amount' => $allowanceAmount,
            'overtime_amount' => $overtimeAmount,

            'gross_salary' => $grossSalary,

            'food_deduction' => $foodDeduction,
            'visa_deduction' => $visaDeduction,
            'insurance_deduction' => $insuranceDeduction,
            'advance_deduction' => $advanceDeduction,
            'other_deduction' => $otherDeductionValue,

            // Current negative Balance Salary converted into a positive outstanding.
            'carry_forward_salary' => $extraSalaryPaidAfterRecovery,
            'carry_forward_recovery' => $carryForwardRecovery,
            'total_deductions' => round($totalDeductions + $carryForwardRecovery, 2),
            'net_salary_before_carry_forward' => round($netSalary, 2),
            'net_salary' => $netSalaryAfterRecovery,

            'wps_first_transfer' => $wpsFirstTransfer,
            // Raw balance is intentionally allowed to be negative in previews.
            'wps_second_transfer' => $balanceSalary,
            'wps_second_transfer_payable' => $wpsSecondTransferPayable,
            'balance_salary' => $balanceSalary,

            'opening_carry_forward_salary' => $openingCarryForward,
            'remaining_carry_forward_salary' => $remainingCarryForward,
            'closing_outstanding_salary' => $closingOutstandingSalary,
            'extra_salary_last_month' => $carryForwardRecovery,
            'extra_salary_paid' => $extraSalaryPaidAfterRecovery,

        ];
    }

    /**
     * Process payroll for a single employee for a given month.
     */
    public function processEmployee(Employee $employee, string $month, array $inputs = []): PayrollRecord
    {
        return $this->processEmployeeFromSalaryStructure($employee, $month, $inputs);

        // Legacy implementation retained below temporarily for backward reference.
        return DB::transaction(function () use ($employee, $month, $inputs) {
            $status = $inputs['status'] ?? 'processed';


            // Normalize incoming numeric inputs
            foreach ([
                'working_days',
                'present_days',
                'leave_days',
                'overtime_hours',
                'food_deduction',
                'visa_deduction',
                'insurance_deduction',
                'advance_deduction',
                'other_deduction',
                'wps_first_transfer',
            ] as $key) {
                if (array_key_exists($key, $inputs) && $inputs[$key] !== null) {
                    $inputs[$key] = is_numeric($inputs[$key]) ? (float) $inputs[$key] : $inputs[$key];
                }
            }

            // Hard clamp negatives to 0 to avoid negative payroll amounts.
            foreach ([
                'present_days',
                'leave_days',
                'overtime_hours',
                'food_deduction',
                'visa_deduction',
                'insurance_deduction',
                'advance_deduction',
                'other_deduction',
                'wps_first_transfer',
            ] as $key) {
                if (array_key_exists($key, $inputs) && is_numeric($inputs[$key]) && (float) $inputs[$key] < 0) {
                    $inputs[$key] = 0.0;
                }
            }



            $salary = $employee->salaryStructure;

            if (!$salary) {
                throw new \Exception("No active salary structure for employee: {$employee->full_name}");
            }

            // ── Attendance ────────────────────────────────────────────────────
            $workingDays = $this->resolveWorkingDaysFromCompany($employee);
            $presentDays = isset($inputs['present_days']) && $inputs['present_days'] !== null
                ? (float) $inputs['present_days']
                : $workingDays;

            $leaveDays = isset($inputs['leave_days']) && $inputs['leave_days'] !== null
                ? (float) $inputs['leave_days']
                : max(0, $workingDays - $presentDays);

            $overtimeHrs = $inputs['overtime_hours'] ?? 0;

            // Clamp again after calculations/derivation
            $presentDays = max(0.0, $presentDays);
            $leaveDays = max(0.0, $leaveDays);
            $overtimeHrs = max(0.0, (float) $overtimeHrs);


            // ── Per-day rate ──────────────────────────────────────────────────
            $dailyRate = $salary->gross_salary / $workingDays;

            // ── Earnings ──────────────────────────────────────────────────────
            $attendanceRatio = $workingDays > 0 ? ($presentDays / $workingDays) : 1;

            $basicSalary = round($salary->basic_salary * $attendanceRatio, 2);
            $housingAllowance = round($salary->housing_allowance * $attendanceRatio, 2);
            $transportAllowance = round($salary->transport_allowance * $attendanceRatio, 2);
            $medicalAllowance = round($salary->medical_allowance * $attendanceRatio, 2);
            $otherAllowance = round($salary->other_allowance * $attendanceRatio, 2);
            $overtimeAmount = round($overtimeHrs * $salary->overtime_rate_per_hour, 2);

            $grossSalary = $basicSalary + $housingAllowance + $transportAllowance
                + $medicalAllowance + $otherAllowance + $overtimeAmount;

            // ── Deductions ────────────────────────────────────────────────────
            // Scale deductions sourced from salary structure using attendanceRatio.
            // If user overrides deductions in UI, do NOT scale.
            $foodDeductionInput = $inputs['food_deduction'] ?? null;
            $visaDeductionInput = $inputs['visa_deduction'] ?? null;
            $insuranceDeductionInput = $inputs['insurance_deduction'] ?? null;
            $otherDeductionInput = $inputs['other_deduction'] ?? null;

            $foodDeduction = $foodDeductionInput !== null
                ? (float) $foodDeductionInput
                : round((float) $salary->food_deduction * $attendanceRatio, 2);

            $visaDeduction = $visaDeductionInput !== null
                ? (float) $visaDeductionInput
                : $this->calculateVisaInstallmentDeduction($employee, $month);


            $insuranceDeduction = $insuranceDeductionInput !== null
                ? (float) $insuranceDeductionInput
                : round((float) $salary->insurance_deduction * $attendanceRatio, 2);

            $otherDeductionValue = $otherDeductionInput !== null
                ? (float) $otherDeductionInput
                : round((float) ($salary->other_deduction ?? 0) * $attendanceRatio, 2);

            // Advance deduction (auto-calculated; not explicitly part of attendance scaling requirement)
            $advanceDeductionInput = $inputs['advance_deduction'] ?? null;
            $advanceDeduction = $advanceDeductionInput !== null
                ? (float) $advanceDeductionInput
                : $this->calculateAdvanceDeduction($employee, $month);

            $totalDeductions = $foodDeduction + $visaDeduction + $insuranceDeduction
                + $advanceDeduction + $otherDeductionValue;



            // ── Net & WPS ─────────────────────────────────────────────────────
            $netSalary = max(0, $grossSalary - $totalDeductions);

            $wpsFirstInput = $inputs['wps_first_transfer'] ?? null;
            $wpsBaseFirst = $salary->wps_first_transfer_amount ?: 0;

            // WPS First Salary is FIXED and must not be reduced by deductions.
            // Rule: if present_days is 0 => WPS First Salary = 0.
            if ((float) $presentDays <= 0) {
                $wpsFirstTransfer = 0.0;
            } else {
                $wpsFirstTransfer = $wpsFirstInput !== null
                    ? (float) $wpsFirstInput
                    : (float) $wpsBaseFirst;
            }

            // Second transfer receives the remainder of net salary after subtracting first transfer.
            // NOTE: Do not clamp here; we need the raw (can be negative) amount to determine carry-forward.
            $carrySnapshot = $this->carryForwardSnapshot($employee, $month, true);
            $openingCarryForward = $carrySnapshot['outstanding'];
            $carryForwardSalary = round(min($openingCarryForward, $netSalary), 2);
            $remainingCarryForward = round($openingCarryForward - $carryForwardSalary, 2);

            $totalDeductionsWithCarryForward = round($totalDeductions + $carryForwardSalary, 2);
            $netSalaryAfterRecovery = round($netSalary - $carryForwardSalary, 2);
            $wpsSecondTransferAfterRecovery = round(max(0, $netSalaryAfterRecovery - $wpsFirstTransfer), 2);
            $extraSalaryPaidAfterRecovery = round(max(0, $wpsFirstTransfer - $netSalaryAfterRecovery), 2);

            // Extra Salary Carry Forward (generated when balance would go negative)
            // Requirements:
            // - When balance becomes negative, store that magnitude as carry-forward amount.
            // - Next payroll automatically deducts/adjusts using last month carry.
            // - Maintain history/log per employee.


            // Carry to be applied from previous month (last month extra salary)
            $prevMonth = Carbon::parse($month)->subMonthNoOverflow()->format('Y-m');

            $extraSalaryLastMonth = (float) (
                \App\Models\ExtraSalaryCarryForward::where('employee_id', $employee->id)
                    ->where('source_payroll_month', $prevMonth)
                    ->where('status', 'active')
                    ->sum('carry_amount')
            );


            // Carry Forward Salary (WPS Overpayment Recovery)
            // Treat carry-forward recovery as a real deduction component.
            $carryForwardSalary = round($extraSalaryLastMonth, 2);
            $totalDeductionsWithCarryForward = round($totalDeductions + $carryForwardSalary, 2);

            $netSalaryAfterRecovery = round($grossSalary - $totalDeductionsWithCarryForward, 2);

            // Recompute second transfer after applying recovery.

            // Allow negative again (continued shortage) so we can carry forward further.
            $wpsSecondTransferAfterRecovery = round($netSalaryAfterRecovery - $wpsFirstTransfer, 2);

            // If WPS First Transfer is more than Net Salary (before recovery), the difference is carried forward.
            $extraSalaryPaidAfterRecovery = 0.0;
            $extraSalaryPaidAfterRecovery = round(max(0, $wpsFirstTransfer - $netSalary), 2);

            // ── Idempotent Extra Salary carry-forward recovery ───────────────
            // If this payroll_month was already processed for this employee,
            // do not re-mark previous carry rows / re-create duplicate active rows.
            $alreadyHandledExtraSalaryRecovery = PayrollRecord::where('employee_id', $employee->id)
                ->where('payroll_month', $month)
                ->whereIn('status', ['paid', 'processed', 'approved'])
                ->whereNotNull('processed_at')
                ->exists();

            // Mark previous month carry rows as recovered (exactly once).
            if (!$alreadyHandledExtraSalaryRecovery && $extraSalaryLastMonth > 0) {
                \App\Models\ExtraSalaryCarryForward::where('employee_id', $employee->id)
                    ->where('source_payroll_month', $prevMonth)
                    ->where('status', 'active')
                    ->update([
                        'recovery_payroll_month' => $month,
                        'recovered_amount' => DB::raw('carry_amount'),
                        'status' => 'recovered',
                    ]);
            }

            // Create/update the active carry for next cycle.
            if ($extraSalaryPaidAfterRecovery > 0) {
                \App\Models\ExtraSalaryCarryForward::updateOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'source_payroll_month' => $month,
                    ],
                    [
                        'carry_amount' => $extraSalaryPaidAfterRecovery,
                        'status' => 'active',
                        'created_by' => auth()->id(),
                    ]
                );
            }


            // ── Save / update record ──────────────────────────────────────────
            $record = PayrollRecord::updateOrCreate(

                ['employee_id' => $employee->id, 'payroll_month' => $month],
                [
                    'working_days' => $workingDays,
                    'present_days' => $presentDays,
                    'leave_days' => $leaveDays,
                    'overtime_hours' => $overtimeHrs,
                    'basic_salary' => $basicSalary,
                    'housing_allowance' => $housingAllowance,
                    'transport_allowance' => $transportAllowance,
                    'medical_allowance' => $medicalAllowance,
                    'other_allowance' => $otherAllowance,
                    'overtime_amount' => $overtimeAmount,
                    'gross_salary' => $grossSalary,
                    'food_deduction' => $foodDeduction,
                    'visa_deduction' => $visaDeduction,
                    'insurance_deduction' => $insuranceDeduction,
                    'advance_deduction' => $advanceDeduction,
                    'other_deduction' => $otherDeductionValue,

                    'carry_forward_salary' => round($extraSalaryLastMonth, 2),
                    'total_deductions' => round($totalDeductions + round($extraSalaryLastMonth, 2), 2),
                    'net_salary' => round($netSalaryAfterRecovery, 2),
                    'wps_first_transfer' => $wpsFirstTransfer,
                    'wps_second_transfer' => max(0, $wpsSecondTransferAfterRecovery),

                    'status' => $status,
                    'processed_by' => $status === 'processed' ? auth()->id() : null,
                    'processed_at' => $status === 'processed' ? now() : null,

                ]
            );

            // ── Record advance recovery (idempotent per advance+month) ─────────
            // Always record when payroll is being finalized/paid.
            // (Idempotency in recordAdvanceRecovery prevents duplicates on re-runs.)
            if ($advanceDeduction > 0 && $status === 'paid') {
                $this->recordAdvanceRecovery($employee, $record, $advanceDeduction, $month);
            }




            return $record;
        });
    }

    private function processEmployeeFromSalaryStructure(
        Employee $employee,
        string $month,
        array $inputs
    ): PayrollRecord {
        return DB::transaction(function () use ($employee, $month, $inputs) {
            $status = (string) ($inputs['status'] ?? 'processed');
            $calculation = $this->calculateBreakdownPreview($employee, $month, $inputs);

            // Lock balances before final recovery and recompute carry values inside the transaction.
            $carrySnapshot = $this->carryForwardSnapshot($employee, $month, true);
            $openingCarryForward = (float) $carrySnapshot['outstanding'];
            $netBeforeCarry = (float) ($calculation['net_salary_before_carry_forward'] ?? 0);
            $maximumCarryRecovery = min($openingCarryForward, $netBeforeCarry);
            $carryRecoveryInput = $inputs['carry_forward_recovery'] ?? null;
            $carryRecovery = $carryRecoveryInput !== null
                ? round(min(max(0, (float) $carryRecoveryInput), $maximumCarryRecovery), 2)
                : round($maximumCarryRecovery, 2);
            $finalNetSalary = round(max(0, $netBeforeCarry - $carryRecovery), 2);
            $wpsFirstTransfer = (float) ($calculation['wps_first_transfer'] ?? 0);
            $balanceSalary = round($finalNetSalary - $wpsFirstTransfer, 2);
            $wpsSecondTransfer = round(max(0, $balanceSalary), 2);
            $newCarryForward = round(abs(min(0, $balanceSalary)), 2);

            $record = PayrollRecord::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'payroll_month' => $month,
                ],
                [
                    'working_days' => $calculation['working_days'],
                    'present_days' => $calculation['present_days'],
                    'leave_days' => $calculation['leave_days'],
                    'overtime_hours' => $calculation['overtime_hours'],
                    'basic_salary' => $calculation['days_worked_amount'],
                    'housing_allowance' => $calculation['housing_allowance'],
                    'transport_allowance' => $calculation['transport_allowance'],
                    'medical_allowance' => $calculation['medical_allowance'],
                    'other_allowance' => $calculation['other_allowance'],
                    'overtime_amount' => $calculation['overtime_amount'],
                    'gross_salary' => $calculation['gross_salary'],
                    'food_deduction' => $calculation['food_deduction'],
                    'visa_deduction' => $calculation['visa_deduction'],
                    'insurance_deduction' => $calculation['insurance_deduction'],
                    'advance_deduction' => $calculation['advance_deduction'],
                    'other_deduction' => $calculation['other_deduction'],
                    'carry_forward_salary' => $newCarryForward,
                    'total_deductions' => round(
                        (float) $calculation['food_deduction']
                        + (float) $calculation['visa_deduction']
                        + (float) $calculation['insurance_deduction']
                        + (float) $calculation['advance_deduction']
                        + (float) $calculation['other_deduction']
                        + $carryRecovery,
                        2
                    ),
                    'net_salary' => $finalNetSalary,
                    'wps_first_transfer' => $wpsFirstTransfer,
                    'wps_second_transfer' => $wpsSecondTransfer,
                    'extra_salary_last_month' => $carryRecovery,
                    'extra_salary_paid' => $newCarryForward,
                    'status' => $status,
                    'processed_by' => in_array($status, ['paid', 'processed'], true)
                        ? auth()->id()
                        : null,
                    'processed_at' => in_array($status, ['paid', 'processed'], true)
                        ? now()
                        : null,
                ]
            );

            if (in_array($status, ['paid', 'processed', 'approved'], true)) {
                $this->applyCarryForwardRecoveries(
                    $carrySnapshot,
                    $carryRecovery,
                    $record,
                    $month
                );
                $this->storeGeneratedCarryForward($employee, $month, $newCarryForward);
            }

            if ((float) $calculation['advance_deduction'] > 0 && $status === 'paid') {
                $this->recordAdvanceRecovery(
                    $employee,
                    $record,
                    (float) $calculation['advance_deduction'],
                    $month
                );
            }

            return $record;
        });
    }

    /**
     * Bulk payroll run for all active employees.
     */
    public function bulkProcess(string $month, array $excludeEmployeeIds = []): array
    {
        $results = ['success' => [], 'failed' => []];

        $employees = Employee::active()
            ->whereHas('salaryStructure')
            ->whereNotIn('id', $excludeEmployeeIds)
            ->get();

        foreach ($employees as $employee) {
            try {
                $record = $this->processEmployee($employee, $month);
                $results['success'][] = [
                    'employee' => $employee->full_name,
                    'employee_id' => $employee->id,
                    'net_salary' => $record->net_salary,
                ];
            } catch (\Throwable $e) {
                $results['failed'][] = [
                    'employee' => $employee->full_name,
                    'employee_id' => $employee->id,
                    'reason' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * Calculate how much advance should be deducted this month.
     */
    private function calculateAdvanceDeduction(Employee $employee, string $month): float
    {
        $total = 0;

        $activeAdvances = $employee->activeAdvances()
            ->where('pending_amount', '>', 0)
            ->get();

        foreach ($activeAdvances as $advance) {
            // Visa-installment advances should NOT be deducted here (handled separately as Visa Deduction)
            if (is_string($advance->reason) && str_contains($advance->reason, 'Visa Charges')) {
                continue;
            }

            $alreadyRecovered = AdvanceRecovery::where('advance_payment_id', $advance->id)
                ->where('recovery_month', $month)->exists();

            if ($alreadyRecovered)
                continue;

            $deductible = min($advance->installment_amount, $advance->pending_amount);
            $total += $deductible;
        }

        return round($total, 2);
    }

    /**
     * Record advance recovery entries and update advance status.
     */
    private function recordAdvanceRecovery(Employee $employee, PayrollRecord $record, float $amount, string $month): void
    {
        $remaining = $amount;

        $activeAdvances = $employee->activeAdvances()
            ->where('pending_amount', '>', 0)
            ->lockForUpdate()
            ->get();

        foreach ($activeAdvances as $advance) {
            if ($remaining <= 0)
                break;

            $deductible = min($advance->installment_amount, $advance->pending_amount, $remaining);
            if ($deductible <= 0)
                continue;

            // Idempotency: do not create duplicate recovery for same advance + month
            $alreadyRecovered = AdvanceRecovery::where('advance_payment_id', $advance->id)
                ->where('recovery_month', $month)
                ->exists();

            if ($alreadyRecovered) {
                continue;
            }

            AdvanceRecovery::create([
                'advance_payment_id' => $advance->id,
                'payroll_record_id' => $record->id,
                'amount' => $deductible,
                'recovery_month' => $month,
            ]);


            $advance->increment('paid_installments');
            $advance->increment('recovered_amount', $deductible);
            $advance->decrement('pending_amount', $deductible);

            if ($advance->fresh()->pending_amount <= 0) {
                $advance->update(['status' => 'fully_recovered']);
            }

            $remaining -= $deductible;
        }
    }

    /**
     * Calculate visa installment deduction for a month.
     * Visa is stored as AdvancePayment rows with reason containing 'Visa Charges (Installments)'.
     */
    private function calculateVisaInstallmentDeduction(Employee $employee, string $month): float
    {
        $total = 0.0;

        $activeAdvances = $employee->activeAdvances()
            ->where('pending_amount', '>', 0)
            ->get();

        foreach ($activeAdvances as $advance) {
            if (!is_string($advance->reason) || !str_contains($advance->reason, 'Visa Charges (Installments)')) {
                continue;
            }

            $alreadyRecovered = AdvanceRecovery::where('advance_payment_id', $advance->id)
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
     * Generate WPS export data for a given month.
     */
    public function generateWPSData(string $month): array
    {
        return PayrollRecord::with(['employee'])
            ->forMonth($month)
            ->whereIn('status', ['approved', 'paid'])
            ->get()
            ->map(fn($record) => [
                'employee_code' => $record->employee->employee_code,
                'name' => $record->employee->full_name,
                'wps_personal_number' => $record->employee->wps_personal_number,
                'bank_name' => $record->employee->bank_name,
                'iban' => $record->employee->iban,
                'first_transfer' => $record->wps_first_transfer,
                'second_transfer' => $record->wps_second_transfer,
                'net_salary' => $record->net_salary,
            ])
            ->toArray();
    }

    /**
     * Monthly payroll summary for reports.
     */
    public function getMonthlySummary(string $month): array
    {
        $records = PayrollRecord::forMonth($month)->get();

        return [
            'month' => $month,
            'total_employees' => $records->count(),
            'total_gross' => $records->sum('gross_salary'),
            'total_deductions' => $records->sum('total_deductions'),
            'total_net' => $records->sum('net_salary'),
            'total_advances' => $records->sum('advance_deduction'),
            'status_breakdown' => $records->groupBy('status')->map->count(),
        ];
    }
}
