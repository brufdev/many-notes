<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\OAuthLinkToken;
use App\Models\User;
use Illuminate\Support\Str;

beforeEach(function (): void {
    config()->set('services.github.client_id', str()->random(20));
    config()->set('services.github.client_secret', str()->random(40));
});

it('creates a link', function (string $state, int $lifetime): void {
    $admin = User::factory()->{$state}()->create();
    $user = User::factory()->create();

    $this->actingAs($admin);

    $response = $this->postJson(route('admin.users.link.tokens.store', ['user' => $user->id]), [
        'provider' => 'github',
        'lifetime' => $lifetime,
    ]);

    $response->assertOk();
    $token = Str::afterLast((string) $response->json('url'), '/');
    $linkToken = $user->oauthLinkTokens()->sole();
    expect($response->json('url'))->toBe(route('oauth.link.create', ['token' => $token]));
    expect($linkToken->provider)->toBe('github');
    expect($linkToken->token_hash)->toBe(hash('sha256', $token));
    expect($linkToken->created_by)->toBe($admin->id);
    expect($linkToken->expires_at->toDateTimeString())->toBe(now()->addMinutes($lifetime)->toDateTimeString());
    expect($linkToken->used_at)->toBeNull();
})->with([
    ['admin', 15],
    ['admin', 60],
    ['superAdmin', 1440],
]);

it('replaces the previous link of a provider and removes expired links', function (): void {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $previous = OAuthLinkToken::factory()->for($user)->create();
    $otherProvider = OAuthLinkToken::factory()->for($user)->create(['provider' => 'oidc']);
    $expired = OAuthLinkToken::factory()->for($admin)->expired()->create(['provider' => 'oidc']);

    $this->actingAs($admin);

    $response = $this->postJson(route('admin.users.link.tokens.store', ['user' => $user->id]), [
        'provider' => 'github',
        'lifetime' => 15,
    ]);

    $response->assertOk();
    $this->assertModelMissing($previous);
    $this->assertModelMissing($expired);
    $this->assertModelExists($otherProvider);
    $this->assertDatabaseCount('oauth_link_tokens', 2);
});

it('cancels a link token', function (): void {
    $user = User::factory()->create();
    $linkToken = OAuthLinkToken::factory()->for($user)->create();

    $this->actingAs(User::factory()->admin()->create());

    $response = $this->deleteJson(route('admin.users.link.tokens.destroy', [
        'user' => $user->id,
        'oauthLinkToken' => $linkToken->id,
    ]));

    $response->assertNoContent();
    $this->assertModelMissing($linkToken);
});

it('fails to create a link for an unavailable provider', function (): void {
    $user = User::factory()->create();

    $this->actingAs(User::factory()->admin()->create());

    $response = $this->postJson(route('admin.users.link.tokens.store', ['user' => $user->id]), [
        'provider' => 'removed',
        'lifetime' => 15,
    ]);

    $response->assertNotFound();
    $this->assertDatabaseCount('oauth_link_tokens', 0);
});

it('fails to create a link with an unsupported lifetime', function (): void {
    $user = User::factory()->create();

    $this->actingAs(User::factory()->admin()->create());

    $response = $this->postJson(route('admin.users.link.tokens.store', ['user' => $user->id]), [
        'provider' => 'github',
        'lifetime' => 10080,
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors('lifetime');
    $this->assertDatabaseCount('oauth_link_tokens', 0);
});

it('fails to manage link tokens without permission', function (UserRole $actor, UserRole $target): void {
    $user = User::factory()->create(['role' => $target]);
    $linkToken = OAuthLinkToken::factory()->for($user)->create();

    $this->actingAs(User::factory()->create(['role' => $actor]));

    $this->postJson(route('admin.users.link.tokens.store', ['user' => $user->id]), [
        'provider' => 'github',
        'lifetime' => 15,
    ])->assertForbidden();
    $this->deleteJson(route('admin.users.link.tokens.destroy', [
        'user' => $user->id,
        'oauthLinkToken' => $linkToken->id,
    ]))->assertForbidden();
    $this->assertModelExists($linkToken);
    $this->assertDatabaseCount('oauth_link_tokens', 1);
})->with([
    'a non-admin' => [UserRole::USER, UserRole::USER],
    'an admin on the super admin' => [UserRole::ADMIN, UserRole::SUPER_ADMIN],
]);

it('fails to cancel a link token of another user', function (): void {
    $linkToken = OAuthLinkToken::factory()->create();
    $user = User::factory()->create();

    $this->actingAs(User::factory()->admin()->create());

    $response = $this->deleteJson(route('admin.users.link.tokens.destroy', [
        'user' => $user->id,
        'oauthLinkToken' => $linkToken->id,
    ]));

    $response->assertNotFound();
    $this->assertModelExists($linkToken);
});

it('fails to create a link for guests', function (): void {
    $user = User::factory()->create();

    $response = $this->postJson(route('admin.users.link.tokens.store', ['user' => $user->id]), [
        'provider' => 'github',
        'lifetime' => 15,
    ]);

    $response->assertUnauthorized();
});
