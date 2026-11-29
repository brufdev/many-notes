<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Password;

final readonly class CreatePasswordResetUrl
{
    public function handle(User $user): string
    {
        return route('password.reset', ['token' => Password::createToken($user)]);
    }
}
