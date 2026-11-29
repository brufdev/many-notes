<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;

it('creates a password url for the super admin', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->artisan('users:create-super-admin-password-link')
        ->expectsOutputToContain($superAdmin->email)
        ->expectsOutputToContain('/reset-password/')
        ->assertSuccessful();

    $this->assertDatabaseHas('password_reset_tokens', ['email' => $superAdmin->email]);
});

it('fails to create a password url', function (
    UserRole $role,
    string $email,
    bool $isLocalAuthEnabled,
    string $error,
): void {
    User::factory()->create(['role' => $role, 'email' => $email]);

    if (!$isLocalAuthEnabled) {
        disableLocalAuth();
    }

    $this->artisan('users:create-super-admin-password-link')
        ->expectsOutputToContain($error)
        ->assertFailed();

    $this->assertDatabaseCount('password_reset_tokens', 0);
})->with([
    'with local auth disabled' => [UserRole::SUPER_ADMIN, 'bob@example.com', false, 'Local auth is disabled'],
    'with capitals in the email' => [UserRole::SUPER_ADMIN, 'Bob@example.com', true, 'users:update-super-admin-email'],
    'without a super admin' => [UserRole::USER, 'bob@example.com', true, 'There is no Super Admin'],
]);
