<?php

declare(strict_types=1);

namespace App\Console\Commands\Demo;

use App\Actions\DeleteUser;
use App\Actions\IsDemoEnabled;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

final class PruneDemoAccountsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'demo:prune';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete the expired demo accounts';

    /**
     * Execute the console command.
     */
    public function handle(IsDemoEnabled $isDemoEnabled, DeleteUser $deleteUser): int
    {
        if (!$isDemoEnabled->handle()) {
            $this->error('Demo mode is disabled');

            return self::FAILURE;
        }

        $users = User::query()
            ->where('role', UserRole::USER)
            ->where('email', 'like', '%@demo.invalid')
            ->where('created_at', '<=', now()->subMinutes(config()->integer('settings.demo.account_lifetime')))
            ->lazyById();
        $deleted = 0;
        $failed = 0;

        foreach ($users as $user) {
            try {
                $deleteUser->handle($user);
                $deleted++;
            } catch (Throwable $exception) {
                report($exception);
                $failed++;
            }
        }

        $this->info('Deleted ' . $deleted . ' ' . Str::plural('demo account', $deleted));

        if ($failed > 0) {
            $this->error('Failed to delete ' . $failed . ' ' . Str::plural('demo account', $failed));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
