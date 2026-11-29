<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\CreateOAuthLinkUrl;
use App\Actions\IsAvailableOAuthProvider;
use App\Enums\OAuthLinkLifetime;
use App\Http\Requests\Admin\StoreOAuthLinkTokenRequest;
use App\Models\OAuthLinkToken;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final readonly class OAuthLinkTokenController
{
    public function store(
        StoreOAuthLinkTokenRequest $request,
        User $user,
        #[CurrentUser] User $admin,
        IsAvailableOAuthProvider $isAvailableOAuthProvider,
        CreateOAuthLinkUrl $createOAuthLinkUrl,
    ): JsonResponse {
        abort_unless($admin->can('manage', $user), 403);

        $provider = $request->safe()->string('provider')->value();

        abort_unless($isAvailableOAuthProvider->handle($provider), 404);

        $lifetime = OAuthLinkLifetime::from($request->safe()->integer('lifetime'));

        return response()->json([
            'url' => $createOAuthLinkUrl->handle($user, $provider, $admin, $lifetime),
        ]);
    }

    public function destroy(
        User $user,
        OAuthLinkToken $oauthLinkToken,
        #[CurrentUser] User $admin,
    ): Response {
        abort_unless($admin->can('manage', $user), 403);

        $oauthLinkToken->delete();

        return response()->noContent();
    }
}
