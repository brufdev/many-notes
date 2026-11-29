<?php

declare(strict_types=1);

namespace App\Data;

final readonly class PendingOAuthLink
{
    public const string SESSION_KEY = 'oauth.pending_link';

    public function __construct(
        public string $token,
        public OAuthIdentity $identity,
    ) {
        //
    }

    public static function fromSession(mixed $data): ?self
    {
        if (!is_array($data)) {
            return null;
        }

        $token = $data['token'] ?? null;
        $id = $data['id'] ?? null;
        $email = $data['email'] ?? null;
        $name = $data['name'] ?? null;

        if (!is_string($token) || !is_string($id)) {
            return null;
        }

        return new self($token, new OAuthIdentity(
            $id,
            is_string($email) ? $email : null,
            is_string($name) ? $name : null,
        ));
    }

    /** @return array<string, string|null> */
    public function toArray(): array
    {
        return [
            'token' => $this->token,
            'id' => $this->identity->id,
            'email' => $this->identity->email,
            'name' => $this->identity->name,
        ];
    }
}
