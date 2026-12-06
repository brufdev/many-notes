<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    config()->set('settings.demo.enabled', true);
});

it('shares the account lifetime and the sponsor', function (): void {
    $sponsor = ['name' => fake()->company(), 'url' => fake()->url(), 'logo' => fake()->url()];
    config()->set('settings.demo.sponsor', $sponsor);
    config()->set('settings.demo.account_lifetime', 30);

    $response = $this->get(route('login'));

    $response->assertInertia(fn(Assert $page): Assert => $page->where('app.settings.demo', [
        'account_lifetime' => 30,
        'ends_in' => null,
        'sponsor' => $sponsor,
    ]));
});

it('skips sponsor links that are not web addresses', function (): void {
    $name = fake()->company();
    config()->set('settings.demo.sponsor', [
        'name' => $name,
        'url' => 'javascript:alert(1)',
        'logo' => 'data:image/png;base64,AAAA',
    ]);

    $response = $this->get(route('login'));

    $response->assertInertia(fn(Assert $page): Assert => $page->where('app.settings.demo.sponsor', [
        'name' => $name,
        'url' => null,
        'logo' => null,
    ]));
});

it('does not share a sponsor without a name', function (?string $name): void {
    config()->set('settings.demo.sponsor', ['name' => $name, 'url' => fake()->url(), 'logo' => fake()->url()]);

    $response = $this->get(route('login'));

    $response->assertInertia(fn(Assert $page): Assert => $page->where('app.settings.demo.sponsor', null));
})->with([
    'missing' => [null],
    'blank' => ['   '],
]);

it('does not share the seconds left on other accounts', function (User $user): void {
    $this->actingAs($user);

    $response = $this->get(route('vaults.index'));

    $response->assertInertia(fn(Assert $page): Assert => $page->where('app.settings.demo.ends_in', null));
})->with([
    'super admin' => fn(): User => User::factory()->superAdmin()->demo()->create(),
    'other email' => fn(): User => User::factory()->create(),
]);

it('does not share demo settings when demo mode is disabled', function (): void {
    config()->set('settings.demo.enabled', false);

    $response = $this->get(route('login'));

    $response->assertInertia(fn(Assert $page): Assert => $page->where('app.settings.demo', null));
});

it('does not allow profile and password changes', function (string $route): void {
    $this->actingAs(User::factory()->create());

    $response = $this->patchJson(route($route));

    $response->assertForbidden()->assertJsonPath('message', 'Disabled in the demo');
})->with(['profile.update', 'password.update']);
