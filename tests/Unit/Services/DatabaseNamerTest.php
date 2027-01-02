<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Services\DatabaseNamer;

test('names the database after the prefix and the slug, within 32 characters', function (?string $prefix, string $slug, string $name): void {
    config(['forge-test-branches.database.prefix' => $prefix]);

    expect(new DatabaseNamer()->name($slug))->toBe($name);
})->with([
    'short' => ['review_', 'feat-login', 'review_feat_login'],
    'exactly 32 characters' => ['review_', 'feat-abcdefghijklmnopqrst', 'review_feat_abcdefghijklmnopqrst'],
    '33 characters' => ['review_', 'feat-abcdefghijklmnopqrstu', 'review_feat_abcdefghijklm_779e39'],
    'separator at the cut' => ['review_', 'feat-abcdefghijkl-mnopqrstu', 'review_feat_abcdefghijkl_8d8f63'],
    'no prefix' => [null, 'feat-abcdefghijklmnopqrstuvwxyz-0', 'feat_abcdefghijklmnopqrst_00a47b'],
    'prefix with no room for the slug' => ['review_environment_of_app_', 'feat-login', 'review_environment_of_app_ec2429'],
]);

test('also knows the name that versions up to 2.2.0 gave to the database', function (?string $prefix, string $slug, array $names): void {
    config(['forge-test-branches.database.prefix' => $prefix]);

    expect(new DatabaseNamer()->knownNames($slug))->toBe($names);
})->with([
    'short' => ['review_', 'feat-login', ['review_feat_login']],
    'exactly 32 characters' => ['review_', 'feat-abcdefghijklmnopqrst', ['review_feat_abcdefghijklmnopqrst']],
    'shortened slug' => ['review_', 'feat-abcdefghijkl-mnopqrstu', ['review_feat_abcdefghijkl_8d8f63']],
    'no prefix' => [null, 'feat-abcdefghijklmnopqrstuvwxyz-0', ['feat_abcdefghijklmnopqrst_00a47b']],
    'prefix of 25 characters' => ['review_environment_ofapp_', 'feat-login', ['review_environment_ofapp_ec2429', 'review_environment_ofapp__ec2429']],
    'prefix of 26 characters' => ['review_environment_for_ap_', 'feat-login', ['review_environment_for_ap_ec2429', 'review_environment_for_ap_feat_logi_ec2429']],
    'prefix of 29 characters, cut after a separator' => ['review_environment_of_apps_x_', 'feat-login', ['review_environment_of_app_ec2429', 'review_environment_of_apps_x_feat_l_ec2429']],
]);

test('is shared by the container', function (): void {
    expect(resolve(DatabaseNamer::class))->toBe(resolve(DatabaseNamer::class));
});
