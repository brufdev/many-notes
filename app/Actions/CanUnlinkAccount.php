<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\SocialAccount;
use App\Models\User;

final readonly class CanUnlinkAccount
{
    public function handle(User $user, SocialAccount $socialAccount): bool
    {
        if (!app(IsLastLoginAccount::class)->handle($user, $socialAccount)) {
            return true;
        }

        return $user->password_verified_at !== null && app(IsLocalAuthEnabled::class)->handle();
    }
}
