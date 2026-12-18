<?php

declare(strict_types=1);

namespace App\Console\Commands\Schedule;

use Illuminate\Console\Application;
use Illuminate\Console\Scheduling\ScheduleWorkCommand;

final class ScheduleWorkQuietCommand extends ScheduleWorkCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'schedule:work-quiet';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Start the schedule worker, printing errors only';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->listenForSignals();

        return $this->work(Application::formatCommandString('schedule:run --whisper') . ' > /dev/null');
    }
}
