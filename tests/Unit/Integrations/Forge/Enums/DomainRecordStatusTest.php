<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Integrations\Forge\Enums\DomainRecordStatus;

test('considers enabled only the enabled status', function (DomainRecordStatus $status, bool $expected): void {
    expect($status->isEnabled())->toBe($expected);
})->with([
    'enabled' => [DomainRecordStatus::ENABLED, true],
    'pending' => [DomainRecordStatus::PENDING, false],
    'connecting' => [DomainRecordStatus::CONNECTING, false],
    'removing' => [DomainRecordStatus::REMOVING, false],
    'securing' => [DomainRecordStatus::SECURING, false],
]);

test('maps the raw API value and ignores an unknown status', function (): void {
    expect(DomainRecordStatus::from('enabled'))->toBe(DomainRecordStatus::ENABLED)
        ->and(DomainRecordStatus::tryFrom('some-future-status'))->toBeNull();
});
