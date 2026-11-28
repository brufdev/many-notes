<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    config()->set('services.github.client_id', str()->random(20));
    config()->set('services.github.client_secret', str()->random(40));
});

it('lists the users', function (string $state): void {
    $admin = User::factory()->{$state}()->create([
        'name' => 'Alice',
        'password_verified_at' => '2026-01-01 00:00:00',
    ]);
    $user = User::factory()->withoutPassword()->create(['name' => 'Bob']);
    $user->socialAccounts()->createMany([
        ['provider_name' => 'removed', 'provider_user_id' => '1'],
        ['provider_name' => 'github', 'provider_user_id' => '2'],
    ]);

    $this->actingAs($admin);

    $response = $this->get(route('admin.users.index'));

    $response->assertOk()->assertInertia(
        fn(Assert $page): Assert => $page->component('admin/Users')
            ->has('users', 2)
            ->where('users.0', [
                'id' => $admin->id,
                'name' => 'Alice',
                'email' => $admin->email,
                'role' => $admin->role->name,
                'linked_providers' => [],
                'has_password' => true,
                'password_verified_at' => '2026-01-01T00:00:00.000000Z',
            ])
            ->where('users.1', [
                'id' => $user->id,
                'name' => 'Bob',
                'email' => $user->email,
                'role' => 'USER',
                'linked_providers' => ['GitHub', 'removed'],
                'has_password' => false,
                'password_verified_at' => null,
            ]),
    );
})->with(['admin', 'superAdmin']);

it('fails to list the users for non-admins', function (): void {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('admin.users.index'));

    $response->assertForbidden();
});

it('fails to list the users for guests', function (): void {
    $response = $this->get(route('admin.users.index'));

    $response->assertRedirect(route('login'));
});
