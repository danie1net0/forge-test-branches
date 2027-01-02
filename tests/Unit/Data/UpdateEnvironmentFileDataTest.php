<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Data\UpdateEnvironmentFileData;

test('keeps the site, the slug and the database credentials', function (): void {
    $data = new UpdateEnvironmentFileData(
        serverId: 123,
        siteId: 456,
        slug: 'feat-login',
        databaseName: 'review_feat_login',
        databaseUser: 'review_user',
        databasePassword: 'secret',
    );

    expect($data->toArray())->toBe([
        'serverId' => 123,
        'siteId' => 456,
        'slug' => 'feat-login',
        'databaseName' => 'review_feat_login',
        'databaseUser' => 'review_user',
        'databasePassword' => 'secret',
    ]);
});
