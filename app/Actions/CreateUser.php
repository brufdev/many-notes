<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class CreateUser
{
    /** @param array<string, string> $attributes */
    public function handle(array $attributes, bool $createStarterVault = true): User
    {
        $isFirstUser = User::query()->count() === 0;

        $user = User::create([
            ...$attributes,
            'password_verified_at' => isset($attributes['password']) ? now() : null,
            'role' => $isFirstUser ? UserRole::SUPER_ADMIN : UserRole::USER,
        ]);

        if ($isFirstUser) {
            app(Setting::class)->update(['registration' => false]);
        }

        if ($createStarterVault) {
            DB::afterCommit(fn() => app(ProcessDiskVault::class)->handle($user, base_path('assets/Starter Vault')));
        }

        return $user;
    }
}
