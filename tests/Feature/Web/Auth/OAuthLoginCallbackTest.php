<?php

declare(strict_types=1);

use App\Models\Setting;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(function (): void {
    config()->set('services.github.client_id', str()->random(20));
    config()->set('services.github.client_secret', str()->random(40));
    config()->set('services.github.redirect', 'http://localhost/oauth/github/callback');
});

it('successfully authenticates a linked user', function (): void {
    $user = User::factory()->create([
        'last_visited_url' => route('vaults.show', ['vault' => 1], false),
    ]);
    $providerUserId = fake()->randomNumber(9, true);
    $providerEmail = fake()->email();
    $socialAccount = $user->socialAccounts()->create([
        'provider_name' => 'github',
        'provider_user_id' => $providerUserId,
    ]);
    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')
        ->andReturn($providerUserId)
        ->shouldReceive('getName')
        ->andReturn(fake()->name())
        ->shouldReceive('getEmail')
        ->andReturn(mb_strtoupper($providerEmail));
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    $freshUser = $user->fresh();
    $freshSocialAccount = $socialAccount->fresh();
    $this->assertAuthenticatedAs($user);
    expect($freshUser->name)->toBe($user->name);
    expect($freshUser->email)->toBe($user->email);
    expect($freshSocialAccount->email)->toBe(mb_strtolower($providerEmail));
    expect($freshSocialAccount->last_used_at)->not->toBeNull();
    $response->assertRedirect(route('vaults.show', ['vault' => 1]));
});

it('successfully authenticates a linked user without email', function (): void {
    $user = User::factory()->create();
    $providerUserId = fake()->randomNumber(9, true);
    $user->socialAccounts()->create([
        'provider_name' => 'github',
        'provider_user_id' => $providerUserId,
    ]);
    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')
        ->andReturn($providerUserId)
        ->shouldReceive('getName')
        ->andReturn(null)
        ->shouldReceive('getNickname')
        ->andReturn(null)
        ->shouldReceive('getEmail')
        ->andReturn(null);
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('vaults.index'));
});

it('successfully authenticates a linked Azure user with mail instead of email', function (): void {
    $user = User::factory()->create();
    $providerUserId = fake()->uuid();
    $user->socialAccounts()->create([
        'provider_name' => 'azure',
        'provider_user_id' => $providerUserId,
    ]);
    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')
        ->andReturn($providerUserId)
        ->shouldReceive('getName')
        ->andReturn($user->name)
        ->shouldReceive('getMail')
        ->andReturn($user->email);
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('azure')->andReturn($provider);

    $response = $this->get(route('oauth.store', ['provider' => 'azure']));

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('vaults.index'));
});

it('successfully authenticates a linked user through the generic OpenID Connect provider', function (): void {
    $user = User::factory()->create();
    $providerUserId = fake()->uuid();
    $user->socialAccounts()->create([
        'provider_name' => 'oidc',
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
    Socialite::shouldReceive('driver')->with('oidc')->andReturn($provider);

    $response = $this->get(route('oauth.store', ['provider' => 'oidc']));

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('vaults.index'));
});

it('successfully authenticates a non-registered user', function (): void {
    $settings = Setting::create();
    app()->bind(Setting::class, fn(): Setting => $settings->refresh());
    $email = fake()->email();
    $name = fake()->name();
    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')
        ->andReturn(1234567890)
        ->shouldReceive('getName')
        ->andReturn($name)
        ->shouldReceive('getEmail')
        ->andReturn($email);
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    $user = User::query()->where('email', $email)->sole();
    $socialAccount = $user->socialAccounts()->sole();
    $this->assertAuthenticatedAs($user);
    expect($user->name)->toBe($name);
    expect($user->password)->toBeNull();
    expect($user->password_verified_at)->toBeNull();
    expect($socialAccount->provider_user_id)->toBe('1234567890');
    expect($socialAccount->last_used_at)->not->toBeNull();
    $response->assertRedirect(route('vaults.index'));
});

it('successfully authenticates a non-registered user with a lowercase email', function (): void {
    $settings = Setting::create();
    app()->bind(Setting::class, fn(): Setting => $settings->refresh());
    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')
        ->andReturn(1234567890)
        ->shouldReceive('getName')
        ->andReturn(fake()->name())
        ->shouldReceive('getEmail')
        ->andReturn('Alice@Example.COM');
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    $this->assertAuthenticatedAs(User::query()->where('email', 'alice@example.com')->sole());
    $response->assertRedirect(route('vaults.index'));
});

it('successfully authenticates a non-registered user without name or nickname', function (): void {
    $settings = Setting::create();
    app()->bind(Setting::class, fn(): Setting => $settings->refresh());
    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')
        ->andReturn(1234567890)
        ->shouldReceive('getName')
        ->andReturn(null)
        ->shouldReceive('getNickname')
        ->andReturn(null)
        ->shouldReceive('getEmail')
        ->andReturn('alice@example.com');
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    expect(User::query()->where('email', 'alice@example.com')->sole()->name)->toBe('alice');
    $response->assertRedirect(route('vaults.index'));
});

it('fails to authenticate user', function (): void {
    Socialite::shouldReceive('driver')->with('github')->andThrow(new Exception());

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    $this->assertGuest();
    $response->assertInertiaFlash('error', 'An error occurred while authenticating.');
    $response->assertRedirect(route('login'));
});

it('fails to authenticate a non-registered user without email', function (): void {
    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')
        ->andReturn(1234567890)
        ->shouldReceive('getName')
        ->andReturn(fake()->name())
        ->shouldReceive('getEmail')
        ->andReturn(null);
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
    $response->assertInertiaFlash('error', 'The provider sent no email address.');
    $response->assertRedirect(route('login'));
});

it('fails to authenticate a non-registered user with an invalid email', function (string $email): void {
    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')
        ->andReturn(1234567890)
        ->shouldReceive('getName')
        ->andReturn(fake()->name())
        ->shouldReceive('getEmail')
        ->andReturn($email);
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
    $response->assertInertiaFlash('error', 'The provider sent an invalid email address.');
    $response->assertRedirect(route('login'));
})->with(['alice', 'alice@localhost', str_repeat('a', 250) . '@example.com']);

it('fails to authenticate a non-registered user when registration is disabled', function (): void {
    $settings = Setting::create([
        'registration' => false,
    ]);
    app()->bind(Setting::class, fn(): Setting => $settings->refresh());
    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')
        ->andReturn(1234567890)
        ->shouldReceive('getName')
        ->andReturn('Name')
        ->shouldReceive('getEmail')
        ->andReturn('valid@email.com');
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
    $response->assertInertiaFlash('error', 'Registration is currently disabled.');
    $response->assertRedirect(route('login'));
});

it('fails to authenticate a registered user that is not linked', function (): void {
    $user = User::factory()->create(['email' => 'alice@example.com']);
    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')
        ->andReturn(1234567890)
        ->shouldReceive('getName')
        ->andReturn($user->name)
        ->shouldReceive('getEmail')
        ->andReturn('Alice@Example.COM');
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    $this->assertGuest();
    expect($user->socialAccounts()->count())->toBe(0);
    $this->assertDatabaseCount('users', 1);
    $response->assertInertiaFlash('error', 'Email in use. Log in to link GitHub.');
    $response->assertRedirect(route('login'));
});

it('fails to authenticate a non-registered user if linking the account fails', function (): void {
    $settings = Setting::create();
    app()->bind(Setting::class, fn(): Setting => $settings->refresh());
    SocialAccount::creating(function (): never {
        throw new UniqueConstraintViolationException('sqlite', '', [], new Exception());
    });
    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')
        ->andReturn(1234567890)
        ->shouldReceive('getName')
        ->andReturn(fake()->name())
        ->shouldReceive('getEmail')
        ->andReturn('alice@example.com');
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
    Storage::disk('local')->assertDirectoryEmpty('/');
    $response->assertInertiaFlash('error', 'An error occurred while authenticating.');
    $response->assertRedirect(route('login'));
});
