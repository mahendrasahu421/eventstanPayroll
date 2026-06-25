<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\PayrollRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_filters_metrics_by_month_and_company(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $firstCompany = Company::create([
            'company_name' => 'First Company',
            'currency' => 'AED',
            'currency_symbol' => 'AED',
            'working_days_per_month' => 30,
            'is_active' => true,
        ]);
        $secondCompany = Company::create([
            'company_name' => 'Second Company',
            'currency' => 'AED',
            'currency_symbol' => 'AED',
            'working_days_per_month' => 30,
            'is_active' => true,
        ]);

        $firstEmployee = $this->createEmployee($firstCompany, 'DASH-001');
        $secondEmployee = $this->createEmployee($secondCompany, 'DASH-002');

        $this->createPayroll($firstEmployee, '2026-05', 1000);
        $this->createPayroll($firstEmployee, '2026-06', 1500);
        $this->createPayroll($secondEmployee, '2026-06', 2500);

        $response = $this->actingAs($admin)->get(route('dashboard', [
            'month' => '2026-06',
            'company_id' => $firstCompany->id,
        ]));

        $response->assertOk();

        $stats = $response->viewData('stats');
        $this->assertSame(1, $stats['total_employees']);
        $this->assertSame(1, $stats['payroll_processed']);
        $this->assertEquals(1500.0, (float) $stats['monthly_net']);
        $this->assertSame('2026-06', $response->viewData('selectedMonth'));
        $this->assertSame($firstCompany->id, $response->viewData('companyId'));
        $this->assertCount(1, $response->viewData('recentPayroll'));
    }

    private function createEmployee(Company $company, string $code): Employee
    {
        return Employee::create([
            'employee_code' => $code,
            'first_name' => $code,
            'last_name' => 'Employee',
            'company_id' => $company->id,
            'joining_date' => '2026-01-01',
            'status' => 'active',
        ]);
    }

    private function createPayroll(Employee $employee, string $month, float $netSalary): void
    {
        PayrollRecord::create([
            'employee_id' => $employee->id,
            'payroll_month' => $month,
            'working_days' => 30,
            'present_days' => 30,
            'gross_salary' => $netSalary,
            'net_salary' => $netSalary,
            'status' => 'paid',
        ]);
    }
}
