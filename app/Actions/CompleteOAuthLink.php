<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\OAuthIdentity;
use App\Exceptions\OAuthLoginFailed;
use App\Models\OAuthLinkToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class CompleteOAuthLink
{
    /** @throws OAuthLoginFailed */
    public function handle(int $linkTokenId, string $provider, OAuthIdentity $identity): User
    {
        return DB::transaction(function () use ($linkTokenId, $provider, $identity): User {
            $claimed = OAuthLinkToken::query()
                ->pending()
                ->where('id', $linkTokenId)
                ->where('provider', $provider)
                ->update(['used_at' => now()]);

            if ($claimed === 0) {
                throw new OAuthLoginFailed(__('Link expired. Ask for a new one.'));
            }

            $user = OAuthLinkToken::query()->findOrFail($linkTokenId)->user;

            app(LinkOAuthAccount::class)->handle($user, $provider, $identity);

            $user->socialAccounts()
                ->where('provider_name', $provider)
                ->where('provider_user_id', $identity->id)
                ->update(['last_used_at' => now()]);

            return $user;
        });
    }
}
