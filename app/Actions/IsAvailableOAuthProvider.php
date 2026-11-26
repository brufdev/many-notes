<?php

declare(strict_types=1);

namespace App\Actions;

use App\Support\AvailableOAuthProvider;

final readonly class IsAvailableOAuthProvider
{
    public function handle(string $provider): bool
    {
        return in_array(
            $provider,
            array_map(
                fn(AvailableOAuthProvider $availableProvider): string => $availableProvider->value,
                app(GetAvailableOAuthProviders::class)->handle(),
            ),
            true,
        );
    }
}
