<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\PendingOAuthRegistration;

final readonly class GetPendingOAuthRegistration
{
    public function handle(): ?PendingOAuthRegistration
    {
        $pendingRegistration = PendingOAuthRegistration::fromSession(
            session()->get(PendingOAuthRegistration::SESSION_KEY),
        );

        if (
            !$pendingRegistration instanceof PendingOAuthRegistration
            || $pendingRegistration->isExpired()
            || !app(IsAvailableOAuthProvider::class)->handle($pendingRegistration->provider)
        ) {
            app(ForgetPendingOAuthRegistration::class)->handle();

            return null;
        }

        return $pendingRegistration;
    }
}
