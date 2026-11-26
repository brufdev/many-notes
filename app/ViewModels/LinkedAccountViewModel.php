<?php

declare(strict_types=1);

namespace App\ViewModels;

use App\Models\SocialAccount;
use Carbon\CarbonImmutable;

final readonly class LinkedAccountViewModel
{
    public function __construct(
        public int $id,
        public string $provider,
        public ?string $email,
        public ?CarbonImmutable $last_used_at,
    ) {
        //
    }

    public static function fromModel(SocialAccount $socialAccount, string $provider): self
    {
        return new self(
            $socialAccount->id,
            $provider,
            $socialAccount->email,
            $socialAccount->last_used_at,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'provider' => $this->provider,
            'email' => $this->email,
            'last_used_at' => $this->last_used_at,
        ];
    }
}
