<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\OAuthLinkLifetime;
use App\Models\OAuthLinkToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class CreateOAuthLinkUrl
{
    public function handle(
        User $user,
        string $provider,
        ?User $creator = null,
        OAuthLinkLifetime $lifetime = OAuthLinkLifetime::FifteenMinutes,
    ): string {
        $token = bin2hex(random_bytes(32));

        DB::transaction(function () use ($user, $provider, $creator, $lifetime, $token): void {
            OAuthLinkToken::query()->where('expires_at', '<=', now())->delete();
            $user->oauthLinkTokens()->where('provider', $provider)->delete();
            $user->oauthLinkTokens()->create([
                'provider' => $provider,
                'token_hash' => hash('sha256', $token),
                'created_by' => $creator?->id,
                'expires_at' => now()->addMinutes($lifetime->value),
            ]);
        });

        return route('oauth.link.create', ['token' => $token]);
    }
}
