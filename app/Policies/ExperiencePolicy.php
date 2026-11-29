<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Experience;
use App\Models\User;

class ExperiencePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->is_admin ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Experience $experience): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Experience $experience): bool
    {
        return false;
    }

    public function delete(User $user, Experience $experience): bool
    {
        return false;
    }
}
