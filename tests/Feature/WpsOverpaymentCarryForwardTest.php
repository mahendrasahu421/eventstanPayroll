<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\AdvancePayment;
use App\Models\ExtraSalaryCarryForward;
use App\Models\ExtraSalaryCarryForwardRecovery;
use App\Models\PayrollRecord;
use App\Models\SalaryStructure;
use App\Models\User;
use App\Services\PayrollService;
use App\Http\Controllers\PayrollController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class WpsOverpaymentCarryForwardTest extends TestCase
{
    use RefreshDatabase;

    public function test_wps_overpayment_is_saved_and_deducted_from_next_payroll(): void
    {
        $employee = $this->createEmployee(485.83, 800);
        $service = app(PayrollService::class);

        $firstPayroll = $service->processEmployee($employee, '2026-06', [
            'present_days' => 30,
            'status' => 'paid',
        ]);

        $firstPreview = $service->calculateBreakdownPreview($employee, '2026-06', [
            'present_days' => 30,
        ]);

        $this->assertEquals(-314.17, $firstPreview['balance_salary']);
        $this->assertEquals(0.0, $firstPreview['wps_second_transfer_payable']);
        $this->assertEquals(abs($firstPreview['balance_salary']), $firstPreview['carry_forward_salary']);
        $this->assertEquals(314.17, $firstPreview['carry_forward_salary']);
        $this->assertEquals(314.17, $firstPreview['closing_outstanding_salary']);
        $this->assertEquals(485.83, (float) $firstPayroll->net_salary);
        $this->assertEquals(314.17, (float) $firstPayroll->carry_forward_salary);
        $this->assertEquals(314.17, (float) $firstPayroll->extra_salary_paid);

        $carry = ExtraSalaryCarryForward::query()
            ->where('employee_id', $employee->id)
            ->where('source_payroll_month', '2026-06')
            ->firstOrFail();

        $this->assertEquals(314.17, (float) $carry->carry_amount);
        $this->assertSame('active', $carry->status);

        // Assume the next WPS payment is adjusted, so only the old overpayment is recovered.
        $employee->salaryStructure()->update(['wps_first_transfer_amount' => 0]);
        $employee->unsetRelation('salaryStructure');

        $preview = $service->calculateBreakdownPreview($employee, '2026-07', [
            'present_days' => 30,
        ]);

        $this->assertEquals(314.17, $preview['opening_carry_forward_salary']);
        $this->assertEquals(314.17, $preview['carry_forward_recovery']);
        $this->assertEquals(0.0, $preview['carry_forward_salary']);
        $this->assertEquals(0.0, $preview['closing_outstanding_salary']);
        $this->assertEquals(171.66, $preview['net_salary']);

        $secondPayroll = $service->processEmployee($employee, '2026-07', [
            'present_days' => 30,
            'status' => 'paid',
        ]);

        $this->assertEquals(314.17, (float) $secondPayroll->extra_salary_last_month);
        $this->assertEquals(0.0, (float) $secondPayroll->carry_forward_salary);
        $this->assertEquals(171.66, (float) $secondPayroll->net_salary);
        $this->assertSame('recovered', $carry->fresh()->status);
    }

    public function test_insufficient_salary_recovers_only_available_amount(): void
    {
        $employee = $this->createEmployee(200, 0);
        $service = app(PayrollService::class);

        $carry = ExtraSalaryCarryForward::create([
            'employee_id' => $employee->id,
            'source_payroll_month' => '2026-05',
            'carry_amount' => 314.17,
            'recovered_amount' => 0,
            'status' => 'active',
        ]);

        $payroll = $service->processEmployee($employee, '2026-06', [
            'present_days' => 30,
            'status' => 'paid',
        ]);

        $this->assertEquals(200.0, (float) $payroll->extra_salary_last_month);
        $this->assertEquals(0.0, (float) $payroll->carry_forward_salary);
        $this->assertEquals(0.0, (float) $payroll->net_salary);
        $this->assertEquals(200.0, (float) $carry->fresh()->recovered_amount);
        $this->assertSame('active', $carry->fresh()->status);
        $this->assertEquals(
            114.17,
            round((float) $carry->carry_amount - (float) $carry->fresh()->recovered_amount, 2)
        );
        $partialPreview = $service->calculateBreakdownPreview($employee, '2026-07', [
            'present_days' => 30,
        ]);
        $this->assertEquals(114.17, $partialPreview['opening_carry_forward_salary']);
        $this->assertEquals(
            200.0,
            (float) ExtraSalaryCarryForwardRecovery::where('payroll_month', '2026-06')
                ->sum('amount')
        );
    }

    public function test_payroll_can_override_or_remove_wps_first_salary(): void
    {
        $employee = $this->createEmployee(800, 500);
        $service = app(PayrollService::class);

        $preview = $service->calculateBreakdownPreview($employee, '2026-06', [
            'present_days' => 30,
            'wps_first_transfer' => 350.50,
        ]);

        $this->assertEquals(350.50, $preview['wps_first_transfer']);
        $this->assertEquals(449.50, $preview['wps_second_transfer']);

        $record = $service->processEmployee($employee, '2026-06', [
            'present_days' => 30,
            'wps_first_transfer' => 0,
            'status' => 'paid',
        ]);

        $this->assertEquals(0.0, (float) $record->wps_first_transfer);
        $this->assertEquals(800.0, (float) $record->wps_second_transfer);
        $this->assertEquals(500.0, (float) $employee->salaryStructure->wps_first_transfer_amount);
    }

    public function test_wps_salary_can_be_removed_and_generated_outstanding_is_cleared(): void
    {
        $employee = $this->createEmployee(485.83, 800);
        $service = app(PayrollService::class);

        $payroll = $service->processEmployee($employee, '2026-06', [
            'present_days' => 30,
            'status' => 'paid',
        ]);

        $updated = $service->updateWpsFirstSalary($payroll, 0);

        $this->assertEquals(0.0, (float) $updated->wps_first_transfer);
        $this->assertEquals(485.83, (float) $updated->wps_second_transfer);
        $this->assertEquals(0.0, (float) $updated->carry_forward_salary);
        $this->assertEquals(0.0, (float) $updated->extra_salary_paid);

        $carry = ExtraSalaryCarryForward::query()
            ->where('employee_id', $employee->id)
            ->where('source_payroll_month', '2026-06')
            ->firstOrFail();

        $this->assertEquals(0.0, (float) $carry->carry_amount);
        $this->assertSame('recovered', $carry->status);
    }

    public function test_wps_salary_cannot_be_changed_when_later_payroll_exists(): void
    {
        $employee = $this->createEmployee(485.83, 0);
        $service = app(PayrollService::class);

        $firstPayroll = $service->processEmployee($employee, '2026-06', [
            'present_days' => 30,
            'status' => 'paid',
        ]);

        $service->processEmployee($employee, '2026-07', [
            'present_days' => 30,
            'status' => 'paid',
        ]);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('A later payroll exists');

        $service->updateWpsFirstSalary($firstPayroll, 100);
    }

    public function test_next_payroll_loads_pending_advance_and_outstanding_together(): void
    {
        $employee = $this->createEmployee(485.83, 800);
        $service = app(PayrollService::class);

        $advance = AdvancePayment::create([
            'employee_id' => $employee->id,
            'amount' => 100,
            'advance_date' => '2026-06-01',
            'reason' => 'Salary advance',
            'installment_amount' => 50,
            'total_installments' => 2,
            'paid_installments' => 0,
            'recovered_amount' => 0,
            'pending_amount' => 100,
            'status' => 'active',
        ]);

        $service->processEmployee($employee, '2026-06', [
            'present_days' => 30,
            'status' => 'paid',
        ]);

        $this->assertEquals(50.0, (float) $advance->fresh()->recovered_amount);
        $this->assertEquals(50.0, (float) $advance->fresh()->pending_amount);

        $employee->salaryStructure()->update(['wps_first_transfer_amount' => 0]);
        $employee->unsetRelation('salaryStructure');
        $employee->unsetRelation('activeAdvances');

        $preview = $service->calculateBreakdownPreview($employee, '2026-07', [
            'present_days' => 30,
            'advance_deduction' => null,
        ]);

        $this->assertEquals(50.0, $preview['advance_deduction']);
        $this->assertEquals(364.17, $preview['opening_carry_forward_salary']);
        $this->assertEquals(364.17, $preview['carry_forward_recovery']);
        $this->assertEquals(71.66, $preview['net_salary']);
    }

    public function test_advance_and_outstanding_recovery_can_be_overridden(): void
    {
        $employee = $this->createEmployee(500, 0);
        $service = app(PayrollService::class);

        $advance = AdvancePayment::create([
            'employee_id' => $employee->id,
            'amount' => 100,
            'advance_date' => '2026-05-01',
            'reason' => 'Salary advance',
            'installment_amount' => 50,
            'total_installments' => 2,
            'paid_installments' => 0,
            'recovered_amount' => 0,
            'pending_amount' => 100,
            'status' => 'active',
        ]);

        $carry = ExtraSalaryCarryForward::create([
            'employee_id' => $employee->id,
            'source_payroll_month' => '2026-05',
            'carry_amount' => 300,
            'recovered_amount' => 0,
            'status' => 'active',
        ]);

        $preview = $service->calculateBreakdownPreview($employee, '2026-06', [
            'present_days' => 30,
            'advance_deduction' => 0,
            'carry_forward_recovery' => 100,
        ]);

        $this->assertEquals(0.0, $preview['advance_deduction']);
        $this->assertEquals(100.0, $preview['carry_forward_recovery']);
        $this->assertEquals(100.0, $preview['total_deductions']);
        $this->assertEquals(400.0, $preview['net_salary']);
        $this->assertEquals(200.0, $preview['closing_outstanding_salary']);

        $record = $service->processEmployee($employee, '2026-06', [
            'present_days' => 30,
            'advance_deduction' => 0,
            'carry_forward_recovery' => 100,
            'status' => 'paid',
        ]);

        $this->assertEquals(0.0, (float) $record->advance_deduction);
        $this->assertEquals(100.0, (float) $record->extra_salary_last_month);
        $this->assertEquals(100.0, (float) $record->total_deductions);
        $this->assertEquals(400.0, (float) $record->net_salary);
        $this->assertEquals(0.0, (float) $advance->fresh()->recovered_amount);
        $this->assertEquals(100.0, (float) $carry->fresh()->recovered_amount);
    }

    public function test_outstanding_register_adjustment_reflects_in_next_payroll_preview(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $employee = $this->createEmployee(500, 0);

        $carry = ExtraSalaryCarryForward::create([
            'employee_id' => $employee->id,
            'source_payroll_month' => '2026-05',
            'carry_amount' => 300,
            'recovered_amount' => 50,
            'status' => 'active',
        ]);

        ExtraSalaryCarryForwardRecovery::create([
            'extra_salary_carry_forward_id' => $carry->id,
            'payroll_record_id' => null,
            'payroll_month' => '2026-05',
            'amount' => 50,
        ]);

        $this->actingAs($admin)
            ->patchJson(route('payroll.outstanding.update', $carry), [
                'outstanding_amount' => 100,
                'adjustment_reason' => 'Manual settlement received.',
            ])
            ->assertOk()
            ->assertJsonPath('data.outstanding_amount', 100);

        $this->assertEquals(150.0, (float) $carry->fresh()->carry_amount);

        $preview = app(PayrollService::class)->calculateBreakdownPreview(
            $employee,
            '2026-06',
            [
                'present_days' => 30,
                'carry_forward_recovery' => 100,
            ]
        );

        $this->assertEquals(100.0, $preview['opening_carry_forward_salary']);
        $this->assertEquals(100.0, $preview['carry_forward_recovery']);
        $this->assertEquals(400.0, $preview['net_salary']);
    }

    public function test_outstanding_register_uses_ajax_datatable(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $employee = $this->createEmployee(500, 0);

        ExtraSalaryCarryForward::create([
            'employee_id' => $employee->id,
            'source_payroll_month' => '2026-05',
            'carry_amount' => 125.50,
            'recovered_amount' => 0,
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->getJson(route('payroll.outstanding.data', [
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => $employee->employee_code, 'regex' => false],
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.employee_code', $employee->employee_code)
            ->assertJsonPath('data.0.outstanding_amount', 125.5)
            ->assertJsonPath('totalOutstanding', 125.5);
    }

    public function test_alt002_scenario_saves_all_deductions_and_loads_them_next_month(): void
    {
        $employee = $this->createEmployee(1100, 800);
        $employee->salaryStructure()->update([
            'overtime_rate_per_hour' => 3.5,
            'food_deduction' => 230,
        ]);
        $employee->unsetRelation('salaryStructure');

        AdvancePayment::create([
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

        $service = app(PayrollService::class);
        $firstPreview = $service->calculateBreakdownPreview($employee, '2026-06', [
            'present_days' => 26,
            'overtime_hours' => 75,
        ]);

        $this->assertEquals(953.33, $firstPreview['days_worked_amount']);
        $this->assertEquals(262.5, $firstPreview['overtime_amount']);
        $this->assertEquals(1215.83, $firstPreview['gross_salary']);
        $this->assertEquals(500.0, $firstPreview['advance_deduction']);
        $this->assertEquals(730.0, $firstPreview['total_deductions']);
        $this->assertEquals(485.83, $firstPreview['net_salary']);
        $this->assertEquals(314.17, $firstPreview['carry_forward_salary']);

        $firstPayroll = $service->processEmployee($employee, '2026-06', [
            'present_days' => 26,
            'overtime_hours' => 75,
            'status' => 'paid',
        ]);

        $this->assertEquals(500.0, (float) $firstPayroll->advance_deduction);
        $this->assertEquals(730.0, (float) $firstPayroll->total_deductions);
        $this->assertEquals(485.83, (float) $firstPayroll->net_salary);
        $this->assertEquals(314.17, (float) $firstPayroll->carry_forward_salary);

        $secondPreview = $service->calculateBreakdownPreview($employee, '2026-07', [
            'present_days' => 26,
            'overtime_hours' => 75,
        ]);

        $this->assertEquals(500.0, $secondPreview['advance_deduction']);
        $this->assertEquals(314.17, $secondPreview['carry_forward_recovery']);
        $this->assertEquals(1044.17, $secondPreview['total_deductions']);
        $this->assertEquals(171.66, $secondPreview['net_salary']);
    }

    public function test_bulk_processing_preserves_preview_ot_hours_advance_and_wps_salary(): void
    {
        $employee = $this->createEmployee(1100, 800);
        $employee->salaryStructure()->update([
            'overtime_rate_per_hour' => 3.5,
            'food_deduction' => 230,
        ]);

        AdvancePayment::create([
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

        $carry = ExtraSalaryCarryForward::create([
            'employee_id' => $employee->id,
            'source_payroll_month' => '2026-05',
            'carry_amount' => 200,
            'recovered_amount' => 0,
            'status' => 'active',
        ]);

        $request = Request::create('/payroll/bulk', 'POST', [
            'payroll_month' => '2026-06',
            'employees' => [[
                'employee_id' => $employee->id,
                'employee_name' => $employee->full_name,
                'present_days' => 26,
                // This is the field returned by the bulk preview table.
                'ot_hours' => 75,
                'advance_payments' => 500,
                'carry_forward_recovery' => 100,
                'wps_first_salary' => 350.50,
            ]],
        ]);

        app(PayrollController::class)->bulkProcess($request);

        $record = PayrollRecord::where('employee_id', $employee->id)
            ->where('payroll_month', '2026-06')
            ->firstOrFail();

        $this->assertEquals(75.0, (float) $record->overtime_hours);
        $this->assertEquals(262.5, (float) $record->overtime_amount);
        $this->assertEquals(500.0, (float) $record->advance_deduction);
        $this->assertEquals(830.0, (float) $record->total_deductions);
        $this->assertEquals(385.83, (float) $record->net_salary);
        $this->assertEquals(350.50, (float) $record->wps_first_transfer);
        $this->assertEquals(35.33, (float) $record->wps_second_transfer);
        $this->assertEquals(0.0, (float) $record->carry_forward_salary);
        $this->assertEquals(100.0, (float) $record->extra_salary_last_month);
        $this->assertEquals(100.0, (float) $carry->fresh()->recovered_amount);
    }

    private function createEmployee(float $netSalary, float $wpsFirstSalary): Employee
    {
        $company = Company::create([
            'company_name' => 'WPS Carry Test',
            'currency' => 'AED',
            'currency_symbol' => 'AED',
            'working_days_per_month' => 30,
            'is_active' => true,
        ]);

        $employee = Employee::create([
            'employee_code' => 'WPS-' . uniqid(),
            'first_name' => 'WPS',
            'last_name' => 'Employee',
            'company_id' => $company->id,
            'joining_date' => '2026-01-01',
            'employment_type' => 'full_time',
            'status' => 'active',
        ]);

        SalaryStructure::create([
            'employee_id' => $employee->id,
            'basic_salary' => $netSalary,
            'increment_value' => 0,
            'housing_allowance' => 0,
            'transport_allowance' => 0,
            'medical_allowance' => 0,
            'other_allowance' => 0,
            'overtime_rate_per_hour' => 0,
            'wps_first_transfer_amount' => $wpsFirstSalary,
            'food_deduction' => 0,
            'visa_deduction' => 0,
            'insurance_deduction' => 0,
            'is_active' => true,
            'effective_from' => '2026-01-01',
        ]);

        return $employee->fresh(['company', 'salaryStructure', 'activeAdvances']);
    }
}
