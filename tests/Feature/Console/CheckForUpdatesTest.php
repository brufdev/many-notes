<?php

declare(strict_types=1);

use App\Models\Setting;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function (): void {
    Http::preventStrayRequests();
    Sleep::fake();
});

it('stores the latest release', function (): void {
    Cache::put('app:latest_version', '0.18.1', now()->addDay());
    Http::fake(['api.github.com/*' => Http::response(['tag_name' => 'v0.19.0'])]);

    $this->artisan('updates:check')
        ->expectsOutput('Latest release: 0.19.0')
        ->assertSuccessful();

    expect(Cache::get('app:latest_version'))->toBe('0.19.0');
    $this->travel(30)->days();
    expect(Cache::get('app:latest_version'))->toBe('0.19.0');
    Http::assertSent(fn(Request $request): bool => $request->hasHeader('Accept', 'application/json')
        && $request->url() === 'https://api.github.com/repos/brufdev/many-notes/releases/latest');
});

it('keeps the last release when the check fails', function (Closure|PromiseInterface $response): void {
    Cache::put('app:latest_version', '0.18.1');
    Http::fake(['api.github.com/*' => $response]);

    $this->artisan('updates:check')
        ->expectsOutput('Could not get the latest release')
        ->assertSuccessful();

    expect(Cache::get('app:latest_version'))->toBe('0.18.1');
})->with([
    'server error' => fn(): PromiseInterface => Http::response(['tag_name' => 'v0.19.0'], 500),
    'missing tag' => fn(): PromiseInterface => Http::response(['message' => 'Not Found']),
    'empty tag' => fn(): PromiseInterface => Http::response(['tag_name' => '']),
    'connection failure' => fn(): Closure => Http::failedConnection(),
]);

it('fails to check for updates with the check disabled', function (): void {
    Http::fake();
    app(Setting::class)->update(['auto_update_check' => false]);

    $this->artisan('updates:check')
        ->expectsOutput('The automatic update check is disabled')
        ->assertFailed();

    Http::assertNothingSent();
    expect(Cache::has('app:latest_version'))->toBeFalse();
});
