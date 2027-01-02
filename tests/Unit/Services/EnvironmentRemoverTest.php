<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Data\{CreatedResourcesData, EnvironmentData};
use Ddr\ForgeTestBranches\Integrations\Forge\{ForgeClient, ForgeConnector};
use Ddr\ForgeTestBranches\Services\EnvironmentRemover;
use Ddr\ForgeTestBranches\Tests\Support\RecordingLogger;
use Saloon\Http\Faking\{MockClient, MockResponse};

test('destroys the resources in order and logs it', function (): void {
    $mocks = makeForgeMocks();
    $mocks['sites']->shouldReceive('delete')->once()->with(12345, 100)->globally()->ordered();
    $mocks['databaseUsers']->shouldReceive('delete')->once()->with(12345, 2)->globally()->ordered();
    $mocks['databases']->shouldReceive('delete')->once()->with(12345, 1)->globally()->ordered();

    $logger = new RecordingLogger();
    new EnvironmentRemover($mocks['forge'], $logger)->destroy(makeEnvironmentData());

    expect($logger->records)->toBe([
        ['info', 'Destroying environment', ['branch' => 'feat/login', 'domain' => 'feat-login.review.example.com', 'site_id' => 100]],
        ['info', 'Environment destroyed', ['branch' => 'feat/login', 'domain' => 'feat-login.review.example.com']],
    ]);
});

test('destroys an environment that has no database', function (): void {
    $mocks = makeForgeMocks();
    $mocks['sites']->shouldReceive('delete')->once()->with(12345, 300);
    $mocks['databaseUsers']->shouldNotReceive('delete');
    $mocks['databases']->shouldNotReceive('delete');

    new EnvironmentRemover($mocks['forge'], new RecordingLogger())->destroy(new EnvironmentData(
        branch: 'feat/no-db',
        slug: 'feat-no-db',
        domain: 'feat-no-db.review.example.com',
        serverId: 12345,
        siteId: 300,
    ));
});

test('treats resources that were already removed (404) as destroyed', function (): void {
    $connector = new ForgeConnector('test-token', 'test-org');
    $connector->withMockClient(new MockClient([MockResponse::make([], 404), MockResponse::make([], 404), MockResponse::make([], 404)]));

    $logger = new RecordingLogger();
    new EnvironmentRemover(new ForgeClient(connector: $connector), $logger)->destroy(makeEnvironmentData());

    expect(array_slice($logger->records, 1, 3))->toBe([
        ['debug', 'Site already removed', ['site_id' => 100]],
        ['debug', 'Database user already removed', ['user_id' => 2]],
        ['debug', 'Database already removed', ['database_id' => 1]],
    ]);
});

test('goes on when a resource cannot be destroyed, then reports the failure', function (string $failingResource, string $message): void {
    $mocks = makeForgeMocks();

    foreach (['sites', 'databaseUsers', 'databases'] as $resource) {
        $expectation = $mocks[$resource]->shouldReceive('delete')->once();

        if ($resource === $failingResource) {
            $expectation->andThrow(new RuntimeException('Forge is down'));
        }
    }

    expect(fn () => new EnvironmentRemover($mocks['forge'], new RecordingLogger())->destroy(makeEnvironmentData()))
        ->toThrow(RuntimeException::class, $message);
})->with([
    ['sites', 'Partial destruction: Site: Forge is down'],
    ['databaseUsers', 'Partial destruction: Database user: Forge is down'],
    ['databases', 'Partial destruction: Database: Forge is down'],
]);

test('logs each resource that fails to be destroyed and reports them together', function (): void {
    $mocks = makeForgeMocks();
    $mocks['sites']->shouldReceive('delete')->once()->andThrow(new RuntimeException('Site delete failed'));
    $mocks['databaseUsers']->shouldReceive('delete')->once()->andThrow(new RuntimeException('User delete failed'));
    $mocks['databases']->shouldReceive('delete')->once()->andThrow(new RuntimeException('Database delete failed'));

    $logger = new RecordingLogger();

    expect(fn () => new EnvironmentRemover($mocks['forge'], $logger)->destroy(makeEnvironmentData()))
        ->toThrow(RuntimeException::class, 'Partial destruction: Site: Site delete failed; Database user: User delete failed; Database: Database delete failed')
        ->and(array_slice($logger->records, 1))->toBe([
            ['error', 'Failed to delete site', ['site_id' => 100, 'error' => 'Site delete failed']],
            ['error', 'Failed to delete database user', ['user_id' => 2, 'error' => 'User delete failed']],
            ['error', 'Failed to delete database', ['database_id' => 1, 'error' => 'Database delete failed']],
        ]);
});

test('rolls back the created resources in order and logs each one', function (): void {
    $mocks = makeForgeMocks();
    $mocks['sites']->shouldReceive('delete')->once()->with(12345, 100)->globally()->ordered();
    $mocks['databaseUsers']->shouldReceive('delete')->once()->with(12345, 2)->globally()->ordered();
    $mocks['databases']->shouldReceive('delete')->once()->with(12345, 1)->globally()->ordered();

    $logger = new RecordingLogger();
    new EnvironmentRemover($mocks['forge'], $logger)->rollback(new CreatedResourcesData(serverId: 12345, siteId: 100, databaseId: 1, databaseUserId: 2));

    expect($logger->records)->toBe([
        ['debug', 'Rollback: site deleted', ['site_id' => 100]],
        ['debug', 'Rollback: database user deleted', ['user_id' => 2]],
        ['debug', 'Rollback: database deleted', ['database_id' => 1]],
    ]);
});

test('rolls back nothing when no resource was created', function (): void {
    $mocks = makeForgeMocks();
    $mocks['sites']->shouldNotReceive('delete');
    $mocks['databaseUsers']->shouldNotReceive('delete');
    $mocks['databases']->shouldNotReceive('delete');

    $logger = new RecordingLogger();
    new EnvironmentRemover($mocks['forge'], $logger)->rollback(new CreatedResourcesData(serverId: 12345));

    expect($logger->records)->toBe([]);
});

test('keeps rolling back when a resource fails to be deleted, and logs each failure', function (): void {
    $mocks = makeForgeMocks();
    $mocks['sites']->shouldReceive('delete')->once()->andThrow(new RuntimeException('Site delete failed'));
    $mocks['databaseUsers']->shouldReceive('delete')->once()->andThrow(new RuntimeException('User delete failed'));
    $mocks['databases']->shouldReceive('delete')->once()->andThrow(new RuntimeException('Database delete failed'));

    $logger = new RecordingLogger();
    new EnvironmentRemover($mocks['forge'], $logger)->rollback(new CreatedResourcesData(serverId: 12345, siteId: 100, databaseId: 1, databaseUserId: 2));

    expect($logger->records)->toBe([
        ['error', 'Rollback: failed to delete site', ['site_id' => 100, 'error' => 'Site delete failed']],
        ['error', 'Rollback: failed to delete database user', ['user_id' => 2, 'error' => 'User delete failed']],
        ['error', 'Rollback: failed to delete database', ['database_id' => 1, 'error' => 'Database delete failed']],
    ]);
});

test('is shared by the container', function (): void {
    config(['forge-test-branches.forge_api_token' => 'test-token', 'forge-test-branches.organization' => 'test-org']);

    expect(resolve(EnvironmentRemover::class))->toBe(resolve(EnvironmentRemover::class));
});
