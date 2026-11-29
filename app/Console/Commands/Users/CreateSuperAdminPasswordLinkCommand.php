<?php

declare(strict_types=1);

namespace App\Console\Commands\Users;

use App\Actions\CreatePasswordResetUrl;
use App\Actions\GetSuperAdmin;
use App\Actions\IsLocalAuthEnabled;
use App\Models\User;
use Illuminate\Console\Command;

final class CreateSuperAdminPasswordLinkCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:create-super-admin-password-link';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a one-time URL that sets a new password for the Super Admin';

    /**
     * Execute the console command.
     */
    public function handle(
        IsLocalAuthEnabled $isLocalAuthEnabled,
        CreatePasswordResetUrl $createPasswordResetUrl,
        GetSuperAdmin $getSuperAdmin,
    ): int {
        if (!$isLocalAuthEnabled->handle()) {
            $this->error('Local auth is disabled');

            return self::FAILURE;
        }

        $superAdmin = $getSuperAdmin->handle();

        if (!$superAdmin instanceof User) {
            $this->error('There is no Super Admin');

            return self::FAILURE;
        }

        if ($superAdmin->email !== mb_strtolower($superAdmin->email)) {
            $this->error('The Super Admin email has capitals. Run users:update-super-admin-email first.');

            return self::FAILURE;
        }

        $url = $createPasswordResetUrl->handle($superAdmin);

        $this->info(sprintf(
            'Open this URL within %d minutes to set a password for %s:',
            config()->integer('auth.passwords.users.expire'),
            $superAdmin->email,
        ));
        $this->line($url);

        return self::SUCCESS;
    }
}
