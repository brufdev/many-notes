<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\OAuthIdentity;
use App\Enums\OAuthProvider;
use App\Exceptions\OAuthLoginFailed;
use Exception;
use Laravel\Socialite\Facades\Socialite;
use SocialiteProviders\Azure\User as AzureUser;

final readonly class FetchOAuthIdentity
{
    /** @throws OAuthLoginFailed */
    public function handle(string $provider): OAuthIdentity
    {
        try {
            $socialUser = Socialite::driver($provider)->user();

            if ($provider === OAuthProvider::Azure->value) {
                /** @var AzureUser $socialUser */
                $email = $socialUser->getMail();
            } else {
                $email = $socialUser->getEmail();
            }

            $name = $socialUser->getName() ?? $socialUser->getNickname();
        } catch (Exception $exception) {
            report($exception);

            throw new OAuthLoginFailed(
                __('An error occurred while authenticating.'),
                (int) $exception->getCode(),
                $exception,
            );
        }

        return new OAuthIdentity(
            id: (string) $socialUser->getId(),
            email: is_string($email) && $email !== '' ? mb_strtolower($email) : null,
            name: is_string($name) && $name !== '' ? $name : null,
        );
    }
}
