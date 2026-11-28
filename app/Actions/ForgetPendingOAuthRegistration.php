<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\PendingOAuthRegistration;

final readonly class ForgetPendingOAuthRegistration
{
    public function handle(): void
    {
        session()->forget(PendingOAuthRegistration::SESSION_KEY);
    }
}
