<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Integrations\Forge\Enums\RepositoryStatus;

test('considers ready only the installed status', function (RepositoryStatus $status, bool $expected): void {
    expect($status->isReady())->toBe($expected);
})->with([
    'installed' => [RepositoryStatus::INSTALLED, true],
    'installing' => [RepositoryStatus::INSTALLING, false],
    'removing' => [RepositoryStatus::REMOVING, false],
]);

test('maps the raw API value and ignores an unknown status', function (): void {
    expect(RepositoryStatus::from('installed'))->toBe(RepositoryStatus::INSTALLED)
        ->and(RepositoryStatus::tryFrom('some-future-status'))->toBeNull();
});
