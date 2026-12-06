<?php

declare(strict_types=1);

namespace App\Console\Commands\Updates;

use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class CheckForUpdatesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'updates:check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Store the latest Many Notes release';

    /**
     * Execute the console command.
     */
    public function handle(Setting $setting): int
    {
        if (!$setting->auto_update_check) {
            $this->error('The automatic update check is disabled');

            return self::FAILURE;
        }

        try {
            $response = Http::acceptJson()
                ->timeout(10)
                ->retry(3, 100, throw: false)
                ->get('https://api.github.com/repos/brufdev/many-notes/releases/latest');
        } catch (ConnectionException) {
            $response = null;
        }

        $tag = $response?->successful() ? $response->json('tag_name') : null;

        if (!is_string($tag) || $tag === '') {
            $this->warn('Could not get the latest release');

            return self::SUCCESS;
        }

        $version = mb_ltrim($tag, 'v');
        Cache::forever('app:latest_version', $version);
        $this->info('Latest release: ' . $version);

        return self::SUCCESS;
    }
}
