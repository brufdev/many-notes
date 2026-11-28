<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CanUnlinkAccount;
use App\Actions\GetAvailableOAuthProviders;
use App\Actions\GetOAuthRedirectUrl;
use App\Actions\UnlinkOAuthAccount;
use App\Exceptions\OAuthUnlinkFailed;
use App\Http\Requests\StoreLinkedAccountRequest;
use App\Models\SocialAccount;
use App\Models\User;
use App\Support\AvailableOAuthProvider;
use App\ViewModels\LinkedAccountViewModel;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

final readonly class LinkedAccountController
{
    public function index(
        #[CurrentUser] User $user,
        GetAvailableOAuthProviders $getAvailableOAuthProviders,
        CanUnlinkAccount $canUnlinkAccount,
    ): JsonResponse {
        $providers = $getAvailableOAuthProviders->handle();
        $labels = [];

        foreach ($providers as $provider) {
            $labels[$provider->value] = $provider->name;
        }

        $linkedAccounts = $user->socialAccounts()
            ->orderBy('provider_name')
            ->oldest('id')
            ->get()
            ->map(fn(SocialAccount $socialAccount): array => LinkedAccountViewModel::fromModel(
                $socialAccount,
                $labels[$socialAccount->provider_name] ?? $socialAccount->provider_name,
                $canUnlinkAccount->handle($user, $socialAccount),
            )->toArray());

        return response()->json([
            'linked_accounts' => $linkedAccounts,
            'providers' => array_map(fn(AvailableOAuthProvider $provider): array => $provider->toArray(), $providers),
        ]);
    }

    public function store(StoreLinkedAccountRequest $request, GetOAuthRedirectUrl $getOAuthRedirectUrl): JsonResponse
    {
        $provider = $request->safe()->string('provider')->value();
        $url = $getOAuthRedirectUrl->handle($provider);

        abort_if($url === null, 404);

        $request->session()->put('oauth.link', $provider);

        return response()->json(['url' => $url]);
    }

    public function destroy(
        SocialAccount $socialAccount,
        #[CurrentUser] User $user,
        UnlinkOAuthAccount $unlinkOAuthAccount,
    ): Response {
        abort_unless($user->can('delete', $socialAccount), 403);

        try {
            $unlinkOAuthAccount->handle($user, $socialAccount);
        } catch (OAuthUnlinkFailed $exception) {
            throw ValidationException::withMessages([
                'linked_account' => $exception->getMessage(),
            ]);
        }

        return response()->noContent();
    }
}
