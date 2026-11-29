<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\GetAvailableOAuthProviders;
use App\Actions\GetOAuthProviderName;
use App\Actions\UpdateUserEmail;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\OAuthLinkToken;
use App\Models\SocialAccount;
use App\Models\User;
use App\Support\AvailableOAuthProvider;
use App\ViewModels\UserListItemViewModel;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

final readonly class UserController
{
    public function index(
        #[CurrentUser] User $admin,
        GetAvailableOAuthProviders $getAvailableOAuthProviders,
        GetOAuthProviderName $getOAuthProviderName,
    ): Response {
        $users = User::query()
            ->with(['socialAccounts', 'pendingOAuthLinkTokens'])
            ->orderBy('name')
            ->oldest('id')
            ->get()
            ->map(fn(User $user): array => UserListItemViewModel::fromModel(
                $user,
                $user->socialAccounts
                    ->map(fn(SocialAccount $socialAccount): string => $getOAuthProviderName->handle(
                        $socialAccount->provider_name,
                    ))
                    ->unique()
                    ->sort()
                    ->values()
                    ->all(),
                $user->pendingOAuthLinkTokens
                    ->map(fn(OAuthLinkToken $linkToken): array => [
                        'id' => $linkToken->id,
                        'provider' => $getOAuthProviderName->handle($linkToken->provider),
                        'expires_at' => $linkToken->expires_at,
                    ])
                    ->values()
                    ->all(),
                $admin->can('manage', $user),
            )->toArray());

        return Inertia::render('admin/Users', [
            'users' => $users,
            'providers' => array_values(array_map(
                fn(AvailableOAuthProvider $provider): array => $provider->toArray(),
                $getAvailableOAuthProviders->handle(),
            )),
        ]);
    }

    public function update(
        UpdateUserRequest $request,
        User $user,
        #[CurrentUser] User $admin,
        UpdateUserEmail $updateUserEmail,
    ): HttpResponse {
        abort_unless($admin->can('manage', $user), 403);

        $updateUserEmail->handle($user, $request->safe()->string('email')->value());

        return response()->noContent();
    }
}
