<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Data\CertificateData;

test('creates instance with all parameters', function (): void {
    $data = new CertificateData(
        id: 123,
        serverId: 456,
        siteId: 789,
        domainId: 10,
        type: 'letsencrypt',
        requestStatus: 'creating',
        status: 'installing',
        active: false,
        createdAt: '2025-07-29T09:00:00Z',
    );

    expect($data)
        ->id->toBe(123)
        ->serverId->toBe(456)
        ->siteId->toBe(789)
        ->domainId->toBe(10)
        ->type->toBe('letsencrypt')
        ->requestStatus->toBe('creating')
        ->status->toBe('installing')
        ->active->toBeFalse()
        ->createdAt->toBe('2025-07-29T09:00:00Z');
});

test('considers ready only an installed and active certificate', function (string $status, ?bool $active, bool $expected): void {
    $data = new CertificateData(
        id: 123,
        serverId: 456,
        siteId: 789,
        domainId: 10,
        type: 'letsencrypt',
        requestStatus: 'created',
        status: $status,
        active: $active,
    );

    expect($data->isReady())->toBe($expected);
})->with([
    'installed and active' => ['installed', true, true],
    'installed but inactive' => ['installed', false, false],
    'installed without the active field' => ['installed', null, false],
    'still installing' => ['installing', true, false],
    'failed' => ['failed', false, false],
]);

test('detects the failure statuses of the certificate', function (string $status, bool $expected): void {
    $data = new CertificateData(
        id: 123,
        serverId: 456,
        siteId: 789,
        domainId: 10,
        type: 'letsencrypt',
        requestStatus: 'created',
        status: $status,
        active: false,
    );

    expect($data->hasFailed())->toBe($expected);
})->with([
    'failed' => ['failed', true],
    'unknown failure' => ['failed-unknown', true],
    'runner failure' => ['failed-runner', true],
    'installing' => ['installing', false],
    'installed' => ['installed', false],
]);

test('does not take an unknown status for a failure', function (): void {
    $data = new CertificateData(
        id: 123,
        serverId: 456,
        siteId: 789,
        domainId: 10,
        type: 'letsencrypt',
        requestStatus: 'created',
        status: 'some-future-status',
        active: false,
    );

    expect($data->hasFailed())->toBeFalse();
});
