<?php

declare(strict_types=1);

use App\Actions\CreateUser;
use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\User;

it('returns a successful response', function (): void {
    $response = $this->get(route('register'));

    $response->assertStatus(200);
});

it('returns 404 if the registration is not enabled', function (): void {
    $settings = Setting::create([
        'registration' => false,
    ]);
    app()->bind(Setting::class, fn(): Setting => $settings->refresh());

    $response = $this->get(route('register'));

    $response->assertStatus(404);
});

it('sends the first account to the admin settings', function (): void {
    $password = fake()->password(8);
    $email = fake()->email();

    $response = $this->post(route('register'), [
        'name' => fake()->name(),
        'email' => $email,
        'password' => $password,
        'password_confirmation' => $password,
    ]);

    $this->assertAuthenticated();
    $user = User::query()->where('email', $email)->sole();
    expect($user->role)->toBe(UserRole::SUPER_ADMIN);
    expect($user->vaults()->sole()->name)->toBe('Starter Vault');
    expect(app(Setting::class)->fresh()->registration)->toBeFalse();
    $response->assertInertiaFlash('review_settings', true);
    $response->assertRedirect(route('admin.settings.edit'));
});

it('successfully registers a user', function (): void {
    User::factory()->create();
    $password = fake()->password(8);
    $email = fake()->email();

    $response = $this->post(route('register'), [
        'name' => fake()->name(),
        'email' => $email,
        'password' => $password,
        'password_confirmation' => $password,
    ]);

    $this->assertAuthenticated();
    expect(User::query()->where('email', $email)->sole()->password_verified_at)->not->toBeNull();
    expect(app(Setting::class)->fresh()->registration)->toBeTrue();
    $response->assertInertiaFlashMissing('review_settings');
    $response->assertRedirect(route('vaults.index'));
});

it('fails to register a user using an existing email', function (): void {
    $user = User::factory()->create();
    $password = fake()->password(8);

    $response = $this->post(route('register'), [
        'name' => fake()->name(),
        'email' => $user->email,
        'password' => $password,
        'password_confirmation' => $password,
    ]);

    $response->assertSessionHasErrors('email');
});

it('fails to register a user using an email without a valid domain', function (): void {
    $password = fake()->password(8);

    $response = $this->post(route('register'), [
        'name' => fake()->name(),
        'email' => 'alice@localhost',
        'password' => $password,
        'password_confirmation' => $password,
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('email');
});

it('sets the first registered user as Super Admin and the rest as User', function (): void {
    $user1 = new CreateUser()->handle([
        'name' => fake()->name(),
        'email' => fake()->email(),
        'password' => fake()->password(8),
    ]);

    $user2 = new CreateUser()->handle([
        'name' => fake()->name(),
        'email' => fake()->email(),
        'password' => fake()->password(8),
    ]);

    expect($user1->role)->toBe(UserRole::SUPER_ADMIN);
    expect($user2->role)->toBe(UserRole::USER);
});
