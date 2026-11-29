<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ContactMessage;
use App\Models\User;

class ContactMessagePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->is_admin ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, ContactMessage $message): bool
    {
        return false;
    }

    public function update(User $user, ContactMessage $message): bool
    {
        return false;
    }

    public function delete(User $user, ContactMessage $message): bool
    {
        return false;
    }
}
