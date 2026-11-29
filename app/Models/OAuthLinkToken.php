<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\OAuthLinkTokenFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * @property-read int $id
 * @property-read int $user_id
 * @property-read string $provider
 * @property-read string $token_hash
 * @property-read int|null $created_by
 * @property-read CarbonImmutable $expires_at
 * @property-read CarbonImmutable|null $used_at
 * @property-read CarbonImmutable $created_at
 * @property-read User $user
 */
final class OAuthLinkToken extends Model
{
    /** @use HasFactory<OAuthLinkTokenFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    public const string SESSION_KEY = 'oauth.link_token';

    protected $table = 'oauth_link_tokens';

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    /**
     * Tokens that are neither used nor expired.
     *
     * @param Builder<self> $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('used_at')->where('expires_at', '>', now());
    }
}
