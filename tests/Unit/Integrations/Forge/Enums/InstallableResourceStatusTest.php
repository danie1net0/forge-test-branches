<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Integrations\Forge\Enums\InstallableResourceStatus;

test('considers installed only the installed status', function (InstallableResourceStatus $status, bool $expected): void {
    expect($status->isInstalled())->toBe($expected);
})->with([
    'installed' => [InstallableResourceStatus::INSTALLED, true],
    'installing' => [InstallableResourceStatus::INSTALLING, false],
    'updating' => [InstallableResourceStatus::UPDATING, false],
    'removing' => [InstallableResourceStatus::REMOVING, false],
]);

test('maps the raw API value and ignores an unknown status', function (): void {
    expect(InstallableResourceStatus::from('installed'))->toBe(InstallableResourceStatus::INSTALLED)
        ->and(InstallableResourceStatus::tryFrom('some-future-status'))->toBeNull();
});
