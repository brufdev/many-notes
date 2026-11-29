<?php

declare(strict_types=1);

namespace App\Console\Commands\Users;

use App\Actions\CreateOAuthLinkUrl;
use App\Actions\GetAvailableOAuthProviders;
use App\Enums\OAuthLinkLifetime;
use App\Enums\UserRole;
use App\Models\User;
use App\Support\AvailableOAuthProvider;
use Illuminate\Console\Command;

final class CreateSuperAdminLinkCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:create-super-admin-link {provider : The OAuth provider to link}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a one-time URL that links an OAuth account to the Super Admin';

    /**
     * Execute the console command.
     */
    public function handle(
        GetAvailableOAuthProviders $getAvailableOAuthProviders,
        CreateOAuthLinkUrl $createOAuthLinkUrl,
    ): int {
        $provider = $this->argument('provider');
        $providers = array_map(
            fn(AvailableOAuthProvider $availableProvider): string => $availableProvider->value,
            $getAvailableOAuthProviders->handle(),
        );

        if (!in_array($provider, $providers, true)) {
            $this->error('Unknown provider. Available providers: ' . implode(', ', $providers));

            return self::FAILURE;
        }

        $superAdmin = User::query()->where('role', UserRole::SUPER_ADMIN)->oldest('id')->first();

        if (!$superAdmin instanceof User) {
            $this->error('There is no Super Admin');

            return self::FAILURE;
        }

        $url = $createOAuthLinkUrl->handle($superAdmin, $provider);

        $this->info(sprintf(
            'Open this URL within %d minutes to link %s to %s:',
            OAuthLinkLifetime::FifteenMinutes->value,
            $provider,
            $superAdmin->email,
        ));
        $this->line($url);

        return self::SUCCESS;
    }
}
