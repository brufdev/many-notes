<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Password;

it('updates the email of a user', function (string $state, string $email): void {
    $user = User::factory()->create(['email' => 'Bob@example.com']);
    Password::createToken($user);

    $this->actingAs(User::factory()->{$state}()->create());

    $response = $this->patchJson(route('admin.users.update', ['user' => $user->id]), ['email' => $email]);

    $response->assertNoContent();
    expect($user->fresh()->email)->toBe($email);
    $this->assertDatabaseCount('password_reset_tokens', 0);
})->with([
    'a new email' => ['admin', 'bob@example.com'],
    'a placeholder email' => ['superAdmin', 'user-1-k3j9x2ab@many-notes.invalid'],
]);

it('keeps the current email of a user', function (): void {
    $user = User::factory()->create(['email' => 'bob@example.com']);

    $this->actingAs(User::factory()->admin()->create());

    $response = $this->patchJson(route('admin.users.update', ['user' => $user->id]), [
        'email' => 'bob@example.com',
    ]);

    $response->assertNoContent();
    expect($user->fresh()->email)->toBe('bob@example.com');
});

it('fails to update the email with an invalid one', function (string $email): void {
    User::factory()->create(['email' => 'alice@example.com']);
    $user = User::factory()->create(['email' => 'bob@example.com']);

    $this->actingAs(User::factory()->admin()->create());

    $response = $this->patchJson(route('admin.users.update', ['user' => $user->id]), ['email' => $email]);

    $response->assertUnprocessable()->assertJsonValidationErrors('email');
    expect($user->fresh()->email)->toBe('bob@example.com');
})->with([
    'with capitals' => ['Robert@example.com'],
    'not an email' => ['robert'],
    'of another user' => ['alice@example.com'],
]);

it('fails to update the email without permission', function (UserRole $actor, UserRole $target): void {
    $user = User::factory()->create(['email' => 'bob@example.com', 'role' => $target]);

    $this->actingAs(User::factory()->create(['role' => $actor]));

    $response = $this->patchJson(route('admin.users.update', ['user' => $user->id]), [
        'email' => 'robert@example.com',
    ]);

    $response->assertForbidden();
    expect($user->fresh()->email)->toBe('bob@example.com');
})->with('unauthorized user managers');

it('fails to update the email for guests', function (): void {
    $user = User::factory()->create();

    $response = $this->patchJson(route('admin.users.update', ['user' => $user->id]), [
        'email' => 'robert@example.com',
    ]);

    $response->assertUnauthorized();
});
