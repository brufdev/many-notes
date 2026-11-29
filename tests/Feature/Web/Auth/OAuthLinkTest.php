<?php

declare(strict_types=1);

use App\Models\OAuthLinkToken;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(function (): void {
    config()->set('services.github.client_id', str()->random(20));
    config()->set('services.github.client_secret', str()->random(40));
    config()->set('services.github.redirect', 'http://localhost/oauth/github/callback');
    $this->user = User::factory()->withoutPassword()->create();
    $this->token = str()->random(64);
    $this->linkToken = OAuthLinkToken::factory()->for($this->user)->create([
        'token_hash' => hash('sha256', (string) $this->token),
    ]);
    $this->pendingLink = [
        'token' => $this->token,
        'id' => '1234567890',
        'email' => 'bob@example.com',
        'name' => 'Bob',
    ];
    $this->mockSocialiteUser = function (): void {
        $abstractUser = Mockery::mock(SocialiteUser::class);
        $abstractUser->shouldReceive('getId')
            ->andReturn(1234567890)
            ->shouldReceive('getName')
            ->andReturn('Bob')
            ->shouldReceive('getEmail')
            ->andReturn('bob@example.com');
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($abstractUser);
        Socialite::shouldReceive('driver')->with('github')->andReturn($provider);
    };
});

it('shows the account to link', function (bool $isSignedIn): void {
    if ($isSignedIn) {
        $this->actingAs(User::factory()->create());
    }

    $response = $this->get(route('oauth.link.create', ['token' => $this->token]));

    $response->assertOk()->assertInertia(
        fn(Assert $page): Assert => $page->component('auth/OAuthLink')
            ->where('token', $this->token)
            ->where('account', [
                'name' => $this->user->name,
                'email' => $this->user->email,
                'provider' => 'GitHub',
            ]),
    );
    expect($this->linkToken->fresh()->used_at)->toBeNull();
})->with([
    'as a guest' => [false],
    'as a signed in user' => [true],
]);

it('redirects to the provider to link the account', function (): void {
    $targetUrl = 'https://github.com/login/oauth/authorize';
    Socialite::shouldReceive('driver->redirect->getTargetUrl')->andReturn($targetUrl);

    $response = $this->post(route('oauth.link.store', ['token' => $this->token]));

    $response->assertSessionHas('oauth.link_token', $this->token);
    $response->assertRedirect($targetUrl);
    expect($this->linkToken->fresh()->used_at)->toBeNull();
});

it('asks to confirm the identity at the callback', function (bool $isSignedIn): void {
    $currentUser = User::factory()->create();
    if ($isSignedIn) {
        $this->actingAs($currentUser);
        $this->withSession(['oauth.link' => 'github']);
    }
    ($this->mockSocialiteUser)();
    $this->withSession(['oauth.link_token' => $this->token]);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    $isSignedIn ? $this->assertAuthenticatedAs($currentUser) : $this->assertGuest();
    $this->assertDatabaseCount('social_accounts', 0);
    expect($this->linkToken->fresh()->used_at)->toBeNull();
    $response->assertSessionMissing('oauth.link_token');
    $response->assertSessionHas('oauth.pending_link', $this->pendingLink);
    $response->assertRedirect(route('oauth.link.confirm.create', ['token' => $this->token]));
})->with([
    'as a guest' => [false],
    'as a signed in user' => [true],
]);

it('shows the identity to link', function (): void {
    $this->withSession(['oauth.pending_link' => $this->pendingLink]);

    $response = $this->get(route('oauth.link.confirm.create', ['token' => $this->token]));

    $response->assertOk()->assertInertia(
        fn(Assert $page): Assert => $page->component('auth/OAuthLinkConfirm')
            ->where('token', $this->token)
            ->where('provider', 'GitHub')
            ->where('identity', 'bob@example.com')
            ->where('account', ['name' => $this->user->name, 'email' => $this->user->email]),
    );
});

it('links the identity and logs in the target user', function (bool $isSignedIn): void {
    if ($isSignedIn) {
        $this->actingAs(User::factory()->create());
        $this->withSession(['previous_user_data' => true]);
    }
    $this->withSession(['oauth.pending_link' => $this->pendingLink]);

    $response = $this->post(route('oauth.link.confirm.store', ['token' => $this->token]));

    $socialAccount = $this->user->socialAccounts()->sole();
    $this->assertAuthenticatedAs($this->user);
    expect($socialAccount->provider_user_id)->toBe('1234567890');
    expect($socialAccount->email)->toBe('bob@example.com');
    expect($socialAccount->last_used_at)->not->toBeNull();
    expect($this->linkToken->fresh()->used_at)->not->toBeNull();
    $response->assertSessionMissing('oauth.pending_link');
    $response->assertSessionMissing('previous_user_data');
    $response->assertInertiaFlash('status', 'Account linked');
    $response->assertRedirect(route('vaults.index'));
})->with([
    'as a guest' => [false],
    'as another user' => [true],
]);

it('cancels the link', function (): void {
    $this->withSession(['oauth.pending_link' => $this->pendingLink]);

    $response = $this->delete(route('oauth.link.confirm.destroy', ['token' => $this->token]));

    $this->assertDatabaseCount('social_accounts', 0);
    expect($this->linkToken->fresh()->used_at)->toBeNull();
    $response->assertSessionMissing('oauth.pending_link');
    $response->assertRedirect(route('oauth.link.create', ['token' => $this->token]));
});

it('discards a started link on a new OAuth redirect', function (): void {
    Socialite::shouldReceive('driver->redirect->getTargetUrl')->andReturn('https://github.com');
    $this->withSession(['oauth.link_token' => $this->token]);

    $response = $this->get(route('oauth', ['provider' => 'github']));

    $response->assertSessionMissing('oauth.link_token');
});

it('discards a pending confirmation on a new OAuth callback', function (): void {
    Socialite::shouldReceive('driver')->with('github')->andThrow(new Exception());
    $this->withSession(['oauth.pending_link' => $this->pendingLink]);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    $response->assertSessionMissing('oauth.pending_link');
});

it('shows an expired link for an unusable request', function (string $reason): void {
    match ($reason) {
        'expired' => $this->travel(15)->minutes(),
        'used' => $this->linkToken->update(['used_at' => now()]),
        'unavailable provider' => config()->set('services.github.client_id'),
        default => $this->token = 'unknown',
    };

    $response = $this->get(route('oauth.link.create', ['token' => $this->token]));

    $response->assertOk()->assertInertia(
        fn(Assert $page): Assert => $page->component('auth/OAuthLink')->where('account', null),
    );
    $this->post(route('oauth.link.store', ['token' => $this->token]))
        ->assertSessionMissing('oauth.link_token')
        ->assertRedirect(route('oauth.link.create', ['token' => $this->token]));
})->with(['unknown token', 'expired', 'used', 'unavailable provider']);

it('fails to use the link at the callback', function (string $reason, string $error): void {
    match ($reason) {
        'expired' => $this->travel(15)->minutes(),
        'used' => $this->linkToken->update(['used_at' => now()]),
        'other provider' => $this->linkToken->update(['provider' => 'oidc']),
        'identity of another user' => User::factory()->create()->socialAccounts()->create([
            'provider_name' => 'github',
            'provider_user_id' => '1234567890',
        ]),
        default => Socialite::shouldReceive('driver')->with('github')->andThrow(new Exception()),
    };
    if ($reason !== 'provider error') {
        ($this->mockSocialiteUser)();
    }
    $usedAt = $this->linkToken->fresh()->used_at;
    $this->withSession(['oauth.link_token' => $this->token]);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    $this->assertGuest();
    expect($this->user->socialAccounts()->count())->toBe(0);
    expect($this->linkToken->fresh()->used_at)->toEqual($usedAt);
    $response->assertSessionMissing('oauth.pending_link');
    $response->assertInertiaFlash('error', $error);
    $response->assertRedirect(route('login'));
})->with([
    'expired' => ['expired', 'Link expired. Ask for a new one.'],
    'used' => ['used', 'Link expired. Ask for a new one.'],
    'other provider' => ['other provider', 'Link expired. Ask for a new one.'],
    'identity of another user' => ['identity of another user', 'This account is linked to another user.'],
    'provider error' => ['provider error', 'An error occurred while authenticating.'],
]);

it('fails to confirm an unusable pending link', function (string $reason, string $method, string $route): void {
    $this->withSession(['oauth.pending_link' => match ($reason) {
        'missing' => null,
        'another link' => [...$this->pendingLink, 'token' => 'another'],
        default => $this->pendingLink,
    }]);
    if ($reason === 'expired') {
        $this->travel(15)->minutes();
    }
    if ($reason === 'used') {
        $this->linkToken->update(['used_at' => now()]);
    }

    $response = $this->{$method}(route($route, ['token' => $this->token]));

    $this->assertGuest();
    $this->assertDatabaseCount('social_accounts', 0);
    $response->assertSessionMissing('oauth.pending_link');
    $response->assertRedirect(route('oauth.link.create', ['token' => $this->token]));
})->with(['missing', 'another link', 'expired', 'used'])->with([
    'show' => ['get', 'oauth.link.confirm.create'],
    'link' => ['post', 'oauth.link.confirm.store'],
]);

it('fails to link an identity linked meanwhile and keeps the link usable', function (): void {
    User::factory()->create()->socialAccounts()->create([
        'provider_name' => 'github',
        'provider_user_id' => '1234567890',
    ]);
    $this->withSession(['oauth.pending_link' => $this->pendingLink]);

    $response = $this->post(route('oauth.link.confirm.store', ['token' => $this->token]));

    $this->assertGuest();
    expect($this->user->socialAccounts()->count())->toBe(0);
    expect($this->linkToken->fresh()->used_at)->toBeNull();
    $response->assertInertiaFlash('error', 'This account is linked to another user.');
    $response->assertRedirect(route('login'));
});
