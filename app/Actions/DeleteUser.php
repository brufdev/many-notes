<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use App\Notifications\VaultCollaborationAccepted;
use App\Notifications\VaultCollaborationDeclined;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final readonly class DeleteUser
{
    public function handle(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();

        $deleteVault = app(DeleteVault::class);

        foreach ($user->vaults()->get() as $vault) {
            $deleteVault->handle($vault);
        }

        $deleteVaultCollaboration = app(DeleteVaultCollaboration::class);

        foreach ($user->collaborations()->get() as $vault) {
            $collaborator = $vault->collaborators()
                ->wherePivot('user_id', $user->id)
                ->firstOrFail();

            $deleteVaultCollaboration->handle($vault, $collaborator);
        }

        $userPath = app(GetPathFromUser::class)->handle($user);

        if (Storage::disk('local')->exists($userPath) && !Storage::disk('local')->deleteDirectory($userPath)) {
            throw new RuntimeException('Unable to delete the user folder');
        }

        DB::transaction(function () use ($user): void {
            DatabaseNotification::query()
                ->whereIn('type', [
                    VaultCollaborationAccepted::class,
                    VaultCollaborationDeclined::class,
                ])
                ->where('data->user_id', $user->id)
                ->delete();

            $user->notifications()->delete();
            $user->socialAccounts()->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->delete();
        });
    }
}
