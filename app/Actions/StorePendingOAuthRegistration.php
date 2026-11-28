<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\OAuthIdentity;
use App\Data\PendingOAuthRegistration;

final readonly class StorePendingOAuthRegistration
{
    private const int LIFETIME_MINUTES = 10;

    public function handle(string $provider, OAuthIdentity $identity): void
    {
        $pendingRegistration = new PendingOAuthRegistration(
            $provider,
            $identity,
            now()->addMinutes(self::LIFETIME_MINUTES)->getTimestamp(),
        );

        session()->put(PendingOAuthRegistration::SESSION_KEY, $pendingRegistration->toArray());
    }
}
