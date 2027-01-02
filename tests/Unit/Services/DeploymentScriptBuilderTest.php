<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Services\DeploymentScriptBuilder;

test('builds the default script for the branch', function (?string $customScript): void {
    config([
        'forge-test-branches.deploy.script' => $customScript,
        'forge-test-branches.deploy.seed' => false,
    ]);

    $builder = new DeploymentScriptBuilder();
    $script = $builder->build('feat/hu-123');

    expect($script)
        ->toContain('git fetch origin feat/hu-123')
        ->toContain('git reset --hard origin/feat/hu-123')
        ->toContain('git clean -fd')
        ->toContain('$FORGE_COMPOSER install')
        ->toMatch('/artisan migrate --force\R +\$FORGE_PHP artisan config:cache/')
        ->not->toContain('db:seed');
})->with([
    'no custom script' => [null],
    'empty custom script' => [''],
]);

test('uses the custom script when there is one', function (): void {
    config(['forge-test-branches.deploy.script' => 'git pull origin {branch} && composer install']);

    $builder = new DeploymentScriptBuilder();
    $script = $builder->build('feat/hu-123');

    expect($script)->toBe('git pull origin feat/hu-123 && composer install');
});

test('adds the seed command when seeding is enabled', function (?string $seedClass): void {
    config([
        'forge-test-branches.deploy.script' => null,
        'forge-test-branches.deploy.seed' => true,
        'forge-test-branches.deploy.seed_class' => $seedClass,
    ]);

    $builder = new DeploymentScriptBuilder();
    $script = $builder->build('feat/hu-123');

    expect($script)->toContain('artisan db:seed --force');
})->with([
    'no seed class' => [null],
    'empty seed class' => [''],
]);

test('adds the seed command with the configured class', function (): void {
    config([
        'forge-test-branches.deploy.script' => null,
        'forge-test-branches.deploy.seed' => true,
        'forge-test-branches.deploy.seed_class' => 'ReviewSeeder',
    ]);

    $builder = new DeploymentScriptBuilder();
    $script = $builder->build('feat/hu-123');

    expect($script)->toContain('artisan db:seed --class=ReviewSeeder --force');
});

test('creates auth.json before composer install and removes it after', function (): void {
    config([
        'forge-test-branches.deploy.script' => null,
        'forge-test-branches.deploy.seed' => false,
    ]);

    $builder = new DeploymentScriptBuilder();
    $script = $builder->build('feat/hu-123');

    expect($script)
        ->toContain('artisan forge-test-branches:create-auth-json')
        ->toContain('$FORGE_COMPOSER install')
        ->toContain('artisan forge-test-branches:create-auth-json --cleanup');
});

test('clears the configuration cached by the previous deploy before creating auth.json', function (): void {
    config([
        'forge-test-branches.deploy.script' => null,
        'forge-test-branches.deploy.seed' => false,
    ]);

    $builder = new DeploymentScriptBuilder();
    $script = $builder->build('feat/hu-123');

    expect($script)->toMatch('/\$FORGE_PHP artisan config:clear\R +\$FORGE_PHP artisan forge-test-branches:create-auth-json\R/');
});

test('throws when the branch name has invalid characters', function (): void {
    config(['forge-test-branches.deploy.script' => null]);

    $builder = new DeploymentScriptBuilder();
    $builder->build('feat/test; rm -rf /');
})->throws(InvalidArgumentException::class, 'Branch name contains invalid characters');

test('throws when the seed class name is invalid', function (): void {
    config([
        'forge-test-branches.deploy.script' => null,
        'forge-test-branches.deploy.seed' => true,
        'forge-test-branches.deploy.seed_class' => 'Invalid Class!',
    ]);

    $builder = new DeploymentScriptBuilder();
    $builder->build('feat/test');
})->throws(InvalidArgumentException::class, 'Invalid seed class name');

test('is shared by the container', function (): void {
    expect(resolve(DeploymentScriptBuilder::class))->toBe(resolve(DeploymentScriptBuilder::class));
});
