<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('returns a successful response', function (): void {
    $response = $this->get(route('login'));

    $response->assertOk()->assertInertia(
        fn(Assert $page): Assert => $page->component('auth/Login')->where('canLogInWithPassword', true),
    );
});

it('successfully authenticates a user for the first time', function (): void {
    $user = User::factory()->unverifiedPassword()->create();

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    expect($user->fresh()->password_verified_at)->not->toBeNull();
    $response->assertRedirect(route('vaults.index'));
});

it('successfully authenticates a user', function (): void {
    $user = User::factory()->create([
        'last_visited_url' => route('vaults.show', ['vault' => 1], false),
        'password_verified_at' => '2026-01-01 00:00:00',
    ]);

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    expect($user->fresh()->password_verified_at?->toDateTimeString())->toBe('2026-01-01 00:00:00');
    $response->assertRedirect(route('vaults.show', ['vault' => 1]));
});

it('logs out the user and redirects to the login page', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->post(route('logout'));

    $this->assertGuest();
    $response->assertRedirect(route('login'));
});

it('rate limits a user after 5 consecutive login tries', function (): void {
    $email = fake()->email();

    for ($i = 0; $i < 15; $i++) {
        $this->post(route('login'), [
            'email' => $email,
            'password' => 'password',
        ]);
    }

    $response = $this->post(route('login'), [
        'email' => $email,
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors([
        'email' => 'Too many login attempts. Please try again in 60 seconds.',
    ]);
});

it('fails to authenticate a user without a password', function (): void {
    $user = User::factory()->withoutPassword()->create();

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors(['email' => __('auth.failed')]);
});
