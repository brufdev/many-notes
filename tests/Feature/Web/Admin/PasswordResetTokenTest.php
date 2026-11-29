<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

it('creates a password reset link', function (string $state): void {
    $user = User::factory()->create();

    $this->actingAs(User::factory()->{$state}()->create());

    $response = $this->postJson(route('admin.users.password.reset.tokens.store', ['user' => $user->id]));

    $response->assertOk();
    $token = Str::afterLast((string) $response->json('url'), '/');
    expect($response->json('url'))->toBe(route('password.reset', ['token' => $token]));
    expect(Password::tokenExists($user, $token))->toBeTrue();
})->with(['admin', 'superAdmin']);

it('fails to create a password reset link with local auth disabled', function (): void {
    disableLocalAuth();
    $user = User::factory()->create();

    $this->actingAs(User::factory()->admin()->create());

    $response = $this->postJson(route('admin.users.password.reset.tokens.store', ['user' => $user->id]));

    $response->assertNotFound();
    $this->assertDatabaseCount('password_reset_tokens', 0);
});

it('fails to create a password reset link without permission', function (UserRole $actor, UserRole $target): void {
    $user = User::factory()->create(['role' => $target]);

    $this->actingAs(User::factory()->create(['role' => $actor]));

    $response = $this->postJson(route('admin.users.password.reset.tokens.store', ['user' => $user->id]));

    $response->assertForbidden();
    $this->assertDatabaseCount('password_reset_tokens', 0);
})->with('unauthorized user managers');

it('fails to create a password reset link for guests', function (): void {
    $user = User::factory()->create();

    $response = $this->postJson(route('admin.users.password.reset.tokens.store', ['user' => $user->id]));

    $response->assertUnauthorized();
});
