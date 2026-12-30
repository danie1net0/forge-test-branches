<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Data\{SiteData};
use Ddr\ForgeTestBranches\Integrations\Forge\ForgeClient;
use Ddr\ForgeTestBranches\Integrations\Forge\Resources\{DatabaseResource, DatabaseUserResource, SiteResource};
use Ddr\ForgeTestBranches\Services\EnvironmentBuilder;
use Illuminate\Support\Facades\Artisan;

beforeEach(function (): void {
    config([
        'forge-test-branches.server_id' => 12345,
        'forge-test-branches.domain.base' => 'review.example.com',
        'forge-test-branches.domain.pattern' => '{branch}.{base}',
        'forge-test-branches.database.prefix' => 'review_',
        'forge-test-branches.deploy.script' => null,
    ]);
});

test('updates the deploy script of an existing environment', function (): void {
    $siteResource = Mockery::mock(SiteResource::class);
    $databaseResource = Mockery::mock(DatabaseResource::class);
    $databaseUserResource = Mockery::mock(DatabaseUserResource::class);

    $siteResource->shouldReceive('findByName')
        ->once()
        ->with(12345, 'feat-test.review.example.com')
        ->andReturn(new SiteData(
            id: 100,
            serverId: 12345,
            name: 'feat-test.review.example.com',
            status: 'installed',
            repositoryBranch: 'feat/test',
        ));

    $databaseResource->shouldReceive('findByName')->andReturnNull();
    $databaseUserResource->shouldReceive('findByName')->andReturnNull();

    $siteResource->shouldReceive('updateDeploymentScript')
        ->once()
        ->withArgs(fn (int $serverId, int $siteId, string $script): bool => $serverId === 12345
                && $siteId === 100
                && str_contains($script, 'git fetch origin feat/test')
                && str_contains($script, 'git reset --hard origin/feat/test'));

    $forgeClient = Mockery::mock(ForgeClient::class);
    $forgeClient->shouldReceive('sites')->andReturn($siteResource);
    $forgeClient->shouldReceive('databases')->andReturn($databaseResource);
    $forgeClient->shouldReceive('databaseUsers')->andReturn($databaseUserResource);

    app()->instance(ForgeClient::class, $forgeClient);

    $this->artisan('forge-test-branches:update-script', ['--branch' => 'feat/test'])
        ->expectsOutput('Updating deploy script for branch: feat/test')
        ->expectsOutput('Deploy script updated successfully!')
        ->assertSuccessful();
});

test('fails without a branch', function (): void {
    config([
        'forge-test-branches.forge_api_token' => 'test-token',
        'forge-test-branches.organization' => 'test-org',
    ]);

    $this->artisan('forge-test-branches:update-script')
        ->expectsOutput('Branch not specified. Use --branch=branch-name or set CI_COMMIT_REF_NAME')
        ->assertFailed();
});

test('fails when the environment does not exist', function (): void {
    $siteResource = Mockery::mock(SiteResource::class);
    $siteResource->shouldReceive('findByName')
        ->once()
        ->andReturnNull();

    $forgeClient = Mockery::mock(ForgeClient::class);
    $forgeClient->shouldReceive('sites')->andReturn($siteResource);

    app()->instance(ForgeClient::class, $forgeClient);

    $this->artisan('forge-test-branches:update-script', ['--branch' => 'feat/nonexistent'])
        ->expectsOutput('Environment not found for branch: feat/nonexistent')
        ->doesntExpectOutput('Updating deploy script for branch: feat/nonexistent')
        ->assertFailed();
});

test('displays an error when the script cannot be updated', function (): void {
    $siteResource = Mockery::mock(SiteResource::class);
    $databaseResource = Mockery::mock(DatabaseResource::class);
    $databaseUserResource = Mockery::mock(DatabaseUserResource::class);

    $siteResource->shouldReceive('findByName')
        ->once()
        ->with(12345, 'feat-error.review.example.com')
        ->andReturn(new SiteData(
            id: 100,
            serverId: 12345,
            name: 'feat-error.review.example.com',
            status: 'installed',
            repositoryBranch: 'feat/error',
        ));

    $databaseResource->shouldReceive('findByName')->andReturnNull();
    $databaseUserResource->shouldReceive('findByName')->andReturnNull();

    $siteResource->shouldReceive('updateDeploymentScript')
        ->once()
        ->andThrow(new RuntimeException('Forge API error'));

    $forgeClient = Mockery::mock(ForgeClient::class);
    $forgeClient->shouldReceive('sites')->andReturn($siteResource);
    $forgeClient->shouldReceive('databases')->andReturn($databaseResource);
    $forgeClient->shouldReceive('databaseUsers')->andReturn($databaseUserResource);

    app()->instance(ForgeClient::class, $forgeClient);

    $this->artisan('forge-test-branches:update-script', ['--branch' => 'feat/error'])
        ->expectsOutput('Error updating deploy script: Forge API error')
        ->assertFailed();
});

test('displays the configuration error when the package is not configured', function (): void {
    expect(Artisan::call('forge-test-branches:update-script', ['--branch' => 'feat/login']))->toBe(1)
        ->and(commandOutput())->toBe("Configuration error: Forge API token not configured. Set FORGE_API_TOKEN in your .env file.\n");
});

test('displays the configuration error when only the Forge client cannot be resolved', function (): void {
    $this->app->instance(EnvironmentBuilder::class, Mockery::mock(EnvironmentBuilder::class));

    $this->artisan('forge-test-branches:update-script', ['--branch' => 'feat/login'])
        ->expectsOutputToContain('Configuration error: Forge API token not configured')
        ->assertExitCode(1);
});
