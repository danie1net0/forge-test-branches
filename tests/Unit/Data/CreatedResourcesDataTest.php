<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Data\CreatedResourcesData;

test('keeps the id of every created resource', function (): void {
    $resources = new CreatedResourcesData(serverId: 123, siteId: 456, databaseId: 7, databaseUserId: 8);

    expect($resources->toArray())->toBe(['serverId' => 123, 'siteId' => 456, 'databaseId' => 7, 'databaseUserId' => 8]);
});

test('has no resource unless one is given', function (): void {
    expect(new CreatedResourcesData(serverId: 123)->toArray())
        ->toBe(['serverId' => 123, 'siteId' => null, 'databaseId' => null, 'databaseUserId' => null]);
});
