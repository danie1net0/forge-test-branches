<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Data\EnvironmentData;
use Ddr\ForgeTestBranches\ForgeTestBranches;
use Ddr\ForgeTestBranches\Services\EnvironmentBuilder;

beforeEach(function (): void {
    config([
        'forge-test-branches.forge_api_token' => 'fake-token',
        'forge-test-branches.organization' => 'test-org',
    ]);
});

test('creates an environment', function (): void {
    $environment = makeEnvironmentData('feat/new');

    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('create')
        ->once()
        ->with('feat/new')
        ->andReturn($environment);

    $forgeTestBranches = new ForgeTestBranches($builder);
    $result = $forgeTestBranches->create('feat/new');

    expect($result)->toBeInstanceOf(EnvironmentData::class)
        ->branch->toBe('feat/new');
});

test('destroys an environment', function (): void {
    $environment = makeEnvironmentData('feat/to-destroy');

    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('find')
        ->once()
        ->with('feat/to-destroy')
        ->andReturn($environment);
    $builder->shouldReceive('destroy')
        ->once()
        ->with($environment);

    $forgeTestBranches = new ForgeTestBranches($builder);
    $forgeTestBranches->destroy('feat/to-destroy');
});

test('throws when destroying an environment that does not exist', function (): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('find')
        ->once()
        ->with('feat/nonexistent')
        ->andReturnNull();

    $forgeTestBranches = new ForgeTestBranches($builder);

    $forgeTestBranches->destroy('feat/nonexistent');
})->throws(RuntimeException::class, 'Environment not found for branch: feat/nonexistent');

test('deploys an environment', function (): void {
    $environment = makeEnvironmentData('feat/to-deploy');

    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('find')
        ->once()
        ->with('feat/to-deploy')
        ->andReturn($environment);
    $builder->shouldReceive('deploy')
        ->once()
        ->with($environment);

    $forgeTestBranches = new ForgeTestBranches($builder);
    $forgeTestBranches->deploy('feat/to-deploy');
});

test('throws when deploying an environment that does not exist', function (): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('find')
        ->once()
        ->with('feat/nonexistent')
        ->andReturnNull();

    $forgeTestBranches = new ForgeTestBranches($builder);

    $forgeTestBranches->deploy('feat/nonexistent');
})->throws(RuntimeException::class, 'Environment not found for branch: feat/nonexistent');

test('finds an existing environment', function (): void {
    $environment = makeEnvironmentData('feat/existing');

    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('find')
        ->once()
        ->with('feat/existing')
        ->andReturn($environment);

    $forgeTestBranches = new ForgeTestBranches($builder);
    $result = $forgeTestBranches->find('feat/existing');

    expect($result)->not->toBeNull()
        ->siteId->toBe(100);
});

test('returns null when the environment does not exist', function (): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('find')
        ->once()
        ->with('feat/nonexistent')
        ->andReturnNull();

    $forgeTestBranches = new ForgeTestBranches($builder);
    $result = $forgeTestBranches->find('feat/nonexistent');

    expect($result)->toBeNull();
});

test('tells whether the environment exists', function (): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('exists')
        ->with('feat/existing')
        ->andReturnTrue();
    $builder->shouldReceive('exists')
        ->with('feat/nonexistent')
        ->andReturnFalse();

    $forgeTestBranches = new ForgeTestBranches($builder);

    expect($forgeTestBranches->exists('feat/existing'))->toBeTrue()
        ->and($forgeTestBranches->exists('feat/nonexistent'))->toBeFalse();
});

test('lists every environment', function (): void {
    $environments = [
        makeEnvironmentData('feat/one'),
        makeEnvironmentData('feat/two'),
    ];

    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('listAll')
        ->once()
        ->andReturn($environments);

    $forgeTestBranches = new ForgeTestBranches($builder);
    $result = $forgeTestBranches->listAll();

    expect($result)->toHaveCount(2)
        ->and($result[0]->branch)->toBe('feat/one')
        ->and($result[1]->branch)->toBe('feat/two');
});

test('is shared by the container', function (): void {
    config(['forge-test-branches.forge_api_token' => 'test-token', 'forge-test-branches.organization' => 'test-org']);

    expect(resolve(ForgeTestBranches::class))->toBe(resolve(ForgeTestBranches::class));
});
