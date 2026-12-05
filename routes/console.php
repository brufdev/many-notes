<?php

declare(strict_types=1);

use App\Actions\IsDemoEnabled;
use Illuminate\Support\Facades\Schedule;

Schedule::command('demo:prune')
    ->everyMinute()
    ->when(fn(): bool => app(IsDemoEnabled::class)->handle())
    ->withoutOverlapping(10);
