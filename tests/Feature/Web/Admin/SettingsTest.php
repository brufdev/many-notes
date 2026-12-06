<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Events\SettingUpdatedEvent;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

it('redirects the admin area to the settings', function (): void {
    $this->actingAs(User::factory()->admin()->create());

    $response = $this->get(route('admin.index'));

    $response->assertRedirect('/admin/settings');
});

it('shows the settings', function (string $state): void {
    app(Setting::class)->update(['registration' => false]);
    $this->actingAs(User::factory()->{$state}()->create());

    $response = $this->get(route('admin.settings.edit'));

    $response->assertOk()->assertInertia(
        fn(Assert $page): Assert => $page->component('admin/Settings')
            ->where('settings', ['registration' => false, 'auto_update_check' => true]),
    );
})->with(['admin', 'superAdmin']);

it('updates only the given setting', function (string $name, string $other): void {
    Event::fake();

    $this->actingAs(User::factory()->admin()->create());

    $response = $this->patch(route('admin.settings.update'), [$name => false]);

    $setting = app(Setting::class)->fresh();
    expect($setting->{$name})->toBeFalse();
    expect($setting->{$other})->toBeTrue();
    $response->assertInertiaFlash('status', 'Settings updated');
    $response->assertRedirect(route('admin.settings.edit'));
    Event::assertDispatched(SettingUpdatedEvent::class);
})->with([
    'registration' => ['registration', 'auto_update_check'],
    'automatic update check' => ['auto_update_check', 'registration'],
]);

it('forgets the latest release when the update check is turned off', function (): void {
    Event::fake();
    Cache::put('app:latest_version', '0.19.0');
    $this->actingAs(User::factory()->admin()->create());

    $this->patch(route('admin.settings.update'), ['registration' => false]);

    expect(Cache::get('app:latest_version'))->toBe('0.19.0');

    $this->patch(route('admin.settings.update'), ['auto_update_check' => false]);

    expect(Cache::has('app:latest_version'))->toBeFalse();
});

it('lets admins join the admin channel', function (UserRole $role): void {
    $authorize = Broadcast::driver()->getChannels()->get('Admin');

    expect($authorize(User::factory()->create(['role' => $role])))->toBeTrue();
})->with([
    'an admin' => [UserRole::ADMIN],
    'the super admin' => [UserRole::SUPER_ADMIN],
]);

it('fails to update a setting with an invalid value', function (): void {
    Event::fake();

    $this->actingAs(User::factory()->admin()->create());

    $response = $this->patch(route('admin.settings.update'), ['registration' => 'maybe']);

    $response->assertSessionHasErrors('registration');
    expect(app(Setting::class)->fresh()->registration)->toBeTrue();
    Event::assertNotDispatched(SettingUpdatedEvent::class);
});

it('fails to manage the settings for non-admins', function (): void {
    Event::fake();

    $user = User::factory()->create();
    $this->actingAs($user);

    $this->get(route('admin.settings.edit'))->assertForbidden();
    $this->patch(route('admin.settings.update'), ['registration' => false])->assertForbidden();
    expect(app(Setting::class)->fresh()->registration)->toBeTrue();
    Event::assertNotDispatched(SettingUpdatedEvent::class);
    expect(Broadcast::driver()->getChannels()->get('Admin')($user))->toBeFalse();
});

it('fails to manage the settings for guests', function (): void {
    $this->get(route('admin.settings.edit'))->assertRedirect(route('login'));
    $this->patch(route('admin.settings.update'), ['registration' => false])->assertRedirect(route('login'));
    expect(app(Setting::class)->fresh()->registration)->toBeTrue();
});
