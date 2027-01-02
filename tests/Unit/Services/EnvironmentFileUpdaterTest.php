<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Data\UpdateEnvironmentFileData;
use Ddr\ForgeTestBranches\Services\{EnvironmentFileMerger, EnvironmentFileUpdater, EnvironmentVariablesBuilder};

test('writes the credentials and the configured variables, then waits for the file', function (): void {
    config(['forge-test-branches.env_variables' => ['APP_DEBUG' => 'false', 'APP_URL' => 'https://{slug}.example.com']]);

    $mocks = makeForgeMocks();
    $mocks['sites']->shouldReceive('getEnvironmentFile')->once()->with(12345, 100)->globally()->ordered()->andReturn('APP_ENV=local');
    $mocks['sites']->shouldReceive('updateEnvironmentFile')->once()->with(12345, 100, implode("\n", [
        'APP_ENV=staging',
        'APP_DEBUG=false',
        'DB_DATABASE=review_database',
        'DB_USERNAME=review_user',
        'DB_PASSWORD=secret',
        'APP_URL=https://feat-login.example.com',
    ]))->globally()->ordered();
    $mocks['sites']->shouldReceive('waitForEnvironmentFileContaining')->once()->with(12345, 100, 'DB_DATABASE=review_database')->globally()->ordered();

    new EnvironmentFileUpdater($mocks['forge'], new EnvironmentVariablesBuilder(), new EnvironmentFileMerger())->update(new UpdateEnvironmentFileData(
        serverId: 12345,
        siteId: 100,
        slug: 'feat-login',
        databaseName: 'review_database',
        databaseUser: 'review_user',
        databasePassword: 'secret',
    ));
});

test('turns the debug mode on by default', function (): void {
    config(['forge-test-branches.env_variables' => []]);

    $mocks = makeForgeMocks();
    $mocks['sites']->shouldReceive('getEnvironmentFile')->once()->andReturn('');
    $mocks['sites']->shouldReceive('updateEnvironmentFile')->once()->with(1, 2, "APP_ENV=staging\nAPP_DEBUG=true\nDB_DATABASE=a\nDB_USERNAME=b\nDB_PASSWORD=c");
    $mocks['sites']->shouldReceive('waitForEnvironmentFileContaining')->once();

    new EnvironmentFileUpdater($mocks['forge'], new EnvironmentVariablesBuilder(), new EnvironmentFileMerger())
        ->update(new UpdateEnvironmentFileData(1, 2, 'feat-login', 'a', 'b', 'c'));
});

test('is shared by the container', function (): void {
    config(['forge-test-branches.forge_api_token' => 'test-token', 'forge-test-branches.organization' => 'test-org']);

    expect(resolve(EnvironmentFileUpdater::class))->toBe(resolve(EnvironmentFileUpdater::class));
});
