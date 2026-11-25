<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class CreateUser
{
    /**
     * @param array<string, string> $attributes
     */
    public function handle(array $attributes): User
    {
        $attributes['role'] = User::count() === 0
            ? UserRole::SUPER_ADMIN
            : UserRole::USER;

        $user = User::create($attributes);
        DB::afterCommit(fn() => app(ProcessDiskVault::class)->handle($user, base_path('assets/Starter Vault')));

        return $user;
    }
}
