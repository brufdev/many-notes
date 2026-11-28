<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\OAuthIdentity;
use App\Exceptions\OAuthLoginFailed;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

final readonly class LinkOAuthAccount
{
    /** @throws OAuthLoginFailed */
    public function handle(User $user, string $provider, OAuthIdentity $identity): void
    {
        $socialAccount = SocialAccount::query()->firstOrNew([
            'provider_name' => $provider,
            'provider_user_id' => $identity->id,
        ]);

        if ($socialAccount->exists && $socialAccount->user_id !== $user->id) {
            throw new OAuthLoginFailed(__('This account is linked to another user.'));
        }

        $socialAccount->user()->associate($user);

        try {
            $socialAccount
                ->fill([
                    'email' => app(IsValidEmail::class)->handle($identity->email) ? $identity->email : null,
                ])
                ->save();
        } catch (UniqueConstraintViolationException $exception) {
            throw new OAuthLoginFailed(
                __('An error occurred while authenticating.'),
                (int) $exception->getCode(),
                $exception,
            );
        }
    }
}
