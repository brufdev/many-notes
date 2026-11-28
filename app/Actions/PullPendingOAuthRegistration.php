<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\PendingOAuthRegistration;

final readonly class PullPendingOAuthRegistration
{
    public function handle(): ?PendingOAuthRegistration
    {
        $pendingRegistration = app(GetPendingOAuthRegistration::class)->handle();

        app(ForgetPendingOAuthRegistration::class)->handle();

        return $pendingRegistration;
    }
}
