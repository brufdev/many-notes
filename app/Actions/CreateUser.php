<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class CreateUser
{
    /** @param array<string, string> $attributes */
    public function handle(array $attributes): User
    {
        $user = User::create([
            ...$attributes,
            'password_verified_at' => isset($attributes['password']) ? now() : null,
            'role' => User::count() === 0 ? UserRole::SUPER_ADMIN : UserRole::USER,
        ]);

        DB::afterCommit(fn() => app(ProcessDiskVault::class)->handle($user, base_path('assets/Starter Vault')));

        return $user;
    }
}
