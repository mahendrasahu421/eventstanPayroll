<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;

class PermissionController extends Controller
{
    public function rolesIndex()
    {
        $roles = Role::orderBy('created_at', 'desc')->paginate(20);
        return view('settings.permissions.roles.index', compact('roles'));
    }

    public function rolesCreate()
    {
        return view('settings.permissions.roles.create');
    }

    public function rolesStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:roles,name',
            'label' => 'nullable|string|max:255',
        ]);

        Role::create($validated);
        return Redirect::route('permissions.roles.index')->with('success', 'Role created');
    }

    public function permissionsIndex()
    {
        $permissions = Permission::orderBy('created_at', 'desc')->paginate(20);
        return view('settings.permissions.permissions.index', compact('permissions'));
    }

    public function permissionsCreate()
    {
        return view('settings.permissions.permissions.create');
    }

    public function permissionsStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150|unique:permissions,name',
            'label' => 'nullable|string|max:255',
        ]);

        Permission::create($validated);
        return Redirect::route('permissions.permissions.index')->with('success', 'Permission created');
    }

    public function rolePermissionsEdit(Role $role)
    {
        $permissions = Permission::orderBy('name')->get();
        $assigned = $role->permissions()->pluck('permissions.id')->toArray();
        return view('settings.permissions.roles.permissions', compact('role', 'permissions', 'assigned'));
    }

    public function rolePermissionsUpdate(Request $request, Role $role)
    {
        $validated = $request->validate([
            'permissions' => 'array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        $role->permissions()->sync($validated['permissions'] ?? []);
        return Redirect::route('permissions.roles.index')->with('success', 'Role permissions updated');
    }

    public function userRolesEdit(User $user)
    {
        $roles = Role::orderBy('name')->get();
        $assigned = $user->roles()->pluck('roles.id')->toArray();
        return view('settings.permissions.users.roles', compact('user', 'roles', 'assigned'));
    }

    public function userRolesUpdate(Request $request, User $user)
    {
        $validated = $request->validate([
            'roles' => 'array',
            'roles.*' => 'integer|exists:roles,id',
        ]);

        $user->roles()->sync($validated['roles'] ?? []);
        return Redirect::route('users.index')->with('success', 'User roles updated');
    }
}

