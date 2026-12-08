<?php

declare(strict_types=1);

use App\Actions\CreateVault;
use App\Actions\CreateVaultNode;
use App\Models\User;

it('records the tags of existing notes', function (): void {
    $vault = app(CreateVault::class)->handle(User::factory()->create(), ['name' => 'Notes']);
    $note = app(CreateVaultNode::class)->handle($vault, [
        'is_file' => true,
        'name' => 'Plan',
        'extension' => 'md',
        'content' => '#old',
    ]);
    $note->update(['content' => '#new `#code`']);

    $this->artisan('upgrade:process-tags')->assertSuccessful();

    expect($note->tags()->pluck('name')->all())->toBe(['new']);
});
