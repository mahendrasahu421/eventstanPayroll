<?php

namespace App\Http\Controllers;

use App\Models\AdvancePayment;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\ExtraSalaryCarryForward;
use App\Models\PayrollRecord;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'month' => 'nullable|date_format:Y-m',
            'company_id' => 'nullable|integer|exists:companies,id',
        ]);

        $selectedMonth = $validated['month'] ?? now()->format('Y-m');
        $companyId = isset($validated['company_id']) ? (int) $validated['company_id'] : null;
        $selectedMonthDate = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth();

        $employees = Employee::active()
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId));

        $payroll = PayrollRecord::forMonth($selectedMonth)
            ->when($companyId, function ($query) use ($companyId) {
                $query->whereHas('employee', fn ($employee) => $employee->where('company_id', $companyId));
            });

        $activeEmployeeCount = (clone $employees)->count();
        $processedEmployeeCount = (clone $payroll)
            ->whereIn('status', ['processed', 'approved', 'paid'])
            ->distinct('employee_id')
            ->count('employee_id');

        $stats = [
            'total_employees' => $activeEmployeeCount,
            'total_departments' => Department::where('is_active', true)
                ->when($companyId, function ($query) use ($companyId) {
                    $query->whereHas('employees', fn ($employees) => $employees->where('company_id', $companyId));
                })
                ->count(),
            'payroll_processed' => (clone $payroll)->count(),
            'payroll_pending' => max(0, $activeEmployeeCount - $processedEmployeeCount),
            'monthly_gross' => (clone $payroll)->sum('gross_salary'),
            'monthly_net' => (clone $payroll)->sum('net_salary'),
            'active_advances' => AdvancePayment::where('status', 'active')
                ->where(function ($query) {
                    $query->where('reason', '!=', 'Visa Charges (Installments)')
                        ->orWhereNull('reason');
                })
                ->when($companyId, function ($query) use ($companyId) {
                    $query->whereHas('employee', fn ($employee) => $employee->where('company_id', $companyId));
                })
                ->sum('pending_amount'),
            'outstanding_salary' => (float) ExtraSalaryCarryForward::query()
                ->when($companyId, function ($query) use ($companyId) {
                    $query->whereHas('employee', fn ($employee) => $employee->where('company_id', $companyId));
                })
                ->selectRaw('COALESCE(SUM(CASE
                    WHEN carry_amount - COALESCE((
                        SELECT SUM(amount)
                        FROM extra_salary_carry_forward_recoveries
                        WHERE extra_salary_carry_forward_id = extra_salary_carry_forwards.id
                    ), 0) > 0
                    THEN carry_amount - COALESCE((
                        SELECT SUM(amount)
                        FROM extra_salary_carry_forward_recoveries
                        WHERE extra_salary_carry_forward_id = extra_salary_carry_forwards.id
                    ), 0)
                    ELSE 0
                END), 0) as total_outstanding')
                ->value('total_outstanding'),
            'exited_employees' => Employee::where('status', 'terminated')
                ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
                ->count(),
        ];

        $expiringDocs = EmployeeDocument::with('employee')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays(30))
            ->whereDate('expiry_date', '>=', now())
            ->when($companyId, function ($query) use ($companyId) {
                $query->whereHas('employee', fn ($employee) => $employee->where('company_id', $companyId));
            })
            ->orderBy('expiry_date')
            ->limit(10)
            ->get();

        $trend = collect(range(5, 0))->map(function ($offset) use ($selectedMonthDate, $companyId) {
            $trendDate = $selectedMonthDate->copy()->subMonths($offset);

            return [
                'month' => $trendDate->format('M Y'),
                'total' => PayrollRecord::forMonth($trendDate->format('Y-m'))
                    ->when($companyId, function ($query) use ($companyId) {
                        $query->whereHas('employee', fn ($employee) => $employee->where('company_id', $companyId));
                    })
                    ->sum('net_salary'),
            ];
        });

        $recentPayroll = PayrollRecord::with('employee.department')
            ->where('payroll_month', $selectedMonth)
            ->when($companyId, function ($query) use ($companyId) {
                $query->whereHas('employee', fn ($employee) => $employee->where('company_id', $companyId));
            })
            ->orderBy('updated_at', 'desc')
            ->limit(5)
            ->get();

        $companies = Company::active()->orderBy('company_name')->get(['id', 'company_name']);

        return view('dashboard', compact(
            'stats',
            'expiringDocs',
            'trend',
            'recentPayroll',
            'companies',
            'selectedMonth',
            'companyId'
        ));
    }
}
