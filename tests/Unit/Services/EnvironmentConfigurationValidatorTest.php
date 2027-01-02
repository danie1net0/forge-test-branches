<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Exceptions\ConfigurationException;
use Ddr\ForgeTestBranches\Services\EnvironmentConfigurationValidator;

beforeEach(function (): void {
    config([
        'forge-test-branches.server_id' => 12345,
        'forge-test-branches.site.project_type' => 'laravel',
        'forge-test-branches.git.provider' => 'gitlab',
        'forge-test-branches.git.repository' => 'user/repo',
    ]);
});

test('accepts a valid configuration', function (string $key, mixed $value): void {
    config(["forge-test-branches.{$key}" => $value]);

    new EnvironmentConfigurationValidator()->validate();
})->throwsNoExceptions()->with([
    'lowest server id' => ['server_id', 1],
    'server id as a string' => ['server_id', '12345'],
    ...array_map(fn (string $type): array => ['site.project_type', $type], ['laravel', 'symfony', 'statamic', 'wordpress', 'phpmyadmin', 'php', 'nextjs', 'nuxtjs', 'static-html', 'other', 'custom']),
    ...array_map(fn (string $provider): array => ['git.provider', $provider], ['gitlab', 'github', 'bitbucket']),
]);

test('rejects an invalid configuration', function (string $key, mixed $value, string $message): void {
    config(["forge-test-branches.{$key}" => $value]);

    expect(fn () => new EnvironmentConfigurationValidator()->validate())->toThrow(ConfigurationException::class, $message);
})->with([
    'missing server id' => ['server_id', null, 'Forge server ID not configured'],
    'server id zero' => ['server_id', 0, 'Forge server ID not configured'],
    'negative server id' => ['server_id', -1, 'Forge server ID not configured'],
    'server id that is not a number' => ['server_id', 'abc', 'Forge server ID not configured'],
    'server id below one' => ['server_id', '0.5', 'Forge server ID not configured'],
    'unknown site type' => ['site.project_type', 'html', 'Invalid site type "html"'],
    'missing site type' => ['site.project_type', null, 'Invalid site type ""'],
    'unknown git provider' => ['git.provider', 'svn', 'Invalid git provider "svn"'],
    'missing git provider' => ['git.provider', null, 'Invalid git provider ""'],
    'missing repository' => ['git.repository', null, 'Git repository not configured'],
    'empty repository' => ['git.repository', '', 'Git repository not configured'],
]);

test('is shared by the container', function (): void {
    expect(resolve(EnvironmentConfigurationValidator::class))->toBe(resolve(EnvironmentConfigurationValidator::class));
});
