<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Whether the user can view the user list.
     */
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    /**
     * Whether the user can view another user.
     */
    public function view(User $user, User $target): bool
    {
        return $this->isAdmin($user) || $user->id === $target->id;
    }

    /**
     * Registration is public, so users cannot be created from the panel.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Whether the user can update another user (admin) or themselves.
     */
    public function update(User $user, User $target): bool
    {
        return $this->isAdmin($user) || $user->id === $target->id;
    }

    /**
     * Whether the user can approve an account.
     */
    public function approve(User $user, User $target): bool
    {
        return $this->isAdmin($user);
    }

    /**
     * Whether the user can reject an account.
     */
    public function reject(User $user, User $target): bool
    {
        return $this->isAdmin($user);
    }

    /**
     * Whether the user can delete an account.
     */
    public function delete(User $user, User $target): bool
    {
        return $this->isAdmin($user);
    }

    private function isAdmin(User $user): bool
    {
        return in_array($user->role, ['admin', 'superadmin'], true);
    }
}