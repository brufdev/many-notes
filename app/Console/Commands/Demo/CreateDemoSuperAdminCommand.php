<?php

declare(strict_types=1);

namespace App\Console\Commands\Demo;

use App\Actions\CreateUser;
use App\Actions\GetSuperAdmin;
use App\Actions\IsDemoEnabled;
use App\Actions\IsLocalAuthEnabled;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

final class CreateDemoSuperAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'demo:create-super-admin {--if-enabled : Do nothing when demo mode is disabled}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create the demo Super Admin when there is none';

    /**
     * Execute the console command.
     */
    public function handle(
        IsDemoEnabled $isDemoEnabled,
        IsLocalAuthEnabled $isLocalAuthEnabled,
        GetSuperAdmin $getSuperAdmin,
        CreateUser $createUser,
    ): int {
        if (!$isDemoEnabled->handle()) {
            if ($this->option('if-enabled')) {
                return self::SUCCESS;
            }

            $this->error('Demo mode is disabled');

            return self::FAILURE;
        }

        if (!$isLocalAuthEnabled->handle()) {
            $this->error('Demo mode needs local authentication');

            return self::FAILURE;
        }

        if ($getSuperAdmin->handle() instanceof User) {
            $this->info('The demo already has a Super Admin');

            return self::SUCCESS;
        }

        $createUser->handle([
            'name' => 'Many Notes',
            'email' => 'admin@demo.invalid',
            'password' => Str::password(32),
        ], createStarterVault: false);

        $this->info('Demo Super Admin created');

        return self::SUCCESS;
    }
}
