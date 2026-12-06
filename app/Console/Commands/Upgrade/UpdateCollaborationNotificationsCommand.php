<?php

declare(strict_types=1);

namespace App\Console\Commands\Upgrade;

use App\Notifications\VaultCollaborationAccepted;
use App\Notifications\VaultCollaborationDeclined;
use App\Notifications\VaultCollaborationInvitationReceived;
use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Throwable;

final class UpdateCollaborationNotificationsCommand extends Command
{
    private const array RENAMED_TYPES = [
        'App\Notifications\CollaborationInvited' => VaultCollaborationInvitationReceived::class,
        'App\Notifications\CollaborationAccepted' => VaultCollaborationAccepted::class,
        'App\Notifications\CollaborationDeclined' => VaultCollaborationDeclined::class,
    ];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'upgrade:update-collaboration-notifications';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Move old collaboration notifications to the current types';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        try {
            DB::transaction(function (): void {
                foreach (self::RENAMED_TYPES as $oldType => $newType) {
                    DatabaseNotification::query()
                        ->where('type', $oldType)
                        ->update(['type' => $newType]);
                }

                $invites = DatabaseNotification::query()
                    ->where('type', VaultCollaborationInvitationReceived::class)
                    ->get();

                // Delete invites without a pending collaboration
                foreach ($invites as $invite) {
                    $isPending = DB::table('user_vault')
                        ->where('vault_id', $invite->data['vault_id'])
                        ->where('user_id', $invite->notifiable_id)
                        ->where('accepted', 0)
                        ->exists();

                    if (!$isPending) {
                        $invite->delete();
                    }
                }
            });
        } catch (Throwable) {
            $this->error('Something went wrong updating collaboration notifications');

            return self::FAILURE;
        }

        $this->info('All collaboration notifications were successfully updated');

        return self::SUCCESS;
    }
}
