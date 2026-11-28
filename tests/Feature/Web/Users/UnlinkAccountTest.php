<?php

declare(strict_types=1);

use App\Models\User;

beforeEach(function (): void {
    config()->set('services.github.client_id', str()->random(20));
    config()->set('services.github.client_secret', str()->random(40));
    config()->set('services.github.redirect', 'http://localhost/oauth/github/callback');
    config()->set('services.oidc.client_id', str()->random(20));
});

it('unlinks the last account of a user with a verified password', function (): void {
    $user = User::factory()->create();
    $socialAccount = $user->socialAccounts()->create([
        'provider_name' => 'github',
        'provider_user_id' => fake()->randomNumber(9, true),
    ]);

    $this->actingAs($user);

    $response = $this->deleteJson(route('linked.accounts.destroy', ['socialAccount' => $socialAccount->id]));

    $response->assertNoContent();
    $this->assertModelMissing($socialAccount);
});

it('unlinks an account of a user without a password', function (array $providers): void {
    $user = User::factory()->withoutPassword()->create();
    $otherSocialAccounts = collect($providers)->map(
        fn(string $provider) => $user->socialAccounts()->create([
            'provider_name' => $provider,
            'provider_user_id' => fake()->randomNumber(9, true),
        ]),
    );
    $socialAccount = $otherSocialAccounts->shift();

    $this->actingAs($user);

    $response = $this->deleteJson(route('linked.accounts.destroy', ['socialAccount' => $socialAccount->id]));

    $response->assertNoContent();
    $this->assertModelMissing($socialAccount);
    $otherSocialAccounts->each(fn($otherSocialAccount) => $this->assertModelExists($otherSocialAccount));
})->with([
    'with another available account' => [['github', 'oidc']],
    'of an unavailable provider' => [['removed']],
]);

it('fails to unlink the last account', function (string $state, array $otherProviders, string $message): void {
    $user = User::factory()->{$state}()->create();
    $socialAccount = $user->socialAccounts()->create([
        'provider_name' => 'github',
        'provider_user_id' => fake()->randomNumber(9, true),
    ]);
    $otherSocialAccounts = collect($otherProviders)->map(
        fn(string $provider) => $user->socialAccounts()->create([
            'provider_name' => $provider,
            'provider_user_id' => fake()->randomNumber(9, true),
        ]),
    );

    $this->actingAs($user);

    $response = $this->deleteJson(route('linked.accounts.destroy', ['socialAccount' => $socialAccount->id]));

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['linked_account' => $message]);
    $this->assertModelExists($socialAccount);
    $otherSocialAccounts->each(fn($otherSocialAccount) => $this->assertModelExists($otherSocialAccount));
})->with([
    'of a user without a password' => ['withoutPassword', [], 'Set a password to unlink.'],
    'of a user with an unverified password' => ['unverifiedPassword', [], 'Log in with your password to unlink.'],
    'of a user without a password with an unavailable provider' => [
        'withoutPassword',
        ['removed'],
        'Set a password to unlink.',
    ],
]);

it('fails to unlink an account of another user', function (): void {
    $user = User::factory()->create();
    $socialAccount = User::factory()->create()->socialAccounts()->create([
        'provider_name' => 'github',
        'provider_user_id' => fake()->randomNumber(9, true),
    ]);

    $this->actingAs($user);

    $response = $this->deleteJson(route('linked.accounts.destroy', ['socialAccount' => $socialAccount->id]));

    $response->assertForbidden();
    $this->assertModelExists($socialAccount);
});
