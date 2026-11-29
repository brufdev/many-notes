<?php

declare(strict_types=1);

use App\Models\OAuthLinkToken;
use App\Models\User;
use Illuminate\Support\Collection;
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

    $pendingLink = OAuthLinkToken::factory()->for($user)->create(['expires_at' => '2100-01-01 00:00:00']);
    OAuthLinkToken::factory()->for($user)->expired()->create(['provider' => 'oidc']);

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
                'pending_links' => [],
                'can_manage' => true,
            ])
            ->where('users.1', [
                'id' => $user->id,
                'name' => 'Bob',
                'email' => $user->email,
                'role' => 'USER',
                'linked_providers' => ['GitHub', 'removed'],
                'has_password' => false,
                'password_verified_at' => null,
                'pending_links' => [[
                    'id' => $pendingLink->id,
                    'provider' => 'GitHub',
                    'expires_at' => '2100-01-01T00:00:00.000000Z',
                ]],
                'can_manage' => true,
            ])
            ->where('providers', fn(Collection $providers): bool => $providers->contains(
                ['name' => 'GitHub', 'value' => 'github'],
            )),
    );
})->with(['admin', 'superAdmin']);

it('does not let admins manage the super admin', function (): void {
    User::factory()->superAdmin()->create(['name' => 'Alice']);

    $this->actingAs(User::factory()->admin()->create(['name' => 'Bob']));

    $response = $this->get(route('admin.users.index'));

    $response->assertOk()->assertInertia(
        fn(Assert $page): Assert => $page->where('users.0.can_manage', false)
            ->where('users.1.can_manage', true)
            ->etc(),
    );
});

it('fails to list the users for non-admins', function (): void {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('admin.users.index'));

    $response->assertForbidden();
});

it('fails to list the users for guests', function (): void {
    $response = $this->get(route('admin.users.index'));

    $response->assertRedirect(route('login'));
});
