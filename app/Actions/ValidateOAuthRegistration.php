<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\OAuthIdentity;
use App\Exceptions\OAuthLoginFailed;
use App\Models\Setting;
use App\Models\User;

final readonly class ValidateOAuthRegistration
{
    /** @throws OAuthLoginFailed */
    public function handle(string $provider, OAuthIdentity $identity): void
    {
        $email = $identity->email;

        if ($email === null) {
            throw new OAuthLoginFailed(__('The provider sent no email address.'));
        }

        if (!app(IsValidEmail::class)->handle($email)) {
            throw new OAuthLoginFailed(__('The provider sent an invalid email address.'));
        }

        $isEmailTaken = User::query()->whereRaw('LOWER(email) = LOWER(?)', [$email])->exists();

        if ($isEmailTaken) {
            $message = app(IsLocalAuthEnabled::class)->handle()
                ? __('Email in use. Log in to link :provider.', [
                    'provider' => app(GetOAuthProviderName::class)->handle($provider),
                ])
                : __('Email in use. Ask an admin to link it.');

            throw new OAuthLoginFailed($message);
        }

        if (!app(Setting::class)->registration) {
            throw new OAuthLoginFailed(__('Registration is currently disabled.'));
        }
    }
}
