<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

beforeEach(function (): void {
    config()->set('settings.demo.enabled', true);
});

it('starts the demo with a new account', function (): void {
    User::factory()->superAdmin()->create();

    $response = $this->post(route('demo.registration.store'));

    $user = User::query()->where('role', UserRole::USER)->sole();
    $vault = $user->vaults()->sole();
    $this->assertAuthenticatedAs($user);
    expect($user->email)->toMatch('/^[a-z0-9]{8}@demo\.invalid$/');
    expect($user->name)->toBe('Demo ' . Str::upper(Str::substr($user->email, 0, 4)));
    expect($vault->name)->toBe('Starter Vault');
    $response->assertRedirect(route('vaults.show', $vault));
});

it('does not start the demo when demo mode is disabled', function (): void {
    config()->set('settings.demo.enabled', false);
    User::factory()->superAdmin()->create();

    $response = $this->post(route('demo.registration.store'));

    $response->assertNotFound();
    $this->assertGuest();
    $this->assertDatabaseCount('users', 1);
});

it('does not start the demo without a super admin', function (): void {
    $response = $this->post(route('demo.registration.store'));

    $response->assertRedirect(route('login'));
    $response->assertInertiaFlash('error', "The demo isn't ready. Try again soon.");
    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});

it('limits demo starts to 10 per minute per IP', function (): void {
    User::factory()->superAdmin()->create();

    for ($start = 1; $start <= 10; $start++) {
        $this->post(route('demo.registration.store'))->assertRedirect();
        Auth::logout();
    }

    $response = $this->post(route('demo.registration.store'));

    $response->assertRedirect(route('login'));
    $response->assertInertiaFlash('error', 'Too many demos started. Try again soon.');
    $this->assertDatabaseCount('users', 11);
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
        ->post(route('demo.registration.store'))
        ->assertRedirect();
    $this->assertDatabaseCount('users', 12);
});

it('limits demo starts to 60 per hour per IP', function (): void {
    // Fill the hour without creating accounts
    for ($minute = 1; $minute <= 6; $minute++) {
        for ($start = 1; $start <= 10; $start++) {
            $this->post(route('demo.registration.store'))
                ->assertInertiaFlash('error', "The demo isn't ready. Try again soon.");
        }

        $this->travel(1)->minutes();
    }

    // Let the next start succeed if not throttled
    User::factory()->superAdmin()->create();

    $response = $this->post(route('demo.registration.store'));

    $response->assertRedirect(route('login'));
    $response->assertInertiaFlash('error', 'Too many demos started. Try again soon.');
    $this->assertDatabaseCount('users', 1);
});
