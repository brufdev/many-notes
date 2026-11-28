<?php

declare(strict_types=1);

namespace App\Data;

final readonly class PendingOAuthRegistration
{
    public const string SESSION_KEY = 'oauth.pending';

    public function __construct(
        public string $provider,
        public OAuthIdentity $identity,
        public int $expiresAt,
    ) {
        //
    }

    public static function fromSession(mixed $data): ?self
    {
        if (!is_array($data)) {
            return null;
        }

        $provider = $data['provider'] ?? null;
        $id = $data['id'] ?? null;
        $email = $data['email'] ?? null;
        $name = $data['name'] ?? null;
        $expiresAt = $data['expires_at'] ?? null;

        if (!is_string($provider) || !is_string($id) || !is_string($email) || !is_int($expiresAt)) {
            return null;
        }

        return new self($provider, new OAuthIdentity($id, $email, is_string($name) ? $name : null), $expiresAt);
    }

    public function isExpired(): bool
    {
        return $this->expiresAt <= now()->getTimestamp();
    }

    /** @return array<string, int|string|null> */
    public function toArray(): array
    {
        return [
            'provider' => $this->provider,
            'id' => $this->identity->id,
            'email' => $this->identity->email,
            'name' => $this->identity->name,
            'expires_at' => $this->expiresAt,
        ];
    }
}
