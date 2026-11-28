<?php

declare(strict_types=1);

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(function (): void {
    config()->set('services.github.client_id', str()->random(20));
    config()->set('services.github.client_secret', str()->random(40));
    config()->set('services.github.redirect', 'http://localhost/oauth/github/callback');
});

it('returns the provider url to link an account', function (): void {
    $user = User::factory()->create();
    $targetUrl = 'https://github.com/login/oauth/authorize';
    Socialite::shouldReceive('driver->redirect->getTargetUrl')->andReturn($targetUrl);

    $this->actingAs($user);

    $response = $this->postJson(route('linked.accounts.store'), ['provider' => 'github']);

    $response->assertOk()->assertJsonPath('url', $targetUrl);
    $response->assertSessionHas('oauth.link', 'github');
});

it('links an account to the current user', function (): void {
    $user = User::factory()->create();
    $providerUserId = fake()->randomNumber(9, true);
    $providerEmail = fake()->email();
    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')
        ->andReturn($providerUserId)
        ->shouldReceive('getName')
        ->andReturn(fake()->name())
        ->shouldReceive('getEmail')
        ->andReturn($providerEmail);
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $this->actingAs($user)->withSession(['oauth.link' => 'github']);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    $socialAccount = $user->socialAccounts()->sole();
    $freshUser = $user->fresh();
    $this->assertAuthenticatedAs($user);
    expect($socialAccount->provider_user_id)->toBe((string) $providerUserId);
    expect($socialAccount->email)->toBe(mb_strtolower($providerEmail));
    expect($socialAccount->last_used_at)->toBeNull();
    expect($freshUser->name)->toBe($user->name);
    expect($freshUser->email)->toBe($user->email);
    $response->assertSessionMissing('oauth.link');
    $response->assertInertiaFlash('status', 'Account linked');
    $response->assertRedirect(route('vaults.index'));
});

it('links an account without storing an invalid provider email', function (): void {
    $user = User::factory()->create();
    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')
        ->andReturn(fake()->randomNumber(9, true))
        ->shouldReceive('getName')
        ->andReturn(fake()->name())
        ->shouldReceive('getEmail')
        ->andReturn('alice@localhost');
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $this->actingAs($user)->withSession(['oauth.link' => 'github']);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    expect($user->socialAccounts()->sole()->email)->toBeNull();
    $response->assertInertiaFlash('status', 'Account linked');
    $response->assertRedirect(route('vaults.index'));
});

it('keeps an account linked to the current user when linking it again', function (): void {
    $user = User::factory()->create();
    $providerUserId = fake()->randomNumber(9, true);
    $socialAccount = $user->socialAccounts()->create([
        'provider_name' => 'github',
        'provider_user_id' => $providerUserId,
    ]);
    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')
        ->andReturn($providerUserId)
        ->shouldReceive('getName')
        ->andReturn($user->name)
        ->shouldReceive('getEmail')
        ->andReturn($user->email);
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $this->actingAs($user)->withSession(['oauth.link' => 'github']);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    expect($user->socialAccounts()->sole()->id)->toBe($socialAccount->id);
    $response->assertInertiaFlash('status', 'Account linked');
    $response->assertRedirect(route('vaults.index'));
});

it('fails to link an unavailable provider', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->postJson(route('linked.accounts.store'), ['provider' => 'gitlab']);

    $response->assertNotFound();
    $response->assertSessionMissing('oauth.link');
});

it('fails to link an account when getting the provider url fails', function (): void {
    $user = User::factory()->create();
    Socialite::shouldReceive('driver->redirect->getTargetUrl')->andThrow(new Exception());

    $this->actingAs($user);

    $response = $this->postJson(route('linked.accounts.store'), ['provider' => 'github']);

    $response->assertNotFound();
    $response->assertSessionMissing('oauth.link');
});

it('fails to link an account without a matching link request', function (array $session): void {
    $user = User::factory()->create();
    Socialite::shouldReceive('driver')->never();

    $this->actingAs($user)->withSession($session);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    expect($user->socialAccounts()->count())->toBe(0);
    $response->assertRedirect(route('vaults.index'));
})->with([
    'no link request' => [[]],
    'link request for another provider' => [['oauth.link' => 'oidc']],
]);

it('fails to link an account linked to another user', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $providerUserId = fake()->randomNumber(9, true);
    $socialAccount = $otherUser->socialAccounts()->create([
        'provider_name' => 'github',
        'provider_user_id' => $providerUserId,
    ]);
    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')
        ->andReturn($providerUserId)
        ->shouldReceive('getName')
        ->andReturn($otherUser->name)
        ->shouldReceive('getEmail')
        ->andReturn($otherUser->email);
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $this->actingAs($user)->withSession(['oauth.link' => 'github']);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    $this->assertAuthenticatedAs($user);
    expect($socialAccount->fresh()->user_id)->toBe($otherUser->id);
    expect($user->socialAccounts()->count())->toBe(0);
    $response->assertInertiaFlash('error', 'This account is linked to another user.');
    $response->assertRedirect(route('vaults.index'));
});

it('fails to link an account when the provider authentication fails', function (): void {
    $user = User::factory()->create();
    Socialite::shouldReceive('driver')->with('github')->andThrow(new Exception());

    $this->actingAs($user)->withSession(['oauth.link' => 'github']);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    expect($user->socialAccounts()->count())->toBe(0);
    $response->assertInertiaFlash('error', 'An error occurred while authenticating.');
    $response->assertRedirect(route('vaults.index'));
});

it('fails to link an account if saving the link fails', function (): void {
    $user = User::factory()->create();
    SocialAccount::creating(function (): never {
        throw new UniqueConstraintViolationException('sqlite', '', [], new Exception());
    });
    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')
        ->andReturn(fake()->randomNumber(9, true))
        ->shouldReceive('getName')
        ->andReturn(fake()->name())
        ->shouldReceive('getEmail')
        ->andReturn(fake()->email());
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $this->actingAs($user)->withSession(['oauth.link' => 'github']);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    $this->assertAuthenticatedAs($user);
    expect($user->socialAccounts()->count())->toBe(0);
    $response->assertInertiaFlash('error', 'An error occurred while authenticating.');
    $response->assertRedirect(route('vaults.index'));
});
