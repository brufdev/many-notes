<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\User;

final readonly class GetSuperAdmin
{
    public function handle(): ?User
    {
        return User::query()
            ->where('role', UserRole::SUPER_ADMIN)
            ->oldest('id')
            ->first();
    }
}
