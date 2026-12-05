<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\User;

beforeEach(function (): void {
    config()->set('settings.demo.enabled', true);
});

it('creates the demo super admin', function (): void {
    app(Setting::class)->update(['registration' => true]);

    $this->artisan('demo:create-super-admin')
        ->expectsOutputToContain('Demo Super Admin created')
        ->assertSuccessful();

    $user = User::query()->sole();
    expect($user->name)->toBe('Many Notes');
    expect($user->email)->toBe('admin@demo.invalid');
    expect($user->role)->toBe(UserRole::SUPER_ADMIN);
    expect($user->vaults()->count())->toBe(0);
    expect(Setting::query()->sole()->registration)->toBeFalse();
});

it('keeps the existing super admin', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->artisan('demo:create-super-admin')
        ->expectsOutputToContain('The demo already has a Super Admin')
        ->assertSuccessful();

    expect(User::query()->sole()->is($superAdmin))->toBeTrue();
});

it('does nothing on an instance without demo mode when asked to', function (): void {
    config()->set('settings.demo.enabled', false);

    $this->artisan('demo:create-super-admin', ['--if-enabled' => true])
        ->doesntExpectOutputToContain('Demo')
        ->assertSuccessful();

    $this->assertDatabaseCount('users', 0);
});

it('fails to create the demo super admin with demo mode disabled', function (): void {
    config()->set('settings.demo.enabled', false);

    $this->artisan('demo:create-super-admin')
        ->expectsOutputToContain('Demo mode is disabled')
        ->assertFailed();

    $this->assertDatabaseCount('users', 0);
});

it('fails to create the demo super admin with local authentication disabled', function (): void {
    disableLocalAuth();

    $this->artisan('demo:create-super-admin')
        ->expectsOutputToContain('Demo mode needs local authentication')
        ->assertFailed();

    $this->assertDatabaseCount('users', 0);
});

it('fails to create the demo super admin with local authentication disabled and --if-enabled', function (): void {
    disableLocalAuth();

    $this->artisan('demo:create-super-admin', ['--if-enabled' => true])
        ->expectsOutputToContain('Demo mode needs local authentication')
        ->assertFailed();

    $this->assertDatabaseCount('users', 0);
});
