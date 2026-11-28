<?php

declare(strict_types=1);

use App\Models\User;

beforeEach(function (): void {
    config()->set('services.github.client_id', str()->random(20));
    config()->set('services.github.client_secret', str()->random(40));
    config()->set('services.github.redirect', 'http://localhost/oauth/github/callback');
});

it('lists the linked accounts and available providers', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $email = fake()->email();
    $socialAccount = $user->socialAccounts()->create([
        'provider_name' => 'github',
        'provider_user_id' => fake()->randomNumber(9, true),
        'email' => $email,
        'last_used_at' => now(),
    ]);
    $removedSocialAccount = $user->socialAccounts()->create([
        'provider_name' => 'removed',
        'provider_user_id' => fake()->randomNumber(9, true),
    ]);
    $otherUser->socialAccounts()->create([
        'provider_name' => 'github',
        'provider_user_id' => fake()->randomNumber(9, true),
    ]);

    $this->actingAs($user);

    $response = $this->getJson(route('linked.accounts.index'));

    $response->assertOk()
        ->assertJsonCount(2, 'linked_accounts')
        ->assertJsonPath('linked_accounts.0.id', $socialAccount->id)
        ->assertJsonPath('linked_accounts.0.provider', 'GitHub')
        ->assertJsonPath('linked_accounts.0.email', $email)
        ->assertJsonPath('linked_accounts.0.last_used_at', $socialAccount->last_used_at?->toJSON())
        ->assertJsonPath('linked_accounts.0.can_unlink', true)
        ->assertJsonPath('linked_accounts.1.id', $removedSocialAccount->id)
        ->assertJsonPath('linked_accounts.1.provider', 'removed')
        ->assertJsonPath('linked_accounts.1.email', null)
        ->assertJsonPath('linked_accounts.1.can_unlink', true);
    expect($response->json('providers'))->toContain(['name' => 'GitHub', 'value' => 'github']);
});

it('lists the last account of a user without a password as not unlinkable', function (): void {
    $user = User::factory()->withoutPassword()->create();
    $user->socialAccounts()->create([
        'provider_name' => 'github',
        'provider_user_id' => fake()->randomNumber(9, true),
    ]);

    $this->actingAs($user);

    $response = $this->getJson(route('linked.accounts.index'));

    $response->assertOk()
        ->assertJsonPath('linked_accounts.0.can_unlink', false);
});

it('fails to list the linked accounts for guests', function (): void {
    $response = $this->getJson(route('linked.accounts.index'));

    $response->assertUnauthorized();
});
