<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\FetchOAuthIdentity;
use App\Actions\GetOAuthRedirectUrl;
use App\Actions\IsLocalAuthEnabled;
use App\Actions\IsValidEmail;
use App\Actions\LinkOAuthAccount;
use App\Actions\ResolveOAuthUser;
use App\Data\OAuthIdentity;
use App\Exceptions\OAuthLoginFailed;
use App\Http\Requests\Auth\OAuthRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

final readonly class OAuthController
{
    public function create(OAuthRequest $request, GetOAuthRedirectUrl $getOAuthRedirectUrl): Response
    {
        $url = $getOAuthRedirectUrl->handle($request->safe()->string('provider')->value());

        abort_if($url === null, 404);

        return Inertia::location($url);
    }

    public function store(
        OAuthRequest $request,
        IsLocalAuthEnabled $isLocalAuthEnabled,
        FetchOAuthIdentity $fetchOAuthIdentity,
        LinkOAuthAccount $linkOAuthAccount,
        ResolveOAuthUser $resolveOAuthUser,
    ): RedirectResponse {
        $provider = $request->safe()->string('provider')->value();
        $linkProvider = $request->session()->pull('oauth.link');
        $currentUser = $request->user();

        if ($currentUser instanceof User && $linkProvider !== $provider) {
            return $this->redirectHome($currentUser);
        }

        try {
            $identity = $fetchOAuthIdentity->handle($provider);

            if ($currentUser instanceof User) {
                $linkOAuthAccount->handle($currentUser, $provider, $identity);

                Inertia::flash('status', __('Account linked'));

                return $this->redirectHome($currentUser);
            }

            $user = $resolveOAuthUser->handle($provider, $identity);
        } catch (OAuthLoginFailed $exception) {
            return $this->fail($currentUser, $exception->getMessage());
        }

        if (!$isLocalAuthEnabled->handle()) {
            $this->syncUser($user, $identity);
        }

        Auth::login($user, true);

        $request->session()->regenerate();

        return $this->redirectHome($user);
    }

    private function syncUser(User $user, OAuthIdentity $identity): void
    {
        $attributes = $identity->name === null ? [] : ['name' => $identity->name];

        $canUpdateEmail = app(IsValidEmail::class)->handle($identity->email) && !User::query()
            ->whereKeyNot($user->id)
            ->whereRaw('LOWER(email) = LOWER(?)', [$identity->email])
            ->exists();

        if ($canUpdateEmail) {
            $attributes['email'] = $identity->email;
        }

        if ($attributes !== []) {
            $user->update($attributes);
        }
    }

    private function fail(?User $user, string $error): RedirectResponse
    {
        Inertia::flash('error', $error);

        return $user instanceof User
            ? $this->redirectHome($user)
            : redirect(route('login', absolute: false));
    }

    private function redirectHome(User $user): RedirectResponse
    {
        $redirectUrl = mb_strlen((string) $user->last_visited_url) > 0
            ? (string) $user->last_visited_url
            : route('vaults.index', absolute: false);

        return redirect($redirectUrl);
    }
}
