<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Commands\CreateComposerAuthCommand;
use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    $this->projectPath = sys_get_temp_dir() . '/' . uniqid('forge-test-branches-', true);

    File::makeDirectory($this->projectPath);
    $this->app->setBasePath($this->projectPath);
});

afterEach(function (): void {
    File::deleteDirectory($this->projectPath);
});

test('creates auth.json from a simple configuration', function (): void {
    config([
        'forge-test-branches.composer_auth' => [
            'gitlab-token' => [
                'gitlab.com' => 'test-token-123',
            ],
        ],
    ]);

    $this->artisan(CreateComposerAuthCommand::class)
        ->expectsOutput('Successfully created auth.json')
        ->assertExitCode(0);

    $authPath = base_path('auth.json');
    expect(file_exists($authPath))->toBeTrue();

    $content = json_decode((string) file_get_contents($authPath), true);
    expect($content)
        ->toHaveKey('gitlab-token')
        ->and($content['gitlab-token'])
        ->toHaveKey('gitlab.com')
        ->and($content['gitlab-token']['gitlab.com'])->toBe('test-token-123');
});

test('replaces the {env:VAR} placeholders', function (string $name): void {
    putenv("{$name}=my-secret-token");

    config([
        'forge-test-branches.composer_auth' => [
            'gitlab-token' => [
                'gitlab.com' => "{env:{$name}}",
            ],
        ],
    ]);

    $this->artisan(CreateComposerAuthCommand::class)
        ->assertExitCode(0);

    $authPath = base_path('auth.json');
    $content = json_decode((string) file_get_contents($authPath), true);

    expect($content['gitlab-token']['gitlab.com'])->toBe('my-secret-token');

    putenv($name);
})->with(['TEST_GITLAB_TOKEN', 'TEST_gitlab_TOKEN_2']);

test('supports several providers', function (): void {
    config([
        'forge-test-branches.composer_auth' => [
            'gitlab-token' => [
                'gitlab.com' => 'gitlab-token-123',
            ],
            'github-oauth' => [
                'github.com' => 'github-token-456',
            ],
        ],
    ]);

    $this->artisan(CreateComposerAuthCommand::class)
        ->assertExitCode(0);

    $authPath = base_path('auth.json');
    $content = json_decode((string) file_get_contents($authPath), true);

    expect($content)
        ->toHaveKey('gitlab-token')
        ->toHaveKey('github-oauth')
        ->and($content['gitlab-token']['gitlab.com'])->toBe('gitlab-token-123')
        ->and($content['github-oauth']['github.com'])->toBe('github-token-456');
});

test('creates no file when the configuration is empty', function (): void {
    config(['forge-test-branches.composer_auth' => []]);

    $this->artisan(CreateComposerAuthCommand::class)
        ->expectsOutput('No composer_auth configuration found. Skipping auth.json creation.')
        ->assertExitCode(0);

    expect(file_exists(base_path('auth.json')))->toBeFalse();
});

test('removes auth.json with the --cleanup option', function (): void {
    $authPath = base_path('auth.json');
    file_put_contents($authPath, '{"test": "value"}');

    expect(file_exists($authPath))->toBeTrue();

    $this->artisan(CreateComposerAuthCommand::class, ['--cleanup' => true])
        ->expectsOutput('Successfully removed auth.json')
        ->assertExitCode(0);

    expect(file_exists($authPath))->toBeFalse();
});

test('does not fail the cleanup when auth.json does not exist', function (): void {
    expect(file_exists(base_path('auth.json')))->toBeFalse();

    $this->artisan(CreateComposerAuthCommand::class, ['--cleanup' => true])
        ->assertExitCode(0);
});

test('writes valid and formatted JSON', function (): void {
    config([
        'forge-test-branches.composer_auth' => [
            'gitlab-token' => [
                'gitlab.com' => 'token123',
            ],
        ],
    ]);

    $this->artisan(CreateComposerAuthCommand::class)
        ->assertExitCode(0);

    $authPath = base_path('auth.json');
    $content = (string) file_get_contents($authPath);

    expect(json_validate($content))->toBeTrue()
        ->and($content)->toContain('{')
        ->toContain('}')
        ->toContain('gitlab-token');
});

test('accepts values that are not strings when replacing placeholders', function (): void {
    config([
        'forge-test-branches.composer_auth' => [
            'http-basic' => [
                'repo.example.com' => [
                    'username' => 'user',
                    'password' => 'pass',
                ],
            ],
            'config' => [
                'secure-http' => true,
                'timeout' => 300,
            ],
        ],
    ]);

    $this->artisan(CreateComposerAuthCommand::class)
        ->assertExitCode(0);

    $authPath = base_path('auth.json');
    $content = json_decode((string) file_get_contents($authPath), true);

    expect($content['config']['secure-http'])->toBeTrue()
        ->and($content['config']['timeout'])->toBe(300);
});

test('displays an error when the JSON cannot be encoded', function (): void {
    config([
        'forge-test-branches.composer_auth' => [
            'invalid' => NAN,
        ],
    ]);

    $this->artisan(CreateComposerAuthCommand::class)
        ->expectsOutput('Failed to encode auth configuration to JSON.')
        ->assertExitCode(1);
});

test('displays an error when the file cannot be written', function (): void {
    $authPath = base_path('auth.json');

    mkdir($authPath);

    set_error_handler(fn (): bool => true);

    try {
        config([
            'forge-test-branches.composer_auth' => [
                'key' => 'value',
            ],
        ]);

        $this->artisan(CreateComposerAuthCommand::class)
            ->expectsOutput('Failed to write auth.json file.')
            ->assertExitCode(1);
    } finally {
        restore_error_handler();
        rmdir($authPath);
    }
});

test('displays an error when the cleanup cannot remove the file', function (): void {
    $authPath = base_path('auth.json');

    mkdir($authPath);

    set_error_handler(fn (): bool => true);

    try {
        $this->artisan(CreateComposerAuthCommand::class, ['--cleanup' => true])
            ->expectsOutput('Failed to remove auth.json file.')
            ->assertExitCode(1);
    } finally {
        restore_error_handler();
        rmdir($authPath);
    }
});

test('writes indented JSON without escaping slashes', function (): void {
    putenv('AUTH_FLAG=true');

    config(['forge-test-branches.composer_auth' => [
        'url' => 'https://repo.example.com',
        'flag' => '{env:AUTH_FLAG}',
        'missing' => '{env:AUTH_MISSING}',
    ]]);

    $this->artisan(CreateComposerAuthCommand::class)->assertExitCode(0);

    putenv('AUTH_FLAG');

    expect(File::get(base_path('auth.json')))->toBe(implode("\n", [
        '{',
        '    "url": "https://repo.example.com",',
        '    "flag": "1",',
        '    "missing": ""',
        '}',
    ]));
});
