<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use Ddr\ForgeTestBranches\Logger;
use Ddr\ForgeTestBranches\Services\EnvironmentBuilder;
use Ddr\ForgeTestBranches\Tests\Support\RecordingLogger;

beforeEach(function (): void {
    config([
        'forge-test-branches.forge_api_token' => 'fake-token',
        'forge-test-branches.organization' => 'test-org',
    ]);
    config(['forge-test-branches.webhook.secret' => 'test-secret']);

    $this->logger = new RecordingLogger();
    $this->app->instance(Logger::class, $this->logger);
});

/** @param array<string, mixed> $payload */
function postGitLabWebhook(object $testCase, array $payload = [], string $event = 'Push Hook'): TestResponse
{
    return $testCase->postJson('/forge-test-branches/webhook', $payload, [
        'X-Gitlab-Event' => $event,
        'X-Gitlab-Token' => 'test-secret',
    ]);
}

/** @param array<string, mixed> $payload */
function postGitHubWebhook(object $testCase, array $payload = [], string $event = 'delete'): TestResponse
{
    $jsonPayload = (string) json_encode($payload);
    $signature = 'sha256=' . hash_hmac('sha256', $jsonPayload, 'test-secret');

    return $testCase->call('POST', '/forge-test-branches/webhook', [], [], [], [
        'HTTP_X-GitHub-Event' => $event,
        'HTTP_X-Hub-Signature-256' => $signature,
        'CONTENT_TYPE' => 'application/json',
    ], $jsonPayload);
}

test('ignores events other than the push hook', function (): void {
    postGitLabWebhook($this, [], 'Merge Request Hook')
        ->assertOk()
        ->assertJson(['message' => 'Event ignored']);

    expect($this->logger->records)->toBe([
        ['info', 'Webhook received', ['event' => 'Merge Request Hook', 'ref' => null, 'after' => null]],
        ['debug', 'Webhook ignored: not a push/delete event', ['event' => 'Merge Request Hook']],
    ]);
});

test('ignores a push that does not delete the branch', function (): void {
    postGitLabWebhook($this, [
        'ref' => 'refs/heads/feat/test',
        'after' => 'abc123',
    ])
        ->assertOk()
        ->assertJson(['message' => 'Not a branch deletion']);

    expect($this->logger->records)->toBe([
        ['info', 'Webhook received', ['event' => 'Push Hook', 'ref' => 'refs/heads/feat/test', 'after' => 'abc123']],
        ['debug', 'Webhook ignored: not a branch deletion', ['ref' => 'refs/heads/feat/test', 'after' => 'abc123']],
    ]);
});

test('answers that the environment was not found when the branch has none', function (): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('find')
        ->once()
        ->with('feat/nonexistent')
        ->andReturnNull();

    $this->app->instance(EnvironmentBuilder::class, $builder);

    postGitLabWebhook($this, [
        'ref' => 'refs/heads/feat/nonexistent',
        'after' => '0000000000000000000000000000000000000000',
    ])
        ->assertOk()
        ->assertJson(['message' => 'Environment not found']);

    expect($this->logger->records)->toBe([
        ['info', 'Webhook received', ['event' => 'Push Hook', 'ref' => 'refs/heads/feat/nonexistent', 'after' => '0000000000000000000000000000000000000000']],
        ['info', 'Branch deletion detected', ['branch' => 'feat/nonexistent', 'provider' => 'gitlab']],
        ['warning', 'Webhook: environment not found', ['branch' => 'feat/nonexistent']],
    ]);
});

test('answers with a generic error, destroying nothing, when the environment lookup fails', function (): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('find')
        ->once()
        ->with('feat/lookup-error')
        ->andThrow(new RuntimeException('Timeout waiting for site installation'));
    $builder->shouldNotReceive('destroy');

    $this->app->instance(EnvironmentBuilder::class, $builder);

    postGitLabWebhook($this, [
        'ref' => 'refs/heads/feat/lookup-error',
        'after' => '0000000000000000000000000000000000000000',
    ])
        ->assertStatus(500)
        ->assertJson(['message' => 'Error finding environment'])
        ->assertJsonMissing(['error']);

    expect($this->logger->records)->toBe([
        ['info', 'Webhook received', ['event' => 'Push Hook', 'ref' => 'refs/heads/feat/lookup-error', 'after' => '0000000000000000000000000000000000000000']],
        ['info', 'Branch deletion detected', ['branch' => 'feat/lookup-error', 'provider' => 'gitlab']],
        ['error', 'Webhook: error finding environment', ['branch' => 'feat/lookup-error', 'error' => 'Timeout waiting for site installation']],
    ]);
});

test('answers with 500, without looking the environment up, when the package is misconfigured', function (): void {
    config(['forge-test-branches.organization' => null]);

    postGitLabWebhook($this, [
        'ref' => 'refs/heads/feat/whatever',
        'after' => '0000000000000000000000000000000000000000',
    ])
        ->assertStatus(500)
        ->assertJson(['message' => 'Package misconfigured']);

    expect($this->logger->records)->toBe([
        ['info', 'Webhook received', ['event' => 'Push Hook', 'ref' => 'refs/heads/feat/whatever', 'after' => '0000000000000000000000000000000000000000']],
        ['info', 'Branch deletion detected', ['branch' => 'feat/whatever', 'provider' => 'gitlab']],
        ['error', 'Webhook: package misconfigured', ['error' => 'FORGE_API_TOKEN or FORGE_ORGANIZATION missing']],
    ]);
});

test('does not report a misconfiguration for events ignored before the config is checked', function (): void {
    config(['forge-test-branches.organization' => null]);

    postGitLabWebhook($this, [], 'Merge Request Hook')
        ->assertOk()
        ->assertJson(['message' => 'Event ignored']);
});

test('destroys the environment when the branch is deleted', function (): void {
    $environment = makeEnvironmentData('feat/to-destroy');

    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('find')
        ->once()
        ->with('feat/to-destroy')
        ->andReturn($environment);
    $builder->shouldReceive('destroy')
        ->once()
        ->with($environment);

    $this->app->instance(EnvironmentBuilder::class, $builder);

    postGitLabWebhook($this, [
        'ref' => 'refs/heads/feat/to-destroy',
        'after' => '0000000000000000000000000000000000000000',
    ])
        ->assertOk()
        ->assertJson(['message' => 'Environment destroyed successfully']);
});

test('answers with a generic error when the destruction fails', function (): void {
    $environment = makeEnvironmentData('feat/error');

    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('find')
        ->once()
        ->with('feat/error')
        ->andReturn($environment);
    $builder->shouldReceive('destroy')
        ->once()
        ->andThrow(new RuntimeException('API Error'));

    $this->app->instance(EnvironmentBuilder::class, $builder);

    postGitLabWebhook($this, [
        'ref' => 'refs/heads/feat/error',
        'after' => '0000000000000000000000000000000000000000',
    ])
        ->assertStatus(500)
        ->assertJson(['message' => 'Error destroying environment'])
        ->assertJsonMissing(['error']);

    expect($this->logger->records)->toBe([
        ['info', 'Webhook received', ['event' => 'Push Hook', 'ref' => 'refs/heads/feat/error', 'after' => '0000000000000000000000000000000000000000']],
        ['info', 'Branch deletion detected', ['branch' => 'feat/error', 'provider' => 'gitlab']],
        ['error', 'Webhook: error destroying environment', ['branch' => 'feat/error', 'error' => 'API Error']],
    ]);
});

test('ignores GitHub events other than delete', function (): void {
    postGitHubWebhook($this, [], 'push')
        ->assertOk()
        ->assertJson(['message' => 'Event ignored']);
});

test('ignores a GitHub delete whose ref_type is not a branch', function (): void {
    postGitHubWebhook($this, [
        'ref' => 'v1.0.0',
        'ref_type' => 'tag',
    ])
        ->assertOk()
        ->assertJson(['message' => 'Not a branch deletion']);
});

test('answers that the environment was not found for an unknown GitHub branch', function (): void {
    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('find')
        ->once()
        ->with('feat/nonexistent')
        ->andReturnNull();

    $this->app->instance(EnvironmentBuilder::class, $builder);

    postGitHubWebhook($this, [
        'ref' => 'feat/nonexistent',
        'ref_type' => 'branch',
    ])
        ->assertOk()
        ->assertJson(['message' => 'Environment not found']);
});

test('destroys the environment through the GitHub webhook', function (): void {
    $environment = makeEnvironmentData('feat/github-destroy');

    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('find')
        ->once()
        ->with('feat/github-destroy')
        ->andReturn($environment);
    $builder->shouldReceive('destroy')
        ->once()
        ->with($environment);

    $this->app->instance(EnvironmentBuilder::class, $builder);

    postGitHubWebhook($this, [
        'ref' => 'feat/github-destroy',
        'ref_type' => 'branch',
    ])
        ->assertOk()
        ->assertJson(['message' => 'Environment destroyed successfully']);

    expect($this->logger->records)->toBe([
        ['info', 'Webhook received', ['event' => 'delete', 'ref' => 'feat/github-destroy', 'after' => null]],
        ['info', 'Branch deletion detected', ['branch' => 'feat/github-destroy', 'provider' => 'github']],
        ['info', 'Webhook: environment destroyed', ['branch' => 'feat/github-destroy', 'domain' => 'feat-github-destroy.review.example.com']],
    ]);
});

test('ignores a request without an event header', function (): void {
    $this->postJson('/forge-test-branches/webhook', [], ['X-Gitlab-Token' => 'test-secret'])
        ->assertOk()
        ->assertJson(['message' => 'Event ignored']);

    expect($this->logger->records[0])->toBe(['info', 'Webhook received', ['event' => 'unknown', 'ref' => null, 'after' => null]]);
});

test('does not take a payload without the deletion fields for a branch deletion', function (): void {
    postGitLabWebhook($this)->assertOk()->assertJson(['message' => 'Not a branch deletion']);
    postGitHubWebhook($this)->assertOk()->assertJson(['message' => 'Not a branch deletion']);
});
