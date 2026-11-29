<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\OAuthLinkToken;

final readonly class FindOAuthLinkToken
{
    public function handle(string $token): ?OAuthLinkToken
    {
        $linkToken = OAuthLinkToken::query()
            ->pending()
            ->where('token_hash', hash('sha256', $token))
            ->first();

        if (
            !$linkToken instanceof OAuthLinkToken
            || !app(IsAvailableOAuthProvider::class)->handle($linkToken->provider)
        ) {
            return null;
        }

        return $linkToken;
    }
}
