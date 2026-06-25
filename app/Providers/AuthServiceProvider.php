<?php

namespace App\Providers;

use App\Models\Vehicle;
use App\Policies\VehiclePolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Vehicle::class, VehiclePolicy::class);

        // Dynamic permission checks: can:{permission_name}
        // Example: can:vehicles.create
        Gate::before(function ($user, string $ability) {
            if (! $user) {
                return false;
            }

            // Existing admin roles keep full access; other roles are permission-driven.
            if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
                return true;
            }

            if (str_starts_with($ability, 'can:')) {
                $permissionName = substr($ability, 4);
            } else {
                $permissionName = $ability;
            }

            if (method_exists($user, 'hasPermission') && $user->hasPermission($permissionName)) {
                return true;
            }

            return null; // continue to other gates/policies
        });

        Gate::define('admin', function ($user) {
            // Admin access for super_admin and admin only.
            // IMPORTANT: some requests may pass a null user; treat as unauthorized.
            if (! $user) {
                return false;
            }

            // Prefer the model helper if available.
            if (method_exists($user, 'isAdmin')) {
                return (bool) $user->isAdmin();
            }

            // Fallback: normalize role values that might be stored with different casing/format.
            $role = null;
            if (isset($user->role)) {
                $role = (string) $user->role;
            }

            if ($role === '') {
                return false;
            }

            $normalized = strtolower(trim($role));
            $normalized = str_replace([' ', '-'], '_', $normalized);

            return in_array($normalized, ['super_admin', 'admin'], true);
        });
    }
}





