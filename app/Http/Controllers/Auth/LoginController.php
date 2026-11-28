<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\GetAvailableOAuthProviders;
use App\Actions\GetOAuthPostLogoutRedirectUri;
use App\Actions\GetOAuthRedirectUrl;
use App\Actions\IsLocalAuthEnabled;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Setting;
use App\Support\AvailableOAuthProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final readonly class LoginController
{
    public function create(
        Request $request,
        GetAvailableOAuthProviders $getAvailableOAuthProviders,
        IsLocalAuthEnabled $isLocalAuthEnabled,
        GetOAuthRedirectUrl $getOAuthRedirectUrl,
    ): Response|SymfonyResponse {
        $providers = array_values(array_map(
            fn(AvailableOAuthProvider $provider): array => $provider->toArray(),
            $getAvailableOAuthProviders->handle(),
        ));
        $localAuthEnabled = $isLocalAuthEnabled->handle();
        $hasError = isset(Inertia::getFlashed($request)['error']);

        if ($providers !== [] && !$localAuthEnabled && !$hasError) {
            $url = $getOAuthRedirectUrl->handle($providers[0]['value']);

            abort_if($url === null, 404);

            return Inertia::location($url);
        }

        return Inertia::render('auth/Login', [
            'providers' => $providers,
            'canLogInWithPassword' => $localAuthEnabled,
            'canResetPassword' => config('mail.default') !== 'log',
            'canRegister' => app(Setting::class)->registration,
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $user = $request->validateCredentials();

        if ($user->password_verified_at === null) {
            $user->forceFill(['password_verified_at' => now()])->save();
        }

        Auth::login($user, $request->boolean('remember'));

        $request->session()->regenerate();

        $redirectUrl = mb_strlen((string) $user->last_visited_url) > 0
            ? $user->last_visited_url
            : route('vaults.index', absolute: false);

        return redirect()->intended($redirectUrl);
    }

    public function destroy(
        Request $request,
        IsLocalAuthEnabled $isLocalAuthEnabled,
        GetOAuthPostLogoutRedirectUri $getOAuthPostLogoutRedirectUri,
    ): RedirectResponse|SymfonyResponse {
        if (!$isLocalAuthEnabled->handle()) {
            $postLogoutRedirectUri = $getOAuthPostLogoutRedirectUri->handle();
        } else {
            $postLogoutRedirectUri = route('login', absolute: false);
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if (str_starts_with($postLogoutRedirectUri, 'http')) {
            return Inertia::location($postLogoutRedirectUri);
        }

        return redirect($postLogoutRedirectUri);
    }
}
