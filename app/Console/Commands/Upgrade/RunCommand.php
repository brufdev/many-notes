<?php

declare(strict_types=1);

namespace App\Console\Commands\Upgrade;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class RunCommand extends Command
{
    public const array COMMANDS = [
        'upgrade:process-links',
        'upgrade:sync-database-notes',
        'upgrade:create-startup-vault',
        'upgrade:reimport-data-into-typesense',
        'upgrade:set-super-admin',
        'upgrade:process-links',
        'upgrade:reimport-data-into-typesense',
        'upgrade:sync-database-notes',
        'upgrade:sync-database-notes',
        'upgrade:update-collaboration-notifications',
        'upgrade:process-links',
        'upgrade:process-tags',
        'upgrade:reimport-data-into-typesense',
    ];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'upgrade:run';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run all upgrade commands';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $commandsExecuted = $this->getTotalCommandsExecuted();
        $commandsTotal = count(self::COMMANDS);

        for ($i = $commandsExecuted; $i < $commandsTotal; $i++) {
            if ($this->call(self::COMMANDS[$i]) !== self::SUCCESS) {
                return self::FAILURE;
            }

            DB::table('upgrades')->update(['executed' => $i + 1]);
        }

        return self::SUCCESS;
    }

    private function getTotalCommandsExecuted(): int
    {
        if (DB::table('upgrades')->count() > 0) {
            /** @var object{executed: int} $upgrades */
            $upgrades = DB::table('upgrades')->first();

            return $upgrades->executed;
        }

        DB::table('upgrades')->insert(['executed' => 0]);

        return 0;
    }
}
