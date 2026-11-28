<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\OAuthIdentity;
use App\Exceptions\OAuthLoginFailed;
use App\Models\Setting;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class ResolveOAuthUser
{
    /** @throws OAuthLoginFailed */
    public function handle(string $provider, OAuthIdentity $identity): User
    {
        $socialAccount = SocialAccount::query()->firstOrNew([
            'provider_name' => $provider,
            'provider_user_id' => $identity->id,
        ]);

        if ($socialAccount->exists) {
            $this->saveSocialAccount($socialAccount, $identity);

            return $socialAccount->user;
        }

        try {
            return DB::transaction(function () use ($socialAccount, $provider, $identity): User {
                $user = $this->createUser($provider, $identity);
                $socialAccount->user()->associate($user);
                $this->saveSocialAccount($socialAccount, $identity);

                return $user;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw new OAuthLoginFailed(
                __('An error occurred while authenticating.'),
                (int) $exception->getCode(),
                $exception,
            );
        }
    }

    /** @throws OAuthLoginFailed */
    private function createUser(string $provider, OAuthIdentity $identity): User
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
            $label = collect(app(GetAvailableOAuthProviders::class)->handle())
                ->firstWhere('value', $provider)
                ->name ?? $provider;

            throw new OAuthLoginFailed(__('Email in use. Log in to link :provider.', ['provider' => $label]));
        }

        if (!app(Setting::class)->registration) {
            throw new OAuthLoginFailed(__('Registration is currently disabled.'));
        }

        return app(CreateUser::class)->handle([
            'name' => $identity->name ?? Str::before($email, '@'),
            'email' => $email,
        ]);
    }

    private function saveSocialAccount(SocialAccount $socialAccount, OAuthIdentity $identity): void
    {
        $socialAccount
            ->fill([
                'email' => app(IsValidEmail::class)->handle($identity->email) ? $identity->email : null,
                'last_used_at' => now(),
            ])
            ->save();
    }
}
