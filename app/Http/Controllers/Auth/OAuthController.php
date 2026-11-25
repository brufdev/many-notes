<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\GetAvailableOAuthProviders;
use App\Actions\IsLocalAuthEnabled;
use App\Actions\IsValidEmail;
use App\Actions\ResolveOAuthUser;
use App\Enums\OAuthProvider;
use App\Exceptions\OAuthLoginFailed;
use App\Http\Requests\Auth\OAuthRequest;
use App\Models\SocialAccount;
use App\Models\User;
use App\Support\AvailableOAuthProvider;
use Exception;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Laravel\Socialite\Facades\Socialite;
use SocialiteProviders\Azure\User as AzureUser;
use Symfony\Component\HttpFoundation\Response;

final readonly class OAuthController
{
    public function create(
        OAuthRequest $request,
        GetAvailableOAuthProviders $getAvailableOAuthProviders,
    ): Response {
        $provider = $request->safe()->string('provider')->value();
        $isValidProvider = in_array(
            $provider,
            array_map(
                fn(AvailableOAuthProvider $provider): string => $provider->value,
                $getAvailableOAuthProviders->handle(),
            ),
        );

        if (!$isValidProvider) {
            abort(404);
        }

        try {
            $url = Socialite::driver($provider)->redirect()->getTargetUrl();
        } catch (Exception $exception) {
            report($exception);

            abort(404);
        }

        return Inertia::location($url);
    }

    public function store(
        OAuthRequest $request,
        IsLocalAuthEnabled $isLocalAuthEnabled,
        IsValidEmail $isValidEmail,
        ResolveOAuthUser $resolveOAuthUser,
    ): Redirector|RedirectResponse {
        try {
            $provider = $request->safe()->string('provider')->value();
            $socialProvider = Socialite::driver($provider);

            if ($provider === OAuthProvider::Azure->value) {
                /** @var AzureUser $socialUser */
                $socialUser = $socialProvider->user();
                $userEmail = $socialUser->getMail();
            } else {
                $socialUser = $socialProvider->user();
                $userEmail = $socialUser->getEmail();
            }

            $userName = $socialUser->getName() ?? $socialUser->getNickname();
        } catch (Exception $exception) {
            report($exception);

            Inertia::flash('error', __('An error occurred while authenticating.'));

            return redirect(route('login', absolute: false));
        }

        $userEmail = is_string($userEmail) && $userEmail !== '' ? mb_strtolower($userEmail) : null;
        $userName = is_string($userName) && $userName !== '' ? $userName : null;

        $socialAccount = SocialAccount::query()->firstOrNew([
            'provider_name' => $provider,
            'provider_user_id' => $socialUser->getId(),
        ]);

        if ($socialAccount->exists) {
            $user = $socialAccount->user;
        } else {
            try {
                $user = DB::transaction(function () use (
                    $resolveOAuthUser,
                    $socialAccount,
                    $userEmail,
                    $userName,
                ): User {
                    $user = $resolveOAuthUser->handle($userEmail, $userName);
                    $socialAccount->user()->associate($user)->save();

                    return $user;
                });
            } catch (OAuthLoginFailed $exception) {
                Inertia::flash('error', $exception->getMessage());

                return redirect(route('login', absolute: false));
            } catch (UniqueConstraintViolationException) {
                Inertia::flash('error', __('An error occurred while authenticating.'));

                return redirect(route('login', absolute: false));
            }
        }

        if (!$isLocalAuthEnabled->handle()) {
            $attributes = $userName === null ? [] : ['name' => $userName];

            $canUpdateEmail = $isValidEmail->handle($userEmail) && !User::query()
                ->whereKeyNot($user->id)
                ->whereRaw('LOWER(email) = LOWER(?)', [$userEmail])
                ->exists();

            if ($canUpdateEmail) {
                $attributes['email'] = $userEmail;
            }

            if ($attributes !== []) {
                $user->update($attributes);
            }
        }

        Auth::login($user, true);

        $redirectUrl = mb_strlen((string) $user->last_visited_url) > 0
            ? $user->last_visited_url
            : route('vaults.index', absolute: false);

        return redirect($redirectUrl);
    }
}
