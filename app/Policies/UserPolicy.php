<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

final readonly class UserPolicy
{
    /**
     * Determine whether the user can manage the model in the admin area.
     */
    public function manage(User $user, User $model): bool
    {
        return $user->isAdmin() && ($user->isSuperAdmin() || !$model->isSuperAdmin());
    }
}
