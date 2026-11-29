<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\OAuthLinkToken;
use Exception;
use Laravel\Socialite\Facades\Socialite;

final readonly class GetOAuthRedirectUrl
{
    public function handle(string $provider): ?string
    {
        if (!app(IsAvailableOAuthProvider::class)->handle($provider)) {
            return null;
        }

        session()->forget(OAuthLinkToken::SESSION_KEY);

        try {
            return Socialite::driver($provider)->redirect()->getTargetUrl();
        } catch (Exception $exception) {
            report($exception);

            return null;
        }
    }
}
