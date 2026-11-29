<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Password;

it('updates the email of the super admin', function (): void {
    $superAdmin = User::factory()->superAdmin()->create(['email' => 'Bob@example.com']);
    Password::createToken($superAdmin);

    $this->artisan('users:update-super-admin-email', ['email' => 'bob@example.com'])
        ->expectsOutputToContain('bob@example.com')
        ->assertSuccessful();

    expect($superAdmin->fresh()->email)->toBe('bob@example.com');
    $this->assertDatabaseCount('password_reset_tokens', 0);
});

it('fails with an invalid email', function (string $email, string $error): void {
    User::factory()->create(['email' => 'alice@example.com']);
    $superAdmin = User::factory()->superAdmin()->create(['email' => 'bob@example.com']);

    $this->artisan('users:update-super-admin-email', ['email' => $email])
        ->expectsOutputToContain($error)
        ->assertFailed();

    expect($superAdmin->fresh()->email)->toBe('bob@example.com');
})->with([
    'with capitals' => ['Robert@example.com', 'must be lowercase'],
    'not an email' => ['robert', 'valid email address'],
    'of another user' => ['alice@example.com', 'already been taken'],
]);

it('fails without a super admin', function (): void {
    User::factory()->create();

    $this->artisan('users:update-super-admin-email', ['email' => 'bob@example.com'])
        ->expectsOutputToContain('There is no Super Admin')
        ->assertFailed();
});
