<?php

namespace App\Policies;

use App\Enums\Ability;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->allows(Ability::ManageUsers);
    }

    public function view(User $user, User $subject): bool
    {
        return $user->is($subject) || $user->role->allows(Ability::ManageUsers);
    }

    public function create(User $user): bool
    {
        return $user->role->allows(Ability::ManageUsers);
    }

    public function update(User $user, User $subject): bool
    {
        return $user->isNot($subject) && $user->role->allows(Ability::ManageUsers);
    }

    public function delete(User $user, User $subject): bool
    {
        return false;
    }
}
