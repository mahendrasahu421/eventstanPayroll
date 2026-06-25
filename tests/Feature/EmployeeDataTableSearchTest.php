<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeDataTableSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_datatable_uses_standard_search_value(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        Employee::create([
            'employee_code' => 'EMP-SEARCH-001',
            'first_name' => 'Aarav',
            'last_name' => 'Sharma',
            'email' => 'aarav@example.test',
            'joining_date' => '2026-01-01',
            'status' => 'active',
        ]);

        Employee::create([
            'employee_code' => 'EMP-SEARCH-002',
            'first_name' => 'Meera',
            'last_name' => 'Patel',
            'email' => 'meera@example.test',
            'joining_date' => '2026-01-01',
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)->getJson(route('employees.ajax', [
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'search' => [
                'value' => 'Aarav',
                'regex' => false,
            ],
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.employee_code', 'EMP-SEARCH-001');
    }

    public function test_employee_datatable_orders_names_alphabetically_asc_and_desc(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        foreach ([
            ['EMP-003', 'Zoya', 'Khan'],
            ['EMP-001', 'Aarav', 'Sharma'],
            ['EMP-002', 'Meera', 'Patel'],
        ] as [$code, $firstName, $lastName]) {
            Employee::create([
                'employee_code' => $code,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'joining_date' => '2026-01-01',
                'status' => 'active',
            ]);
        }

        $requestParameters = [
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'columns' => [
                ['data' => 'photo', 'name' => 'photo', 'searchable' => 'false', 'orderable' => 'false'],
                ['data' => 'employee_details', 'name' => 'first_name', 'searchable' => 'false', 'orderable' => 'true'],
            ],
        ];

        $ascending = $this->actingAs($user)->getJson(
            route('employees.ajax') . '?' . http_build_query(array_merge(
                $requestParameters,
                ['order' => [['column' => 1, 'dir' => 'asc']]]
            ))
        );

        $ascending->assertOk();
        $this->assertSame(
            ['EMP-001', 'EMP-002', 'EMP-003'],
            collect($ascending->json('data'))->pluck('employee_code')->all()
        );

        $descending = $this->actingAs($user)->getJson(
            route('employees.ajax') . '?' . http_build_query(array_merge(
                $requestParameters,
                ['order' => [['column' => 1, 'dir' => 'desc']]]
            ))
        );

        $descending->assertOk();
        $this->assertSame(
            ['EMP-003', 'EMP-002', 'EMP-001'],
            collect($descending->json('data'))->pluck('employee_code')->all()
        );
    }
}
