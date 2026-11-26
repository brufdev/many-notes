<?php

declare(strict_types=1);

use App\Models\User;

it('updates the profile', function (): void {
    $user = User::factory()->create();
    $newName = fake()->name();
    $newEmail = fake()->email();

    $this->actingAs($user);

    $response = $this->patch(route('profile.update'), [
        'name' => $newName,
        'email' => $newEmail,
    ]);

    expect($user->name)->toBe($newName);
    expect($user->email)->toBe($newEmail);
    $response->assertOk()
        ->assertJsonPath('user.name', $newName)
        ->assertJsonPath('user.email', $newEmail);
});

it('updates the profile of a user with an email without a valid domain', function (): void {
    $user = User::factory()->create(['email' => 'alice@localhost']);
    $newName = fake()->name();

    $this->actingAs($user);

    $response = $this->patch(route('profile.update'), [
        'name' => $newName,
        'email' => 'alice@localhost',
    ]);

    expect($user->name)->toBe($newName);
    $response->assertOk();
});

it('fails to change the email to one without a valid domain', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->patch(route('profile.update'), [
        'name' => $user->name,
        'email' => 'alice@localhost',
    ]);

    expect($user->fresh()->email)->not->toBe('alice@localhost');
    $response->assertSessionHasErrors('email');
});
