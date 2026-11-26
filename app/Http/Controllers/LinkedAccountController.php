<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\GetAvailableOAuthProviders;
use App\Actions\GetOAuthRedirectUrl;
use App\Actions\IsLocalAuthEnabled;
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
        IsLocalAuthEnabled $isLocalAuthEnabled,
    ): Response {
        abort_unless($user->can('delete', $socialAccount), 403);

        if (!$isLocalAuthEnabled->handle() && $user->socialAccounts()->count() === 1) {
            throw ValidationException::withMessages([
                'linked_account' => __("You can't unlink your last account."),
            ]);
        }

        $socialAccount->delete();

        return response()->noContent();
    }
}
