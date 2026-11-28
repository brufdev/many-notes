<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\OAuthIdentity;
use App\Models\SocialAccount;
use App\Models\User;

final readonly class FindOAuthUser
{
    public function handle(string $provider, OAuthIdentity $identity): ?User
    {
        $socialAccount = SocialAccount::query()
            ->where('provider_name', $provider)
            ->where('provider_user_id', $identity->id)
            ->first();

        if (!$socialAccount instanceof SocialAccount) {
            return null;
        }

        $socialAccount->update([
            'email' => app(IsValidEmail::class)->handle($identity->email) ? $identity->email : null,
            'last_used_at' => now(),
        ]);

        return $socialAccount->user;
    }
}
