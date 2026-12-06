<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Str;

/** @phpstan-type Sponsor array{name: string, url: string|null, logo: string|null} */
final readonly class GetDemoSettings
{
    /** @return array{account_lifetime: int, ends_in: int|null, sponsor: Sponsor|null}|null */
    public function handle(?User $user): ?array
    {
        if (!app(IsDemoEnabled::class)->handle()) {
            return null;
        }

        $accountLifetime = config()->integer('settings.demo.account_lifetime');

        return [
            'account_lifetime' => $accountLifetime,
            'ends_in' => $this->endsIn($user, $accountLifetime),
            'sponsor' => $this->sponsor(),
        ];
    }

    /** Seconds left on an account demo:prune deletes */
    private function endsIn(?User $user, int $accountLifetime): ?int
    {
        if (
            !$user instanceof User
            || $user->role !== UserRole::USER
            || !Str::endsWith($user->email, '@demo.invalid')
        ) {
            return null;
        }

        $endsAt = $user->created_at->addMinutes($accountLifetime);

        return max(0, (int) ceil(now()->diffInSeconds($endsAt, false)));
    }

    /** @return Sponsor|null */
    private function sponsor(): ?array
    {
        $name = config('settings.demo.sponsor.name');
        $name = is_string($name) ? mb_trim($name) : '';

        if ($name === '') {
            return null;
        }

        return [
            'name' => $name,
            'url' => $this->webUrl(config('settings.demo.sponsor.url')),
            'logo' => $this->webUrl(config('settings.demo.sponsor.logo')),
        ];
    }

    private function webUrl(mixed $url): ?string
    {
        return is_string($url) && Str::isUrl($url, ['http', 'https']) ? $url : null;
    }
}
