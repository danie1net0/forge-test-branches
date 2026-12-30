<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\ForgeTestBranchesServiceProvider;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\{Artisan, Route};

test('registers each command', function (string $command): void {
    expect(Artisan::all())->toHaveKey("forge-test-branches:{$command}");
})->with([
    'create',
    'create-auth-json',
    'deploy',
    'destroy',
    'install',
    'list',
    'test-connection',
    'update-script',
]);

test('loads the webhook route only when it is enabled', function (bool $enabled): void {
    config(['forge-test-branches.webhook.enabled' => $enabled]);

    Route::setRoutes(new RouteCollection());

    new ForgeTestBranchesServiceProvider($this->app)->packageBooted();

    Route::getRoutes()->refreshNameLookups();

    expect(Route::has('forge-test-branches.webhook'))->toBe($enabled);
})->with([true, false]);

test('registers the log channel from the config', function (): void {
    config(['forge-test-branches.logging' => [
        'channel' => 'review-apps',
        'driver' => 'single',
        'path' => '/logs/review-apps.log',
        'days' => 7,
        'level' => 'error',
    ]]);

    new ForgeTestBranchesServiceProvider($this->app)->packageRegistered();

    expect(config('logging.channels.review-apps'))->toBe([
        'driver' => 'single',
        'path' => '/logs/review-apps.log',
        'days' => 7,
        'level' => 'error',
    ]);
});

test('registers the default log channel when the config has no logging section', function (): void {
    config(['forge-test-branches.logging' => [], 'logging.channels.forge-test-branches' => null]);

    new ForgeTestBranchesServiceProvider($this->app)->packageRegistered();

    expect(config('logging.channels.forge-test-branches'))->toBe([
        'driver' => 'daily',
        'path' => storage_path('logs/forge-test-branches.log'),
        'days' => 14,
        'level' => 'debug',
    ]);
});
