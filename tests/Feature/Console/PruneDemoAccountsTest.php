<?php

declare(strict_types=1);

use App\Actions\CreateVault;
use App\Actions\CreateVaultNode;
use App\Actions\GetPathFromVault;
use App\Models\User;
use Illuminate\Support\Facades\Exceptions;

beforeEach(function (): void {
    config()->set('settings.demo.enabled', true);
});

it('deletes the expired demo accounts', function (): void {
    config()->set('settings.demo.account_lifetime', 5);
    $superAdmin = User::factory()->superAdmin()->create([
        'email' => 'admin@demo.invalid',
        'created_at' => now()->subDay(),
    ]);
    $expired = User::factory()->demo()->create(['created_at' => now()->subMinutes(5)]);
    $fresh = User::factory()->demo()->create(['created_at' => now()->subMinutes(4)]);

    $this->artisan('demo:prune')
        ->expectsOutput('Deleted 1 demo account')
        ->assertSuccessful();

    $this->assertModelMissing($expired);
    $this->assertModelExists($fresh);
    $this->assertModelExists($superAdmin);
});

it('keeps the accounts that are not demo accounts', function (): void {
    $user = User::factory()->create(['email' => 'user@example.com', 'created_at' => now()->subDay()]);

    $this->artisan('demo:prune')
        ->expectsOutput('Deleted 0 demo accounts')
        ->assertSuccessful();

    $this->assertModelExists($user);
});

it('keeps deleting the demo accounts after one fails', function (): void {
    Exceptions::fake();
    $failing = User::factory()->demo()->create(['created_at' => now()->subMinutes(61)]);
    $vault = app(CreateVault::class)->handle($failing, ['name' => 'Notes']);
    app(CreateVaultNode::class)->handle($vault, ['is_file' => true, 'name' => 'Plan', 'extension' => 'md']);
    makeDirectoryReadOnly(app(GetPathFromVault::class)->handle($vault));
    $expired = User::factory()->demo()->create(['created_at' => now()->subMinutes(60)]);

    $this->artisan('demo:prune')
        ->expectsOutput('Deleted 1 demo account')
        ->expectsOutput('Failed to delete 1 demo account')
        ->assertFailed();

    Exceptions::assertReported(Exception::class);
    $this->assertModelExists($failing);
    $this->assertModelMissing($expired);
})->after(fn() => makeDirectoriesWritable());

it('fails to delete the demo accounts with demo mode disabled', function (): void {
    config()->set('settings.demo.enabled', false);
    $user = User::factory()->demo()->create(['created_at' => now()->subDay()]);

    $this->artisan('demo:prune')
        ->expectsOutputToContain('Demo mode is disabled')
        ->assertFailed();

    $this->assertModelExists($user);
});
