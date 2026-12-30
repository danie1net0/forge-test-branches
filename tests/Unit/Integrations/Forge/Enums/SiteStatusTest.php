<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Integrations\Forge\Enums\SiteStatus;

test('identifies the pending statuses', function (SiteStatus $status, bool $expected): void {
    expect($status->isPending())->toBe($expected);
})->with([
    'creating' => [SiteStatus::CREATING, true],
    'installing' => [SiteStatus::INSTALLING, true],
    'installed' => [SiteStatus::INSTALLED, false],
    'deploying is not pending' => [SiteStatus::DEPLOYING, false],
    'removing' => [SiteStatus::REMOVING, false],
    'failed' => [SiteStatus::FAILED, false],
]);

test('identifies a failure, including the removal statuses', function (SiteStatus $status, bool $expected): void {
    expect($status->hasFailed())->toBe($expected);
})->with([
    'failed' => [SiteStatus::FAILED, true],
    'being removed' => [SiteStatus::REMOVING, true],
    'being uninstalled' => [SiteStatus::UNINSTALLING, true],
    'installed' => [SiteStatus::INSTALLED, false],
    'installing' => [SiteStatus::INSTALLING, false],
    'deploying' => [SiteStatus::DEPLOYING, false],
]);

test('identifies a removal only, without the failure', function (SiteStatus $status, bool $expected): void {
    expect($status->isBeingRemoved())->toBe($expected);
})->with([
    'being removed' => [SiteStatus::REMOVING, true],
    'being uninstalled' => [SiteStatus::UNINSTALLING, true],
    'failed' => [SiteStatus::FAILED, false],
    'installed' => [SiteStatus::INSTALLED, false],
]);

test('maps the raw API value and ignores an unknown status', function (): void {
    expect(SiteStatus::from('installed'))->toBe(SiteStatus::INSTALLED)
        ->and(SiteStatus::tryFrom('some-future-status'))->toBeNull();
});
