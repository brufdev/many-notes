<?php

declare(strict_types=1);

use App\Console\Commands\Upgrade\RunCommand;
use Illuminate\Support\Facades\DB;

it('runs all upgrade commands', function (): void {
    $this->artisan('upgrade:run')->assertSuccessful();

    expect(DB::table('upgrades')->value('executed'))->toBe(count(RunCommand::COMMANDS));
});

it('skips upgrade commands that already ran', function (): void {
    DB::table('upgrades')->insert(['executed' => count(RunCommand::COMMANDS)]);
    $engine = spySearchEngine();

    $this->artisan('upgrade:run')->assertSuccessful();

    $engine->shouldNotHaveReceived('flush');
});

it('stops at a failed upgrade command and runs it again on the next start', function (): void {
    $engine = spySearchEngine();
    $engine->shouldReceive('flush')->andThrow(new RuntimeException());

    $this->artisan('upgrade:run')->assertFailed();

    expect(DB::table('upgrades')->value('executed'))
        ->toBe(array_search('upgrade:reimport-data-into-typesense', RunCommand::COMMANDS, true));

    config()->set('scout.driver', 'null');

    $this->artisan('upgrade:run')->assertSuccessful();

    expect(DB::table('upgrades')->value('executed'))->toBe(count(RunCommand::COMMANDS));
});
