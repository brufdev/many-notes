<?php

declare(strict_types=1);

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(function (): void {
    config()->set('settings.local_auth.enabled', false);
    config()->set('services.github.client_id', str()->random(20));
    config()->set('services.github.client_secret', str()->random(40));
    config()->set('services.github.redirect', 'http://localhost/oauth/github/callback');
    config()->set('services.github.post_logout_redirect_uri', 'https://github.com');
});

it('redirects the user to the OAuth authentication page', function (): void {
    $targetUrl = 'https://github.com/login/oauth/authorize';
    Socialite::shouldReceive('driver->redirect->getTargetUrl')->andReturn($targetUrl);

    $response = $this->get(route('login'));

    $response->assertRedirect($targetUrl);
});

it('keeps the user name and email on OAuth login', function (): void {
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
        ->andReturn(fake()->name())
        ->shouldReceive('getEmail')
        ->andReturn(fake()->email());
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $response = $this->get(route('oauth.store', ['provider' => 'github']));

    $freshUser = $user->fresh();
    $this->assertAuthenticatedAs($user);
    expect($freshUser->name)->toBe($user->name);
    expect($freshUser->email)->toBe($user->email);
    $response->assertRedirect(route('vaults.index'));
});

it('creates an account through OAuth', function (): void {
    $settings = Setting::create();
    app()->bind(Setting::class, fn(): Setting => $settings->refresh());
    $this->withSession(['oauth.pending' => [
        'provider' => 'github',
        'id' => '1234567890',
        'email' => 'alice@example.com',
        'name' => 'Alice',
        'expires_at' => now()->addMinutes(10)->getTimestamp(),
    ]]);

    $response = $this->post(route('oauth.registration.store'));

    $this->assertAuthenticatedAs(User::query()->where('email', 'alice@example.com')->sole());
    $response->assertRedirect(route('vaults.index'));
});

it('cancels the account creation and redirects to the post_logout_redirect_uri', function (): void {
    $this->withSession(['oauth.pending' => [
        'provider' => 'github',
        'id' => '1234567890',
        'email' => 'alice@example.com',
        'name' => 'Alice',
        'expires_at' => now()->addMinutes(10)->getTimestamp(),
    ]]);

    $response = $this->delete(route('oauth.registration.destroy'));

    $response->assertSessionMissing('oauth.pending');
    $response->assertRedirect('https://github.com');
});

it('updates the profile', function (): void {
    $user = User::factory()->create();
    $newName = fake()->name();
    $newEmail = fake()->email();

    $this->actingAs($user);

    $response = $this->patch(route('profile.update'), [
        'name' => $newName,
        'email' => $newEmail,
    ]);

    $freshUser = $user->fresh();
    expect($freshUser->name)->toBe($newName);
    expect($freshUser->email)->toBe($newEmail);
    $response->assertOk();
});

it('unlinks one of many accounts', function (): void {
    config()->set('services.oidc.client_id', str()->random(20));
    $user = User::factory()->create();
    [$socialAccount, $otherSocialAccount] = collect(['github', 'oidc'])->map(
        fn(string $provider) => $user->socialAccounts()->create([
            'provider_name' => $provider,
            'provider_user_id' => fake()->randomNumber(9, true),
        ]),
    )->all();

    $this->actingAs($user);

    $response = $this->deleteJson(route('linked.accounts.destroy', ['socialAccount' => $socialAccount->id]));

    $response->assertNoContent();
    $this->assertModelMissing($socialAccount);
    $this->assertModelExists($otherSocialAccount);
});

it('logs out the user and redirects to the post_logout_redirect_uri', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->post(route('logout'));

    $this->assertGuest();
    $response->assertRedirect('https://github.com');
});

it('falls back to local authentication if post_logout_redirect_uri is missing', function (): void {
    config()->set('services.github.post_logout_redirect_uri');
    $user = User::factory()->create();

    $this->get(route('login'))->assertOk();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('vaults.index'));
});

it('returns 404 when redirecting the user to the provider URL fails', function (): void {
    Exceptions::fake();
    Socialite::shouldReceive('driver->redirect->getTargetUrl')->andThrow(new Exception());

    $response = $this->get(route('login'));

    Exceptions::assertReported(Exception::class);
    $response->assertNotFound();
});

it('does not allow to log in with a password', function (): void {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertNotFound();
});

it('does not allow to register', function (): void {
    $password = fake()->password(8);

    $this->get(route('register'))->assertNotFound();

    $response = $this->post(route('register.store'), [
        'name' => fake()->name(),
        'email' => fake()->email(),
        'password' => $password,
        'password_confirmation' => $password,
    ]);

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
    $response->assertNotFound();
});

it('does not allow to request a password reset link', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    $this->get(route('forgot.password'))->assertNotFound();

    $response = $this->post(route('forgot.password.store'), [
        'email' => $user->email,
    ]);

    Notification::assertNothingSent();
    $response->assertNotFound();
});

it('does not allow to reset the password', function (): void {
    $user = User::factory()->create();
    $token = Password::getRepository()->create($user);
    $newPassword = fake()->password(8);

    $this->get(route('password.reset', ['token' => $token]))->assertNotFound();

    $response = $this->post(route('password.reset.store', ['token' => $token]), [
        'email' => $user->email,
        'password' => $newPassword,
        'password_confirmation' => $newPassword,
    ]);

    expect(Hash::check($newPassword, $user->refresh()->password))->toBeFalse();
    $response->assertNotFound();
});

it('does not allow to update the password', function (): void {
    $user = User::factory()->create();
    $newPassword = fake()->password(8);

    $this->actingAs($user);

    $response = $this->patch(route('password.update'), [
        'current_password' => 'password',
        'password' => $newPassword,
        'password_confirmation' => $newPassword,
    ]);

    expect(Hash::check($newPassword, $user->fresh()->password))->toBeFalse();
    $response->assertForbidden();
});

it('does not allow to unlink the last account', function (): void {
    $user = User::factory()->create();
    $socialAccount = $user->socialAccounts()->create([
        'provider_name' => 'github',
        'provider_user_id' => fake()->randomNumber(9, true),
    ]);

    $this->actingAs($user);

    $response = $this->deleteJson(route('linked.accounts.destroy', ['socialAccount' => $socialAccount->id]));

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['linked_account' => "You can't unlink your last account."]);
    $this->assertModelExists($socialAccount);
});

it('shows the OAuth registration error instead of redirecting', function (
    bool $registration,
    bool $emailInUse,
    string $error,
): void {
    $settings = Setting::create(['registration' => $registration]);
    app()->bind(Setting::class, fn(): Setting => $settings->refresh());

    if ($emailInUse) {
        User::factory()->create(['email' => 'alice@example.com']);
    }

    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')
        ->andReturn(1234567890)
        ->shouldReceive('getName')
        ->andReturn('Alice')
        ->shouldReceive('getEmail')
        ->andReturn('alice@example.com');
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $response = $this->followingRedirects()->get(route('oauth.store', ['provider' => 'github']));

    $this->assertGuest();
    $response->assertOk()->assertInertia(
        fn(Assert $page): Assert => $page->component('auth/Login')
            ->where('canLogInWithPassword', false)
            ->where('providers.0.value', 'github')
            ->hasFlash('error', $error),
    );
})->with([
    'registration disabled' => [false, false, 'Registration is currently disabled.'],
    'email in use' => [true, true, 'Email in use. Ask an admin to link it.'],
]);
