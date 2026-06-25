<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vehicle;

class VehiclePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->allowed($user, 'vehicles.index');
    }

    public function view(User $user, Vehicle $vehicle): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->allowed($user, 'vehicles.create');
    }

    public function update(User $user, Vehicle $vehicle): bool
    {
        return $this->allowed($user, 'vehicles.update');
    }

    public function delete(User $user, Vehicle $vehicle): bool
    {
        return $this->allowed($user, 'vehicles.delete');
    }

    private function allowed(User $user, string $permission): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->hasPermission($permission);
    }
}
