<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\CreateOAuthUser;
use App\Actions\ForgetPendingOAuthRegistration;
use App\Actions\GetOAuthPostLogoutRedirectUri;
use App\Actions\GetOAuthProviderName;
use App\Actions\GetPendingOAuthRegistration;
use App\Actions\IsLocalAuthEnabled;
use App\Actions\PullPendingOAuthRegistration;
use App\Data\PendingOAuthRegistration;
use App\Exceptions\OAuthLoginFailed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final readonly class OAuthRegistrationController
{
    public function create(
        GetPendingOAuthRegistration $getPendingOAuthRegistration,
        GetOAuthProviderName $getOAuthProviderName,
    ): Response|RedirectResponse {
        $pendingRegistration = $getPendingOAuthRegistration->handle();

        if (!$pendingRegistration instanceof PendingOAuthRegistration) {
            return $this->expire();
        }

        return Inertia::render('auth/OAuthRegistration', [
            'email' => $pendingRegistration->identity->email,
            'provider' => $getOAuthProviderName->handle($pendingRegistration->provider),
        ]);
    }

    public function store(
        Request $request,
        PullPendingOAuthRegistration $pullPendingOAuthRegistration,
        CreateOAuthUser $createOAuthUser,
    ): RedirectResponse {
        $pendingRegistration = $pullPendingOAuthRegistration->handle();

        if (!$pendingRegistration instanceof PendingOAuthRegistration) {
            return $this->expire();
        }

        try {
            $user = $createOAuthUser->handle($pendingRegistration->provider, $pendingRegistration->identity);
        } catch (OAuthLoginFailed $exception) {
            Inertia::flash('error', $exception->getMessage());

            return redirect(route('login', absolute: false));
        }

        Auth::login($user, true);

        $request->session()->regenerate();

        if ($user->isSuperAdmin()) {
            Inertia::flash('review_settings', true);

            return redirect(route('admin.settings.edit', absolute: false));
        }

        return redirect(route('vaults.index', absolute: false));
    }

    public function destroy(
        ForgetPendingOAuthRegistration $forgetPendingOAuthRegistration,
        IsLocalAuthEnabled $isLocalAuthEnabled,
        GetOAuthPostLogoutRedirectUri $getOAuthPostLogoutRedirectUri,
    ): RedirectResponse|SymfonyResponse {
        $forgetPendingOAuthRegistration->handle();

        if (!$isLocalAuthEnabled->handle()) {
            return Inertia::location($getOAuthPostLogoutRedirectUri->handle());
        }

        return redirect(route('login', absolute: false));
    }

    private function expire(): RedirectResponse
    {
        Inertia::flash('error', __('Sign-in expired. Try again.'));

        return redirect(route('login', absolute: false));
    }
}
