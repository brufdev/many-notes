<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Password;

final readonly class UpdateUserEmail
{
    public function handle(User $user, string $email): void
    {
        Password::deleteToken($user);

        $user->update(['email' => $email]);
    }
}
