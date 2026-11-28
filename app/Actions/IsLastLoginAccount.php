<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\SocialAccount;
use App\Models\User;
use App\Support\AvailableOAuthProvider;

final readonly class IsLastLoginAccount
{
    public function handle(User $user, SocialAccount $socialAccount): bool
    {
        $providers = array_map(
            fn(AvailableOAuthProvider $provider): string => $provider->value,
            app(GetAvailableOAuthProviders::class)->handle(),
        );

        if (!in_array($socialAccount->provider_name, $providers, true)) {
            return false;
        }

        return !$user->socialAccounts->contains(
            fn(SocialAccount $otherSocialAccount): bool => $otherSocialAccount->id !== $socialAccount->id
                && in_array($otherSocialAccount->provider_name, $providers, true),
        );
    }
}
