<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\FetchOAuthIdentity;
use App\Actions\FindOAuthUser;
use App\Actions\ForgetPendingOAuthRegistration;
use App\Actions\GetOAuthRedirectUrl;
use App\Actions\LinkOAuthAccount;
use App\Actions\StorePendingOAuthLink;
use App\Actions\StorePendingOAuthRegistration;
use App\Actions\ValidateOAuthRegistration;
use App\Data\PendingOAuthLink;
use App\Exceptions\OAuthLoginFailed;
use App\Http\Requests\Auth\OAuthRequest;
use App\Models\OAuthLinkToken;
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
        FetchOAuthIdentity $fetchOAuthIdentity,
        LinkOAuthAccount $linkOAuthAccount,
        FindOAuthUser $findOAuthUser,
        ValidateOAuthRegistration $validateOAuthRegistration,
        ForgetPendingOAuthRegistration $forgetPendingOAuthRegistration,
        StorePendingOAuthRegistration $storePendingOAuthRegistration,
        StorePendingOAuthLink $storePendingOAuthLink,
    ): RedirectResponse {
        $forgetPendingOAuthRegistration->handle();
        $request->session()->forget(PendingOAuthLink::SESSION_KEY);

        $provider = $request->safe()->string('provider')->value();
        $linkProvider = $request->session()->pull('oauth.link');
        $linkToken = $request->session()->pull(OAuthLinkToken::SESSION_KEY);
        $currentUser = $request->user();

        if (is_string($linkToken)) {
            try {
                $storePendingOAuthLink->handle($linkToken, $provider, $fetchOAuthIdentity->handle($provider));
            } catch (OAuthLoginFailed $exception) {
                return $this->fail($currentUser, $exception->getMessage());
            }

            return redirect(route('oauth.link.confirm.create', ['token' => $linkToken], false));
        }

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

            $user = $findOAuthUser->handle($provider, $identity);

            if (!$user instanceof User) {
                $validateOAuthRegistration->handle($provider, $identity);
                $storePendingOAuthRegistration->handle($provider, $identity);

                return redirect(route('oauth.registration.create', absolute: false));
            }
        } catch (OAuthLoginFailed $exception) {
            return $this->fail($currentUser, $exception->getMessage());
        }

        Auth::login($user, true);

        $request->session()->regenerate();

        return $this->redirectHome($user);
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
