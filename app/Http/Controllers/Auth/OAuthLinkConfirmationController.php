<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\CompleteOAuthLink;
use App\Actions\FindOAuthLinkToken;
use App\Actions\GetOAuthProviderName;
use App\Data\PendingOAuthLink;
use App\Exceptions\OAuthLoginFailed;
use App\Models\OAuthLinkToken;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

final readonly class OAuthLinkConfirmationController
{
    public function create(
        string $token,
        Request $request,
        FindOAuthLinkToken $findOAuthLinkToken,
        GetOAuthProviderName $getOAuthProviderName,
    ): Response|RedirectResponse {
        $pendingLink = PendingOAuthLink::fromSession($request->session()->get(PendingOAuthLink::SESSION_KEY));
        $linkToken = $findOAuthLinkToken->handle($token);

        if (
            !$pendingLink instanceof PendingOAuthLink
            || $pendingLink->token !== $token
            || !$linkToken instanceof OAuthLinkToken
        ) {
            return $this->restart($request, $token);
        }

        $identity = $pendingLink->identity;

        return Inertia::render('auth/OAuthLinkConfirm', [
            'token' => $token,
            'provider' => $getOAuthProviderName->handle($linkToken->provider),
            'identity' => $identity->email ?? $identity->name ?? $identity->id,
            'account' => [
                'name' => $linkToken->user->name,
                'email' => $linkToken->user->email,
            ],
        ]);
    }

    public function store(
        string $token,
        Request $request,
        FindOAuthLinkToken $findOAuthLinkToken,
        CompleteOAuthLink $completeOAuthLink,
    ): RedirectResponse {
        $pendingLink = PendingOAuthLink::fromSession($request->session()->pull(PendingOAuthLink::SESSION_KEY));
        $linkToken = $findOAuthLinkToken->handle($token);

        if (
            !$pendingLink instanceof PendingOAuthLink
            || $pendingLink->token !== $token
            || !$linkToken instanceof OAuthLinkToken
        ) {
            return $this->restart($request, $token);
        }

        try {
            $user = $completeOAuthLink->handle($linkToken->id, $linkToken->provider, $pendingLink->identity);
        } catch (OAuthLoginFailed $exception) {
            Inertia::flash('error', $exception->getMessage());

            return redirect(route($request->user() instanceof User ? 'vaults.index' : 'login', absolute: false));
        }

        if ($request->user() instanceof User && $request->user()->id !== $user->id) {
            Auth::logout();
            $request->session()->invalidate();
        }

        Auth::login($user, true);

        $request->session()->regenerate();

        Inertia::flash('status', __('Account linked'));

        $redirectUrl = mb_strlen((string) $user->last_visited_url) > 0
            ? (string) $user->last_visited_url
            : route('vaults.index', absolute: false);

        return redirect($redirectUrl);
    }

    public function destroy(string $token, Request $request): RedirectResponse
    {
        return $this->restart($request, $token);
    }

    private function restart(Request $request, string $token): RedirectResponse
    {
        $request->session()->forget(PendingOAuthLink::SESSION_KEY);

        return redirect(route('oauth.link.create', ['token' => $token], false));
    }
}
