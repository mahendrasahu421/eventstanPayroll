<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollHistoryEmptyMonthTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_history_returns_only_actual_payroll_records(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        Employee::create([
            'employee_code' => 'NO-PAYROLL-001',
            'first_name' => 'No',
            'last_name' => 'Payroll',
            'joining_date' => '2026-01-01',
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->getJson(route('payroll.history.data', [
                'month' => '2026-06',
                'draw' => 1,
                'start' => 0,
                'length' => 25,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 0)
            ->assertJsonPath('recordsFiltered', 0)
            ->assertJsonCount(0, 'data');
    }

    public function test_empty_month_export_redirects_with_no_records_message(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('payroll.export.excel', ['month' => '2026-06']))
            ->assertRedirect(route('payroll.history', ['month' => '2026-06']))
            ->assertSessionHas('warning', 'No payroll records found for 2026-06.');
    }
}
