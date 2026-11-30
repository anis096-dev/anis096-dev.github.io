<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Education;
use App\Models\User;

class EducationPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->is_admin ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Education $education): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Education $education): bool
    {
        return false;
    }

    public function delete(User $user, Education $education): bool
    {
        return false;
    }
}
