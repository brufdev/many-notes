<?php

declare(strict_types=1);

use App\Models\User;

beforeEach(function (): void {
    config()->set('services.github.client_id', str()->random(20));
    config()->set('services.github.client_secret', str()->random(40));
    config()->set('services.github.redirect', 'http://localhost/oauth/github/callback');
});

it('unlinks an account', function (): void {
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

it('unlinks one of many accounts when local authentication is disabled', function (): void {
    config()->set('settings.local_auth.enabled', false);
    config()->set('services.github.post_logout_redirect_uri', 'https://github.com');
    $user = User::factory()->create();
    [$socialAccount, $otherSocialAccount] = collect(['github', 'oidc'])->map(
        fn(string $provider) => $user->socialAccounts()->create([
            'provider_name' => $provider,
            'provider_user_id' => fake()->randomNumber(9, true),
        ]),
    )->all();

    $this->actingAs($user);

    $response = $this->deleteJson(route('linked.accounts.destroy', ['socialAccount' => $socialAccount->id]));

    $response->assertNoContent();
    $this->assertModelMissing($socialAccount);
    $this->assertModelExists($otherSocialAccount);
});

it('fails to unlink the last account when local authentication is disabled', function (): void {
    config()->set('settings.local_auth.enabled', false);
    config()->set('services.github.post_logout_redirect_uri', 'https://github.com');
    $user = User::factory()->create();
    $socialAccount = $user->socialAccounts()->create([
        'provider_name' => 'github',
        'provider_user_id' => fake()->randomNumber(9, true),
    ]);

    $this->actingAs($user);

    $response = $this->deleteJson(route('linked.accounts.destroy', ['socialAccount' => $socialAccount->id]));

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['linked_account' => "You can't unlink your last account."]);
    $this->assertModelExists($socialAccount);
});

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
