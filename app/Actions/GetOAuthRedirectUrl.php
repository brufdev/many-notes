<?php

declare(strict_types=1);

namespace App\Actions;

use Exception;
use Laravel\Socialite\Facades\Socialite;

final readonly class GetOAuthRedirectUrl
{
    public function handle(string $provider): ?string
    {
        if (!app(IsAvailableOAuthProvider::class)->handle($provider)) {
            return null;
        }

        try {
            return Socialite::driver($provider)->redirect()->getTargetUrl();
        } catch (Exception $exception) {
            report($exception);

            return null;
        }
    }
}
