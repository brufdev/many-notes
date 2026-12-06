<?php

declare(strict_types=1);

use App\Actions\IsDemoEnabled;
use App\Models\Setting;
use Illuminate\Support\Facades\Schedule;

Schedule::command('demo:prune')
    ->everyMinute()
    ->when(fn(): bool => app(IsDemoEnabled::class)->handle())
    ->withoutOverlapping(10);

Schedule::command('updates:check')
    ->daily()
    ->when(fn(): bool => app(Setting::class)->auto_update_check);
