<?php

declare(strict_types=1);

namespace App\ViewModels;

use App\Models\User;
use Carbon\CarbonImmutable;

final readonly class UserListItemViewModel
{
    /**
     * @param array<int, string> $linked_providers
     * @param array<int, array{id: int, provider: string, expires_at: CarbonImmutable}> $pending_links
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public string $role,
        public array $linked_providers,
        public bool $has_password,
        public ?CarbonImmutable $password_verified_at,
        public array $pending_links,
        public bool $can_manage,
    ) {
        //
    }

    /**
     * @param array<int, string> $linkedProviders
     * @param array<int, array{id: int, provider: string, expires_at: CarbonImmutable}> $pendingLinks
     */
    public static function fromModel(User $user, array $linkedProviders, array $pendingLinks, bool $canManage): self
    {
        return new self(
            $user->id,
            $user->name,
            $user->email,
            $user->role->name,
            $linkedProviders,
            $user->password !== null,
            $user->password_verified_at,
            $pendingLinks,
            $canManage,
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
            'pending_links' => $this->pending_links,
            'can_manage' => $this->can_manage,
        ];
    }
}
