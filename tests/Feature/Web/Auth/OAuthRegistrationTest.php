<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    config()->set('services.github.client_id', str()->random(20));
    config()->set('services.github.client_secret', str()->random(40));
    config()->set('services.github.redirect', 'http://localhost/oauth/github/callback');
    $this->settings = Setting::create();
    app()->bind(Setting::class, fn(): Setting => $this->settings->refresh());
    $this->pendingRegistration = [
        'provider' => 'github',
        'id' => '1234567890',
        'email' => 'alice@example.com',
        'name' => 'Alice',
        'expires_at' => now()->addMinutes(10)->getTimestamp(),
    ];
});

it('shows the account creation confirmation', function (): void {
    $this->withSession(['oauth.pending' => $this->pendingRegistration]);

    $response = $this->get(route('oauth.registration.create'));

    $response->assertOk()->assertInertia(
        fn(Assert $page): Assert => $page->component('auth/OAuthRegistration')
            ->where('email', 'alice@example.com')
            ->where('provider', 'GitHub'),
    );
});

it('sends the first account to the admin settings', function (): void {
    $this->withSession(['oauth.pending' => $this->pendingRegistration]);

    $response = $this->post(route('oauth.registration.store'));

    $user = User::query()->where('email', 'alice@example.com')->sole();
    $this->assertAuthenticatedAs($user);
    expect($user->role)->toBe(UserRole::SUPER_ADMIN);
    expect($this->settings->refresh()->registration)->toBeFalse();
    $response->assertInertiaFlash('review_settings', true);
    $response->assertRedirect(route('admin.settings.edit'));
});

it('creates the account', function (?string $name, string $expectedName): void {
    User::factory()->create();
    $this->withSession(['oauth.pending' => [...$this->pendingRegistration, 'name' => $name]]);

    $response = $this->post(route('oauth.registration.store'));

    $user = User::query()->where('email', 'alice@example.com')->sole();
    $socialAccount = $user->socialAccounts()->sole();
    $this->assertAuthenticatedAs($user);
    expect($user->name)->toBe($expectedName);
    expect($user->password)->toBeNull();
    expect($user->password_verified_at)->toBeNull();
    expect($socialAccount->provider_name)->toBe('github');
    expect($socialAccount->provider_user_id)->toBe('1234567890');
    expect($socialAccount->email)->toBe('alice@example.com');
    expect($socialAccount->last_used_at)->not->toBeNull();
    expect($this->settings->refresh()->registration)->toBeTrue();
    $response->assertSessionMissing('oauth.pending');
    $response->assertInertiaFlashMissing('review_settings');
    $response->assertRedirect(route('vaults.index'));
})->with([
    'with a name from the provider' => ['Alice', 'Alice'],
    'without a name from the provider' => [null, 'alice'],
]);

it('cancels the account creation', function (): void {
    $this->withSession(['oauth.pending' => $this->pendingRegistration]);

    $response = $this->delete(route('oauth.registration.destroy'));

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
    $response->assertSessionMissing('oauth.pending');
    $response->assertRedirect(route('login'));
});

it('fails to confirm an unusable pending registration', function (string $reason, string $method, string $route): void {
    if ($reason !== 'missing') {
        $this->withSession(['oauth.pending' => $this->pendingRegistration]);
    }

    match ($reason) {
        'expired' => $this->travel(10)->minutes(),
        'unavailable provider' => config()->set('services.github.client_id'),
        default => null,
    };

    $response = $this->{$method}(route($route));

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
    $response->assertSessionMissing('oauth.pending');
    $response->assertInertiaFlash('error', 'Sign-in expired. Try again.');
    $response->assertRedirect(route('login'));
})->with([
    'missing' => ['missing'],
    'expired' => ['expired'],
    'unavailable provider' => ['unavailable provider'],
])->with([
    'show' => ['get', 'oauth.registration.create'],
    'create' => ['post', 'oauth.registration.store'],
]);

it('fails to create the account when the email was registered meanwhile', function (): void {
    User::factory()->create(['email' => 'alice@example.com']);
    $this->withSession(['oauth.pending' => $this->pendingRegistration]);

    $response = $this->post(route('oauth.registration.store'));

    $this->assertGuest();
    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('social_accounts', 0);
    $response->assertSessionMissing('oauth.pending');
    $response->assertInertiaFlash('error', 'Email in use. Log in to link GitHub.');
    $response->assertRedirect(route('login'));
});

it('fails to create the account when registration was disabled meanwhile', function (): void {
    $this->settings->update(['registration' => false]);
    $this->withSession(['oauth.pending' => $this->pendingRegistration]);

    $response = $this->post(route('oauth.registration.store'));

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
    $response->assertSessionMissing('oauth.pending');
    $response->assertInertiaFlash('error', 'Registration is currently disabled.');
    $response->assertRedirect(route('login'));
});

it('fails to create the account if linking the account fails', function (): void {
    SocialAccount::creating(function (): never {
        throw new UniqueConstraintViolationException('sqlite', '', [], new Exception());
    });
    $this->withSession(['oauth.pending' => $this->pendingRegistration]);

    $response = $this->post(route('oauth.registration.store'));

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
    Storage::disk('local')->assertDirectoryEmpty('/');
    $response->assertInertiaFlash('error', 'An error occurred while authenticating.');
    $response->assertRedirect(route('login'));
});
