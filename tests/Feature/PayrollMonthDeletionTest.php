<?php

namespace Tests\Feature;

use App\Models\AdvancePayment;
use App\Models\Company;
use App\Models\Employee;
use App\Models\ExtraSalaryCarryForward;
use App\Models\PayrollRecord;
use App\Models\SalaryStructure;
use App\Models\User;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollMonthDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_super_admin_cannot_delete_a_payroll_month(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->deleteJson(route('payroll.history.destroy-month'), ['month' => '2026-06'])
            ->assertForbidden();
    }

    public function test_super_admin_deletes_month_and_rolls_back_recoveries(): void
    {
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'super@example.com',
            'password' => 'password',
            'role' => 'super_admin',
            'is_active' => true,
        ]);
        $employee = $this->createEmployee();

        $advance = AdvancePayment::create([
            'employee_id' => $employee->id,
            'amount' => 1000,
            'advance_date' => '2026-06-01',
            'reason' => 'Salary advance',
            'installment_amount' => 500,
            'total_installments' => 2,
            'paid_installments' => 0,
            'recovered_amount' => 0,
            'pending_amount' => 1000,
            'status' => 'active',
        ]);

        app(PayrollService::class)->processEmployee($employee, '2026-06', [
            'present_days' => 26,
            'overtime_hours' => 75,
            'status' => 'paid',
        ]);

        $this->assertEquals(500.0, (float) $advance->fresh()->pending_amount);
        $this->assertTrue(
            ExtraSalaryCarryForward::where('employee_id', $employee->id)
                ->where('source_payroll_month', '2026-06')
                ->exists()
        );

        $this->actingAs($superAdmin)
            ->deleteJson(route('payroll.history.destroy-month'), ['month' => '2026-06'])
            ->assertOk()
            ->assertJsonPath('deleted_count', 1);

        $this->assertFalse(
            PayrollRecord::withTrashed()
                ->where('employee_id', $employee->id)
                ->where('payroll_month', '2026-06')
                ->exists()
        );
        $this->assertEquals(1000.0, (float) $advance->fresh()->pending_amount);
        $this->assertEquals(0.0, (float) $advance->fresh()->recovered_amount);
        $this->assertFalse(
            ExtraSalaryCarryForward::where('employee_id', $employee->id)
                ->where('source_payroll_month', '2026-06')
                ->exists()
        );
    }

    private function createEmployee(): Employee
    {
        $company = Company::create([
            'company_name' => 'Delete Month Test',
            'currency' => 'AED',
            'currency_symbol' => 'AED',
            'working_days_per_month' => 30,
            'is_active' => true,
        ]);
        $employee = Employee::create([
            'employee_code' => 'DEL-' . uniqid(),
            'first_name' => 'Delete',
            'last_name' => 'Test',
            'company_id' => $company->id,
            'joining_date' => '2026-01-01',
            'employment_type' => 'full_time',
            'status' => 'active',
        ]);

        SalaryStructure::create([
            'employee_id' => $employee->id,
            'basic_salary' => 1100,
            'increment_value' => 0,
            'housing_allowance' => 0,
            'transport_allowance' => 0,
            'medical_allowance' => 0,
            'other_allowance' => 0,
            'overtime_rate_per_hour' => 3.5,
            'wps_first_transfer_amount' => 800,
            'food_deduction' => 230,
            'visa_deduction' => 0,
            'insurance_deduction' => 0,
            'is_active' => true,
            'effective_from' => '2026-01-01',
        ]);

        return $employee->fresh(['company', 'salaryStructure']);
    }
}
