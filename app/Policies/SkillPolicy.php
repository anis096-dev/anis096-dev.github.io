<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Skill;
use App\Models\User;

class SkillPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->is_admin ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Skill $skill): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Skill $skill): bool
    {
        return false;
    }

    public function delete(User $user, Skill $skill): bool
    {
        return false;
    }
}
