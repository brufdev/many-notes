<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\GetOAuthProviderName;
use App\Models\SocialAccount;
use App\Models\User;
use App\ViewModels\UserListItemViewModel;
use Inertia\Inertia;
use Inertia\Response;

final readonly class UserController
{
    public function index(GetOAuthProviderName $getOAuthProviderName): Response
    {
        $users = User::query()
            ->with('socialAccounts')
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
            )->toArray());

        return Inertia::render('admin/Users', [
            'users' => $users,
        ]);
    }
}
