<?php

declare(strict_types=1);

namespace App\Actions;

use App\Support\AvailableOAuthProvider;

final readonly class GetOAuthProviderName
{
    public function handle(string $provider): string
    {
        $availableProvider = collect(app(GetAvailableOAuthProviders::class)->handle())
            ->first(fn(AvailableOAuthProvider $availableProvider): bool => $availableProvider->value === $provider);

        return $availableProvider->name ?? $provider;
    }
}
