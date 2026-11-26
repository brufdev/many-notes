<?php

declare(strict_types=1);

namespace App\Data;

final readonly class OAuthIdentity
{
    public function __construct(
        public string $id,
        public ?string $email,
        public ?string $name,
    ) {
        //
    }
}
