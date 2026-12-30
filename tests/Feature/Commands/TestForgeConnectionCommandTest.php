<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Data\{DatabaseData, DatabaseUserData, SiteData};
use Ddr\ForgeTestBranches\Integrations\Forge\{ForgeClient, ForgeConnector};
use Ddr\ForgeTestBranches\Integrations\Forge\Requests\Sites\ListSitesRequest;
use Ddr\ForgeTestBranches\Integrations\Forge\Resources\{DatabaseResource, DatabaseUserResource, SiteResource};
use Illuminate\Support\Facades\Artisan;
use Saloon\Http\Faking\{MockClient, MockResponse};

beforeEach(function (): void {
    config([
        'forge-test-branches.server_id' => 12345,
        'forge-test-branches.forge_api_token' => 'test-token-1234567890',
        'forge-test-branches.organization' => 'test-org',
        'forge-test-branches.git.repository' => 'user/repo',
    ]);
});

function makeSiteDataForConnection(int $id, string $name): SiteData
{
    return new SiteData(
        id: $id,
        serverId: 12345,
        name: $name,
        status: 'installed',
    );
}

function bindForgeClientWithMockedResponse(int $status, mixed $body = ['message' => 'error']): MockClient
{
    $mockClient = new MockClient([
        ListSitesRequest::class => MockResponse::make($body, $status),
    ]);

    $connector = new ForgeConnector('test-token-1234567890', 'test-org');
    $connector->retryInterval = 1;
    $connector->withMockClient($mockClient);

    app()->instance(ForgeClient::class, new ForgeClient(connector: $connector));

    return $mockClient;
}

test('testa conexão com sucesso', function (): void {
    $siteResource = Mockery::mock(SiteResource::class);
    $databaseResource = Mockery::mock(DatabaseResource::class);
    $databaseUserResource = Mockery::mock(DatabaseUserResource::class);

    $siteResource->shouldReceive('list')
        ->once()
        ->with(12345)
        ->andReturn([
            makeSiteDataForConnection(1, 'site1.example.com'),
            makeSiteDataForConnection(2, 'site2.example.com'),
        ]);

    $databaseResource->shouldReceive('list')
        ->once()
        ->with(12345)
        ->andReturn([
            new DatabaseData(id: 1, serverId: 12345, name: 'db1', status: 'installed', createdAt: now()->toDateTimeString()),
        ]);

    $databaseUserResource->shouldReceive('list')
        ->once()
        ->with(12345)
        ->andReturn([
            new DatabaseUserData(id: 1, serverId: 12345, name: 'user1', status: 'installed', createdAt: now()->toDateTimeString()),
        ]);

    $forgeClient = Mockery::mock(ForgeClient::class);
    $forgeClient->shouldReceive('sites')->andReturn($siteResource);
    $forgeClient->shouldReceive('databases')->andReturn($databaseResource);
    $forgeClient->shouldReceive('databaseUsers')->andReturn($databaseUserResource);

    app()->instance(ForgeClient::class, $forgeClient);

    config(['forge-test-branches.server_id' => '12345']);

    expect(Artisan::call('forge-test-branches:test-connection'))->toBe(0)
        ->and(Artisan::output())->toBe(implode("\n", [
            'Testing Forge API connection...',
            '',
            'Organization: test-org',
            'Server ID: 12345',
            'Token: test-token...',
            'Repository: user/repo',
            '',
            '1. Testing server access...',
            '   ✓ Found 2 sites on server',
            '',
            '2. Testing database access...',
            '   ✓ Found 1 databases',
            '',
            '3. Testing database users access...',
            '   ✓ Found 1 database users',
            '',
            'All tests passed! Forge API is accessible.',
            '',
        ]));
});

test('exibe erro de configuração antes de tentar conectar quando a organização não está definida', function (): void {
    config(['forge-test-branches.organization' => null]);

    expect(Artisan::call('forge-test-branches:test-connection'))->toBe(1)
        ->and(Artisan::output())->toBe("Testing Forge API connection...\n\nConfiguration error: Forge organization not configured. Set FORGE_ORGANIZATION in your .env file.\n");
});

test('suggests the possible causes of each HTTP failure', function (int $status, array $causes): void {
    bindForgeClientWithMockedResponse($status);

    expect(Artisan::call('forge-test-branches:test-connection'))->toBe(1);

    $output = Artisan::output();

    expect($output)->toContain("1. Testing server access...\nConnection failed!\n\nError: ")
        ->toEndWith(implode("\n", ['', '', ...$causes, '']));
})->with([
    'not found' => [404, [
        'Possible causes:',
        '  • Invalid FORGE_ORGANIZATION or FORGE_SERVER_ID',
        '  • Server does not belong to this organization',
        '  • Server was deleted from Forge',
    ]],
    'unauthorized' => [401, [
        'Possible causes:',
        '  • Invalid FORGE_API_TOKEN',
        '  • Token was revoked or expired',
        '  • Token was created for the deprecated v1 API',
        '  • Token is missing required scopes',
    ]],
    'forbidden' => [403, [
        'Possible causes:',
        '  • Invalid FORGE_API_TOKEN',
        '  • Token was revoked or expired',
        '  • Token was created for the deprecated v1 API',
        '  • Token is missing required scopes',
    ]],
    'rate limited' => [429, [
        'Possible causes:',
        '  • Rate limit exceeded (60 requests/minute per token)',
        '  • Wait a minute and try again',
    ]],
]);

test('suggests no cause for an HTTP failure it does not know', function (): void {
    bindForgeClientWithMockedResponse(422);

    expect(Artisan::call('forge-test-branches:test-connection'))->toBe(1)
        ->and(Artisan::output())->toContain('Connection failed!')
        ->not->toContain('Possible causes:');
});

test('exibe erro genérico quando conexão falha sem código HTTP', function (): void {
    $siteResource = Mockery::mock(SiteResource::class);
    $siteResource->shouldReceive('list')
        ->once()
        ->andThrow(new RuntimeException('Connection timeout'));

    $forgeClient = Mockery::mock(ForgeClient::class);
    $forgeClient->shouldReceive('sites')->andReturn($siteResource);

    app()->instance(ForgeClient::class, $forgeClient);

    expect(Artisan::call('forge-test-branches:test-connection'))->toBe(1)
        ->and(Artisan::output())->toEndWith("Connection failed!\n\nError: Connection timeout\n\n");
});
