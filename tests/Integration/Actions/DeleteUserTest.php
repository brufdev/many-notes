<?php

declare(strict_types=1);

use App\Actions\AcceptVaultCollaboration;
use App\Actions\CreateVault;
use App\Actions\CreateVaultCollaboration;
use App\Actions\CreateVaultNode;
use App\Actions\DeclineVaultCollaboration;
use App\Actions\DeleteUser;
use App\Actions\GetPathFromUser;
use App\Actions\GetPathFromVault;
use App\Models\OAuthLinkToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

it('deletes a user with their vaults, files and sessions', function (): void {
    $user = User::factory()->create();
    $vault = app(CreateVault::class)->handle($user, ['name' => 'Notes']);
    app(CreateVaultNode::class)->handle($vault, ['is_file' => true, 'name' => 'Plan', 'extension' => 'md']);
    $userPath = app(GetPathFromUser::class)->handle($user);
    $user->socialAccounts()->create(['provider_name' => 'github', 'provider_user_id' => '123456789']);
    DB::table('sessions')->insert(['id' => 'session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => 0]);
    DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => 'token']);
    OAuthLinkToken::factory()->for($user)->create();
    $engine = spySearchEngine();

    app(DeleteUser::class)->handle($user);

    $this->assertModelMissing($user);
    $this->assertDatabaseCount('vaults', 0);
    $this->assertDatabaseCount('vault_nodes', 0);
    $this->assertDatabaseCount('social_accounts', 0);
    $this->assertDatabaseCount('sessions', 0);
    $this->assertDatabaseCount('password_reset_tokens', 0);
    $this->assertDatabaseCount('oauth_link_tokens', 0);
    expect(Storage::disk('local')->exists($userPath))->toBeFalse();
    $engine->shouldHaveReceived('delete');
});

it('deletes a user with collaborators on their vaults', function (): void {
    $user = User::factory()->create();
    $collaborator = User::factory()->create();
    $invitee = User::factory()->create();
    $vault = app(CreateVault::class)->handle($user, ['name' => 'Shared']);
    app(CreateVaultCollaboration::class)->handle($vault, $collaborator);
    app(AcceptVaultCollaboration::class)->handle($vault, $collaborator);
    app(CreateVaultCollaboration::class)->handle($vault, $invitee);
    $ownVault = app(CreateVault::class)->handle($collaborator, ['name' => 'Own']);
    app(CreateVaultNode::class)->handle($ownVault, ['is_file' => true, 'name' => 'Plan', 'extension' => 'md']);

    app(DeleteUser::class)->handle($user);

    $this->assertModelMissing($user);
    $this->assertDatabaseCount('user_vault', 0);
    $this->assertDatabaseCount('notifications', 0);
    expect($collaborator->vaults()->sole()->is($ownVault))->toBeTrue();
    expect($ownVault->nodes()->count())->toBe(1);
    $this->actingAs($collaborator)->get(route('vaults.index'))->assertOk();
});

it('deletes a user who collaborates on vaults of others', function (): void {
    $user = User::factory()->create();
    $owner = User::factory()->create();
    $acceptedVault = app(CreateVault::class)->handle($owner, ['name' => 'Accepted']);
    $declinedVault = app(CreateVault::class)->handle($owner, ['name' => 'Declined']);
    $pendingVault = app(CreateVault::class)->handle($owner, ['name' => 'Pending']);
    app(CreateVaultCollaboration::class)->handle($acceptedVault, $user);
    app(AcceptVaultCollaboration::class)->handle($acceptedVault, $user);
    app(CreateVaultCollaboration::class)->handle($declinedVault, $user);
    app(DeclineVaultCollaboration::class)->handle($declinedVault, $user);
    app(CreateVaultCollaboration::class)->handle($pendingVault, $user);

    app(DeleteUser::class)->handle($user);

    $this->assertModelMissing($user);
    $this->assertDatabaseCount('user_vault', 0);
    $this->assertDatabaseCount('notifications', 0);
    expect($owner->vaults()->count())->toBe(3);
    $this->actingAs($owner)->get(route('vaults.index'))->assertOk();
});

it('logs the user out when deleting the user fails', function (): void {
    $user = User::factory()->create();
    $vault = app(CreateVault::class)->handle($user, ['name' => 'Notes']);
    app(CreateVaultNode::class)->handle($vault, ['is_file' => true, 'name' => 'Plan', 'extension' => 'md']);
    makeDirectoryReadOnly(app(GetPathFromVault::class)->handle($vault));
    DB::table('sessions')->insert(['id' => 'session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => 0]);

    expect(fn() => app(DeleteUser::class)->handle($user))
        ->toThrow(Exception::class, 'Something went wrong');

    $this->assertDatabaseCount('sessions', 0);
    $this->assertModelExists($user);
    $this->assertModelExists($vault);
})->after(fn() => makeDirectoriesWritable());
