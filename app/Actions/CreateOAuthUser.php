<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\OAuthIdentity;
use App\Exceptions\OAuthLoginFailed;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class CreateOAuthUser
{
    /** @throws OAuthLoginFailed */
    public function handle(string $provider, OAuthIdentity $identity): User
    {
        app(ValidateOAuthRegistration::class)->handle($provider, $identity);

        $email = (string) $identity->email;

        try {
            return DB::transaction(function () use ($provider, $identity, $email): User {
                $user = app(CreateUser::class)->handle([
                    'name' => $identity->name ?? Str::before($email, '@'),
                    'email' => $email,
                ]);

                $user->socialAccounts()->create([
                    'provider_name' => $provider,
                    'provider_user_id' => $identity->id,
                    'email' => $email,
                    'last_used_at' => now(),
                ]);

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
}
