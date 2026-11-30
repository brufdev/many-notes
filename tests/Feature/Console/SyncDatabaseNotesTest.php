<?php

declare(strict_types=1);

use App\Actions\CreateVault;
use App\Actions\CreateVaultNode;
use App\Actions\GetPathFromVault;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

it('writes the database content of notes to disk', function (): void {
    $vault = app(CreateVault::class)->handle(User::factory()->create(), ['name' => 'Notes']);
    $note = app(CreateVaultNode::class)->handle($vault, [
        'is_file' => true,
        'name' => 'Plan',
        'extension' => 'md',
        'content' => 'old',
    ]);
    $note->update(['content' => 'new']);

    $this->artisan('upgrade:sync-database-notes')->assertSuccessful();

    expect(Storage::disk('local')->get(app(GetPathFromVault::class)->handle($vault) . 'Plan.md'))->toBe('new');
});

it('keeps unsupported notes on disk', function (): void {
    $vault = app(CreateVault::class)->handle(User::factory()->create(), ['name' => 'Notes']);
    createUnsupportedNode($vault, 'Plan.md');

    $this->artisan('upgrade:sync-database-notes')->assertSuccessful();

    expect(Storage::disk('local')->get(app(GetPathFromVault::class)->handle($vault) . 'Plan.md'))
        ->toBe('unsupported');
});
