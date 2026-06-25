<?php

namespace Tests\Feature;

use App\Models\AdvancePayment;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class UrlTamperingProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_numeric_record_ids_are_rejected(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/employees/not-a-valid-id')
            ->assertNotFound();

        $this->actingAs($admin)
            ->patchJson('/payroll/outstanding/not-a-valid-id', [
                'outstanding_amount' => 0,
                'adjustment_reason' => 'Tampered URL',
            ])
            ->assertNotFound();
    }

    public function test_changing_signed_receipt_id_invalidates_url(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $employee = Employee::create([
            'employee_code' => 'URL-001',
            'first_name' => 'URL',
            'last_name' => 'Test',
            'joining_date' => '2026-01-01',
            'employment_type' => 'full_time',
            'status' => 'active',
        ]);

        $advance = AdvancePayment::create([
            'employee_id' => $employee->id,
            'amount' => 100,
            'advance_date' => '2026-06-01',
            'installment_amount' => 100,
            'total_installments' => 1,
            'pending_amount' => 100,
            'status' => 'active',
        ]);
        $otherAdvance = AdvancePayment::create([
            'employee_id' => $employee->id,
            'amount' => 200,
            'advance_date' => '2026-06-02',
            'installment_amount' => 200,
            'total_installments' => 1,
            'pending_amount' => 200,
            'status' => 'active',
        ]);

        $signedUrl = URL::temporarySignedRoute(
            'advances.receipt',
            now()->addMinutes(30),
            $advance
        );
        $tamperedUrl = str_replace(
            "/advances/{$advance->id}/receipt",
            "/advances/{$otherAdvance->id}/receipt",
            $signedUrl
        );

        $this->actingAs($admin)
            ->get($tamperedUrl)
            ->assertForbidden();
    }

    public function test_get_request_cannot_execute_employee_exit(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $employee = Employee::create([
            'employee_code' => 'URL-002',
            'first_name' => 'Safe',
            'last_name' => 'Employee',
            'joining_date' => '2026-01-01',
            'employment_type' => 'full_time',
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get("/employees/{$employee->id}/exit?exit_type=terminated")
            ->assertMethodNotAllowed();

        $this->assertSame('active', $employee->fresh()->status);
    }
}
