<?php

declare(strict_types=1);

use App\Actions\ProcessDiskVault;
use App\Models\User;

it('marks the starter vault templates folder as the template folder', function (): void {
    $user = User::factory()->create();

    app(ProcessDiskVault::class)->handle($user, base_path('assets/Starter Vault'));

    $vault = $user->vaults()->sole();
    expect($vault->templatesNode->name)->toBe('04 Templates');
    expect($vault->nodes()->where('parent_id', $vault->templatesNode->id)->count())->toBe(2);
});

it('leaves the template folder unset when the vault has no templates folder', function (): void {
    $user = User::factory()->create();
    $path = sys_get_temp_dir() . '/' . fake()->uuid();
    mkdir($path . '/Notes', 0755, true);
    file_put_contents($path . '/Notes/Plan.md', 'Plan');

    app(ProcessDiskVault::class)->handle($user, $path);

    expect($user->vaults()->sole()->templates_node_id)->toBeNull();
});
