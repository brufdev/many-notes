<?php

declare(strict_types=1);

use App\Actions\CreateVault;
use App\Actions\CreateVaultNode;
use App\Models\User;

it('searches files for the editor', function (): void {
    $user = User::factory()->create();
    $vault = app(CreateVault::class)->handle($user, ['name' => 'Notes']);
    $folder = app(CreateVaultNode::class)->handle($vault, ['is_file' => false, 'name' => 'Guides']);
    $note = app(CreateVaultNode::class)->handle($vault, [
        'parent_id' => $folder->id,
        'is_file' => true,
        'name' => 'Welcome Note',
        'extension' => 'md',
    ]);
    app(CreateVaultNode::class)->handle($vault, [
        'is_file' => true,
        'name' => 'Plan',
        'extension' => 'md',
    ]);
    $this->actingAs($user);

    $response = $this->get(route('vaults.editor.search', ['vault' => $vault->id, 'search' => 'Welcome']));

    $response->assertOk();
    $response->assertJsonCount(1, 'data.files');
    $response->assertJsonPath('data.files.0.id', $note->id);
    $response->assertJsonPath('data.files.0.full_path', '/Guides/Welcome Note.md');
    $response->assertJsonPath('data.files.0.full_path_encoded', '/Guides/Welcome%20Note.md');
});

it('searches files with regex characters in the name', function (): void {
    $user = User::factory()->create();
    $vault = app(CreateVault::class)->handle($user, ['name' => 'Notes']);
    $note = app(CreateVaultNode::class)->handle($vault, [
        'is_file' => true,
        'name' => '1) Intro',
        'extension' => 'md',
    ]);
    $this->actingAs($user);

    $response = $this->get(route('vaults.editor.search', ['vault' => $vault->id, 'search' => 'Intro']));

    $response->assertOk();
    $response->assertJsonCount(1, 'data.files');
    $response->assertJsonPath('data.files.0.id', $note->id);
    $response->assertJsonPath('data.files.0.full_path', '/1) Intro.md');
});

it('does not search files for the editor without permissions', function (): void {
    [$user, $owner] = User::factory()->count(2)->create();
    $vault = app(CreateVault::class)->handle($owner, ['name' => 'Notes']);
    $this->actingAs($user);

    $response = $this->get(route('vaults.editor.search', ['vault' => $vault->id, 'search' => 'Intro']));

    $response->assertForbidden();
});
