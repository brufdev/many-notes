<?php

declare(strict_types=1);

namespace App\ViewModels;

use App\Models\User;
use Carbon\CarbonImmutable;

final readonly class UserListItemViewModel
{
    /** @param array<int, string> $linked_providers */
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public string $role,
        public array $linked_providers,
        public bool $has_password,
        public ?CarbonImmutable $password_verified_at,
    ) {
        //
    }

    /** @param array<int, string> $linkedProviders */
    public static function fromModel(User $user, array $linkedProviders): self
    {
        return new self(
            $user->id,
            $user->name,
            $user->email,
            $user->role->name,
            $linkedProviders,
            $user->password !== null,
            $user->password_verified_at,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'linked_providers' => $this->linked_providers,
            'has_password' => $this->has_password,
            'password_verified_at' => $this->password_verified_at,
        ];
    }
}
