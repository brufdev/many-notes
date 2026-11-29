<?php

declare(strict_types=1);

use App\Models\OAuthLinkToken;

it('has valid schema', function (): void {
    $linkToken = OAuthLinkToken::factory()->create()->refresh();

    expect(array_keys($linkToken->toArray()))
        ->toBe([
            'id',
            'user_id',
            'provider',
            'token_hash',
            'created_by',
            'expires_at',
            'used_at',
            'created_at',
        ]);
});
