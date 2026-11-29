<?php

declare(strict_types=1);

use App\Actions\CompleteOAuthLink;
use App\Data\OAuthIdentity;
use App\Exceptions\OAuthLoginFailed;
use App\Models\OAuthLinkToken;

it('completes a link', function (): void {
    $linkToken = OAuthLinkToken::factory()->create();
    $identity = new OAuthIdentity(id: '1234567890', email: 'bob@example.com', name: 'Bob');

    $user = app(CompleteOAuthLink::class)->handle($linkToken->id, 'github', $identity);

    expect($user->is($linkToken->user))->toBeTrue();
    expect($user->socialAccounts()->sole()->provider_user_id)->toBe('1234567890');
    expect($linkToken->fresh()->used_at)->not->toBeNull();
});

it('fails to claim an unusable link', function (string $reason): void {
    $factory = OAuthLinkToken::factory();
    $linkToken = match ($reason) {
        'used' => $factory->used()->create(),
        'expired' => $factory->expired()->create(),
        default => $factory->create(['provider' => 'oidc']),
    };
    $identity = new OAuthIdentity(id: '1234567890', email: 'bob@example.com', name: 'Bob');

    expect(fn() => app(CompleteOAuthLink::class)->handle($linkToken->id, 'github', $identity))
        ->toThrow(OAuthLoginFailed::class, 'Link expired. Ask for a new one.');
    $this->assertDatabaseCount('social_accounts', 0);
})->with(['used', 'expired', 'other provider']);
