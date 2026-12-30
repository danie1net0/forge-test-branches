<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Data\SiteData;

test('creates instance with all parameters', function (): void {
    $data = new SiteData(
        id: 456,
        serverId: 123,
        name: 'test.example.com',
        status: 'installed',
        url: 'https://test.example.com',
        user: 'forge',
        webDirectory: '/public',
        phpVersion: 'php84',
        quickDeploy: true,
        isolated: false,
        repositoryProvider: 'gitlab',
        repositoryUrl: 'user/repo',
        repositoryBranch: 'main',
        repositoryStatus: 'installed',
        createdAt: '2025-07-29T09:00:00Z',
    );

    expect($data)
        ->id->toBe(456)
        ->serverId->toBe(123)
        ->name->toBe('test.example.com')
        ->getName()->toBe('test.example.com')
        ->webDirectory->toBe('/public')
        ->repositoryUrl->toBe('user/repo')
        ->repositoryProvider->toBe('gitlab')
        ->quickDeploy->toBeTrue()
        ->phpVersion->toBe('php84');
});

test('maps the nested attributes of the repository', function (): void {
    $data = SiteData::from([
        'id' => 456,
        'server_id' => 123,
        'name' => 'test.example.com',
        'status' => 'installed',
        'quick_deploy' => false,
        'repository' => [
            'provider' => 'github',
            'url' => 'user/repo',
            'branch' => 'feat/test',
            'status' => 'installing',
        ],
    ]);

    expect($data)
        ->repositoryProvider->toBe('github')
        ->repositoryUrl->toBe('user/repo')
        ->repositoryBranch->toBe('feat/test')
        ->repositoryStatus->toBe('installing')
        ->quickDeploy->toBeFalse();
});

test('tells whether the site and the repository finished installing', function (string $status, ?string $repositoryStatus, bool $expected): void {
    $data = new SiteData(
        id: 456,
        serverId: 123,
        name: 'test.example.com',
        status: $status,
        repositoryStatus: $repositoryStatus,
    );

    expect($data->isInstalled())->toBe($expected);
})->with([
    'installed' => ['installed', 'installed', true],
    'never deployed' => ['never-deployed', 'installed', true],
    'deployed' => ['deployed', 'installed', true],
    'a running deployment does not block' => ['deploying', 'installed', true],
    'in maintenance' => ['maintenance', 'installed', true],
    'creating' => ['creating', null, false],
    'installing' => ['installing', null, false],
    'repository installing' => ['installed', 'installing', false],
    'no repository yet' => ['installed', null, false],
    'repository being removed' => ['installed', 'removing', false],
    'unknown repository status' => ['installed', 'some-future-status', false],
    'failed even with the repository installed' => ['failed', 'installed', false],
]);

test('takes an unknown status for not installed yet', function (): void {
    $data = new SiteData(id: 456, serverId: 123, name: 'test.example.com', status: 'some-future-status', repositoryStatus: 'installed');

    expect($data->isInstalled())->toBeFalse();
});

test('tells when the site installation failed', function (string $status, bool $expected): void {
    $data = new SiteData(id: 456, serverId: 123, name: 'test.example.com', status: $status);

    expect($data->hasFailedInstallation())->toBe($expected);
})->with([
    'failed' => ['failed', true],
    'being removed' => ['removing', true],
    'being uninstalled' => ['uninstalling', true],
    'installed' => ['installed', false],
    'installing' => ['installing', false],
    'deploying' => ['deploying', false],
]);

test('does not take an unknown status for a failure', function (): void {
    $data = new SiteData(id: 456, serverId: 123, name: 'test.example.com', status: 'some-future-status');

    expect($data->hasFailedInstallation())->toBeFalse();
});

test('tells whether the site is being removed', function (string $status, bool $expected): void {
    $data = new SiteData(id: 456, serverId: 123, name: 'test.example.com', status: $status);

    expect($data->isBeingRemoved())->toBe($expected);
})->with([
    'being removed' => ['removing', true],
    'being uninstalled' => ['uninstalling', true],
    'installed' => ['installed', false],
    'failed' => ['failed', false],
    'unknown status' => ['some-future-status', false],
]);
