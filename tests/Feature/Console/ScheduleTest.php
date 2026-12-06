<?php

declare(strict_types=1);

use App\Models\Setting;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

function scheduledEvent(string $command): Event
{
    return collect(app(Schedule::class)->events())
        ->sole(fn(Event $event): bool => str_contains((string) $event->command, $command));
}

it('deletes the expired demo accounts every minute with demo mode enabled', function (): void {
    config()->set('settings.demo.enabled', true);

    $event = scheduledEvent('demo:prune');

    expect($event->expression)->toBe('* * * * *');
    expect($event->withoutOverlapping)->toBeTrue();
    expect($event->expiresAt)->toBe(10);
    expect($event->filtersPass(app()))->toBeTrue();
});

it('checks for updates daily with the update check enabled', function (): void {
    $event = scheduledEvent('updates:check');

    expect($event->expression)->toBe('0 0 * * *');
    expect($event->filtersPass(app()))->toBeTrue();
});

it('does not delete demo accounts with demo mode disabled', function (): void {
    expect(scheduledEvent('demo:prune')->filtersPass(app()))->toBeFalse();
});

it('does not check for updates with the update check disabled', function (): void {
    app(Setting::class)->update(['auto_update_check' => false]);

    expect(scheduledEvent('updates:check')->filtersPass(app()))->toBeFalse();
});
