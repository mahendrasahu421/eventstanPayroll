<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_only_open_routes_granted_to_their_role(): void
    {
        $this->seed(PermissionMasterSeeder::class);

        $user = User::factory()->create([
            'role' => 'hr_staff',
            'is_active' => true,
        ]);

        $user->roles()->sync([
            Role::where('name', 'hr_staff')->value('id'),
        ]);

        $this->actingAs($user)
            ->get(route('employees.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('payroll.history'))
            ->assertForbidden();
    }

    public function test_custom_role_permission_is_honoured_by_route_middleware(): void
    {
        $role = Role::create([
            'name' => 'payroll_viewer',
            'label' => 'Payroll Viewer',
        ]);

        $permission = Permission::create([
            'name' => 'payroll.view',
            'label' => 'View Payroll',
        ]);

        $role->permissions()->attach($permission);

        $user = User::factory()->create([
            'role' => 'hr_staff',
            'is_active' => true,
        ]);
        $user->roles()->attach($role);

        $this->actingAs($user)
            ->get(route('payroll.history'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('employees.index'))
            ->assertForbidden();
    }

    public function test_admin_keeps_full_access_without_manual_permission_assignment(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('settings'))
            ->assertOk();
    }
}
