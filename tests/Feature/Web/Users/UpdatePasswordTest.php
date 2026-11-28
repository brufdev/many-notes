<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('updates the password', function (string $state, array $currentPassword): void {
    $user = User::factory()->{$state}()->create();
    $newPassword = 'newpassword';

    $this->actingAs($user);

    $response = $this->patch(route('password.update'), [
        ...$currentPassword,
        'password' => $newPassword,
        'password_confirmation' => $newPassword,
    ]);

    $freshUser = $user->fresh();
    expect(Hash::check($newPassword, $freshUser->password))->toBeTrue();
    expect($freshUser->password_verified_at)->not->toBeNull();
    $response->assertOk()->assertJsonPath('user.has_password', true);
})->with([
    'of a user with an unverified password' => ['unverifiedPassword', ['current_password' => 'password']],
    'of a user without a password' => ['withoutPassword', []],
]);

it('fails to update the password without the current password', function (): void {
    $user = User::factory()->create();
    $newPassword = 'newpassword';

    $this->actingAs($user);

    $response = $this->patch(route('password.update'), [
        'current_password' => '',
        'password' => $newPassword,
        'password_confirmation' => $newPassword,
    ]);

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
    $response->assertSessionHasErrors('current_password');
});
