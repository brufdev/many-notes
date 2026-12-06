<?php

declare(strict_types=1);

namespace App\Actions;

use App\Events\NotificationDeletedEvent;
use App\Events\VaultDeletedEvent;
use App\Events\VaultListUpdatedEvent;
use App\Exceptions\InvalidVaultPath;
use App\Models\Scopes\SupportedVaultNodeScope;
use App\Models\User;
use App\Models\Vault;
use App\Notifications\VaultCollaborationInvitationReceived;
use Exception;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final readonly class DeleteVault
{
    public function handle(Vault $vault): void
    {
        $collaborators = $vault->collaborators()->get();

        try {
            DB::beginTransaction();

            // Delete invites and collaborators
            $vault->collaborators()->detach();

            // Delete invite notifications
            $invites = DatabaseNotification::query()
                ->where('type', VaultCollaborationInvitationReceived::class)
                ->where('data->vault_id', $vault->id)
                ->get();

            foreach ($invites as $invite) {
                $invite->delete();
            }

            // Delete vault from database
            $this->deleteFromDatabase($vault);

            // Delete vault from disk before committing
            $this->deleteFromDisk($vault);

            DB::commit();
        } catch (Throwable) {
            DB::rollBack();

            throw new Exception(__('Something went wrong'));
        }

        // Broadcast events
        broadcast(new VaultListUpdatedEvent($vault->user))->toOthers();

        foreach ($collaborators as $collaborator) {
            broadcast(new VaultListUpdatedEvent($collaborator))->toOthers();
        }

        broadcast(new VaultDeletedEvent($vault))->toOthers();

        foreach ($invites as $invite) {
            /** @var User $invitee */
            $invitee = $invite->notifiable;

            broadcast(new NotificationDeletedEvent($invitee, $invite))->toOthers();
        }
    }

    private function deleteFromDatabase(Vault $vault): void
    {
        $deleteVaultNode = app(DeleteVaultNode::class);
        $rootNodes = $vault->nodes()
            ->withoutGlobalScope(SupportedVaultNodeScope::class)
            ->whereNull('parent_id')
            ->with('vault')
            ->get();

        foreach ($rootNodes as $node) {
            $deleteVaultNode->handle($node, false);
        }

        $vault->delete();
    }

    private function deleteFromDisk(Vault $vault): void
    {
        try {
            $vaultPath = app(GetPathFromVault::class)->handle($vault);
        } catch (InvalidVaultPath) {
            return;
        }

        if (!Storage::disk('local')->exists($vaultPath)) {
            return;
        }

        if (!Storage::disk('local')->deleteDirectory($vaultPath)) {
            throw new RuntimeException('Unable to delete the vault folder');
        }
    }
}
