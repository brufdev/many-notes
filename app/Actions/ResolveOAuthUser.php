<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\OAuthLoginFailed;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final readonly class ResolveOAuthUser
{
    /**
     * Create the user for an OAuth identity that is not linked yet.
     *
     * @throws OAuthLoginFailed
     */
    public function handle(?string $email, ?string $name): User
    {
        if ($email === null) {
            throw new OAuthLoginFailed(__('The provider sent no email address.'));
        }

        if (!app(IsValidEmail::class)->handle($email)) {
            throw new OAuthLoginFailed(__('The provider sent an invalid email address.'));
        }

        $isEmailTaken = User::query()->whereRaw('LOWER(email) = LOWER(?)', [$email])->exists();

        if ($isEmailTaken) {
            throw new OAuthLoginFailed(__('Already registered? Log in and link it.'));
        }

        if (!app(Setting::class)->registration) {
            throw new OAuthLoginFailed(__('Registration is currently disabled.'));
        }

        return app(CreateUser::class)->handle([
            'name' => $name ?? Str::before($email, '@'),
            'email' => $email,
            'password' => Hash::make(Str::random(32)),
        ]);
    }
}
