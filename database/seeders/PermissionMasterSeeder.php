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
        $roles = [
            'super_admin' => 'Super Admin',
            'admin' => 'Admin',
            'hr_staff' => 'HR Staff',
            'accounts_staff' => 'Accounts Staff',
            'vehicle_manager' => 'Vehicle Manager',
        ];

        foreach ($roles as $name => $label) {
            Role::updateOrCreate(['name' => $name], ['label' => $label]);
        }

        $permissions = [
            'dashboard.view' => 'View Dashboard',
            'company.view' => 'View Company Profile',
            'company.update' => 'Update Company Profile',
            'departments.view' => 'View Departments',
            'departments.manage' => 'Manage Departments',
            'designations.view' => 'View Designations',
            'designations.manage' => 'Manage Designations',
            'employees.view' => 'View Employees',
            'employees.create' => 'Create Employees',
            'employees.update' => 'Update Employees',
            'employees.exit' => 'Exit or Relieve Employees',
            'employees.import' => 'Import Employees',
            'employees.documents' => 'Manage Employee Documents',
            'payroll.view' => 'View Payroll History and Slips',
            'payroll.process' => 'Process Single Payroll',
            'payroll.bulk' => 'Process Bulk Payroll',
            'payroll.custom' => 'Process Custom Salary Payment',
            'payroll.update' => 'Update Payroll Status',
            'payroll.delete' => 'Delete Payroll Records',
            'reports.view' => 'View Payroll Reports',
            'reports.export' => 'Export Payroll Reports',
            'wps.view' => 'View WPS Report',
            'wps.update' => 'Update WPS Salary',
            'wps.export' => 'Export WPS Report',
            'outstanding.view' => 'View Outstanding Salary Register',
            'outstanding.update' => 'Adjust Outstanding Salary',
            'advances.view' => 'View Advances',
            'advances.create' => 'Create Advances',
            'advances.delete' => 'Cancel Advances',
            'vehicles.index' => 'View Vehicles',
            'vehicles.create' => 'Create Vehicles',
            'vehicles.update' => 'Update Vehicles',
            'vehicles.delete' => 'Delete Vehicles',
            'documents.view' => 'View Employee Documents',
            'users.manage' => 'Manage Users',
            'permissions.manage' => 'Manage Roles and Permissions',
            'settings.manage' => 'Manage Settings',
            'activity_logs.view' => 'View Activity Logs',
        ];

        foreach ($permissions as $name => $label) {
            Permission::updateOrCreate(['name' => $name], ['label' => $label]);
        }

        Permission::where('name', 'employees.delete')->delete();

        $allPermissions = array_keys($permissions);
        $rolePermissions = [
            'super_admin' => $allPermissions,
            'admin' => $allPermissions,
            'hr_staff' => [
                'dashboard.view',
                'company.view',
                'departments.view',
                'designations.view',
                'employees.view',
                'employees.create',
                'employees.update',
                'employees.exit',
                'employees.import',
                'employees.documents',
                'documents.view',
            ],
            'accounts_staff' => [
                'dashboard.view',
                'company.view',
                'employees.view',
                'payroll.view',
                'payroll.process',
                'payroll.bulk',
                'payroll.custom',
                'payroll.update',
                'reports.view',
                'reports.export',
                'wps.view',
                'wps.update',
                'wps.export',
                'outstanding.view',
                'outstanding.update',
                'advances.view',
                'advances.create',
                'documents.view',
            ],
            'vehicle_manager' => [
                'dashboard.view',
                'vehicles.index',
                'vehicles.create',
                'vehicles.update',
                'vehicles.delete',
            ],
        ];

        foreach ($rolePermissions as $roleName => $permissionNames) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) {
                continue;
            }

            $role->permissions()->sync(
                Permission::whereIn('name', $permissionNames)->pluck('id')->all()
            );
        }

        User::whereNotNull('role')->get(['id', 'role'])->each(function (User $user) {
            $role = Role::where('name', $user->role)->first();
            if ($role) {
                $user->roles()->sync([$role->id]);
            }
        });
    }
}
