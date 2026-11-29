<?php

declare(strict_types=1);

use App\Models\User;

beforeEach(function (): void {
    config()->set('services.github.client_id', str()->random(20));
});

it('creates a link url for the super admin', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->artisan('users:create-super-admin-link', ['provider' => 'github'])
        ->expectsOutputToContain($superAdmin->email)
        ->expectsOutputToContain('/oauth/link/')
        ->assertSuccessful();

    $linkToken = $superAdmin->oauthLinkTokens()->sole();
    expect($linkToken->provider)->toBe('github');
    expect($linkToken->created_by)->toBeNull();
    expect($linkToken->expires_at->toDateTimeString())->toBe(now()->addMinutes(15)->toDateTimeString());
});

it('fails with an unavailable provider', function (): void {
    User::factory()->superAdmin()->create();

    $this->artisan('users:create-super-admin-link', ['provider' => 'removed'])
        ->expectsOutputToContain('Unknown provider')
        ->assertFailed();

    $this->assertDatabaseCount('oauth_link_tokens', 0);
});

it('fails without a super admin', function (): void {
    User::factory()->create();

    $this->artisan('users:create-super-admin-link', ['provider' => 'github'])
        ->expectsOutputToContain('There is no Super Admin')
        ->assertFailed();

    $this->assertDatabaseCount('oauth_link_tokens', 0);
});
