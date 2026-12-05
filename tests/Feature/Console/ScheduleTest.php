<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

function demoPruneEvent(): Event
{
    return collect(app(Schedule::class)->events())
        ->sole(fn(Event $event): bool => str_contains((string) $event->command, 'demo:prune'));
}

it('deletes the expired demo accounts every minute with demo mode enabled', function (): void {
    config()->set('settings.demo.enabled', true);

    $event = demoPruneEvent();

    expect($event->expression)->toBe('* * * * *');
    expect($event->withoutOverlapping)->toBeTrue();
    expect($event->expiresAt)->toBe(10);
    expect($event->filtersPass(app()))->toBeTrue();
});

it('does not delete demo accounts with demo mode disabled', function (): void {
    expect(demoPruneEvent()->filtersPass(app()))->toBeFalse();
});
