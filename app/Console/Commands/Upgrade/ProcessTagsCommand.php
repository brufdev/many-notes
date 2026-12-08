<?php

declare(strict_types=1);

namespace App\Console\Commands\Upgrade;

use App\Actions\ProcessVaultTags;
use App\Models\Vault;
use Illuminate\Console\Command;
use Throwable;

final class ProcessTagsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'upgrade:process-tags';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process tags from existing vaults';

    /**
     * Execute the console command.
     */
    public function handle(ProcessVaultTags $processVaultTags): int
    {
        try {
            $vaults = Vault::all();

            foreach ($vaults as $vault) {
                $processVaultTags->handle($vault);
            }
        } catch (Throwable) {
            $this->error('Something went wrong processing tags from existing vaults');

            return self::FAILURE;
        }

        $this->info('All tags were successfully processed');

        return self::SUCCESS;
    }
}
