<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\FindOAuthLinkToken;
use App\Actions\GetOAuthProviderName;
use App\Actions\GetOAuthRedirectUrl;
use App\Models\OAuthLinkToken;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final readonly class OAuthLinkController
{
    public function create(
        string $token,
        FindOAuthLinkToken $findOAuthLinkToken,
        GetOAuthProviderName $getOAuthProviderName,
    ): Response {
        $linkToken = $findOAuthLinkToken->handle($token);

        return Inertia::render('auth/OAuthLink', [
            'token' => $token,
            'account' => $linkToken instanceof OAuthLinkToken
                ? [
                    'name' => $linkToken->user->name,
                    'email' => $linkToken->user->email,
                    'provider' => $getOAuthProviderName->handle($linkToken->provider),
                ]
                : null,
        ]);
    }

    public function store(
        string $token,
        Request $request,
        FindOAuthLinkToken $findOAuthLinkToken,
        GetOAuthRedirectUrl $getOAuthRedirectUrl,
    ): SymfonyResponse {
        $linkToken = $findOAuthLinkToken->handle($token);

        if (!$linkToken instanceof OAuthLinkToken) {
            return redirect(route('oauth.link.create', ['token' => $token], false));
        }

        $url = $getOAuthRedirectUrl->handle($linkToken->provider);

        abort_if($url === null, 404);

        $request->session()->put(OAuthLinkToken::SESSION_KEY, $token);

        return Inertia::location($url);
    }
}
