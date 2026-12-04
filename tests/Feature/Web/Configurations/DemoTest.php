<?php

declare(strict_types=1);

use App\Models\User;

beforeEach(function (): void {
    config()->set('settings.demo.enabled', true);
});

it('does not allow profile and password changes', function (string $route): void {
    $this->actingAs(User::factory()->create());

    $response = $this->patchJson(route($route));

    $response->assertForbidden()->assertJsonPath('message', 'Disabled in the demo');
})->with(['profile.update', 'password.update']);
