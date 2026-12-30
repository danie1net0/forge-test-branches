<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Exceptions\{ConfigurationException, ForgeTestBranchesException};

test('builds the message for each configuration problem', function (string $constructor, array $arguments, string $message): void {
    expect(ConfigurationException::$constructor(...$arguments))
        ->toBeInstanceOf(ForgeTestBranchesException::class)
        ->getMessage()->toBe($message);
})->with([
    'missing token' => [
        'missingToken',
        [],
        'Forge API token not configured. Set FORGE_API_TOKEN in your .env file.',
    ],
    'missing organization' => [
        'missingOrganization',
        [],
        'Forge organization not configured. Set FORGE_ORGANIZATION in your .env file.',
    ],
    'missing server id' => [
        'missingServerId',
        [],
        'Forge server ID not configured. Set FORGE_SERVER_ID in your .env file.',
    ],
    'invalid project type' => [
        'invalidProjectType',
        ['ruby'],
        'Invalid site type "ruby" for FORGE_PROJECT_TYPE. See the Forge API v2 documentation for supported values.',
    ],
    'invalid git provider' => [
        'invalidGitProvider',
        ['svn'],
        'Invalid git provider "svn" for FORGE_GIT_PROVIDER. Supported values: gitlab, github, bitbucket.',
    ],
    'missing repository' => [
        'missingRepository',
        [],
        'Git repository not configured. Set FORGE_GIT_REPOSITORY (or CI_PROJECT_PATH) in your .env file.',
    ],
]);
