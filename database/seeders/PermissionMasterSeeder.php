<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class PermissionMasterSeeder extends Seeder
{
    public function run(): void
    {
        // Roles
        $roles = [
            'super_admin' => 'Super Admin',
            'admin' => 'Admin',
            'hr_staff' => 'HR Staff',
            'accounts_staff' => 'Accounts Staff',
            'vehicle_manager' => 'Vehicle Manager',
        ];

        foreach ($roles as $name => $label) {
            Role::updateOrCreate(
                ['name' => $name],
                ['label' => $label]
            );
        }

        // Permissions (extend freely)
        $permissions = [
            'vehicles.index' => 'View Vehicles',
            'vehicles.create' => 'Create Vehicles',
            'vehicles.update' => 'Update Vehicles',
            'vehicles.delete' => 'Delete Vehicles',
        ];

        foreach ($permissions as $name => $label) {
            Permission::updateOrCreate(
                ['name' => $name],
                ['label' => $label]
            );
        }

        // Assign permissions to roles
        $vehiclePermIds = Permission::query()
            ->whereIn('name', array_keys($permissions))
            ->pluck('id')
            ->toArray();

        // Full vehicle access for vehicle_manager, admin, super_admin
        foreach (['vehicle_manager', 'admin', 'super_admin'] as $roleName) {
            $role = Role::query()->where('name', $roleName)->first();
            if ($role) {
                $role->permissions()->sync($vehiclePermIds);
            }
        }

        // Map existing user->role (from users.role column) to permission roles
        // Super admin/admin will get role permissions; others remain limited.
        $allUsers = User::query()->whereNotNull('role')->get(['id', 'role']);
        foreach ($allUsers as $user) {
            $userRole = $user->role;

            // sync role assignment based on users.role column
            $role = Role::query()->where('name', $userRole)->first();
            if ($role) {
                $user->roles()->sync([$role->id]);
            }
        }
    }
}

