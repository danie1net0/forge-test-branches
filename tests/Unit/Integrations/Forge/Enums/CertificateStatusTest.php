<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Integrations\Forge\Enums\CertificateStatus;

test('identifies the failure statuses of the certificate', function (CertificateStatus $status, bool $expected): void {
    expect($status->hasFailed())->toBe($expected);
})->with([
    'failed' => [CertificateStatus::FAILED, true],
    'unknown failure' => [CertificateStatus::FAILED_UNKNOWN, true],
    'runner failure' => [CertificateStatus::FAILED_RUNNER, true],
    'installing' => [CertificateStatus::INSTALLING, false],
    'installed' => [CertificateStatus::INSTALLED, false],
    'renewing' => [CertificateStatus::RENEWING, false],
    'removing' => [CertificateStatus::REMOVING, false],
]);

test('maps the raw API value and ignores an unknown status', function (): void {
    expect(CertificateStatus::from('installed'))->toBe(CertificateStatus::INSTALLED)
        ->and(CertificateStatus::tryFrom('some-future-status'))->toBeNull();
});
