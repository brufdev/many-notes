<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\OAuthIdentity;
use App\Data\PendingOAuthLink;
use App\Exceptions\OAuthLoginFailed;
use App\Models\OAuthLinkToken;
use App\Models\SocialAccount;

final readonly class StorePendingOAuthLink
{
    /** @throws OAuthLoginFailed */
    public function handle(string $token, string $provider, OAuthIdentity $identity): void
    {
        $linkToken = app(FindOAuthLinkToken::class)->handle($token);

        if (!$linkToken instanceof OAuthLinkToken || $linkToken->provider !== $provider) {
            throw new OAuthLoginFailed(__('Link expired. Ask for a new one.'));
        }

        $isLinkedToAnotherUser = SocialAccount::query()
            ->where('provider_name', $provider)
            ->where('provider_user_id', $identity->id)
            ->where('user_id', '!=', $linkToken->user_id)
            ->exists();

        if ($isLinkedToAnotherUser) {
            throw new OAuthLoginFailed(__('This account is linked to another user.'));
        }

        $pendingLink = new PendingOAuthLink($token, $identity);

        session()->put(PendingOAuthLink::SESSION_KEY, $pendingLink->toArray());
    }
}
