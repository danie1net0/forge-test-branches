<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Services\EnvironmentVariablesBuilder;

test('replaces the placeholders of the configured variables', function (string|int $value, string $expected): void {
    putenv('REVIEW_KEY=key123');
    putenv('REVIEW_FLAG=true');
    putenv('REVIEW_S3_key_2=secret2');
    putenv('REVIEW_MISSING');
    config(['forge-test-branches.env_variables' => ['VARIABLE' => $value]]);

    expect(new EnvironmentVariablesBuilder()->build('feat-login'))->toBe(['VARIABLE' => $expected]);

    putenv('REVIEW_KEY');
    putenv('REVIEW_FLAG');
    putenv('REVIEW_S3_key_2');
})->with([
    'slug' => ['https://{slug}.example.com', 'https://feat-login.example.com'],
    'environment variable' => ['{env:REVIEW_KEY}', 'key123'],
    'environment variable with digits and lowercase letters' => ['{env:REVIEW_S3_key_2}', 'secret2'],
    'boolean environment variable' => ['{env:REVIEW_FLAG}', '1'],
    'missing environment variable' => ['{env:REVIEW_MISSING}', ''],
    'both' => ['{slug}-{env:REVIEW_KEY}', 'feat-login-key123'],
    'number' => [8080, '8080'],
]);

test('has no variables when none is configured', function (mixed $configured): void {
    config(['forge-test-branches.env_variables' => $configured]);

    expect(new EnvironmentVariablesBuilder()->build('feat-login'))->toBe([]);
})->with([
    'empty' => [[]],
    'missing' => [null],
    'not an array' => ['not-an-array'],
]);

test('has no variables when the key is absent', function (): void {
    config()->offsetUnset('forge-test-branches');
    config(['forge-test-branches' => []]);

    expect(new EnvironmentVariablesBuilder()->build('feat-login'))->toBe([]);
});

test('is shared by the container', function (): void {
    expect(resolve(EnvironmentVariablesBuilder::class))->toBe(resolve(EnvironmentVariablesBuilder::class));
});
