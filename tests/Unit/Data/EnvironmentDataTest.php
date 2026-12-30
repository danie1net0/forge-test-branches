<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Data\EnvironmentData;

test('keeps every attribute of the environment', function (): void {
    $environment = new EnvironmentData(
        branch: 'feat/login',
        slug: 'feat-login',
        domain: 'feat-login.review.example.com',
        serverId: 123,
        siteId: 456,
        databaseId: 7,
        databaseUserId: 8,
    );

    expect($environment->toArray())->toBe([
        'branch' => 'feat/login',
        'slug' => 'feat-login',
        'domain' => 'feat-login.review.example.com',
        'serverId' => 123,
        'siteId' => 456,
        'databaseId' => 7,
        'databaseUserId' => 8,
    ]);
});

test('has no database unless one is given', function (): void {
    $environment = new EnvironmentData(
        branch: 'feat/login',
        slug: 'feat-login',
        domain: 'feat-login.review.example.com',
        serverId: 123,
        siteId: 456,
    );

    expect($environment)
        ->databaseId->toBeNull()
        ->databaseUserId->toBeNull();
});
