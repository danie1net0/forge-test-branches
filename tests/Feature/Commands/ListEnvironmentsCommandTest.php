<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Data\EnvironmentData;
use Ddr\ForgeTestBranches\Services\EnvironmentBuilder;
use Illuminate\Process\FakeProcessResult;
use Illuminate\Support\Facades\{Artisan, Process};

beforeEach(function (): void {
    config([
        'forge-test-branches.forge_api_token' => 'fake-token',
        'forge-test-branches.organization' => 'test-org',
    ]);
});

function makeListEnvData(string $branch, string $slug, int $siteId = 456): EnvironmentData
{
    return new EnvironmentData(
        branch: $branch,
        slug: $slug,
        domain: "{$slug}.review.example.com",
        serverId: 123,
        siteId: $siteId,
    );
}

test('lists every environment with its real status', function (): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('listAll')
        ->once()
        ->andReturn([
            makeListEnvData('feat/login', 'feat-login', 100),
            makeListEnvData('fix/bug-123', 'fix-bug-123', 200),
        ]);

    $this->app->instance(EnvironmentBuilder::class, $builder);

    Process::fake(['*' => new FakeProcessResult(output: "abc123\trefs/heads/feat/login\nabc456\trefs/heads/fix/bug-123\n")]);

    $this->artisan('forge-test-branches:list')
        ->expectsTable(
            ['Branch', 'Domain', 'Status', 'Site ID'],
            [
                ['feat/login', 'feat-login.review.example.com', 'Active', 100],
                ['fix/bug-123', 'fix-bug-123.review.example.com', 'Active', 200],
            ]
        )
        ->assertExitCode(0);
});

test('shows orphaned and active environments in the default listing', function (): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('listAll')
        ->once()
        ->andReturn([
            makeListEnvData('feat/login', 'feat-login', 100),
            makeListEnvData('feat/removed', 'feat-removed', 200),
        ]);

    $this->app->instance(EnvironmentBuilder::class, $builder);

    Process::fake(['*' => new FakeProcessResult(output: "abc123\trefs/heads/feat/login\n")]);

    $this->artisan('forge-test-branches:list')
        ->expectsTable(
            ['Branch', 'Domain', 'Status', 'Site ID'],
            [
                ['feat/login', 'feat-login.review.example.com', 'Active', 100],
                ['feat/removed', 'feat-removed.review.example.com', 'Orphan', 200],
            ]
        )
        ->assertExitCode(0);
});

test('displays an error when the environments cannot be fetched', function (): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('listAll')
        ->once()
        ->andThrow(new RuntimeException('API Error'));

    $this->app->instance(EnvironmentBuilder::class, $builder);

    $this->artisan('forge-test-branches:list')
        ->expectsOutput('Error fetching environments: API Error')
        ->assertExitCode(1);
});

test('lists only the orphans with the --orphans flag', function (): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('listAll')
        ->once()
        ->andReturn([
            makeListEnvData('feat/login', 'feat-login', 100),
            makeListEnvData('feat/removed', 'feat-removed', 200),
        ]);

    $this->app->instance(EnvironmentBuilder::class, $builder);

    Process::fake(['*' => new FakeProcessResult(output: "abc123\trefs/heads/feat/login\n")]);

    $this->artisan('forge-test-branches:list', ['--orphans' => true])
        ->expectsTable(
            ['Branch', 'Domain', 'Status', 'Site ID'],
            [
                ['feat/removed', 'feat-removed.review.example.com', 'Orphan', 200],
            ]
        )
        ->assertExitCode(0);
});

test('destroys the orphans after confirmation', function (): void {
    $orphanEnvironment = makeListEnvData('feat/removed', 'feat-removed', 200);
    $fullEnvironment = makeEnvironmentData('feat/removed', 200);

    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('listAll')
        ->once()
        ->andReturn([
            makeListEnvData('feat/login', 'feat-login', 100),
            $orphanEnvironment,
        ]);
    $builder->shouldReceive('find')
        ->once()
        ->with('feat/removed')
        ->andReturn($fullEnvironment);
    $builder->shouldReceive('destroy')
        ->once()
        ->with($fullEnvironment);

    $this->app->instance(EnvironmentBuilder::class, $builder);

    Process::fake(['*' => new FakeProcessResult(output: "abc123\trefs/heads/feat/login\n")]);

    $this->artisan('forge-test-branches:list', ['--destroy-orphans' => true])
        ->expectsConfirmation('Destroy 1 orphaned environment(s)? [feat/removed]', 'yes')
        ->expectsOutput('All orphaned environments destroyed.')
        ->assertExitCode(0);
});

test('cancels the destruction of the orphans without confirmation', function (): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('listAll')
        ->once()
        ->andReturn([
            makeListEnvData('feat/removed', 'feat-removed', 200),
        ]);

    $this->app->instance(EnvironmentBuilder::class, $builder);

    Process::fake(['*' => new FakeProcessResult(output: "abc123\trefs/heads/main\n")]);

    $this->artisan('forge-test-branches:list', ['--destroy-orphans' => true])
        ->expectsConfirmation('Destroy 1 orphaned environment(s)? [feat/removed]', 'no')
        ->expectsOutput('Operation cancelled.')
        ->assertExitCode(0);
});

test('warns and lists without status when the remote cannot be read', function (): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('listAll')
        ->once()
        ->andReturn([
            makeListEnvData('feat/login', 'feat-login', 100),
        ]);

    $this->app->instance(EnvironmentBuilder::class, $builder);

    Process::fake(['*' => new FakeProcessResult(exitCode: 128)]);

    $this->artisan('forge-test-branches:list')
        ->expectsOutput('Could not fetch remote branches. Showing all environments without status.')
        ->expectsTable(
            ['Branch', 'Domain', 'Status', 'Site ID'],
            [
                ['feat/login', 'feat-login.review.example.com', 'Active', 100],
            ]
        )
        ->assertExitCode(0);
});

test('displays an error when filtering orphans without access to the remote', function (): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('listAll')
        ->once()
        ->andReturn([
            makeListEnvData('feat/login', 'feat-login', 100),
        ]);

    $this->app->instance(EnvironmentBuilder::class, $builder);

    Process::fake(['*' => new FakeProcessResult(exitCode: 128)]);

    $this->artisan('forge-test-branches:list', ['--orphans' => true])
        ->expectsOutput('Cannot filter orphans without remote branch data.')
        ->assertExitCode(1);
});

test('displays an error when an orphan cannot be destroyed', function (): void {
    $fullEnvironment = makeEnvironmentData('feat/removed', 200);

    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('listAll')
        ->once()
        ->andReturn([
            makeListEnvData('feat/removed', 'feat-removed', 200),
        ]);
    $builder->shouldReceive('find')
        ->once()
        ->with('feat/removed')
        ->andReturn($fullEnvironment);
    $builder->shouldReceive('destroy')
        ->once()
        ->andThrow(new RuntimeException('Forge API Error'));

    $this->app->instance(EnvironmentBuilder::class, $builder);

    Process::fake(['*' => new FakeProcessResult(output: "abc123\trefs/heads/main\n")]);

    $this->artisan('forge-test-branches:list', ['--destroy-orphans' => true])
        ->expectsConfirmation('Destroy 1 orphaned environment(s)? [feat/removed]', 'yes')
        ->expectsOutput('  Error: Forge API Error')
        ->assertExitCode(1);
});

test('destroys the orphans without confirmation with the --force flag', function (): void {
    $fullEnvironment = makeEnvironmentData('feat/removed', 200);

    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('listAll')
        ->once()
        ->andReturn([
            makeListEnvData('feat/removed', 'feat-removed', 200),
        ]);
    $builder->shouldReceive('find')
        ->once()
        ->with('feat/removed')
        ->andReturn($fullEnvironment);
    $builder->shouldReceive('destroy')
        ->once()
        ->with($fullEnvironment);

    $this->app->instance(EnvironmentBuilder::class, $builder);

    Process::fake(['*' => new FakeProcessResult(output: "abc123\trefs/heads/main\n")]);

    $this->artisan('forge-test-branches:list', ['--destroy-orphans' => true, '--force' => true])
        ->expectsOutput('All orphaned environments destroyed.')
        ->assertExitCode(0);
});

test('displays the configuration error when the package is not configured', function (): void {
    config(['forge-test-branches.organization' => null]);

    $this->artisan('forge-test-branches:list')
        ->expectsOutput('Fetching review environments...')
        ->expectsOutputToContain('Configuration error: Forge organization not configured')
        ->doesntExpectOutputToContain('Error fetching environments')
        ->assertExitCode(1);
});

test('stops with a message when there are no environments', function (): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('listAll')->once()->andReturn([]);
    $this->app->instance(EnvironmentBuilder::class, $builder);

    Process::fake();

    Artisan::call('forge-test-branches:list');

    expect(commandOutput())->toBe("Fetching review environments...\nNo review environments found.\n");
    Process::assertNothingRan();
});

test('stops with a message when there are no orphans', function (): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('listAll')->once()->andReturn([makeListEnvData('feat/login', 'feat-login')]);
    $this->app->instance(EnvironmentBuilder::class, $builder);

    Process::fake(['*' => new FakeProcessResult(output: "abc123\trefs/heads/feat/login\n")]);

    Artisan::call('forge-test-branches:list', ['--orphans' => true]);

    expect(commandOutput())->toBe("Fetching review environments...\nNo orphaned environments found.\n");
});

test('destroys only the orphans, going on when one of them is not found', function (): void {
    $environment = makeEnvironmentData('feat/second', 200);

    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('listAll')->once()->andReturn([
        makeListEnvData('feat/first', 'feat-first', 100),
        makeListEnvData('feat/second', 'feat-second', 200),
        makeListEnvData('feat/active', 'feat-active', 300),
    ]);
    $builder->shouldReceive('find')->once()->with('feat/first')->andReturnNull();
    $builder->shouldReceive('find')->once()->with('feat/second')->andReturn($environment);
    $builder->shouldReceive('destroy')->once()->with($environment);
    $this->app->instance(EnvironmentBuilder::class, $builder);

    Process::fake(['*' => new FakeProcessResult(output: "abc123\trefs/heads/feat/active\n")]);

    Artisan::call('forge-test-branches:list', ['--destroy-orphans' => true, '--force' => true]);

    expect(commandOutput())->toEndWith(implode("\n", [
        'Destroying environment: feat/first (feat-first.review.example.com)',
        '  Environment not found: feat/first',
        'Destroying environment: feat/second (feat-second.review.example.com)',
        '  Destroyed successfully.',
        'All orphaned environments destroyed.',
        '',
    ]));
});

test('keeps the environment while a remote branch has its slug', function (string $branch): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('listAll')->once()->andReturn([makeListEnvData($branch, 'feat-login')]);
    $this->app->instance(EnvironmentBuilder::class, $builder);

    Process::fake(['*' => new FakeProcessResult(output: "abc123\trefs/heads/main\nabc456\trefs/heads/feat/login\n")]);

    Artisan::call('forge-test-branches:list', ['--destroy-orphans' => true, '--force' => true]);

    expect(commandOutput())->toBe("Fetching review environments...\nNo orphaned environments found.\n");
})->with([
    'branch not reported by Forge' => ['feat-login'],
    'deleted branch that shared the slug' => ['feat_login'],
]);

test('keeps the environment of a remote branch published under another slug', function (): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('listAll')->once()->andReturn([makeListEnvData('main', 'staging')]);
    $this->app->instance(EnvironmentBuilder::class, $builder);

    Process::fake(['*' => new FakeProcessResult(output: "abc123\trefs/heads/main\n")]);

    Artisan::call('forge-test-branches:list', ['--destroy-orphans' => true, '--force' => true]);

    expect(commandOutput())->toBe("Fetching review environments...\nNo orphaned environments found.\n");
});
