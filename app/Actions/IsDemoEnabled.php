<?php

declare(strict_types=1);

namespace App\Actions;

final readonly class IsDemoEnabled
{
    public function handle(): bool
    {
        return (bool) config('settings.demo.enabled');
    }
}
