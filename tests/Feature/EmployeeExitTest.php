<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\PayrollRecord;
use App\Models\SalaryStructure;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeExitTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_exit_preserves_history_and_appears_in_report(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $company = Company::create([
            'company_name' => 'Exit Test Company',
            'working_days_per_month' => 30,
            'is_active' => true,
        ]);

        $employee = Employee::create([
            'employee_code' => 'EXIT-001',
            'first_name' => 'Leaving',
            'last_name' => 'Employee',
            'company_id' => $company->id,
            'joining_date' => '2025-01-01',
            'employment_type' => 'full_time',
            'status' => 'active',
        ]);

        $salary = SalaryStructure::create([
            'employee_id' => $employee->id,
            'basic_salary' => 1000,
            'is_active' => true,
            'effective_from' => '2025-01-01',
        ]);

        $payroll = PayrollRecord::create([
            'employee_id' => $employee->id,
            'payroll_month' => '2026-05',
            'status' => 'paid',
            'net_salary' => 1000,
        ]);

        $this->actingAs($admin)
            ->patchJson(route('employees.exit', $employee), [
                'exit_date' => '2026-06-25',
                'exit_type' => 'resigned',
                'exit_reason' => 'Relocating',
                'exit_notes' => 'Final settlement pending.',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $employee->refresh();
        $this->assertSame('terminated', $employee->status);
        $this->assertSame('resigned', $employee->exit_type);
        $this->assertSame($admin->id, $employee->exited_by);
        $this->assertDatabaseHas('payroll_records', ['id' => $payroll->id]);
        $this->assertFalse((bool) $salary->fresh()->is_active);

        $this->actingAs($admin)
            ->get(route('employees.exited.report'))
            ->assertOk()
            ->assertSee('Leaving Employee')
            ->assertSee('Relocating');
    }

    public function test_hard_delete_employee_route_no_longer_exists(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('employees.destroy'));
    }
}
