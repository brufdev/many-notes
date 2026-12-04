<?php

declare(strict_types=1);

use App\Actions\CreateVault;
use App\Actions\CreateVaultNode;
use App\Models\User;

it('searches notes by tag', function (): void {
    $user = User::factory()->create();
    $vault = app(CreateVault::class)->handle($user, ['name' => 'Notes']);
    $folder = app(CreateVaultNode::class)->handle($vault, ['is_file' => false, 'name' => 'Guides']);
    $note = app(CreateVaultNode::class)->handle($vault, [
        'parent_id' => $folder->id,
        'is_file' => true,
        'name' => 'Welcome',
        'extension' => 'md',
        'content' => '#onboarding',
    ]);
    app(CreateVaultNode::class)->handle($vault, [
        'is_file' => true,
        'name' => 'Plan',
        'extension' => 'md',
        'content' => '#daily',
    ]);
    $this->actingAs($user);

    $response = $this->get(route('vaults.search', ['vault' => $vault->id, 'search' => 'tag:onboarding']));

    $response->assertOk();
    $response->assertJsonCount(1, 'data.files');
    $response->assertJsonPath('data.files.0.id', $note->id);
    $response->assertJsonPath('data.files.0.type', 'note');
    $response->assertJsonPath('data.files.0.full_path', '/Guides/Welcome.md');
});

it('does not search a vault without permissions', function (): void {
    [$user, $owner] = User::factory()->count(2)->create();
    $vault = app(CreateVault::class)->handle($owner, ['name' => 'Notes']);
    $this->actingAs($user);

    $response = $this->get(route('vaults.search', ['vault' => $vault->id, 'search' => 'tag:onboarding']));

    $response->assertForbidden();
});
