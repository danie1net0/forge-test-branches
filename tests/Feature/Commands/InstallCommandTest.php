<?php

declare(strict_types=1);

use Illuminate\Support\Facades\{Artisan, File};
use Illuminate\Testing\PendingCommand;

const REVIEW_STAGE = "stages:\n  - review\n";

const ENVIRONMENT_ANSWERS = [
    'FORGE_API_TOKEN (Forge API Token)' => 'test-token',
    'FORGE_ORGANIZATION (Organization slug on Forge)' => 'test-org',
    'FORGE_SERVER_ID (Server ID on Forge)' => '123',
    'FORGE_REVIEW_DOMAIN (Base domain for review apps)' => 'review.test.com',
    'FORGE_GIT_PROVIDER (Git Provider)' => 'github',
    'FORGE_GIT_REPOSITORY (Repository in user/repo format)' => 'user/repo',
    'FORGE_WEBHOOK_SECRET (Secret to validate webhooks - optional)' => 'secret123',
];

beforeEach(function (): void {
    $this->projectPath = sys_get_temp_dir() . '/' . uniqid('forge-test-branches-', true);

    File::makeDirectory($this->projectPath);
    $this->app->setBasePath($this->projectPath);
});

afterEach(function (): void {
    File::deleteDirectory($this->projectPath);
});

/** @param array<string, string> $answers */
function installAnsweringVariables(object $testCase, array $answers = []): PendingCommand
{
    $command = $testCase->artisan('forge-test-branches:install')
        ->expectsConfirmation('Would you like to configure environment variables now?', 'yes');

    foreach ([...ENVIRONMENT_ANSWERS, ...$answers] as $question => $answer) {
        $command->expectsQuestion($question, $answer);
    }

    return $command;
}

function installGitlabCi(object $testCase): PendingCommand
{
    return $testCase->artisan('forge-test-branches:install')
        ->expectsConfirmation('Would you like to configure environment variables now?', 'no')
        ->expectsConfirmation('Would you like to add GitLab CI/CD configuration?', 'yes');
}

function gitlabCiStub(string $domain = 'review.test.com'): string
{
    return str_replace('review.example.com', $domain, File::get(__DIR__ . '/../../../stubs/.gitlab-ci.review.yml'));
}

function gitlabCiJobs(): string
{
    return 'review_app:' . str(gitlabCiStub())->after("\nreview_app:");
}

test('publishes the config and tells the next step', function (): void {
    $this->artisan('forge-test-branches:install')
        ->expectsOutputToContain('Installing Forge Test Branches...')
        ->expectsOutputToContain('Publishing [forge-test-branches-config] assets.')
        ->expectsConfirmation('Would you like to configure environment variables now?', 'no')
        ->expectsConfirmation('Would you like to add GitLab CI/CD configuration?', 'no')
        ->expectsOutputToContain('Installation completed!')
        ->expectsOutputToContain('Configure the GitLab webhook as described in the README')
        ->assertExitCode(0)
        ->run();

    expect(File::exists(base_path('.gitlab-ci.yml')))->toBeFalse();
});

test('displays an error when there is no .env file', function (): void {
    $this->artisan('forge-test-branches:install')
        ->expectsConfirmation('Would you like to configure environment variables now?', 'yes')
        ->expectsOutputToContain('.env file not found.')
        ->expectsConfirmation('Would you like to add GitLab CI/CD configuration?', 'no')
        ->assertExitCode(0);
});

test('adds the variables to the end of the .env file', function (): void {
    File::put(base_path('.env'), "APP_NAME=Test\n");

    installAnsweringVariables($this)
        ->expectsOutputToContain('Variables added to .env.')
        ->expectsConfirmation('Would you like to add GitLab CI/CD configuration?', 'no')
        ->assertExitCode(0)
        ->run();

    expect(File::get(base_path('.env')))->toBe(implode("\n", [
        'APP_NAME=Test',
        '',
        '# Forge Test Branches',
        'FORGE_API_TOKEN=test-token',
        'FORGE_ORGANIZATION=test-org',
        'FORGE_SERVER_ID=123',
        'FORGE_REVIEW_DOMAIN=review.test.com',
        'FORGE_GIT_PROVIDER=github',
        'FORGE_GIT_REPOSITORY=user/repo',
        'FORGE_WEBHOOK_SECRET=secret123',
        '',
    ]));
});

test('skips the variables that are already in the .env file', function (): void {
    $environment = "FORGE_API_TOKEN=a\nFORGE_ORGANIZATION=b\nFORGE_SERVER_ID=1\nFORGE_REVIEW_DOMAIN=c\nFORGE_GIT_PROVIDER=gitlab\n";
    File::put(base_path('.env'), $environment);

    installAnsweringVariables($this)
        ->expectsOutputToContain('Already set in .env, skipping: FORGE_API_TOKEN, FORGE_ORGANIZATION, FORGE_SERVER_ID, FORGE_REVIEW_DOMAIN, FORGE_GIT_PROVIDER')
        ->expectsConfirmation('Would you like to add GitLab CI/CD configuration?', 'no')
        ->assertExitCode(0)
        ->run();

    expect(File::get(base_path('.env')))
        ->toBe("{$environment}\n# Forge Test Branches\nFORGE_GIT_REPOSITORY=user/repo\nFORGE_WEBHOOK_SECRET=secret123\n");
});

test('leaves the .env file untouched when it already has every variable', function (): void {
    $environment = "FORGE_API_TOKEN=a\nFORGE_ORGANIZATION=b\nFORGE_SERVER_ID=1\nFORGE_REVIEW_DOMAIN=c\nFORGE_GIT_PROVIDER=gitlab\nFORGE_GIT_REPOSITORY=d\nFORGE_WEBHOOK_SECRET=e\n";
    File::put(base_path('.env'), $environment);

    installAnsweringVariables($this)
        ->expectsOutputToContain('All variables already exist in .env.')
        ->expectsConfirmation('Would you like to add GitLab CI/CD configuration?', 'no')
        ->assertExitCode(0)
        ->run();

    expect(File::get(base_path('.env')))->toBe($environment);
});

test('generates the webhook secret when none is given', function (string $answer): void {
    File::put(base_path('.env'), '');

    installAnsweringVariables($this, ['FORGE_WEBHOOK_SECRET (Secret to validate webhooks - optional)' => $answer])
        ->expectsOutputToContain('Generated secret: ')
        ->expectsConfirmation('Would you like to add GitLab CI/CD configuration?', 'no')
        ->assertExitCode(0)
        ->run();

    expect(File::get(base_path('.env')))->toMatch('/\nFORGE_WEBHOOK_SECRET=[a-f0-9]{32}\n$/');
})->with(['', '0']);

test('rejects an invalid answer', function (string $question, string $answer, string $message): void {
    File::put(base_path('.env'), '');

    $command = $this->artisan('forge-test-branches:install')
        ->expectsConfirmation('Would you like to configure environment variables now?', 'yes');

    foreach (ENVIRONMENT_ANSWERS as $previousQuestion => $previousAnswer) {
        if ($previousQuestion === $question) {
            break;
        }

        $command->expectsQuestion($previousQuestion, $previousAnswer);
    }

    $command->expectsQuestion($question, $answer)
        ->expectsOutputToContain($message)
        ->assertExitCode(1);
})->with([
    'missing token' => ['FORGE_API_TOKEN (Forge API Token)', '', 'Required.'],
    'missing organization' => ['FORGE_ORGANIZATION (Organization slug on Forge)', '', 'Required.'],
    'missing server id' => ['FORGE_SERVER_ID (Server ID on Forge)', '', 'Required.'],
    'server id that is not a number' => ['FORGE_SERVER_ID (Server ID on Forge)', 'abc', 'ID must be numeric.'],
    'missing domain' => ['FORGE_REVIEW_DOMAIN (Base domain for review apps)', '', 'Required.'],
    'missing repository' => ['FORGE_GIT_REPOSITORY (Repository in user/repo format)', '', 'Required.'],
]);

test('offers the supported git providers', function (): void {
    File::put(base_path('.env'), '');

    $this->artisan('forge-test-branches:install')
        ->expectsConfirmation('Would you like to configure environment variables now?', 'yes')
        ->expectsQuestion('FORGE_API_TOKEN (Forge API Token)', 'test-token')
        ->expectsQuestion('FORGE_ORGANIZATION (Organization slug on Forge)', 'test-org')
        ->expectsQuestion('FORGE_SERVER_ID (Server ID on Forge)', '123')
        ->expectsQuestion('FORGE_REVIEW_DOMAIN (Base domain for review apps)', 'review.test.com')
        ->expectsChoice('FORGE_GIT_PROVIDER (Git Provider)', 'gitlab', ['gitlab' => 'GitLab', 'github' => 'GitHub', 'bitbucket' => 'Bitbucket'])
        ->expectsQuestion('FORGE_GIT_REPOSITORY (Repository in user/repo format)', '')
        ->assertExitCode(1);
});

test('creates the .gitlab-ci.yml file from the stub', function (): void {
    installGitlabCi($this)
        ->expectsQuestion('Domain for review apps in CI', 'review.test.com')
        ->expectsOutputToContain('.gitlab-ci.yml file created.')
        ->assertExitCode(0)
        ->run();

    expect(File::get(base_path('.gitlab-ci.yml')))->toBe(gitlabCiStub());
});

test('accepts every default when it is not interactive', function (?string $configuredDomain, string $domain): void {
    config(['forge-test-branches.domain.base' => $configuredDomain]);

    expect(Artisan::call('forge-test-branches:install', ['--no-interaction' => true]))->toBe(0)
        ->and(commandOutput())->toContain('.env file not found.')
        ->toEndWith(implode("\n", [
            '   INFO  .gitlab-ci.yml file created.  ',
            '',
            '   INFO  Installation completed!  ',
            '',
            '',
            '  ⇂ Configure the GitLab webhook as described in the README  ',
            '',
        ]))
        ->and(File::get(base_path('.gitlab-ci.yml')))->toBe(gitlabCiStub($domain));
})->with([
    'configured domain' => ['apps.test.com', 'apps.test.com'],
    'no domain' => [null, 'review.example.com'],
]);

test('requires the domain of the review apps', function (): void {
    installGitlabCi($this)
        ->expectsQuestion('Domain for review apps in CI', '')
        ->expectsOutputToContain('Required.')
        ->assertExitCode(1);
});

test('adds the review jobs to an existing .gitlab-ci.yml file', function (string $existing, string $expected): void {
    File::put(base_path('.gitlab-ci.yml'), $existing);

    installGitlabCi($this)
        ->expectsQuestion('Domain for review apps in CI', 'review.test.com')
        ->expectsOutputToContain('Review apps configuration added to .gitlab-ci.yml.')
        ->assertExitCode(0)
        ->run();

    expect(File::get(base_path('.gitlab-ci.yml')))->toBe("{$expected}\n" . gitlabCiJobs());
})->with([
    'without stages' => ["test_job:\n  script: test\n", REVIEW_STAGE . "  - build\n  - test\n  - deploy\n\ntest_job:\n  script: test\n"],
    'without the review stage' => ["stages:\n  - test\n", REVIEW_STAGE . "  - test\n"],
    'with the review stage' => [REVIEW_STAGE, REVIEW_STAGE],
    'with a job named after a review' => ["stages:\n  - test\n\ncode_review:\n  stage: test\n", REVIEW_STAGE . "  - test\n\ncode_review:\n  stage: test\n"],
]);

test('leaves the .gitlab-ci.yml file untouched when it already has the review jobs', function (): void {
    File::put(base_path('.gitlab-ci.yml'), gitlabCiStub());

    installGitlabCi($this)
        ->expectsQuestion('Domain for review apps in CI', 'other.test.com')
        ->expectsOutputToContain('Forge Test Branches configuration already exists in .gitlab-ci.yml.')
        ->assertExitCode(0)
        ->run();

    expect(File::get(base_path('.gitlab-ci.yml')))->toBe(gitlabCiStub());
});

test('displays an error when the GitLab CI stub is missing', function (): void {
    File::partialMock()
        ->shouldReceive('exists')
        ->withArgs(fn (string $path): bool => str_ends_with($path, 'stubs/.gitlab-ci.review.yml'))
        ->andReturnFalse();

    installGitlabCi($this)
        ->expectsOutputToContain('GitLab CI stub file not found.')
        ->assertExitCode(0)
        ->run();

    expect(file_exists(base_path('.gitlab-ci.yml')))->toBeFalse();
});
