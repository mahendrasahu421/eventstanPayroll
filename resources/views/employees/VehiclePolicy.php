<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Auth\Access\HandlesAuthorization;

class VehiclePolicy
{
    use HandlesAuthorization;

    /**
     * Perform pre-authorization checks.
     *
     * @param  \App\Models\User  $user
     * @param  string  $ability
     * @return void|bool
     */
    public function before(User $user, $ability)
    {
        // Agar user admin hai, to use saari permissions de dein.
        // Aap is logic ko apne User model ke hisaab se badal sakte hain (e.g., $user->hasRole('admin'))
        if ($user->is_admin) {
            return true;
        }
    }

    /**
     * Determine whether the user can view any models.
     *
     * @param  \App\Models\User  $user
     * @return bool
     */
    public function viewAny(User $user)
    {
        // Sabhi logged-in users vehicle list dekh sakte hain.
        return true;
    }

    /**
     * Determine whether the user can view the model.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\Vehicle  $vehicle
     * @return bool
     */
    public function view(User $user, Vehicle $vehicle)
    {
        // Sabhi logged-in users vehicle details dekh sakte hain.
        return true;
    }

    /**
     * Determine whether the user can create models.
     *
     * @param  \App\Models\User  $user
     * @return bool
     */
    public function create(User $user)
    {
        // Sirf admin naye vehicles bana sakta hai.
        return $user->is_admin ?? false;
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\Vehicle  $vehicle
     * @return bool
     */
    public function update(User $user, Vehicle $vehicle)
    {
        // Sirf admin vehicles update kar sakta hai.
        return $user->is_admin ?? false;
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\Vehicle  $vehicle
     * @return bool
     */
    public function delete(User $user, Vehicle $vehicle)
    {
        // Sirf admin vehicles delete kar sakta hai.
        return $user->is_admin ?? false;
    }
}