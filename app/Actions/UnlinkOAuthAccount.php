<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\OAuthUnlinkFailed;
use App\Models\SocialAccount;
use App\Models\User;

final readonly class UnlinkOAuthAccount
{
    /** @throws OAuthUnlinkFailed */
    public function handle(User $user, SocialAccount $socialAccount): void
    {
        if (!app(CanUnlinkAccount::class)->handle($user, $socialAccount)) {
            $message = match (true) {
                !app(IsLocalAuthEnabled::class)->handle() => __("You can't unlink your last account."),
                $user->password === null => __('Set a password to unlink.'),
                default => __('Log in with your password to unlink.'),
            };

            throw new OAuthUnlinkFailed($message);
        }

        $socialAccount->delete();
    }
}
